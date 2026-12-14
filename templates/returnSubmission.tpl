{extends file="layouts/backend.tpl"}

{block name="breadcrumbs"}
    <div v-pre>{$smarty.block.parent}</div>
{/block}

{block name="page"}
    <div class="app__page--decision">
        <h1 class="app__pageHeading">{$pageTitle|escape}</h1>
        {if $canReturn}
            <p class="app__pageDescription">{translate key="plugins.generic.returnSubmission.confirmation"}</p>
        {/if}

        {if $returnError}
            <pkp-notification type="warning" class="decision__error" role="alert">
                <span v-pre>{$returnError|escape}</span>
            </pkp-notification>
        {/if}

        {if $canReturn}
            <form action="{$returnUrl|escape}" method="post">
                {csrf}
                <input type="hidden" name="revision" value="{$revision|escape}">
                <pkp-panel>
                    <pkp-panel-section class="decision__stepHeader">
                        <h2>{translate key="common.sendEmail"}</h2>
                    </pkp-panel-section>
                    <pkp-panel-section>
                        <div class="pkpFormField pkpFormField--textarea">
                            <div class="pkpFormField__heading">
                                <label class="pkpFormFieldLabel" for="return-submission-reason">
                                    {translate key="plugins.generic.returnSubmission.reason"}
                                    <span class="pkpFormFieldLabel__required" aria-hidden="true">*</span>
                                </label>
                            </div>
                            <div class="pkpFormField__control">
                                <textarea v-pre class="pkpFormField__input pkpFormField--textarea__input"
                                    id="return-submission-reason" name="reason"
                                    maxlength="{$maxReasonLength|escape}" required>{$reason|escape:'htmlall':'UTF-8'}</textarea>
                            </div>
                        </div>
                    </pkp-panel-section>
                    <pkp-panel-section>
                        <pkp-button-row>
                            <pkp-button element="a" href="{$cancelUrl|escape}" :is-warnable="true">
                                {translate key="common.cancel"}
                            </pkp-button>
                            <pkp-button type="submit" :is-primary="true">
                                {translate key="plugins.generic.returnSubmission.action"}
                            </pkp-button>
                        </pkp-button-row>
                    </pkp-panel-section>
                </pkp-panel>
            </form>
        {else}
            <pkp-button element="a" href="{$cancelUrl|escape}">{translate key="common.back"}</pkp-button>
        {/if}
    </div>
{/block}
