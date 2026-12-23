{**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}
<section class="moova-card moova-split" data-quote>
  <div class="moova-split__main moova-split__main--gap16">
    <div class="moova-title">
      <h2>{l s='Probá una cotización' mod='moova'}</h2>
      <p>{l s='Hacemos la misma consulta que hace el checkout, sin crear ningún pedido ni envío.' mod='moova'}</p>
    </div>
    <div class="moova-field">
      <label for="moova-to">{l s='Dirección de entrega' mod='moova'}</label>
      <div class="moova-search" data-search>
        <input type="text" id="moova-to" name="address" value="{$values.address|escape:'html':'UTF-8'}" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="moova-to-list" autocomplete="off" data-search-input>
        <ul id="moova-to-list" role="listbox" hidden data-search-list data-empty="{l s='No encontramos esa dirección. Escribí calle, número y ciudad.' mod='moova'}"></ul>
      </div>
      <input type="hidden" name="detail" value="{$values.detail|escape:'html':'UTF-8'}" data-place-for>
    </div>
    <div class="moova-field">
      <label for="moova-product">{l s='Producto' mod='moova'}</label>
      <select id="moova-product" name="product">{foreach $view.products as $id_product => $name}<option value="{$id_product|intval}"{if $id_product == $values.product} selected{/if}>{$name|escape:'html':'UTF-8'}</option>{/foreach}</select>
      <span class="moova-hint">{l s='Usamos el peso y las medidas que tiene cargados el producto.' mod='moova'}</span>
    </div>
    <div><button type="submit" name="submitMoovaQuote" value="1" class="moova-btn moova-btn--main" data-quote-button data-working="{l s='Cotizando…' mod='moova'}">{l s='Cotizar' mod='moova'}</button></div>
  </div>
  <div class="moova-split__side" data-quote-result aria-live="polite">
    {include file="`$moova_tpl`quote_result.tpl"}
  </div>
</section>
