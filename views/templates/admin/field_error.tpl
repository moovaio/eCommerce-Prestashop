{**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *}
{if isset($errors_by_field[$name])}<span class="moova-field-error" role="alert" id="error-{$name|escape:'html':'UTF-8'}">{$errors_by_field[$name]|escape:'html':'UTF-8'}</span>{/if}
