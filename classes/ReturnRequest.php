<?php

declare(strict_types=1);

namespace APP\plugins\generic\returnSubmission\classes;

final class ReturnRequest
{
    /** Empty means the editor explicitly skipped delivery. Null means invalid input. */
    public static function emailBody($skipEmail, $message): ?string
    {
        if ($skipEmail === '1') {
            return '';
        }
        if ($skipEmail !== '0' || !is_string($message) || !mb_check_encoding($message, 'UTF-8')) {
            return null;
        }
        $body = \PKPString::stripUnsafeHtml($message);
        return preg_match('/[^\s\p{Z}]/u', html_entity_decode(strip_tags($body))) ? $body : null;
    }

    public static function resolveSubmitterId(array $assignedIds, ?int $loggedId): ?int
    {
        if (in_array($loggedId, $assignedIds, true)) {
            return $loggedId;
        }

        // OJS logs the administrator when using "Log In As".
        $authors = array_unique($assignedIds);
        return count($authors) === 1 ? reset($authors) : null;
    }

    public static function canReopen(
        bool $isSubmitted,
        bool $isQueued,
        bool $isInSubmissionStage,
        bool $hasDecision,
        bool $hasReviewRound
    ): bool {
        return $isSubmitted && $isQueued && $isInSubmissionStage && !$hasDecision && !$hasReviewRound;
    }
}
