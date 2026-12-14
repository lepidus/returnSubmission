<?php

declare(strict_types=1);

namespace APP\plugins\generic\returnSubmission\classes;

use APP\submission\Submission;
use Illuminate\Mail\Events\MessageSent;
use PKP\context\Context;
use PKP\decision\Steps;
use PKP\decision\steps\Email;
use PKP\decision\types\InitialDecline;
use PKP\mail\Mailable;
use PKP\security\Role;
use PKP\user\User;
use stdClass;

// Reuse the initial-stage decision's protected mail operations without recording a decision.
final class ReturnNotification extends InitialDecline
{
    private const MESSAGE_DATA_KEY = 'returnSubmissionNotification';

    private static array $pending = [];

    public function composer(Context $context, Submission $submission, User $editor): stdClass
    {
        $authors = (new Steps($this, $submission, $context))->getStageParticipants(Role::ROLE_ID_AUTHOR);
        $locales = $context->getSupportedFormLocales();
        $step = new Email(
            $this->ACTION_NOTIFY_AUTHORS,
            __('editor.submission.decision.notifyAuthors'),
            __('plugins.generic.returnSubmission.reason'),
            $authors,
            (new ReturnSubmissionMail($context, $submission))->sender($editor)->recipients($authors),
            $locales,
            $this->getFileAttachers($submission, $context)
        );
        $state = $step->canSkip(false)->getState();
        if (!in_array($state->locale, $locales, true)) {
            $state->locale = $context->getPrimaryLocale();
        }

        // Existing installations may predate the plugin's email template.
        $templates = collect($state->emailTemplates)->keyBy('key');
        $key = $state->initialTemplateKey;
        $template = $templates->get($key, ['key' => $key]);
        foreach ($locales as $locale) {
            foreach (['name' => 'action', 'subject' => 'email.subject', 'body' => 'email.body'] as $field => $suffix) {
                if (empty($template[$field][$locale])) {
                    $language = in_array($locale, ['en', 'pt_BR'], true) ? $locale : 'en';
                    $template[$field][$locale] = __('plugins.generic.returnSubmission.' . $suffix, [], $language);
                }
            }
        }
        $state->emailTemplates = $templates->put($key, $template)->values()->all();
        return $state;
    }

    public function errors(array $action, Submission $submission): array
    {
        return $this->validateEmailAction($action, $submission, $this->getAllowedAttachmentFileStages());
    }

    public function notify(Context $context, Submission $submission, User $editor, array $action): bool
    {
        $mail = (new ReturnSubmissionMail($context, $submission))->setLocale($action['locale']);
        return $this->trackDelivery($mail, fn () => $this->sendAuthorEmail(
            $mail,
            $this->getEmailDataFromAction($action),
            $editor,
            $submission,
            $context
        ));
    }

    public function trackDelivery(Mailable $mail, callable $send): bool
    {
        // The OJS mailer catches SMTP exceptions. Only MessageSent confirms acceptance.
        $id = spl_object_id($mail);
        $mail->addData([self::MESSAGE_DATA_KEY => (string) $id]);
        self::$pending[$id] = false;
        try {
            $send();
        } catch (\Exception $exception) {
            return self::$pending[$id];
        } finally {
            $sent = self::$pending[$id];
            unset(self::$pending[$id]);
        }
        return $sent;
    }

    public static function confirmSend(MessageSent $event): void
    {
        $id = $event->data[self::MESSAGE_DATA_KEY] ?? null;
        if (isset(self::$pending[$id])) {
            self::$pending[$id] = true;
        }
    }
}
