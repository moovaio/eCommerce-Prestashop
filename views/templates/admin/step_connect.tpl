{**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}
<section class="moova-card moova-split" data-connect data-verified-prod="{if $view.environments.prod.verified}1{/if}" data-verified-test="{if $view.environments.test.verified}1{/if}">
  <div class="moova-split__main">
    <div class="moova-title">
      <h2>{l s='Conectá tu cuenta de Moova' mod='moova'}</h2>
      <p>{l s='Pegá las dos credenciales de esta tienda. Con eso el módulo cotiza en el checkout, crea los envíos y recibe los cambios de estado.' mod='moova'}</p>
    </div>

    <div class="moova-field" role="radiogroup" aria-labelledby="moova-env">
      <span class="moova-label" id="moova-env">{l s='¿Dónde querés trabajar?' mod='moova'}</span>
      <div class="moova-choices moova-choices--wide">
        <label class="moova-choice"><input type="radio" name="environment" value="prod"{if $values.environment == 'prod'} checked{/if}><span><strong>{l s='Producción' mod='moova'}</strong><small>{l s='Envíos reales: se retiran y se cobran.' mod='moova'}</small></span></label>
        <label class="moova-choice"><input type="radio" name="environment" value="test"{if $values.environment == 'test'} checked{/if}><span><strong>{l s='Prueba' mod='moova'}</strong><small>{l s='Para probar el checkout sin envíos reales.' mod='moova'}</small></span></label>
      </div>
      <span class="moova-hint">{l s='Cada entorno tiene sus propias credenciales. Guardamos las dos, así cambiás de uno a otro sin volver a pegarlas.' mod='moova'}</span>
    </div>

    {foreach $view.environments as $env => $data}
      <div class="moova-grid2" data-env="{$env|escape:'html':'UTF-8'}">
        <div class="moova-field">
          <label for="moova-app-{$env|escape:'html':'UTF-8'}">{l s='App ID de %s' sprintf=[$data.label] mod='moova'}</label>
          <input type="text" id="moova-app-{$env|escape:'html':'UTF-8'}" name="app_{$env|escape:'html':'UTF-8'}" value="{$data.app|escape:'html':'UTF-8'}" spellcheck="false" autocomplete="off">
        </div>
        <div class="moova-field">
          <label for="moova-secret-{$env|escape:'html':'UTF-8'}">{l s='Secret key de %s' sprintf=[$data.label] mod='moova'}</label>
          <div class="moova-inline">
            <input type="password" id="moova-secret-{$env|escape:'html':'UTF-8'}" name="secret_{$env|escape:'html':'UTF-8'}" value="{$data.secret|escape:'html':'UTF-8'}" autocomplete="new-password">
            <button type="button" class="moova-link moova-js" data-reveal data-show="{l s='Mostrar' mod='moova'}" data-hide="{l s='Ocultar' mod='moova'}">{l s='Mostrar' mod='moova'}</button>
          </div>
        </div>
      </div>
    {/foreach}

    <div class="moova-inline moova-js">
      <button type="button" class="moova-btn moova-btn--line" data-test data-testing="{l s='Probando…' mod='moova'}" data-network="{l s='No pudimos completar la prueba. Actualizá la página y probá de nuevo.' mod='moova'}">{l s='Probar conexión' mod='moova'}</button>
      <span class="moova-hint" data-idle>{l s='Todavía no probaste estas credenciales.' mod='moova'}</span>
    </div>

    <div aria-live="polite">
      <div class="moova-notice moova-notice--ok" data-ok hidden>
        {include file="`$moova_tpl`icon.tpl" icon='ok'}
        <div><strong>{l s='Conexión correcta' mod='moova'}</strong>
          <span data-env="prod">{l s='Entorno: %s' sprintf=[$view.environments.prod.label] mod='moova'}</span>
          <span data-env="test">{l s='Entorno: %s' sprintf=[$view.environments.test.label] mod='moova'}</span>
          <span>{l s='Avisos de estado activados: Moova ya puede actualizar tus pedidos.' mod='moova'}</span></div>
      </div>
      <div class="moova-notice moova-notice--error" data-error{if !isset($errors_by_field.connection)} hidden{/if}>
        {include file="`$moova_tpl`icon.tpl" icon='error'}
        <div><strong>{l s='No pudimos conectar' mod='moova'}</strong><span data-error-text>{if isset($errors_by_field.connection)}{$errors_by_field.connection|escape:'html':'UTF-8'}{/if}</span></div>
      </div>
    </div>
  </div>

  <aside class="moova-help">
    <h3>{l s='¿Dónde están las credenciales?' mod='moova'}</h3>
    <ol>
      <li>{l s='Entrá a tu panel de Moova y abrí Integraciones.' mod='moova'}</li>
      <li>{l s='Elegí PrestaShop y dale un nombre a esta tienda.' mod='moova'}</li>
      <li>{l s='Copiá el App ID y la Secret key y pegalos acá.' mod='moova'}</li>
    </ol>
    <div class="moova-help__sample" aria-hidden="true">
      <div><span><small>App ID</small>3f9a1c7e-52b0…</span><b>{l s='Copiar' mod='moova'}</b></div>
      <div><span><small>Secret key</small>••••••••••••</span><b>{l s='Copiar' mod='moova'}</b></div>
    </div>
    {foreach $view.environments as $env => $data}
      <a class="moova-strong" data-env="{$env|escape:'html':'UTF-8'}" href="{$data.dashboard_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Abrir Integraciones en Moova' mod='moova'}</a>
      <span class="moova-help__foot" data-env="{$env|escape:'html':'UTF-8'}">{l s='¿Todavía no tenés cuenta?' mod='moova'} <a href="{$data.dashboard_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Crear una cuenta' mod='moova'}</a></span>
    {/foreach}
  </aside>
</section>
