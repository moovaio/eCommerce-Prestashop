{**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}
<section class="moova-card moova-card--gap" data-states>
  <div class="moova-title">
    <span class="moova-eyebrow">{l s='De tu tienda a Moova' mod='moova'}</span>
    <h2>{l s='¿Cuándo le avisamos a Moova que pase a retirar?' mod='moova'}</h2>
    <p>{l s='El envío se crea solo apenas entra el pedido. Falta decirle a Moova cuándo el paquete está listo.' mod='moova'}</p>
  </div>
  <div class="moova-grid2" role="radiogroup" aria-label="{l s='Cuándo avisar que el pedido está listo' mod='moova'}">
    <div class="moova-mode">
      <label><input type="radio" name="mode" value="auto"{if $values.mode == 'auto'} checked{/if}>{l s='Automático, según el estado del pedido' mod='moova'}</label>
      <div class="moova-inline"><label for="moova-ready" class="moova-plain">{l s='Cuando el pedido pasa a' mod='moova'}</label>
        <select id="moova-ready" name="ready_state">{foreach $view.order_states as $id_state => $name}<option value="{$id_state|intval}"{if $id_state == $values.ready_state} selected{/if}>{$name|escape:'html':'UTF-8'}</option>{/foreach}</select></div>
      <span class="moova-note">{l s='avisamos que está listo y Moova manda a retirarlo.' mod='moova'}</span>
      {include file="`$moova_tpl`field_error.tpl" name='ready_state'}
    </div>
    <div class="moova-mode">
      <label><input type="radio" name="mode" value="manual"{if $values.mode == 'manual'} checked{/if}>{l s='A mano, pedido por pedido' mod='moova'}</label>
      <span class="moova-note">{l s='Lo avisás vos con el botón "Avisar que está listo para retirar" dentro de cada pedido, o de a varios desde la lista de pedidos.' mod='moova'}</span>
    </div>
  </div>
  <ul class="moova-facts">
    <li>{l s='Si cancelás un pedido en PrestaShop, cancelamos su envío en Moova.' mod='moova'}</li>
    <li>{l s='Solo aplica a los pedidos donde el comprador eligió Moova.' mod='moova'}</li>
  </ul>
</section>
<section class="moova-card moova-card--gap">
  <div class="moova-inline moova-inline--between moova-inline--end">
    <div class="moova-title">
      <span class="moova-eyebrow">{l s='De Moova a tu tienda' mod='moova'}</span>
      <h2>{l s='¿Qué hacemos con el pedido cuando el envío avanza?' mod='moova'}</h2>
      <p>{l s='Moova nos avisa cada cambio. Elegí a qué estado de PrestaShop pasa el pedido, o dejalo como está.' mod='moova'}</p>
    </div>
    <button type="button" class="moova-btn moova-btn--line moova-js" data-recommended-button>{l s='Usar los recomendados' mod='moova'}</button>
  </div>
  <div class="moova-scroll">
    <table class="moova-table moova-table--states">
      <thead><tr><th scope="col">{l s='Cuando el envío está' mod='moova'}</th><th scope="col">{l s='Qué significa' mod='moova'}</th><th scope="col">{l s='El pedido pasa a' mod='moova'}</th></tr></thead>
      <tbody>
        {foreach $view.rows as $status => $row}
          <tr>
            <td><span class="moova-pill moova-pill--{$row.tone|escape:'html':'UTF-8'}">{$row.label|escape:'html':'UTF-8'}</span></td>
            <td>{$row.meaning|escape:'html':'UTF-8'}</td>
            <td><select name="receive[{$status|escape:'html':'UTF-8'}]" data-recommended="{$view.recommended[$status]|escape:'html':'UTF-8'}" aria-label="{l s='El pedido pasa a, cuando el envío está: %s' sprintf=[$row.label] mod='moova'}">
              <option value="disabled">{l s='No cambiar el pedido' mod='moova'}</option>
              {foreach $view.order_states as $id_state => $name}<option value="{$id_state|intval}"{if $id_state == $values.receive[$status]} selected{/if}>{$name|escape:'html':'UTF-8'}</option>{/foreach}
            </select></td>
          </tr>
        {/foreach}
      </tbody>
    </table>
  </div>
  <span class="moova-note">{l s='En la lista aparecen todos los estados de pedido de tu PrestaShop, también los que agregan otros módulos.' mod='moova'}</span>
</section>
