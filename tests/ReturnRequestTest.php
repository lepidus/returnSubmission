<?php

declare(strict_types=1);

use APP\plugins\generic\returnSubmission\classes\ReturnRequest;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/classes/ReturnRequest.php';

final class ReturnRequestTest extends TestCase
{
    public function testRequiresAnInstructionForTheSubmittingAuthor(): void
    {
        self::assertNull(ReturnRequest::normalizeReason(" \n "));
        self::assertNull(ReturnRequest::normalizeReason(['not a text value']));
        self::assertNull(ReturnRequest::normalizeReason("invalid\0reason"));
        self::assertNull(ReturnRequest::normalizeReason(str_repeat('a', 2001)));
        self::assertSame('Please replace the file.', ReturnRequest::normalizeReason(" Please replace the file. \n"));
        self::assertSame('0', ReturnRequest::normalizeReason('0'));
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
