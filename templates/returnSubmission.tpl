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
            <pkp-panel v-for="step in steps" :key="step.id" class="decision__stepPanel">
                <pkp-panel-section class="decision__stepHeader">
                    <h2>{{ step.name }}</h2>
                    <p>{{ step.description }}</p>
                </pkp-panel-section>
                <pkp-panel-section v-if="skippedSteps.includes(step.id)">
                    <pkp-notification type="warning">
                        {translate|escape key="editor.decision.emailSkipped"}
                        <button type="button" class="-linkButton" @click="toggleSkippedStep(step.id)">
                            {translate|escape key="editor.decision.dontSkipEmail"}
                        </button>
                    </pkp-notification>
                </pkp-panel-section>
                <pkp-panel-section v-show="!skippedSteps.includes(step.id)">
                    {capture assign="attachedFilesLabel"}{translate key="common.attachedFiles"}{/capture}
                    {capture assign="bccLabel"}{translate key="email.bcc"}{/capture}
                    {capture assign="ccLabel"}{translate key="email.cc"}{/capture}
                    {capture assign="subjectLabel"}{translate key="email.subject"}{/capture}
                    {capture assign="switchTolabel"}{translate key="common.switchTo"}{/capture}
                    {capture assign="recipientsLabel"}{translate key="email.to"}{/capture}
                    <composer
                        @vue:mounted="step.draft && Object.assign(step, step.draft)"
                        add-c-c-label="{translate|escape key="common.addCCBCC"}"
                        attach-files-label="{translate|escape key="common.attachFiles"}"
                        attached-files-label="{translate|escape key="semicolon" label=$attachedFilesLabel}"
                        :attachers="step.attachers"
                        :attachments="step.attachments"
                        :bcc="step.bcc"
                        bcc-label="{translate|escape key="semicolon" label=$bccLabel}"
                        :body="step.body"
                        body-label="{translate|escape key="stageParticipants.notify.message"}"
                        :can-change-recipients="step.canChangeRecipients"
                        :cc="step.cc"
                        cc-label="{translate|escape key="semicolon" label=$ccLabel}"
                        confirm-switch-locale-label="{translate|escape key="email.confirmSwitchLocale"}"
                        deselect-label="{translate|escape key="common.deselect"}"
                        :email-templates="step.emailTemplates"
                        :email-templates-api-url="emailTemplatesApiUrl"
                        :errors="step.errors"
                        find-template-label="{translate|escape key="common.findTemplate"}"
                        :id="step.id"
                        :initial-template-key="step.initialTemplateKey"
                        insert-label="{translate|escape key="common.insert"}"
                        insert-modal-label="{translate|escape key="common.insertContent"}"
                        insert-content-label="{translate|escape key="common.content"}"
                        insert-search-label="{translate|escape key="common.insertContentSearch"}"
                        load-template-label="{translate|escape key="common.emailTemplates"}"
                        :locale="step.locale"
                        :locales="step.locales"
                        more-search-results-label="{translate|escape key="common.numberedMore"}"
                        :recipient-options="step.recipientOptions"
                        :recipients="step.recipients"
                        recipients-label="{translate|escape key="semicolon" label=$recipientsLabel}"
                        remove-item-label="{translate|escape key="common.removeItem"}"
                        searching-label="{translate|escape key="common.searching"}"
                        search-results-label="{translate|escape key="search.searchResults"}"
                        :subject="step.subject"
                        subject-label="{translate|escape key="semicolon" label=$subjectLabel}"
                        switch-to-label="{translate|escape key="semicolon" label=$switchTolabel}"
                        switch-to-named-language-label="{translate|escape key="common.switchToNamedItem"}"
                        :variables="step.variables"
                        @set="updateStep"
                    ></composer>
                </pkp-panel-section>
                <pkp-panel-section>
                    <form id="return-submission" action="{$returnUrl|escape}" method="post">
                        {csrf}
                        <input type="hidden" name="revision" value="{$revision|escape}">
                        <input v-if="skippedSteps.includes(step.id)" type="hidden" name="email" value="skip">
                        <input v-else type="hidden" name="email" :value="JSON.stringify({
                            subject: step.subject, body: step.body, locale: step.locale,
                            cc: step.cc, bcc: step.bcc, attachments: step.attachments
                        })">
                        <pkp-button-row>
                            <button
                                v-if="step.canSkip && !skippedSteps.includes(step.id)"
                                type="button"
                                class="decision__skipStep -linkButton"
                                @click="toggleSkippedStep(step.id)"
                            >
                                {translate|escape key="editor.decision.skipEmail"}
                            </button>
                            <pkp-button element="a" href="{$cancelUrl|escape}" :is-warnable="true">
                                {translate key="common.cancel"}
                            </pkp-button>
                            <pkp-button
                                type="submit"
                                :disabled="!skippedSteps.includes(step.id) && (!step.subject || !step.body)"
                                :is-primary="true"
                            >
                                {translate key="plugins.generic.returnSubmission.action"}
                            </pkp-button>
                        </pkp-button-row>
                    </form>
                </pkp-panel-section>
            </pkp-panel>
        {else}
            <pkp-button element="a" href="{$cancelUrl|escape}">{translate key="common.back"}</pkp-button>
        {/if}
    </div>
{/block}
