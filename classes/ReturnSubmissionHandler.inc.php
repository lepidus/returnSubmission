<?php

use APP\plugins\generic\returnSubmission\classes\ReturnRequest;

import('classes.handler.Handler');

class ReturnSubmissionHandler extends Handler
{
    public $_isBackendPage = true;

    public function index($args, $request): void
    {
        $this->handle($args, $request, false);
    }

    public function dialog($args, $request): ?JSONMessage
    {
        header('Cache-Control: no-store');
        return $this->handle($args, $request, true);
    }

    private function handle($args, $request, bool $dialog): ?JSONMessage
    {
        $id = filter_var($args[0] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $context = $request->getContext();
        $user = $request->getUser();
        $submission = $id && $context && $user ? DAORegistry::getDAO('SubmissionDAO')->getById($id) : null;
        $action = new ReturnSubmission();
        if (!$submission || !$action->canEdit($submission, $context, $user)) {
            $request->getDispatcher()->handle404();
            return null;
        }

        $statusCode = 200;
        $error = null;
        $body = null;
        $skipEmail = $request->getUserVar('skipEmail');
        if ($request->isPost()) {
            $token = $request->getUserVar('csrfToken');
            if (!is_string($token) || $token === '' || !hash_equals($request->getSession()->getCSRFToken(), $token)) {
                $statusCode = 403;
                $error = 'invalidToken';
            } elseif (($body = ReturnRequest::emailBody($skipEmail, $request->getUserVar('personalMessage'))) === null) {
                $statusCode = 400;
                $error = 'invalidReason';
            } else {
                $revision = $request->getUserVar('revision');
                $result = is_string($revision)
                    ? $action->returnToAuthor($id, $context, $user, $body, $revision)
                    : 'unavailable';
                if (in_array($result, ['returned', 'mailFailed'], true)) {
                    import('classes.notification.NotificationManager');
                    (new NotificationManager())->createTrivialNotification(
                        $user->getId(),
                        $result === 'returned' ? NOTIFICATION_TYPE_SUCCESS : NOTIFICATION_TYPE_ERROR,
                        ['contents' => __('plugins.generic.returnSubmission.' . $result)]
                    );
                    $listUrl = $request->url(null, 'submissions');
                    if ($dialog) {
                        return $request->redirectUrlJson($listUrl);
                    }
                    $request->redirectUrl($listUrl);
                    return null;
                }

                $statusCode = 409;
                $error = $result;
            }
        } elseif (!$request->isGet()) {
            http_response_code(405);
            header('Allow: GET, POST');
            return null;
        }

        $available = $action->canReturn($submission);
        if (!$available && !$error) {
            $statusCode = 409;
            $error = 'unavailable';
        }

        $publication = $submission->getCurrentPublication();
        AppLocale::requireComponents(LOCALE_COMPONENT_PKP_EDITOR);
        $this->setupTemplate($request);
        $template = TemplateManager::getManager($request);
        $plugin = PluginRegistry::getPlugin('generic', 'returnsubmissionplugin');
        $formTemplate = $plugin->getTemplateResource('returnSubmissionForm.tpl');
        $canReturn = $available && $error !== 'noSubmitter';
        if ($canReturn && $body === null) {
            $mail = $action->correctionEmail($submission, $context, $user);
            $mail->replaceParams();
            $body = $mail->getBody();
        }
        $template->assign([
            'pageTitle' => __('plugins.generic.returnSubmission.action'),
            'submissionTitle' => $publication ? $publication->getLocalizedFullTitle() : '',
            'returnUrl' => $request->url(null, 'returnsubmission', $dialog ? 'dialog' : 'index', [$id]),
            'cancelUrl' => $available
                ? $request->url(null, 'workflow', 'access', [$id])
                : $request->url(null, 'submissions'),
            'canReturn' => $canReturn,
            'returnError' => $error ? __('plugins.generic.returnSubmission.' . $error) : null,
            'authorName' => $submission->getAuthorString(),
            'personalMessage' => $body,
            'skipEmail' => $skipEmail === '1',
            'allowedVariables' => [
                'submissionUrl' => __('common.url'),
                'contextName' => $context->getLocalizedName(),
                'editorialContactSignature' => strip_tags($user->getContactSignature(), '<br>'),
                'submissionTitle' => strip_tags($submission->getLocalizedTitle()),
                'authorName' => strip_tags($submission->getAuthorString()),
            ],
            'allowedVariablesType' => [
                'contextName' => INSERT_TAG_VARIABLE_TYPE_PLAIN_TEXT,
                'editorialContactSignature' => INSERT_TAG_VARIABLE_TYPE_SAFE_HTML,
                'submissionTitle' => INSERT_TAG_VARIABLE_TYPE_PLAIN_TEXT,
                'authorName' => INSERT_TAG_VARIABLE_TYPE_PLAIN_TEXT,
            ],
            'revision' => $available ? $action->revision($submission) : '',
            'returnFormTemplate' => $formTemplate,
            'returnDialog' => $dialog,
        ]);

        if ($dialog) {
            // AjaxFormHandler replaces the form with the returned HTML, including validation errors.
            return $template->fetchJson($formTemplate);
        }
        http_response_code($statusCode);
        $template->display($plugin->getTemplateResource('returnSubmission.tpl'));
        return null;
    }
}
