{extends file="layouts/backend.tpl"}

{block name="page"}
    <h1 class="app__pageHeading">{$pageTitle|escape}</h1>
    {include file=$returnFormTemplate}
    {if !$canReturn}
        <p><a href="{$cancelUrl|escape}">{translate key="common.back"}</a></p>
    {/if}
{/block}
