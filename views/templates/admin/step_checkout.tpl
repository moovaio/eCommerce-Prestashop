{**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}
<div class="moova-columns" data-checkout data-currency="{$view.currency|escape:'html':'UTF-8'}">
  <div class="moova-columns__main">
    <div class="moova-title">
      <h2>{l s='Tus envíos, uno por uno' mod='moova'}</h2>
      <p>{l s='Moova tiene dos tipos de envío: Regular y Día siguiente. Cada uno es un transportista de PrestaShop que creamos por vos, con su propio texto, sus zonas y su precio. Lo que cambiás en uno no toca al otro.' mod='moova'}</p>
    </div>
    {foreach $values.types as $type => $row}
      {$prefix = "types[`$type`]"}
      {$id = "moova-`$type`"}
      {if $type == 'regular'}{$other = 'next_day'}{else}{$other = 'regular'}{/if}
      <section class="moova-type" data-type="{$type|escape:'html':'UTF-8'}" data-label="{$view.labels[$type]|escape:'html':'UTF-8'}" data-example="{$view.example[$type]|intval}">
        <div class="moova-type__head">
          <label class="moova-switch"><input type="checkbox" name="{$prefix|escape:'html':'UTF-8'}[on]" value="1" data-on{if $row.on} checked{/if} aria-label="{l s='Ofrecer %s' sprintf=[$view.labels[$type]] mod='moova'}"><span></span></label>
          <div class="moova-type__name">
            <h3>{$view.labels[$type]|escape:'html':'UTF-8'}</h3>
            <div class="moova-chips" data-summary></div>
            <span class="moova-hint moova-type__off">{l s='No lo ofrecés en el checkout. Activalo para configurarlo.' mod='moova'}</span>
          </div>
          <button type="button" class="moova-link moova-js" data-open data-edit="{l s='Editar' mod='moova'}" data-close="{l s='Cerrar' mod='moova'}" aria-expanded="true" aria-controls="{$id|escape:'html':'UTF-8'}-body"><span>{l s='Cerrar' mod='moova'}</span><svg aria-hidden="true" width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 4l4 4 4-4"></path></svg></button>
        </div>
        <div class="moova-type__body" id="{$id|escape:'html':'UTF-8'}-body">
          <div class="moova-row">
            <div class="moova-row__label"><strong>{l s='Texto en el checkout' mod='moova'}</strong><span>{l s='Así ve este envío tu comprador.' mod='moova'}</span></div>
            <div class="moova-row__body">
              <div class="moova-grid2">
                <div class="moova-field"><label for="{$id|escape:'html':'UTF-8'}-name">{l s='Nombre' mod='moova'}</label><input type="text" id="{$id|escape:'html':'UTF-8'}-name" name="{$prefix|escape:'html':'UTF-8'}[name]" value="{$row.name|escape:'html':'UTF-8'}" maxlength="64" data-name>{include file="`$moova_tpl`field_error.tpl" name="`$type`_name"}</div>
                {foreach $row.delay as $id_lang => $delay}
                  <div class="moova-field"><label for="{$id|escape:'html':'UTF-8'}-delay-{$id_lang|intval}">{l s='Plazo de entrega' mod='moova'}{if $row.delay|count > 1} ({$view.languages[$id_lang]|escape:'html':'UTF-8'}){/if}</label><input type="text" id="{$id|escape:'html':'UTF-8'}-delay-{$id_lang|intval}" name="{$prefix|escape:'html':'UTF-8'}[delay][{$id_lang|intval}]" value="{$delay|escape:'html':'UTF-8'}" data-delay>{if $delay@first}{include file="`$moova_tpl`field_error.tpl" name="`$type`_delay"}{/if}</div>
                {/foreach}
              </div>
              <span class="moova-note">{l s='PrestaShop muestra el nombre, el plazo y el precio al elegir el método de envío.' mod='moova'}</span>
            </div>
          </div>
          <div class="moova-row">
            <div class="moova-row__label"><strong id="{$id|escape:'html':'UTF-8'}-zones">{l s='Zonas' mod='moova'}</strong><span>{l s='Dónde ofrecés este envío.' mod='moova'}</span></div>
            <div class="moova-row__body">
              <div class="moova-choices" role="group" aria-labelledby="{$id|escape:'html':'UTF-8'}-zones">
                {foreach $view.zones as $id_zone => $zone}
                  <label class="moova-choice moova-choice--pill"><input type="checkbox" name="{$prefix|escape:'html':'UTF-8'}[zones][]" value="{$id_zone|intval}" data-zone data-zone-name="{$zone|escape:'html':'UTF-8'}"{if in_array($id_zone, $row.zones)} checked{/if}><span>{include file="`$moova_tpl`tick.tpl" width=12}{$zone|escape:'html':'UTF-8'}</span></label>
                {/foreach}
              </div>
              <span class="moova-warning moova-type__nozones">{l s='Sin zonas, este envío no aparece en el checkout.' mod='moova'}</span>
              <span class="moova-note">{l s='Activamos este envío en las zonas de PrestaShop que marques, sin que tengas que ir a Transporte › Transportistas.' mod='moova'} <a href="{$view.zones_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Ver mis zonas' mod='moova'}</a></span>
            </div>
          </div>
          <div class="moova-row">
            <div class="moova-row__label"><strong id="{$id|escape:'html':'UTF-8'}-price">{l s='Precio para el comprador' mod='moova'}</strong><span>{l s='Moova te cobra siempre su tarifa.' mod='moova'}</span></div>
            <div class="moova-row__body">
              <div class="moova-choices" role="radiogroup" aria-labelledby="{$id|escape:'html':'UTF-8'}-price">
                <label class="moova-choice moova-choice--small"><input type="radio" name="{$prefix|escape:'html':'UTF-8'}[mode]" value="default"{if $row.mode == 'default'} checked{/if}><span>{l s='La tarifa de Moova' mod='moova'}</span></label>
                <label class="moova-choice moova-choice--small"><input type="radio" name="{$prefix|escape:'html':'UTF-8'}[mode]" value="fixed"{if $row.mode == 'fixed'} checked{/if}><span>{l s='Un precio fijo' mod='moova'}</span></label>
                <label class="moova-choice moova-choice--small"><input type="radio" name="{$prefix|escape:'html':'UTF-8'}[mode]" value="range"{if $row.mode == 'range'} checked{/if}><span>{l s='La tarifa, con tope' mod='moova'}</span></label>
              </div>
              <span class="moova-note" data-when="default">{l s='El comprador paga lo mismo que te cobra Moova, según peso, medidas y distancia.' mod='moova'}</span>
              <span class="moova-note" data-when="fixed">{l s='El comprador paga siempre lo mismo en este envío, vaya donde vaya.' mod='moova'}</span>
              <span class="moova-note" data-when="range">{l s='El comprador paga la tarifa de Moova, pero nunca menos del mínimo ni más del máximo.' mod='moova'}</span>
              <div class="moova-field moova-field--amount" data-when="fixed"><label for="{$id|escape:'html':'UTF-8'}-fixed">{l s='Precio fijo' mod='moova'} ({$view.currency|escape:'html':'UTF-8'})</label><input type="text" inputmode="decimal" id="{$id|escape:'html':'UTF-8'}-fixed" name="{$prefix|escape:'html':'UTF-8'}[fixed]" value="{$row.fixed|escape:'html':'UTF-8'}" data-amount="fixed">{include file="`$moova_tpl`field_error.tpl" name="`$type`_fixed"}</div>
              <div class="moova-grid2 moova-amounts" data-when="range">
                <div class="moova-field"><label for="{$id|escape:'html':'UTF-8'}-min">{l s='Mínimo' mod='moova'} ({$view.currency|escape:'html':'UTF-8'})</label><input type="text" inputmode="decimal" id="{$id|escape:'html':'UTF-8'}-min" name="{$prefix|escape:'html':'UTF-8'}[min]" value="{$row.min|escape:'html':'UTF-8'}" data-amount="min">{include file="`$moova_tpl`field_error.tpl" name="`$type`_min"}</div>
                <div class="moova-field"><label for="{$id|escape:'html':'UTF-8'}-max">{l s='Máximo' mod='moova'} ({$view.currency|escape:'html':'UTF-8'})</label><input type="text" inputmode="decimal" id="{$id|escape:'html':'UTF-8'}-max" name="{$prefix|escape:'html':'UTF-8'}[max]" value="{$row.max|escape:'html':'UTF-8'}" data-amount="max">{include file="`$moova_tpl`field_error.tpl" name="`$type`_max"}</div>
              </div>
            </div>
          </div>
          <div class="moova-row">
            <div class="moova-row__label"><strong>{l s='Envío gratis' mod='moova'}</strong><span>{l s='Cuando la compra supera un monto.' mod='moova'}</span></div>
            <div class="moova-row__body">
              <div class="moova-inline moova-free">
                <label class="moova-switch"><input type="checkbox" name="{$prefix|escape:'html':'UTF-8'}[free]" value="1" data-free{if $row.free} checked{/if} aria-label="{l s='Envío gratis en %s' sprintf=[$view.labels[$type]] mod='moova'}"><span></span></label>
                <div class="moova-inline moova-free__on"><label for="{$id|escape:'html':'UTF-8'}-free">{l s='Desde' mod='moova'} {$view.currency|escape:'html':'UTF-8'}</label><input type="text" inputmode="decimal" id="{$id|escape:'html':'UTF-8'}-free" name="{$prefix|escape:'html':'UTF-8'}[free_from]" value="{$row.free_from|escape:'html':'UTF-8'}" data-amount="free_from"></div>
                <span class="moova-hint moova-free__off">{l s='Este envío siempre se cobra.' mod='moova'}</span>
              </div>
              {include file="`$moova_tpl`field_error.tpl" name="`$type`_free_from"}
            </div>
          </div>
          <div class="moova-row">
            <div class="moova-row__label"><strong><label for="{$id|escape:'html':'UTF-8'}-extra">{l s='Extra por embalaje' mod='moova'}</label></strong><span>{l s='Se suma al precio de este envío.' mod='moova'}</span></div>
            <div class="moova-row__body">
              <div class="moova-inline moova-extra"><span class="moova-label">{$view.currency|escape:'html':'UTF-8'}</span><input type="text" inputmode="decimal" id="{$id|escape:'html':'UTF-8'}-extra" name="{$prefix|escape:'html':'UTF-8'}[extra]" value="{$row.extra|escape:'html':'UTF-8'}" data-amount="extra"></div>
              {include file="`$moova_tpl`field_error.tpl" name="`$type`_extra"}
            </div>
          </div>
          <div class="moova-copy moova-js"><span>{l s='¿Se configura igual que otro envío?' mod='moova'}</span><button type="button" class="moova-link" data-copy="{$other|escape:'html':'UTF-8'}">{l s='Copiar la configuración de %s' sprintf=[$view.labels[$other]] mod='moova'}</button></div>
        </div>
      </section>
    {/foreach}

    <section class="moova-card moova-card--tight">
      <div class="moova-title"><h2>{l s='Para todos los envíos' mod='moova'}</h2><p>{l s='Esto vale igual para los dos tipos.' mod='moova'}</p></div>
      <div class="moova-inline moova-inline--between">
        <div class="moova-stack"><strong>{l s='Mostrar el logo de Moova junto al envío' mod='moova'}</strong><span class="moova-note">{l s='Ayuda a que el comprador reconozca quién le lleva el pedido.' mod='moova'}</span></div>
        <label class="moova-switch"><input type="checkbox" name="logo" value="1" data-logo{if $values.logo} checked{/if} aria-label="{l s='Mostrar el logo de Moova junto al envío' mod='moova'}"><span></span></label>
      </div>
      <details>
        <summary>{l s='Autocompletar la dirección del comprador con Google Maps (opcional)' mod='moova'}</summary>
        <div class="moova-field moova-details"><label for="moova-google">{l s='API key de Google Maps' mod='moova'}</label><input type="text" id="moova-google" name="google_key" value="{$values.google_key|escape:'html':'UTF-8'}" spellcheck="false"><span class="moova-hint">{l s='La clave es de tu cuenta de Google Cloud y necesita Places habilitado.' mod='moova'} <a href="https://developers.google.com/maps/documentation/javascript/get-api-key" target="_blank" rel="noopener">{l s='Cómo conseguirla' mod='moova'}</a></span></div>
      </details>
      <details>
        <summary>{l s='Qué campo de la dirección usamos para cada dato (avanzado)' mod='moova'}</summary>
        <div class="moova-details">
          <span class="moova-note">{l s='Cambialo solo si tu tienda guarda la dirección del comprador en campos distintos a los que trae PrestaShop.' mod='moova'}</span>
          <div class="moova-grid3">
            {foreach $values.map as $field => $selected}
              <div class="moova-field"><label for="moova-map-{$field|escape:'html':'UTF-8'}">{$view.map_labels[$field]|escape:'html':'UTF-8'}</label>
                <select id="moova-map-{$field|escape:'html':'UTF-8'}" name="map[{$field|escape:'html':'UTF-8'}]">
                  {foreach $view.columns as $column}<option value="{$column|escape:'html':'UTF-8'}"{if $column == $selected} selected{/if}>{$column|escape:'html':'UTF-8'}</option>{/foreach}
                  <option value="disabled"{if $selected == 'disabled'} selected{/if}>{l s='No enviar' mod='moova'}</option>
                </select></div>
            {/foreach}
          </div>
        </div>
      </details>
    </section>
  </div>

  <aside class="moova-preview moova-js" aria-label="{l s='Vista previa del checkout' mod='moova'}" data-preview data-free-text="{l s='%1: gratis en compras desde %2.' mod='moova'}" data-text-moova="{l s='Tarifa de Moova' mod='moova'}" data-text-fixed="{l s='Precio fijo %1' mod='moova'}" data-text-range="{l s='Tarifa entre %1 y %2' mod='moova'}" data-text-free="{l s='Gratis desde %1' mod='moova'}" data-text-nozones="{l s='Sin zonas' mod='moova'}" data-text-allzones="{l s='Todas tus zonas' mod='moova'}" data-text-and="{l s=' y ' mod='moova'}">
    <div class="moova-stack"><span class="moova-eyebrow">{l s='Vista previa' mod='moova'}</span><h3>{l s='Así lo ve tu comprador' mod='moova'}</h3></div>
    <div class="moova-field" role="radiogroup" aria-labelledby="moova-preview-zone">
      <span class="moova-label" id="moova-preview-zone">{l s='Si compra desde' mod='moova'}</span>
      <div class="moova-choices moova-choices--tight">
        {foreach $view.zones as $id_zone => $zone}<label class="moova-choice moova-choice--tiny"><input type="radio" name="preview_zone" value="{$id_zone|intval}" data-preview-zone{if $zone@first} checked{/if}><span>{$zone|escape:'html':'UTF-8'}</span></label>{/foreach}
      </div>
    </div>
    <div class="moova-preview__list">
      <span class="moova-preview__title">{l s='Método de envío' mod='moova'}</span>
      {foreach $values.types as $type => $row}
        <div class="moova-preview__option" data-preview-type="{$type|escape:'html':'UTF-8'}"><span class="moova-preview__radio" aria-hidden="true"></span><div class="moova-stack"><b data-preview-name></b><span class="moova-note" data-preview-delay></span><span data-preview-logo>{include file="`$moova_tpl`logo.tpl" size='tiny'}</span></div><strong data-preview-price></strong></div>
      {/foreach}
      <span class="moova-preview__none" data-preview-none hidden>{l s='Acá no ofrecés ningún envío de Moova. El comprador solo ve tus otros transportistas.' mod='moova'}</span>
    </div>
    <div class="moova-preview__free" data-preview-free></div>
    <span class="moova-preview__foot">{if $view.origin}{l s='Precios de ejemplo para un pedido de 2 kg que sale de %s.' sprintf=[$view.origin] mod='moova'}{else}{l s='Precios de ejemplo para un pedido de 2 kg.' mod='moova'}{/if}</span>
  </aside>
</div>
