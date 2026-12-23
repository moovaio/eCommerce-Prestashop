{**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}
<div class="moova">
  <header class="moova-head">
    {include file="`$moova_tpl`logo.tpl"}
    <div class="moova-head__text"><h1>{l s='Moova en tu tienda' mod='moova'}</h1><span>{$subtitle|escape:'html':'UTF-8'}</span></div>
    <span class="moova-pill moova-pill--{$pill[0]|escape:'html':'UTF-8'}">{$pill[1]|escape:'html':'UTF-8'}</span>
  </header>
  <div class="moova-columns moova-columns--home">
    <section class="moova-card moova-steps">
      <div class="moova-steps__head"><h2>{l s='Pasos para integrarte' mod='moova'}</h2><span>{l s='%d de 5 listos' sprintf=[$done_count] mod='moova'}</span></div>
      <p>{if $done_count == 5}{l s='Completaste todos. Podés volver a cualquiera para cambiarlo.' mod='moova'}{else}{l s='Van en orden. Lo que ya completaste queda guardado y lo podés editar cuando quieras.' mod='moova'}{/if}</p>
      <ol>
        {foreach $rows as $number => $row}
          <li class="is-{$row.state|escape:'html':'UTF-8'}">
            <span class="moova-dot is-{if $row.error}error{elseif $row.state == 'next'}current{elseif $row.state == 'done'}done{else}todo{/if}" aria-hidden="true">{if $row.error}!{elseif $row.state == 'done'}{include file="`$moova_tpl`tick.tpl"}{else}{$number|intval}{/if}</span>
            <div class="moova-steps__text"><strong>{$row.title|escape:'html':'UTF-8'}</strong><span>{$row.text|escape:'html':'UTF-8'}</span>{if $row.warning}<span class="{if $row.error}moova-field-error{else}moova-warning{/if}">{$row.warning|escape:'html':'UTF-8'}</span>{/if}</div>
            {if $row.state == 'done'}<a href="{$row.url|escape:'html':'UTF-8'}">{$row.action|escape:'html':'UTF-8'}</a>{elseif $row.state == 'next'}<a class="moova-btn moova-btn--main" href="{$row.url|escape:'html':'UTF-8'}">{l s='Continuar →' mod='moova'}</a>{else}<span class="moova-note">{$row.wait|escape:'html':'UTF-8'}</span>{/if}
          </li>
        {/foreach}
      </ol>
    </section>
    <aside class="moova-card moova-card--tight moova-aside">
      <h2>{l s='¿Necesitás ayuda?' mod='moova'}</h2>
      <a href="{$docs_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Guía de la integración' mod='moova'}</a>
      <a href="{$logs_url|escape:'html':'UTF-8'}">{l s='Ver los registros del módulo' mod='moova'}</a>
      <a href="{$support_url|escape:'html':'UTF-8'}">{l s='Escribirle a soporte de Moova' mod='moova'}</a>
    </aside>
  </div>
  <p class="moova-orders">{l s='Los envíos los seguís donde ya trabajás: en Pedidos, con una columna y una caja de Moova en cada pedido.' mod='moova'} <a href="{$orders_url|escape:'html':'UTF-8'}">{l s='Ir a Pedidos' mod='moova'}</a></p>
</div>
