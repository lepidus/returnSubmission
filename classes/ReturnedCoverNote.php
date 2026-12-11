<?php

declare(strict_types=1);

namespace APP\plugins\generic\returnSubmission\classes;

use APP\core\Application;
use PKP\facades\Locale;
use PKP\note\Note;
use PKP\observers\events\SubmissionSubmitted;
use PKP\query\Query;
use PKP\query\QueryParticipant;
use PKP\security\Role;
use PKP\stageAssignment\StageAssignment;

final class ReturnedCoverNote
{
    public static function skipUnchangedNote(SubmissionSubmitted $event): void
    {
        $submission = $event->submission;
        $submissionId = $submission->getId();
        $comments = $submission->getData('commentsForTheEditors');
        if (!$comments || ReturnSubmission::lastReturnId($submissionId) === null) {
            return;
        }

        $assignments = StageAssignment::withSubmissionIds([$submissionId])
            ->withStageIds([WORKFLOW_STAGE_ID_SUBMISSION]);
        $authorId = (clone $assignments)->withRoleIds([Role::ROLE_ID_AUTHOR])->value('user_id');
        if (!$authorId) {
            return;
        }

        $locales = array_unique([
            Locale::getLocale(),
            $event->context->getPrimaryLocale(),
            ...($event->context->getSupportedLocales() ?? []),
            ...(Application::get()->getRequest()->getSite()?->getInstalledLocales() ?? []),
        ]);
        $titles = array_map(fn (string $locale) => __('submission.submit.coverNote', [], $locale), $locales);
        $discussionIds = Query::withAssoc(Application::ASSOC_TYPE_SUBMISSION, $submissionId)
            ->withStageId(WORKFLOW_STAGE_ID_SUBMISSION)
            ->select('query_id');
        $openingNoteIds = Note::where('assoc_type', Application::ASSOC_TYPE_QUERY)
            ->whereIn('assoc_id', $discussionIds)
            ->selectRaw('MIN(note_id)')
            ->groupBy('assoc_id');
        $previousNote = Note::whereIn('note_id', $openingNoteIds)
            ->withUserId((int) $authorId)
            ->whereIn('title', $titles)
            ->orderByDesc('assoc_id')
            ->first(['assoc_id', 'contents']);
        if ($comments !== $previousNote?->contents) {
            return;
        }

        $currentParticipants = $assignments
            ->withRoleIds([Role::ROLE_ID_MANAGER, Role::ROLE_ID_SUB_EDITOR, Role::ROLE_ID_ASSISTANT, Role::ROLE_ID_AUTHOR])
            ->pluck('user_id');
        $previousParticipants = QueryParticipant::where('query_id', $previousNote->assocId)->pluck('user_id');
        if ($currentParticipants->diff($previousParticipants)->isEmpty()) {
            // OJS checks the event's submission after dispatch to decide whether to open a discussion.
            $submission->setData('commentsForTheEditors', null);
        }
    }
}
