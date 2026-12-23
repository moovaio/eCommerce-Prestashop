{**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}
<div class="moova" data-moova-setup data-ajax="{$ajax_url|escape:'html':'UTF-8'}" data-dirty="{if $dirty}1{/if}" data-next-reached="{if $next_reached}1{/if}">
  <header class="moova-head">
    {include file="`$moova_tpl`logo.tpl"}
    <div class="moova-head__text">
      <h1>{l s='Configurá Moova en tu tienda' mod='moova'}</h1>
      <span>{l s='Son 5 pasos. Guardá cada uno y avanzá o volvé cuando quieras.' mod='moova'}</span>
    </div>
    <a href="{$home_url|escape:'html':'UTF-8'}" data-goto="home">{l s='Ver todos los pasos' mod='moova'}</a>
    <a href="{$docs_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Guía con capturas' mod='moova'}</a>
  </header>

  <ol class="moova-bar">
    {foreach $steps as $number => $item}
      <li class="moova-bar__step is-{$item.state|escape:'html':'UTF-8'}"{if $item.state == 'current'} aria-current="step"{/if}>
        <span class="moova-dot is-{$item.state|escape:'html':'UTF-8'}" aria-hidden="true">{if $item.state == 'done'}{include file="`$moova_tpl`tick.tpl"}{else}{$number|intval}{/if}</span>
        <span class="moova-bar__text">
          {if $item.url}<a href="{$item.url|escape:'html':'UTF-8'}" data-goto="{$number|intval}">{$item.title|escape:'html':'UTF-8'}</a>{else}<span class="moova-bar__title">{$item.title|escape:'html':'UTF-8'}</span>{/if}
          <span>{$item.text|escape:'html':'UTF-8'}</span>
        </span>
      </li>
    {/foreach}
  </ol>

  <form method="post" action="{$form_url|escape:'html':'UTF-8'}" data-moova-form novalidate autocomplete="off">
    <input type="hidden" name="step" value="{$step|intval}">
    <input type="hidden" name="moova_goto" value="" data-goto-field>
    {include file="`$moova_tpl``$template`"}

    <div class="moova-foot">
      <a class="moova-btn moova-btn--plain" href="{$back_url|escape:'html':'UTF-8'}" data-goto="{$back_target|escape:'html':'UTF-8'}">{if $step == 1}{l s='← Volver al inicio' mod='moova'}{else}{l s='← Volver' mod='moova'}{/if}</a>
      {if $step == 5}
        <a class="moova-btn moova-btn--main" href="{$home_url|escape:'html':'UTF-8'}">{l s='Terminar' mod='moova'}</a>
      {else}
        <div class="moova-foot__side">
          {if $step == 1}<span class="moova-hint" data-needs-test hidden>{l s='Probá la conexión para guardar o continuar.' mod='moova'}</span>{/if}
          <span class="moova-saved" role="status" data-saved{if !$saved} hidden{/if}>{include file="`$moova_tpl`tick.tpl"}{l s='Cambios guardados' mod='moova'}</span>
          <span class="moova-unsaved" role="status" data-unsaved{if !$dirty} hidden{/if}>{l s='Tenés cambios sin guardar' mod='moova'}</span>
          <button type="submit" name="submitMoovaSave" value="1" class="moova-btn moova-btn--line" data-save>{l s='Guardar' mod='moova'}</button>
          <button type="submit" name="submitMoovaContinue" value="1" class="moova-btn moova-btn--main" data-continue data-next-url="{$next_url|escape:'html':'UTF-8'}" data-next="{math equation='s+1' s=$step}">{l s='Continuar →' mod='moova'}</button>
        </div>
      {/if}
    </div>
  </form>

  {if $step != 5}
    <dialog class="moova-dialog" aria-labelledby="moova-dialog-title" data-dialog>
      <h2 id="moova-dialog-title">{l s='¿Guardás los cambios antes de continuar?' mod='moova'}</h2>
      <p>{$unsaved_text|escape:'html':'UTF-8'}</p>
      <div class="moova-dialog__actions">
        <button type="button" class="moova-link" data-dialog-stay>{l s='Seguir editando' mod='moova'}</button>
        <button type="button" class="moova-btn moova-btn--plain" data-dialog-leave>{l s='Continuar sin guardar' mod='moova'}</button>
        <button type="button" class="moova-btn moova-btn--main" data-dialog-save>{l s='Guardar y continuar' mod='moova'}</button>
      </div>
    </dialog>
  {/if}
</div>
