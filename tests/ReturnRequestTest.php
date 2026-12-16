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

    public function testOnlyExplicitSkipAllowsAnEmptyMessage(): void
    {
        self::assertSame('', ReturnRequest::emailBody('1', null));
        self::assertSame('', ReturnRequest::emailBody('1', 'Ignored'));
        self::assertNull(ReturnRequest::emailBody('0', '<p>&nbsp;</p>'));
        self::assertNull(ReturnRequest::emailBody('0', ['invalid']));
        self::assertNull(ReturnRequest::emailBody(null, 'Message'));
        self::assertNull(ReturnRequest::emailBody('true', 'Message'));
        $html = '<p>Review <strong>metadata</strong>.</p>';
        self::assertSame($html, ReturnRequest::emailBody('0', $html));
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
