{*
 * Komfortkasse
 * Connection status and "Connect with Komfortkasse" button, above the settings
 *
 * @author    Komfortkasse Integration Team
 * @copyright 2026 LTC Information Services GmbH
 * @license   https://creativecommons.org/licenses/by/3.0
 *}
<div class="panel" id="komfortkasse_connect">
    <div class="panel-heading"><i class="icon-link"></i> {l s='Connection' mod='ltckomfortkasse'}</div>
    <p id="komfortkasse_connect_status">
        {if $kk_connected}
            <span class="label label-success">{l s='Connected' mod='ltckomfortkasse'}</span>
        {else}
            <span class="label label-warning">{l s='Not connected' mod='ltckomfortkasse'}</span>
        {/if}
    </p>
    <p>
        <a id="komfortkasse_connect_button" class="btn btn-primary" href="{$kk_connect_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{if $kk_connected}{l s='Reconnect' mod='ltckomfortkasse'}{else}{l s='Connect with Komfortkasse' mod='ltckomfortkasse'}{/if}</a>
    </p>
    <p class="help-block">{l s='You log in to Komfortkasse and confirm the connection. Komfortkasse then fills in the connection fields at the end of the settings.' mod='ltckomfortkasse'}</p>
    {if $kk_connected}
        <p class="help-block">{l s='Reconnecting replaces the existing connection of this PrestaShop installation, even if it belongs to another Komfortkasse shop or account.' mod='ltckomfortkasse'}</p>
    {/if}
    {if $kk_multistore}
        <p class="help-block">{l s='The connection applies to all shops of this installation. Komfortkasse calls the module through the address of the default shop.' mod='ltckomfortkasse'}</p>
    {/if}
</div>
