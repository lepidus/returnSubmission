<?php

declare(strict_types=1);

namespace APP\plugins\generic\returnSubmission\classes;

final class ReturnRequest
{
    /** An empty action explicitly skips delivery. Invalid input returns null. */
    public static function emailAction(mixed $json, array $locales): ?array
    {
        if ($json === 'skip') {
            return [];
        }

        $data = is_string($json) ? json_decode($json, true) : null;
        if (!is_array($data) || !in_array($data['locale'] ?? null, $locales, true)) {
            return null;
        }
        foreach (['subject', 'body', 'cc', 'bcc'] as $field) {
            if (!is_string($data[$field] ?? null) || str_contains($data[$field], "\0")) {
                return null;
            }
        }
        if (preg_match('/[\r\n]/', $data['subject']) || !is_array($data['attachments'] ?? null)) {
            return null;
        }
        foreach ($data['attachments'] as $file) {
            if (!is_array($file) || !is_string($file['name'] ?? null)) {
                return null;
            }
            $ids = array_intersect_key($file, array_flip(['temporaryFileId', 'submissionFileId', 'libraryFileId']));
            if (count($ids) !== 1 || !filter_var(reset($ids), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
                return null;
            }
        }
        $body = \PKP\core\PKPString::stripUnsafeHtml($data['body']);
        // HTML filtering encodes braces in URLs. Restore the mail variable before OJS renders it.
        $body = str_replace(
            ['href="%7B$submissionWizardUrl%7D"', 'href="%7B%24submissionWizardUrl%7D"'],
            'href="{$submissionWizardUrl}"',
            $body
        );
        // Older installations store the URL in a standalone paragraph.
        $body = str_replace(
            '<p>{$submissionWizardUrl}</p>',
            '<p><a href="{$submissionWizardUrl}">{$submissionWizardUrl}</a></p>',
            $body
        );
        if (!preg_match('/[^\s\p{Z}]/u', html_entity_decode(strip_tags($body)))) {
            return null;
        }
        return [
            'id' => 'notifyAuthors',
            'subject' => trim($data['subject']),
            'body' => $body,
            'locale' => $data['locale'],
            'cc' => trim($data['cc']) === '' ? [] : array_map('trim', explode(',', $data['cc'])),
            'bcc' => trim($data['bcc']) === '' ? [] : array_map('trim', explode(',', $data['bcc'])),
            'attachments' => $data['attachments'],
        ];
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
