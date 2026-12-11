<?php

declare(strict_types=1);

namespace APP\plugins\generic\returnSubmission\classes;

use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\HtmlString;
use PKP\context\Context;
use PKP\mail\Mailable;
use PKP\user\User;

final class ReturnNotification
{
    private const MESSAGE_DATA_KEY = 'returnSubmissionNotification';

    private bool $sent = false;

    public function send(Context $context, User $recipient, string $subject, string $body): bool
    {
        $this->sent = false;
        try {
            Mail::send(
                ['raw' => $body, 'html' => new HtmlString(nl2br(e($body)))],
                [Mailable::DATA_KEY_CONTEXT => $context, self::MESSAGE_DATA_KEY => $this],
                function ($message) use ($context, $recipient, $subject) {
                    $message->from($context->getData('contactEmail'), $context->getData('contactName'))
                        ->to($recipient->getEmail(), $recipient->getFullName())
                        ->subject($subject);
                }
            );
        } catch (\Exception $exception) {
            return $this->sent;
        }

        return $this->sent;
    }

    public static function confirmSend(MessageSent $event): void
    {
        // OJS can swallow transport errors. This event only follows transport acceptance.
        $notification = $event->data[self::MESSAGE_DATA_KEY] ?? null;
        if ($notification instanceof self) {
            $notification->sent = true;
        }
    }
}
