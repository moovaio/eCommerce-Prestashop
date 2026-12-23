{**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}
<div class="moova">
  <header class="moova-head">
    {include file="`$moova_tpl`logo.tpl"}
    <div class="moova-head__text"><h1>{l s='Registros de Moova' mod='moova'}</h1><span>{l s='Entorno: %s' sprintf=[$environment] mod='moova'}</span></div>
    <a href="{$home_url|escape:'html':'UTF-8'}">{l s='Ver todos los pasos' mod='moova'}</a>
  </header>
  <section class="moova-card moova-card--tight">
    <form method="post" action="{$form_url|escape:'html':'UTF-8'}" class="moova-inline moova-inline--between">
      <div class="moova-stack"><strong id="moova-debug">{l s='Registrar también las llamadas a Moova (debug)' mod='moova'}</strong><span class="moova-note">{l s='Los errores se registran siempre. Activalo solo mientras buscás un problema: suma muchos registros.' mod='moova'}</span></div>
      <div class="moova-inline">
        {if $saved}<span class="moova-saved" role="status">{include file="`$moova_tpl`tick.tpl"}{l s='Cambios guardados' mod='moova'}</span>{/if}
        <label class="moova-switch"><input type="checkbox" name="debug" value="1"{if $debug} checked{/if} aria-labelledby="moova-debug"><span></span></label>
        <button type="submit" name="submitMoovaDebug" value="1" class="moova-btn moova-btn--line">{l s='Guardar' mod='moova'}</button>
      </div>
    </form>
  </section>
  <section class="moova-card moova-card--tight">
    <form method="post" action="{$form_url|escape:'html':'UTF-8'}" class="moova-inline moova-filters">
      <div class="moova-field"><label for="moova-day">{l s='Día' mod='moova'}</label><input type="date" id="moova-day" name="day" value="{$day|escape:'html':'UTF-8'}"></div>
      <div class="moova-field"><label for="moova-level">{l s='Nivel' mod='moova'}</label><select id="moova-level" name="level"><option value="">{l s='Todos' mod='moova'}</option><option value="error"{if $level == 'error'} selected{/if}>{l s='Error' mod='moova'}</option><option value="info"{if $level == 'info'} selected{/if}>{l s='Información' mod='moova'}</option></select></div>
      <button type="submit" class="moova-btn moova-btn--line">{l s='Filtrar' mod='moova'}</button>
      {if $day || $level}<a href="{$form_url|escape:'html':'UTF-8'}">{l s='Quitar filtros' mod='moova'}</a>{/if}
    </form>
    {if $logs}
      <div class="moova-scroll">
        <table class="moova-table moova-table--logs">
          <thead><tr><th scope="col">{l s='Fecha' mod='moova'}</th><th scope="col">{l s='Nivel' mod='moova'}</th><th scope="col">{l s='Mensaje' mod='moova'}</th></tr></thead>
          <tbody>{foreach $logs as $log}<tr><td>{$log.date|escape:'html':'UTF-8'}</td><td><span class="moova-pill moova-pill--{if $log.error}error{else}neutral{/if}">{if $log.error}{l s='Error' mod='moova'}{else}{l s='Información' mod='moova'}{/if}</span></td><td>{$log.message|escape:'html':'UTF-8'}</td></tr>{/foreach}</tbody>
        </table>
      </div>
      <div class="moova-inline moova-inline--between">
        {if $newer_url}<a href="{$newer_url|escape:'html':'UTF-8'}">{l s='← Más nuevos' mod='moova'}</a>{else}<span></span>{/if}
        {if $older_url}<a href="{$older_url|escape:'html':'UTF-8'}">{l s='Más viejos →' mod='moova'}</a>{/if}
      </div>
    {else}
      <div class="moova-empty"><strong>{l s='No hay registros' mod='moova'}</strong><span>{if $day || $level}{l s='Probá con otro día o con otro nivel.' mod='moova'}{else}{l s='Cuando algo falle, lo vas a ver acá.' mod='moova'}{/if}</span></div>
    {/if}
  </section>
</div>
