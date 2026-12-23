{**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}
<section class="moova-card" data-origin>
  <div class="moova-title">
    <h2>{l s='¿De dónde salen tus envíos?' mod='moova'}</h2>
    <p>{l s='Es la dirección donde Moova pasa a retirar los pedidos. También la usamos para calcular el precio en el checkout.' mod='moova'}</p>
  </div>
  {if $view.store_address}
    <div class="moova-tip moova-js" data-store-tip>
      <span>{l s='La dirección de tu tienda en PrestaShop es' mod='moova'} <strong>{$view.store_address|escape:'html':'UTF-8'}</strong>. {l s='¿Los envíos salen de ahí?' mod='moova'}</span>
      <button type="button" class="moova-btn moova-btn--line" data-store-address="{$view.store_address|escape:'html':'UTF-8'}">{l s='Usar esta dirección' mod='moova'}</button>
    </div>
  {/if}
  <div class="moova-field">
    <label for="moova-address">{l s='Calle y número' mod='moova'}</label>
    <div class="moova-search" data-search>
      <input type="text" id="moova-address" name="address" value="{$values.address|escape:'html':'UTF-8'}" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="moova-address-list" autocomplete="off" data-search-input>
      <ul id="moova-address-list" role="listbox" hidden data-search-list data-empty="{l s='No encontramos esa dirección. Escribí calle, número y ciudad.' mod='moova'}"></ul>
    </div>
    <input type="hidden" name="place_id" value="{$values.place_id|escape:'html':'UTF-8'}" data-place-id>
    <input type="hidden" name="place_for" value="{$values.place_for|escape:'html':'UTF-8'}" data-place-for>
    <span class="moova-valid" data-valid{if !$view.validated} hidden{/if}><span>{include file="`$moova_tpl`tick.tpl" width=16}{l s='Dirección validada' mod='moova'}</span> <a href="{$view.maps_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener" data-maps>{l s='Ver en Google Maps ↗' mod='moova'}</a></span>
    {include file="`$moova_tpl`field_error.tpl" name='address'}
    {if $view.suggestions}
      <fieldset class="moova-suggestions" data-suggestions>
        <legend>{l s='¿Es alguna de estas?' mod='moova'}</legend>
        {foreach $view.suggestions as $place}
          <label><input type="radio" name="suggestion" value="{$place.id|escape:'html':'UTF-8'}|{$place.address|escape:'html':'UTF-8'}"> {$place.address|escape:'html':'UTF-8'}</label>
        {/foreach}
      </fieldset>
    {/if}
    <span class="moova-hint">{l s='Empezá a escribir y elegí una opción de la lista. Si no la elegís de la lista, no podemos cotizar.' mod='moova'}</span>
  </div>
  <div class="moova-grid2">
    <div class="moova-field"><label for="moova-floor">{l s='Piso (opcional)' mod='moova'}</label><input type="text" id="moova-floor" name="floor" value="{$values.floor|escape:'html':'UTF-8'}"></div>
    <div class="moova-field"><label for="moova-apartment">{l s='Departamento (opcional)' mod='moova'}</label><input type="text" id="moova-apartment" name="apartment" value="{$values.apartment|escape:'html':'UTF-8'}"></div>
  </div>
  <div class="moova-field"><label for="moova-comment">{l s='Indicaciones para quien retira (opcional)' mod='moova'}</label><input type="text" id="moova-comment" name="comment" value="{$values.comment|escape:'html':'UTF-8'}"></div>
</section>
<section class="moova-card">
  <div class="moova-title">
    <h2>{l s='¿A quién llamamos si hay un problema en el retiro?' mod='moova'}</h2>
    <p>{l s='La persona que entrega los paquetes. Sus datos van en cada envío.' mod='moova'}</p>
  </div>
  <div class="moova-grid2">
    <div class="moova-field"><label for="moova-name">{l s='Nombre' mod='moova'}</label><input type="text" id="moova-name" name="name" value="{$values.name|escape:'html':'UTF-8'}">{include file="`$moova_tpl`field_error.tpl" name='name'}</div>
    <div class="moova-field"><label for="moova-surname">{l s='Apellido' mod='moova'}</label><input type="text" id="moova-surname" name="surname" value="{$values.surname|escape:'html':'UTF-8'}">{include file="`$moova_tpl`field_error.tpl" name='surname'}</div>
    <div class="moova-field"><label for="moova-email">Email</label><input type="email" id="moova-email" name="email" value="{$values.email|escape:'html':'UTF-8'}">{include file="`$moova_tpl`field_error.tpl" name='email'}</div>
    <div class="moova-field"><label for="moova-phone">{l s='Teléfono' mod='moova'}</label><input type="tel" id="moova-phone" name="phone" value="{$values.phone|escape:'html':'UTF-8'}">{include file="`$moova_tpl`field_error.tpl" name='phone'}<span class="moova-hint">{l s='Con código de área.' mod='moova'}</span></div>
  </div>
</section>
