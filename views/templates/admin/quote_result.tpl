{**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}
{if empty($quote)}
  <div class="moova-empty"><strong>{l s='Todavía no cotizaste' mod='moova'}</strong><span>{l s='Acá vas a ver las mismas opciones y precios que le aparecen al comprador en el checkout.' mod='moova'}</span><span class="moova-note">{l s='Si no sale ningún precio, te decimos qué falta: la dirección, la zona o los datos del producto.' mod='moova'}</span></div>
{elseif $quote.ok}
  <div class="moova-notice moova-notice--ok moova-notice--column">
    <div class="moova-notice__head"><svg class="moova-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="8"></circle><path d="M6.5 10.5l2.4 2.4 4.6-5"></path></svg><strong>{l s='Funciona: el comprador vería esto' mod='moova'}</strong></div>
    <div class="moova-options">
      {foreach $quote.options as $option}<div><span>{$option.name|escape:'html':'UTF-8'}<small>{$option.delay|escape:'html':'UTF-8'}</small></span><strong>{$option.price|escape:'html':'UTF-8'}</strong></div>{/foreach}
    </div>
    <span>{$quote.zone|escape:'html':'UTF-8'}</span>
    {foreach $quote.warnings as $warning}<span class="moova-warning">{$warning|escape:'html':'UTF-8'}</span>{/foreach}
  </div>
{else}
  <div class="moova-notice moova-notice--error">
    <svg class="moova-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="8"></circle><path d="M10 6v5M10 14v.5"></path></svg>
    <div><strong>{l s='El comprador no vería ningún envío de Moova' mod='moova'}</strong><span class="moova-lines">{$quote.message|escape:'html':'UTF-8'}</span></div>
  </div>
{/if}
