{extends file="layouts/backend.tpl"}

{block name="page"}
    <h1>{$pageTitle|escape}</h1>
    <p v-pre>{$submissionTitle|escape:'htmlall':'UTF-8'}</p>

    {if $returnError}
        <p role="alert">{$returnError|escape}</p>
    {/if}

    {if $canReturn}
        <p>{translate key="plugins.generic.returnSubmission.confirmation"}</p>
        <form action="{$returnUrl|escape}" method="post">
            {csrf}
            <input type="hidden" name="revision" value="{$revision|escape}">
            <p>
                <label for="return-submission-reason">{translate key="plugins.generic.returnSubmission.reason"}</label>
            </p>
            <p>
                <textarea v-pre id="return-submission-reason" name="reason" rows="6" cols="60"
                    maxlength="{$maxReasonLength|escape}" required>{$reason|escape:'htmlall':'UTF-8'}</textarea>
            </p>
            <pkp-button type="submit" :is-primary="true">{translate key="plugins.generic.returnSubmission.action"}</pkp-button>
        </form>
    {/if}
    <p><a href="{$cancelUrl|escape}">{translate key="common.back"}</a></p>
{/block}
