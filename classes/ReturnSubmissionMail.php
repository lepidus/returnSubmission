<?php

declare(strict_types=1);

namespace APP\plugins\generic\returnSubmission\classes;

use APP\submission\Submission;
use PKP\context\Context;
use PKP\mail\Mailable;
use PKP\mail\traits\Configurable;
use PKP\mail\traits\Recipient;
use PKP\mail\traits\Sender;
use PKP\security\Role;

class ReturnSubmissionMail extends Mailable
{
    use Configurable;
    use Recipient;
    use Sender;

    protected static ?string $name = 'plugins.generic.returnSubmission.action';
    protected static ?string $description = 'plugins.generic.returnSubmission.confirmation';
    protected static ?string $emailTemplateKey = 'RETURN_SUBMISSION_CORRECTIONS';
    protected static bool $supportsTemplates = true;
    protected static array $groupIds = [self::GROUP_SUBMISSION];
    protected static array $fromRoleIds = [Role::ROLE_ID_SUB_EDITOR];
    protected static array $toRoleIds = [Role::ROLE_ID_AUTHOR];

    public function __construct(Context $context, Submission $submission)
    {
        parent::__construct(func_get_args());
    }
}
