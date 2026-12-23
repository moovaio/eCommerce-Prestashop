{**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}
<div class="moova-box__head">{include file="`$smarty.const._PS_MODULE_DIR_`moova/views/templates/admin/logo.tpl" size='small'}<span class="moova-pill moova-pill--{$moova.pill[0]|escape:'html':'UTF-8'}">{$moova.pill[1]|escape:'html':'UTF-8'}</span></div>
<div class="moova-box__body">
  <div class="moova-notice moova-notice--error" role="alert" data-box-error hidden><div><span></span></div></div>
  {if $moova.view == 'error'}
    <div class="moova-notice moova-notice--error" role="alert" data-create-error><div><strong>{l s='No pudimos crear el envío' mod='moova'}</strong><span>{$moova.error|escape:'html':'UTF-8'}</span></div></div>
    <div class="moova-field"><label for="moova-service">{l s='Servicio' mod='moova'}</label>
      <select id="moova-service" data-service>{foreach $moova.types as $type => $label}<option value="{$type|escape:'html':'UTF-8'}"{if $type == $moova.type} selected{/if}>{$label|escape:'html':'UTF-8'}</option>{/foreach}</select></div>
    <button type="button" class="moova-btn moova-btn--main" data-moova-action="create">{l s='Reintentar' mod='moova'}</button>
    <a href="{$moova.logs_url|escape:'html':'UTF-8'}">{l s='Ver el detalle en Registros' mod='moova'}</a>
  {/if}
  {if $moova.view == 'none'}
    <p>{if $moova.carrier_name}{l s='El comprador eligió [1]%s[/1], por eso este pedido no tiene envío.' sprintf=[$moova.carrier_name] tags=['<strong>'] mod='moova'}{else}{l s='Este pedido todavía no tiene su envío en Moova.' mod='moova'}{/if}</p>
  {/if}
  {if $moova.view == 'shipment'}
    <dl><dt>{l s='Envío' mod='moova'}</dt><dd title="{$moova.shipment_id|escape:'html':'UTF-8'}"><b>{$moova.shipment_id|truncate:8:''|escape:'html':'UTF-8'}</b></dd>{if $moova.type_label}<dt>{l s='Servicio' mod='moova'}</dt><dd>{$moova.type_label|escape:'html':'UTF-8'}</dd>{/if}</dl>
    {if $moova.show_progress}
      <ol aria-label="{l s='Avance del envío' mod='moova'}">{foreach $moova.progress as $item}<li{if $item.done} class="is-done"{/if}>{$item.label|escape:'html':'UTF-8'}</li>{/foreach}</ol>
    {else}
      <div class="moova-state moova-state--{$moova.pill[0]|escape:'html':'UTF-8'}"><strong>{$moova.pill[1]|escape:'html':'UTF-8'}</strong><span>{$moova.explanation|escape:'html':'UTF-8'}</span></div>
    {/if}
    {if $moova.can_ready}
      <button type="button" class="moova-btn moova-btn--main" data-moova-action="ready">{l s='Avisar que está listo para retirar' mod='moova'}</button>
      <span class="moova-hint">{l s='Moova manda a retirarlo recién cuando avisás.' mod='moova'}</span>
    {/if}
  {/if}
  {if $moova.can_create}
    <div class="moova-field"><label for="moova-service">{if $moova.carrier_name}{l s='Si querés mandarlo con Moova, elegí el servicio' mod='moova'}{else}{l s='Servicio' mod='moova'}{/if}</label>
      <select id="moova-service" data-service>{foreach $moova.types as $type => $label}<option value="{$type|escape:'html':'UTF-8'}"{if $type == $moova.type} selected{/if}>{$label|escape:'html':'UTF-8'}</option>{/foreach}</select></div>
    <button type="button" class="moova-btn moova-btn--main" data-moova-action="create">{l s='Crear envío en Moova' mod='moova'}</button>
    <span class="moova-hint">{l s='Usamos la dirección de envío del pedido. No cambia lo que pagó el comprador.' mod='moova'}</span>
  {/if}
  {if $moova.view == 'shipment'}
    <div class="moova-box__links"><a class="moova-btn moova-btn--line" href="{$moova.label_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Ver etiqueta' mod='moova'}</a><a class="moova-btn moova-btn--line" href="{$moova.tracking_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Seguimiento' mod='moova'}</a></div>
    <div class="moova-box__foot"><span>{$moova.updated|escape:'html':'UTF-8'}</span><button type="button" class="moova-link" data-moova-action="refresh">{l s='Actualizar estado' mod='moova'}</button></div>
  {/if}
</div>
