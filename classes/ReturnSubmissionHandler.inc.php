<?php

use APP\plugins\generic\returnSubmission\classes\ReturnRequest;

import('classes.handler.Handler');

class ReturnSubmissionHandler extends Handler
{
    public $_isBackendPage = true;

    public function index($args, $request): void
    {
        $id = filter_var($args[0] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $context = $request->getContext();
        $user = $request->getUser();
        $submission = $id && $context && $user ? DAORegistry::getDAO('SubmissionDAO')->getById($id) : null;
        $action = new ReturnSubmission();
        if (!$submission || !$action->canEdit($submission, $context, $user)) {
            $request->getDispatcher()->handle404();
            return;
        }

        $error = null;
        $reason = '';
        if ($request->isPost()) {
            $token = $request->getUserVar('csrfToken');
            if (!is_string($token) || $token === '' || !hash_equals($request->getSession()->getCSRFToken(), $token)) {
                http_response_code(403);
                $error = 'invalidToken';
            } elseif (($reason = ReturnRequest::normalizeReason($request->getUserVar('reason'))) === null) {
                http_response_code(400);
                $error = 'invalidReason';
            } else {
                $revision = $request->getUserVar('revision');
                $result = is_string($revision)
                    ? $action->returnToAuthor($id, $context, $user, $reason, $revision)
                    : 'unavailable';
                if (in_array($result, ['returned', 'mailFailed'], true)) {
                    import('classes.notification.NotificationManager');
                    (new NotificationManager())->createTrivialNotification(
                        $user->getId(),
                        $result === 'returned' ? NOTIFICATION_TYPE_SUCCESS : NOTIFICATION_TYPE_ERROR,
                        ['contents' => __('plugins.generic.returnSubmission.' . $result)]
                    );
                    $request->redirect(null, 'submissions');
                    return;
                }

                http_response_code(409);
                $error = $result;
            }
        } elseif (!$request->isGet()) {
            http_response_code(405);
            header('Allow: GET, POST');
            return;
        }

        $available = $action->canReturn($submission);
        if (!$available && !$error) {
            http_response_code(409);
            $error = 'unavailable';
        }

        $publication = $submission->getCurrentPublication();
        $this->setupTemplate($request);
        $template = TemplateManager::getManager($request);
        $template->assign([
            'pageTitle' => __('plugins.generic.returnSubmission.action'),
            'submissionTitle' => $publication ? $publication->getLocalizedFullTitle() : '',
            'returnUrl' => $request->url(null, 'returnsubmission', 'index', [$id]),
            'cancelUrl' => $available
                ? $request->url(null, 'workflow', 'access', [$id])
                : $request->url(null, 'submissions'),
            'canReturn' => $available && $error !== 'noSubmitter',
            'returnError' => $error ? __('plugins.generic.returnSubmission.' . $error) : null,
            'reason' => $reason,
            'revision' => $available ? $action->revision($submission) : '',
            'maxReasonLength' => ReturnRequest::MAX_REASON_LENGTH,
        ]);
        $plugin = PluginRegistry::getPlugin('generic', 'returnsubmissionplugin');
        $template->display($plugin->getTemplateResource('returnSubmission.tpl'));
    }
}
