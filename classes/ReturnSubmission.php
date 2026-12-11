<?php

declare(strict_types=1);

namespace APP\plugins\generic\returnSubmission\classes;

use APP\core\Application;
use APP\facades\Repo;
use APP\submission\Submission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use PKP\context\Context;
use PKP\core\Core;
use PKP\db\DAORegistry;
use PKP\log\event\PKPSubmissionEventLogEntry;
use PKP\mail\Mailable;
use PKP\security\Role;
use PKP\security\Validation;
use PKP\stageAssignment\StageAssignment;
use PKP\user\User;

final class ReturnSubmission
{
    private const RETURNED_EVENT = 0x10000050;

    public function canEdit(Submission $submission, Context $context, User $user): bool
    {
        $contextId = $context->getId();
        if ((int) $submission->getData('contextId') !== $contextId) {
            return false;
        }

        $roles = array_values(array_filter(
            [Role::ROLE_ID_MANAGER, Role::ROLE_ID_SUB_EDITOR],
            fn (int $role) => $user->hasRole([$role], $contextId)
        ));
        if (!$roles) {
            return false;
        }

        $assignments = StageAssignment::withSubmissionIds([$submission->getId()])
            ->withStageIds([WORKFLOW_STAGE_ID_SUBMISSION])
            ->withUserId($user->getId());

        if (in_array(Role::ROLE_ID_MANAGER, $roles, true) && !(clone $assignments)->exists()) {
            return true;
        }

        return $assignments->withRoleIds($roles)->withRecommendOnly(false)->exists();
    }

    public function canReturn(Submission $submission): bool
    {
        $publication = $submission->getCurrentPublication();
        $sectionId = $publication?->getData('sectionId');
        $section = $sectionId ? Repo::section()->get((int) $sectionId, (int) $submission->getData('contextId')) : null;
        if (!$publication || ($section && ($section->getIsInactive() || $section->getEditorRestricted()))) {
            return false;
        }

        $id = $submission->getId();
        return ReturnRequest::canReopen(
            !$submission->getData('submissionProgress') && (bool) $submission->getData('dateSubmitted'),
            (int) $submission->getData('status') === Submission::STATUS_QUEUED,
            (int) $submission->getData('stageId') === WORKFLOW_STAGE_ID_SUBMISSION,
            Repo::decision()->getCollector()->filterBySubmissionIds([$id])->getCount() > 0,
            DAORegistry::getDAO('ReviewRoundDAO')->getBySubmissionId($id)->next() !== null
        );
    }

    public function revision(Submission $submission): string
    {
        $lastReturn = DB::table('event_log')
            ->where('assoc_type', Application::ASSOC_TYPE_SUBMISSION)
            ->where('assoc_id', $submission->getId())
            ->where('event_type', self::RETURNED_EVENT)
            ->max('log_id');

        return hash('sha256', $submission->getData('dateSubmitted') . ':' . $lastReturn);
    }

    public function returnToAuthor(
        int $id,
        Context $context,
        User $editor,
        string $reason,
        string $revision
    ): string {
        $result = DB::transaction(function () use ($id, $context, $editor, $reason, $revision) {
            $row = DB::table('submissions')->where('submission_id', $id)
                ->where('context_id', $context->getId())->lockForUpdate()->first(['submission_id']);
            $submission = $row ? Repo::submission()->get($id) : null;
            if (!$submission || !$this->canEdit($submission, $context, $editor) || !$this->canReturn($submission)) {
                return 'unavailable';
            }

            if (!hash_equals($this->revision($submission), $revision)) {
                return 'unavailable';
            }

            $submitter = $this->findSubmitter($id);
            if (!$submitter || !$submitter->hasRole([Role::ROLE_ID_AUTHOR], $context->getId())) {
                return 'noSubmitter';
            }

            $message = __('plugins.generic.returnSubmission.history', [
                'date' => $submission->getData('dateSubmitted'),
                'reason' => $reason,
            ]);

            Repo::submission()->edit($submission, ['submissionProgress' => 'details', 'dateSubmitted' => null]);
            Repo::eventLog()->add(Repo::eventLog()->newDataObject([
                'assocType' => Application::ASSOC_TYPE_SUBMISSION,
                'assocId' => $id,
                'eventType' => self::RETURNED_EVENT,
                'userId' => Validation::loggedInAs() ?? $editor->getId(),
                'dateLogged' => Core::getCurrentDate(),
                'isTranslated' => true,
                'message' => $message,
            ]));

            return $submitter;
        });

        if (is_string($result)) {
            return $result;
        }

        $locale = $context->getPrimaryLocale();
        $subject = __('plugins.generic.returnSubmission.email.subject', [], $locale);
        $body = __('plugins.generic.returnSubmission.email.body', [
            'reason' => $reason,
            'url' => Repo::submission()->getUrlSubmissionWizard($context, $id),
        ], $locale);
        try {
            Mail::send(
                ['raw' => $body],
                [Mailable::DATA_KEY_CONTEXT => $context],
                function ($message) use ($context, $result, $subject) {
                    $message->from($context->getData('contactEmail'), $context->getData('contactName'))
                        ->to($result->getEmail(), $result->getFullName())
                        ->subject($subject);
                }
            );
        } catch (\Exception $exception) {
            return 'mailFailed';
        }

        return 'returned';
    }

    private function findSubmitter(int $submissionId): ?User
    {
        $assignedIds = StageAssignment::withSubmissionIds([$submissionId])
            ->withRoleIds([Role::ROLE_ID_AUTHOR])
            ->withStageIds([WORKFLOW_STAGE_ID_SUBMISSION])
            ->pluck('user_id')
            ->unique()
            ->values();

        if ($assignedIds->isEmpty()) {
            return null;
        }
        $submittedEvent = DB::table('event_log')
            ->where('assoc_type', Application::ASSOC_TYPE_SUBMISSION)
            ->where('assoc_id', $submissionId)
            ->where('event_type', PKPSubmissionEventLogEntry::SUBMISSION_LOG_SUBMISSION_SUBMIT)
            ->orderByDesc('log_id')
            ->first(['user_id']);
        $submitterId = $submittedEvent
            ? (int) $submittedEvent->user_id
            : ($assignedIds->count() === 1 ? (int) $assignedIds->first() : null);

        return $submitterId && $assignedIds->contains($submitterId)
            ? Repo::user()->get($submitterId)
            : null;
    }
}
