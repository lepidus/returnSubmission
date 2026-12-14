<?php

declare(strict_types=1);

namespace APP\plugins\generic\returnSubmission;

use APP\core\Application;
use APP\facades\Repo;
use APP\plugins\generic\returnSubmission\classes\EditorialDecisionLock;
use APP\plugins\generic\returnSubmission\classes\ReturnedCoverNote;
use APP\plugins\generic\returnSubmission\classes\ReturnNotification;
use APP\plugins\generic\returnSubmission\classes\ReturnSubmissionHandler;
use APP\plugins\generic\returnSubmission\classes\ReturnSubmissionMail;
use APP\template\TemplateManager;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\Event;
use PKP\observers\events\SubmissionSubmitted;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;
use PKP\security\Role;

class ReturnSubmissionPlugin extends GenericPlugin
{
    public function register($category, $path, $mainContextId = null)
    {
        if (!parent::register($category, $path, $mainContextId)) {
            return false;
        }

        if ($this->getEnabled($mainContextId) && !Application::isUnderMaintenance()) {
            Hook::add('Mailer::Mailables', static function ($hook, $args) {
                $key = ReturnSubmissionMail::getEmailTemplateKey();
                if (Repo::emailTemplate()->dao->defaultTemplateIsInstalled($key)) {
                    $args[0]->push(ReturnSubmissionMail::class);
                }
                return false;
            });
            Hook::add('LoadHandler', $this->loadHandler(...));
            Hook::add('TemplateManager::display', $this->loadWorkflowAction(...));
            Event::listen(MessageSent::class, ReturnNotification::confirmSend(...));
            Event::listen(RouteMatched::class, EditorialDecisionLock::protectDecision(...));
            Event::listen(SubmissionSubmitted::class, ReturnedCoverNote::skipUnchangedNote(...));
        }

        return true;
    }

    public function getInstallEmailTemplatesFile()
    {
        return __DIR__ . '/emailTemplates.xml';
    }

    public function getDisplayName(): string
    {
        return __('plugins.generic.returnSubmission.name');
    }

    public function getDescription(): string
    {
        return __('plugins.generic.returnSubmission.description');
    }

    public function loadHandler(string $hookName, array $args): bool
    {
        if ($args[0] !== 'returnsubmission' || $args[1] !== 'index') {
            return false;
        }

        $args[3] = new ReturnSubmissionHandler($this);
        return true;
    }

    public function loadWorkflowAction(string $hookName, array $args): bool
    {
        [$templateManager, $template] = $args;
        if ($template !== 'dashboard/editors.tpl') {
            return false;
        }

        $request = Application::get()->getRequest();
        $context = $request->getContext();
        $user = $request->getUser();
        $editorRoles = [Role::ROLE_ID_MANAGER, Role::ROLE_ID_SUB_EDITOR];
        if (!$context || !$user || !$user->hasRole($editorRoles, $context->getId())) {
            return false;
        }

        $options = [
            'url' => $request->url(null, 'returnsubmission', 'index', ['__submissionId__']),
            'label' => __('plugins.generic.returnSubmission.action'),
            'stageId' => WORKFLOW_STAGE_ID_SUBMISSION,
            'queued' => \PKP\submission\PKPSubmission::STATUS_QUEUED,
            'managerRole' => Role::ROLE_ID_MANAGER,
            'manager' => $user->hasRole([Role::ROLE_ID_MANAGER], $context->getId()),
            'subEditorRole' => Role::ROLE_ID_SUB_EDITOR,
        ];
        $config = json_encode(
            $options,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
        );
        $settings = ['contexts' => ['backend'], 'priority' => TemplateManager::STYLE_SEQUENCE_LAST];
        $templateManager->addJavaScript('ReturnSubmissionConfig', 'window.returnSubmission = ' . $config . ';', [
            'inline' => true,
        ] + $settings);
        $templateManager->addJavaScript(
            'ReturnSubmissionWorkflow',
            $request->getBaseUrl() . '/' . $this->getPluginPath() . '/assets/workflow.js',
            $settings
        );

        return false;
    }
}
