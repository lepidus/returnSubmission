<?php

import('lib.pkp.classes.plugins.GenericPlugin');
require_once __DIR__ . '/classes/ReturnSubmission.inc.php';

class ReturnSubmissionPlugin extends GenericPlugin
{
    public function register($category, $path, $mainContextId = null)
    {
        if (!parent::register($category, $path, $mainContextId)) {
            return false;
        }

        if ($this->getEnabled($mainContextId)) {
            HookRegistry::register('LoadHandler', [$this, 'loadHandler']);
            HookRegistry::register('LoadComponentHandler', [$this, 'loadDecisionHandler']);
            HookRegistry::register('TemplateManager::fetch', [$this, 'addWorkflowAction']);
        }
        return true;
    }

    public function getDisplayName(): string
    {
        return __('plugins.generic.returnSubmission.name');
    }

    public function loadDecisionHandler(string $hookName, array $args): bool
    {
        [$component, $operation] = $args;
        if (
            $component !== 'modals.editorDecision.EditorDecisionHandler'
            || !in_array($operation, ['saveExternalReview', 'savePromote', 'saveSendReviews'], true)
        ) {
            return false;
        }

        $args[0] = 'plugins.generic.returnSubmission.classes.ReturnSubmissionDecisionHandler';
        return true;
    }

    public function getDescription(): string
    {
        return __('plugins.generic.returnSubmission.description');
    }

    public function loadHandler(string $hookName, array $args): bool
    {
        if ($args[0] !== 'returnsubmission' || !in_array($args[1], ['', 'index'], true)) {
            return false;
        }

        require_once __DIR__ . '/classes/ReturnSubmissionHandler.inc.php';
        define('HANDLER_CLASS', 'ReturnSubmissionHandler');
        return true;
    }

    public function addWorkflowAction(string $hookName, array $args): bool
    {
        [$templateManager, $template] = $args;
        if (
            $template !== 'workflow/editorialLinkActions.tpl'
            || (int) $templateManager->getTemplateVars('stageId') !== WORKFLOW_STAGE_ID_SUBMISSION
        ) {
            return false;
        }

        $request = Application::get()->getRequest();
        if ($request->getRequestedPage() !== 'workflow' || $request->getRequestedOp() !== 'editorDecisionActions') {
            return false;
        }

        $handler = $request->getRouter()->getHandler();
        $submission = $handler->getAuthorizedContextObject(ASSOC_TYPE_SUBMISSION);
        $context = $request->getContext();
        $user = $request->getUser();
        $action = new ReturnSubmission();
        if (
            !$submission || !$context || !$user
            || !$action->canEdit($submission, $context, $user)
            || !$action->canReturn($submission)
        ) {
            return false;
        }

        import('lib.pkp.classes.linkAction.LinkAction');
        import('lib.pkp.classes.linkAction.request.RedirectAction');
        $editorActions = $templateManager->getTemplateVars('editorActions') ?? [];
        $editorActions[] = new LinkAction(
            'returnSubmission',
            new RedirectAction($request->url(null, 'returnsubmission', 'index', [$submission->getId()])),
            __('plugins.generic.returnSubmission.action')
        );
        $templateManager->assign('editorActions', $editorActions);

        return false;
    }
}
