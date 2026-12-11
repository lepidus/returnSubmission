<?php

declare(strict_types=1);

namespace APP\plugins\generic\returnSubmission\classes;

use APP\core\Application;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\DB;
use PKP\core\PKPBaseController;
use Symfony\Component\HttpFoundation\Response;

final class EditorialDecisionLock
{
    public static function protectDecision(RouteMatched $event): void
    {
        if ($event->route->named('submission.decision.add')) {
            $event->route->middleware(self::class);
        }
    }

    public function handle(Request $request, Closure $next): Response
    {
        $controller = PKPBaseController::getRouteController($request);
        $submission = $controller?->getAuthorizedContextObject(Application::ASSOC_TYPE_SUBMISSION);
        if (!$submission || (int) $submission->getData('stageId') !== WORKFLOW_STAGE_ID_SUBMISSION) {
            return $next($request);
        }

        return DB::transaction(function () use ($submission, $request, $next) {
            $locked = ReturnSubmission::lockSubmission($submission->getId(), (int) $submission->getData('contextId'));
            // Native authorization ran before acquiring the lock. Reject a decision based on stale state.
            if (
                !$locked || $locked->submission_progress
                || (int) $locked->stage_id !== (int) $submission->getData('stageId')
                || (int) $locked->status !== (int) $submission->getData('status')
                || $locked->date_submitted !== $submission->getData('dateSubmitted')
            ) {
                $message = __('plugins.generic.returnSubmission.decisionUnavailable');
                return response()->json(['error' => $message], Response::HTTP_CONFLICT);
            }

            return $next($request);
        });
    }
}
