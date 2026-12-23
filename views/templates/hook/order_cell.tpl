{**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}
<div class="moova moova-cell" data-moova-cell="{$cell.id_order|intval}">
  {if !$cell.uses_moova}
    <span class="moova-note">{l s='No usa Moova' mod='moova'}</span>
  {else}
    <span class="moova-pill moova-pill--{$cell.pill[0]|escape:'html':'UTF-8'}">{$cell.pill[1]|escape:'html':'UTF-8'}</span>
    {if $cell.service}<span class="moova-note">{$cell.service|escape:'html':'UTF-8'}</span>{/if}
    <span class="moova-cell__links">
      {if $cell.created}
        {if $cell.has_label}<a href="{$cell.label_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Etiqueta' mod='moova'}</a> · {/if}<a href="{$cell.tracking_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Seguimiento' mod='moova'}</a>
      {elseif $cell.error}
        <button type="button" class="moova-link" data-moova-row="create" data-type="{$cell.type|escape:'html':'UTF-8'}">{l s='Reintentar' mod='moova'}</button> · <a href="{$cell.order_url|escape:'html':'UTF-8'}" title="{$cell.error|escape:'html':'UTF-8'}">{l s='Ver por qué' mod='moova'}</a>
      {else}
        <button type="button" class="moova-link" data-moova-row="create" data-type="{$cell.type|escape:'html':'UTF-8'}">{l s='Crear envío' mod='moova'}</button>
      {/if}
    </span>
  {/if}
</div>
