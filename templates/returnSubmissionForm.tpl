{if $canReturn}
    <script>
        $(function() {ldelim}
            var $form = $('#returnSubmissionForm');
            {if $returnDialog}
                $form.pkpHandler('$.pkp.controllers.modals.editorDecision.form.EditorDecisionFormHandler', {
                    peerReviewUrl: null
                });
            {else}
                $form.find('[name=skipEmail]').on('change', function() {ldelim}
                    $form.find('#sendReviews-emailContent').toggle($('#skipEmail-send').is(':checked'));
                {rdelim});
            {/if}
        {rdelim});
    </script>
    <form class="pkp_form" id="returnSubmissionForm" action="{$returnUrl|escape}" method="post">
        {csrf}
        <input type="hidden" name="revision" value="{$revision|escape}">

        <p v-pre>{$submissionTitle|escape:'htmlall':'UTF-8'}</p>
        <p>{translate key="plugins.generic.returnSubmission.confirmation"}</p>
        {if $returnError}
            <p class="pkp_form_error" role="alert">{$returnError|escape}</p>
        {/if}

        <div v-pre>
            {capture assign="sendEmailLabel"}{translate key="editor.submissionReview.sendEmail" authorName=$authorName|escape}{/capture}
            {fbvFormSection title="common.sendEmail"}
                <ul class="checkbox_and_radiobutton">
                    {fbvElement type="radio" id="skipEmail-send" name="skipEmail" value="0"
                        checked=!$skipEmail label=$sendEmailLabel translate=false}
                    {fbvElement type="radio" id="skipEmail-skip" name="skipEmail" value="1"
                        checked=$skipEmail label="editor.submissionReview.skipEmail"}
                </ul>
            {/fbvFormSection}
            <div id="sendReviews-emailContent"{if $skipEmail} style="display:none"{/if}>
                {fbvFormSection for="personalMessage"}
                    {fbvElement type="textarea" name="personalMessage" id="personalMessage" value=$personalMessage
                        rich=true variables=$allowedVariables variablesType=$allowedVariablesType}
                {/fbvFormSection}
            </div>
        </div>

        {if $returnDialog}
            {fbvFormButtons submitText="plugins.generic.returnSubmission.action"}
        {else}
            {fbvFormButtons submitText="plugins.generic.returnSubmission.action" cancelUrl=$cancelUrl}
        {/if}
    </form>
{elseif $returnError}
    <p class="pkp_form_error" role="alert">{$returnError|escape}</p>
{/if}
