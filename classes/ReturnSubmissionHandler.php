<?php

declare(strict_types=1);

namespace APP\plugins\generic\returnSubmission\classes;

use APP\core\Application;
use APP\facades\Repo;
use APP\handler\Handler;
use APP\notification\NotificationManager;
use APP\plugins\generic\returnSubmission\ReturnSubmissionPlugin;
use APP\template\TemplateManager;
use Illuminate\Http\Response;
use PKP\notification\Notification;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ReturnSubmissionHandler extends Handler
{
    public $_isBackendPage = true;

    public function __construct(private ReturnSubmissionPlugin $plugin)
    {
        parent::__construct();
    }

    public function index($args, $request): void
    {
        $id = filter_var($args[0] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $context = $request->getContext();
        $user = $request->getUser();
        $submission = $id && $context && $user ? Repo::submission()->get($id) : null;
        $action = new ReturnSubmission();
        if (!$submission || !$action->canEdit($submission, $context, $user)) {
            throw new NotFoundHttpException();
        }

        $statusCode = 200;
        $error = null;
        $notification = new ReturnNotification();
        $email = null;
        $errors = [];
        if ($request->isPost()) {
            $token = $request->getUserVar('csrfToken');
            if (!is_string($token) || $token === '' || !$request->checkCSRF()) {
                $statusCode = 403;
                $error = 'invalidToken';
            } elseif (
                ($email = ReturnRequest::emailAction(
                    $request->getUserVar('email'),
                    $context->getSupportedFormLocales()
                )) === null
                || ($email !== [] && ($errors = $notification->errors($email, $submission)))
            ) {
                $statusCode = 400;
                $error = 'invalidReason';
            } else {
                $revision = $request->getUserVar('revision');
                $result = is_string($revision)
                    ? $action->returnToAuthor($id, $context, $user, $email, $revision)
                    : 'unavailable';
                if (in_array($result, ['returned', 'mailFailed'], true)) {
                    $type = $result === 'returned'
                        ? Notification::NOTIFICATION_TYPE_SUCCESS
                        : Notification::NOTIFICATION_TYPE_ERROR;
                    (new NotificationManager())->createTrivialNotification(
                        $user->getId(),
                        $type,
                        ['contents' => __('plugins.generic.returnSubmission.' . $result)]
                    );
                    $request->redirect(null, 'dashboard', 'editorial');
                    return;
                }

                $statusCode = 409;
                $error = $result;
            }
        } elseif (!$request->isGet()) {
            response('', 405, ['Allow' => 'GET, POST'])->send();
            return;
        }

        $available = $action->canReturn($submission);
        if (!$available && !$error) {
            $statusCode = 409;
            $error = 'unavailable';
        }

        $publication = $submission->getCurrentPublication();
        $pageTitle = __('plugins.generic.returnSubmission.action');
        $submissionTitle = $publication ? $publication->getLocalizedFullTitle() : '';
        $submissionUrl = Repo::submission()->getUrlEditorialWorkflow($context, $id);
        $listUrl = $request->url(null, 'dashboard', 'editorial');
        $breadcrumbs = [['name' => __('navigation.dashboard'), 'url' => $listUrl]];
        if ($available) {
            $breadcrumbs[] = ['name' => $submissionTitle ?: __('submission.submission'), 'url' => $submissionUrl];
        }
        $breadcrumbs[] = ['name' => $pageTitle];
        $this->setupTemplate($request);
        $template = TemplateManager::getManager($request);
        if ($available && $error !== 'noSubmitter') {
            $step = $notification->composer($context, $submission, $user);
            if ($email && $errors) {
                $step->initialTemplateKey = '';
                $step->locale = $email['locale'];
                $step->errors = $errors;
                $step->draft = [
                    'subject' => $email['subject'],
                    'body' => $email['body'],
                    'cc' => implode(', ', $email['cc']),
                    'bcc' => implode(', ', $email['bcc']),
                    'attachments' => $email['attachments'],
                ];
            }
            $template->setState([
                'steps' => [$step],
                'emailTemplatesApiUrl' => $request->getDispatcher()->url(
                    $request,
                    Application::ROUTE_API,
                    $context->getPath(),
                    'emailTemplates'
                ),
            ]);
            $template->assign('pageComponent', 'DecisionPage');
        }
        $template->assign([
            'pageTitle' => $pageTitle,
            'pageWidth' => TemplateManager::PAGE_WIDTH_WIDE,
            'breadcrumbs' => $breadcrumbs,
            'returnUrl' => $request->url(null, 'returnsubmission', 'index', [$id]),
            'cancelUrl' => $available ? $submissionUrl : $listUrl,
            'canReturn' => $available && $error !== 'noSubmitter',
            'returnError' => $error ? __('plugins.generic.returnSubmission.' . $error) : null,
            'revision' => $available ? $action->revision($submission) : '',
        ]);
        http_response_code($statusCode);
        app(Response::class)->setStatusCode($statusCode);
        $template->display($this->plugin->getTemplateResource('returnSubmission.tpl'));
    }
}
