<?php

use APP\plugins\generic\returnSubmission\classes\ReturnRequest;
use Illuminate\Database\Capsule\Manager as Capsule;

require_once __DIR__ . '/ReturnRequest.php';
import('lib.pkp.classes.log.PKPSubmissionEventLogEntry');

final class ReturnSubmission
{
    private const RETURN_STEP = 1;
    private const RETURNED_EVENT = 0x10000050;

    public function canEdit(Submission $submission, Context $context, User $user): bool
    {
        $contextId = (int) $context->getId();
        if ((int) $submission->getContextId() !== $contextId) {
            return false;
        }

        $isManager = $user->hasRole(ROLE_ID_MANAGER, $contextId);
        $isSubEditor = $user->hasRole(ROLE_ID_SUB_EDITOR, $contextId);
        if (!$isManager && !$isSubEditor) {
            return false;
        }

        $assignments = DAORegistry::getDAO('StageAssignmentDAO')->getBySubmissionAndUserIdAndStageId(
            $submission->getId(),
            $user->getId(),
            WORKFLOW_STAGE_ID_SUBMISSION
        );
        $hasAssignment = false;
        while ($assignment = $assignments->next()) {
            $hasAssignment = true;
            $group = DAORegistry::getDAO('UserGroupDAO')->getById($assignment->getUserGroupId());
            $role = $group ? (int) $group->getRoleId() : null;
            if (
                !$assignment->getRecommendOnly()
                && (($isManager && $role === ROLE_ID_MANAGER) || ($isSubEditor && $role === ROLE_ID_SUB_EDITOR))
            ) {
                return true;
            }
        }

        return $isManager && !$hasAssignment;
    }

    public function canReturn(Submission $submission): bool
    {
        return ReturnRequest::canReopen(
            (int) $submission->getSubmissionProgress() === 0 && (bool) $submission->getDateSubmitted(),
            (int) $submission->getStatus() === STATUS_QUEUED,
            (int) $submission->getStageId() === WORKFLOW_STAGE_ID_SUBMISSION,
            (bool) DAORegistry::getDAO('EditDecisionDAO')->getEditorDecisions($submission->getId()),
            DAORegistry::getDAO('ReviewRoundDAO')->getBySubmissionId($submission->getId())->next() !== null
        );
    }

    public function revision(Submission $submission): string
    {
        $lastReturn = Capsule::table('event_log')
            ->where('assoc_type', ASSOC_TYPE_SUBMISSION)
            ->where('assoc_id', $submission->getId())
            ->where('event_type', self::RETURNED_EVENT)
            ->max('log_id');

        return hash('sha256', $submission->getDateSubmitted() . ':' . $lastReturn);
    }

    public static function lockSubmission(int $submissionId, int $contextId): ?object
    {
        return Capsule::table('submissions')->where('submission_id', $submissionId)
            ->where('context_id', $contextId)
            ->lockForUpdate()->first(['submission_progress', 'stage_id', 'status', 'date_submitted']);
    }

    public function returnToAuthor(
        int $id,
        Context $context,
        User $editor,
        string $body,
        string $revision
    ): string {
        $result = Capsule::connection()->transaction(function () use ($id, $context, $editor, $revision) {
            $row = self::lockSubmission($id, (int) $context->getId());
            $dao = DAORegistry::getDAO('SubmissionDAO');
            $submission = $row ? $dao->getById($id) : null;
            if (!$submission || !$this->canEdit($submission, $context, $editor) || !$this->canReturn($submission)) {
                return 'unavailable';
            }

            if (!hash_equals($this->revision($submission), $revision)) {
                return 'unavailable';
            }

            $submitter = $this->findSubmitter($id);
            if (!$submitter || !$submitter->hasRole(ROLE_ID_AUTHOR, $context->getId())) {
                return 'noSubmitter';
            }

            $message = __('plugins.generic.returnSubmission.history', [
                'date' => $submission->getDateSubmitted(),
            ]);
            $submission->setSubmissionProgress(self::RETURN_STEP);
            $submission->setDateSubmitted(null);
            $submission->stampLastActivity();
            $submission->stampModified();
            $dao->updateObject($submission);

            $logDao = DAORegistry::getDAO('SubmissionEventLogDAO');
            $entry = $logDao->newDataObject();
            $entry->setSubmissionId($id);
            $entry->setEventType(self::RETURNED_EVENT);
            $entry->setUserId(Validation::isLoggedInAs()
                ? SessionManager::getManager()->getUserSession()->getSessionVar('signedInAs')
                : $editor->getId());
            $entry->setDateLogged(Core::getCurrentDate());
            $entry->setMessage($message);
            $entry->setIsTranslated(1);
            $logDao->insertObject($entry);

            return $submission;
        });

        if (is_string($result)) {
            return $result;
        }

        if ($body === '') {
            return 'returned';
        }

        try {
            $mail = $this->correctionEmail($result, $context, $editor);
            $mail->setBody($body);
            foreach ($result->getAuthors() as $author) {
                $mail->addRecipient($author->getEmail(), $author->getFullName());
            }
            DAORegistry::getDAO('SubmissionEmailLogDAO');
            $mail->setEventType(SUBMISSION_EMAIL_EDITOR_NOTIFY_AUTHOR);
            return $mail->send(Application::get()->getRequest()) ? 'returned' : 'mailFailed';
        } catch (\Exception $exception) {
            return 'mailFailed';
        }
    }

    public function correctionEmail(Submission $submission, Context $context, User $editor): SubmissionMailTemplate
    {
        import('lib.pkp.classes.mail.SubmissionMailTemplate');
        $request = Application::get()->getRequest();
        $key = 'RETURN_SUBMISSION_CORRECTIONS';
        $locale = AppLocale::getLocale();
        $template = Services::get('emailTemplate')->getByKey($context->getId(), $key);
        if ($template && $template->getData('body', $locale)) {
            $mail = new SubmissionMailTemplate($submission, $key, $locale, $context);
        } else {
            // Existing installations may not have the template in the database yet.
            $locale = in_array($locale, ['es_ES', 'pt_BR'], true) ? $locale : 'en_US';
            AppLocale::registerLocaleFile($locale, dirname(__DIR__) . "/locale/$locale/emails.po");
            $mail = new SubmissionMailTemplate($submission, null, $locale, $context);
            $mail->setSubject($mail->getSubject() . __('plugins.generic.returnSubmission.email.subject', [], $locale));
            $mail->setBody(__('plugins.generic.returnSubmission.email.body', [], $locale) . $mail->getBody());
        }
        $mail->assignParams([
            'authorName' => htmlspecialchars($submission->getAuthorString()),
            'submissionUrl' => $request->url(null, 'submission', 'wizard', [self::RETURN_STEP], [
                'submissionId' => $submission->getId(),
            ]),
            'editorialContactSignature' => strip_tags($editor->getContactSignature(), '<br>'),
        ]);
        return $mail;
    }

    private function findSubmitter(int $submissionId): ?User
    {
        $assignments = DAORegistry::getDAO('StageAssignmentDAO')->getBySubmissionAndRoleId(
            $submissionId,
            ROLE_ID_AUTHOR,
            WORKFLOW_STAGE_ID_SUBMISSION
        );
        $assignedIds = [];
        while ($assignment = $assignments->next()) {
            $assignedIds[(int) $assignment->getUserId()] = true;
        }
        if (!$assignedIds) {
            return null;
        }

        $submittedEvent = Capsule::table('event_log')
            ->where('assoc_type', ASSOC_TYPE_SUBMISSION)
            ->where('assoc_id', $submissionId)
            ->where('event_type', SUBMISSION_LOG_SUBMISSION_SUBMIT)
            ->orderByDesc('log_id')
            ->first(['user_id']);
        $submitterId = $submittedEvent
            ? (int) $submittedEvent->user_id
            : (count($assignedIds) === 1 ? array_key_first($assignedIds) : null);

        return isset($assignedIds[$submitterId])
            ? DAORegistry::getDAO('UserDAO')->getById($submitterId, false)
            : null;
    }
}
