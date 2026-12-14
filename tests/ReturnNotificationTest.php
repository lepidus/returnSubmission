<?php

declare(strict_types=1);

use APP\journal\Journal;
use APP\plugins\generic\returnSubmission\classes\ReturnNotification;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\TestCase;
use PKP\mail\Mailable;
use PKP\user\User;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\NullTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Email;

require_once dirname(__DIR__) . '/classes/ReturnNotification.php';

final class ReturnNotificationTest extends TestCase
{
    public function testReportsWhenTheTransportAcceptsTheNotification(): void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects(self::once())->method('send')->willReturnCallback(static function (Email $mail) {
            self::assertSame('Returned', $mail->getSubject());
            self::assertSame('Revise &lt;abstract&gt;.', $mail->getHtmlBody());

            return (new NullTransport())->send($mail);
        });

        self::assertTrue($this->sendWithTransport($transport));
    }

    public function testReportsWhenTheOjsMailerCatchesATransportFailure(): void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects(self::once())->method('send')->willThrowException(new TransportException('SMTP rejected'));

        self::assertFalse($this->sendWithTransport($transport));
    }

    private function sendWithTransport(TransportInterface $transport): bool
    {
        $journal = new Journal();
        $journal->setData('contactEmail', 'editor@example.test');
        $journal->setData('contactName', 'Editor');
        $recipient = new User();
        $recipient->setEmail('author@example.test');

        Event::listen(MessageSent::class, ReturnNotification::confirmSend(...));
        $mailer = Mail::mailer();
        $originalTransport = $mailer->getSymfonyTransport();
        $mailer->setSymfonyTransport($transport);

        try {
            $mail = (new Mailable())
                ->addData([Mailable::DATA_KEY_CONTEXT => $journal, 'part' => '&lt;abstract&gt;'])
                ->from($journal->getData('contactEmail'))
                ->to($recipient->getEmail())
                ->subject('Returned')
                ->body('Revise {$part}.');
            return (new ReturnNotification())->trackDelivery($mail, fn () => Mail::send($mail));
        } finally {
            $mailer->setSymfonyTransport($originalTransport);
        }
    }
}
