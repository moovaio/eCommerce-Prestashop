{**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}
<div class="moova"><section class="moova-card">
  {if $message}<div class="moova-notice moova-notice--error" role="alert">{include file="`$moova_tpl`icon.tpl" icon='error'}<div><span>{$message|escape:'html':'UTF-8'}</span></div></div>{/if}
  <a href="{$orders_url|escape:'html':'UTF-8'}">{l s='Ir a Pedidos' mod='moova'}</a>
</section></div>
