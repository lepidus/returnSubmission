<?php

declare(strict_types=1);

namespace APP\plugins\generic\returnSubmission\classes;

final class ReturnRequest
{
    public const MAX_REASON_LENGTH = 2000;

    public static function normalizeReason($value): ?string
    {
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || strpos($value, "\0") !== false) {
            return null;
        }

        $value = preg_replace('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '', $value);
        if ($value === '' || mb_strlen($value, 'UTF-8') > self::MAX_REASON_LENGTH) {
            return null;
        }

        return $value;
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
