<?php

use Illuminate\Database\Capsule\Manager as Capsule;

import('controllers.modals.editorDecision.EditorDecisionHandler');

class ReturnSubmissionDecisionHandler extends EditorDecisionHandler
{
    protected function _saveEditorDecision($args, $request, $formName, $redirectOp = null, $decision = null)
    {
        $submission = $this->getAuthorizedContextObject(ASSOC_TYPE_SUBMISSION);
        if ((int) $submission->getStageId() !== WORKFLOW_STAGE_ID_SUBMISSION) {
            return parent::_saveEditorDecision($args, $request, $formName, $redirectOp, $decision);
        }

        return Capsule::connection()->transaction(
            function () use ($submission, $args, $request, $formName, $redirectOp, $decision) {
                $locked = ReturnSubmission::lockSubmission((int) $submission->getId(), (int) $submission->getContextId());
                // Native authorization ran before acquiring the lock. Reject a decision based on stale state.
                if (
                    !$locked || (int) $locked->submission_progress > 0
                    || (int) $locked->stage_id !== (int) $submission->getStageId()
                    || (int) $locked->status !== (int) $submission->getStatus()
                    || $locked->date_submitted !== $submission->getDateSubmitted()
                ) {
                    return new JSONMessage(false, __('plugins.generic.returnSubmission.decisionUnavailable'));
                }

                return parent::_saveEditorDecision($args, $request, $formName, $redirectOp, $decision);
            }
        );
    }
}
