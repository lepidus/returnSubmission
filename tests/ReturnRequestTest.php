<?php

declare(strict_types=1);

use APP\plugins\generic\returnSubmission\classes\ReturnRequest;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/classes/ReturnRequest.php';

final class ReturnRequestTest extends TestCase
{
    public function testUsesTheOnlyAssignedAuthorWhenTheLogRecordsAnAdministrator(): void
    {
        self::assertSame(24, ReturnRequest::resolveSubmitterId([24], 1));
        self::assertSame(24, ReturnRequest::resolveSubmitterId([24, 24], null));
    }

    public function testRequiresAMatchingEventForMultipleAssignedAuthors(): void
    {
        self::assertSame(25, ReturnRequest::resolveSubmitterId([24, 25], 25));
        self::assertNull(ReturnRequest::resolveSubmitterId([24, 25], 1));
        self::assertNull(ReturnRequest::resolveSubmitterId([24, 25], null));
        self::assertNull(ReturnRequest::resolveSubmitterId([], 24));
    }

    public function testPreservesTheSubmissionLinkForMailRendering(): void
    {
        $body = '<p><a href="{$submissionWizardUrl}">{$submissionWizardUrl}</a></p>';
        $email = ['subject' => 'Corrections', 'locale' => 'en', 'cc' => '', 'bcc' => '', 'attachments' => []];
        foreach ([$body, '<p>{$submissionWizardUrl}</p>'] as $template) {
            $action = ReturnRequest::emailAction(json_encode($email + ['body' => $template]), ['en']);
            self::assertSame($body, $action['body']);
        }
    }

    public function testOnlyAnExplicitSkipOmitsTheEmail(): void
    {
        self::assertSame([], ReturnRequest::emailAction('skip', ['en']));
        foreach ([null, '', '[]', '{}', 'false', ['skip']] as $invalid) {
            self::assertNull(ReturnRequest::emailAction($invalid, ['en']));
        }
    }

    public function testReadsTheEditorialComposerWithoutTrustingPostedRecipients(): void
    {
        $data = [
            'subject' => 'Corrections',
            'body' => '<p>Fix the title</p>',
            'locale' => 'en',
            'cc' => 'one@example.org, two@example.org',
            'bcc' => '',
            'attachments' => [],
            'recipients' => [42],
        ];
        $action = ReturnRequest::emailAction(json_encode($data), ['en']);
        self::assertSame(['one@example.org', 'two@example.org'], $action['cc']);
        self::assertSame([], $action['bcc']);
        self::assertSame($data['body'], $action['body']);
        self::assertArrayNotHasKey('recipients', $action);
        self::assertNull(ReturnRequest::emailAction(json_encode($data), ['pt_BR']));
        $data['body'] = str_repeat('a', 2001);
        self::assertNotNull(ReturnRequest::emailAction(json_encode($data), ['en']));
        $data['body'] = '<p>&nbsp;</p>';
        self::assertNull(ReturnRequest::emailAction(json_encode($data), ['en']));
    }

    public function testOnlyACompletedSubmissionInInitialEditorialScreeningCanBeReturned(): void
    {
        self::assertTrue(ReturnRequest::canReopen(true, true, true, false, false));
        self::assertFalse(ReturnRequest::canReopen(false, true, true, false, false));
        self::assertFalse(ReturnRequest::canReopen(true, false, true, false, false));
        self::assertFalse(ReturnRequest::canReopen(true, true, false, false, false));
        self::assertFalse(ReturnRequest::canReopen(true, true, true, true, false));
        self::assertFalse(ReturnRequest::canReopen(true, true, true, false, true));
    }
}
