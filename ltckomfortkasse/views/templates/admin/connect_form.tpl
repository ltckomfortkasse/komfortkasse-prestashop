{*
 * Komfortkasse
 * Page that sends the one-time pairing token to Komfortkasse with a form that submits itself
 *
 * @author    Komfortkasse Integration Team
 * @copyright 2026 LTC Information Services GmbH
 * @license   https://creativecommons.org/licenses/by/3.0
 *}
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="referrer" content="no-referrer">
<meta name="robots" content="noindex">
<title>{l s='Connect with Komfortkasse' mod='ltckomfortkasse'}</title>
</head>
<body>
{if $kk_fields}
<form id="komfortkasse_connect" method="post" action="{$kk_action|escape:'html':'UTF-8'}" accept-charset="UTF-8">
{foreach from=$kk_fields key=kk_name item=kk_value}
<input type="hidden" name="{$kk_name|escape:'html':'UTF-8'}" value="{$kk_value|escape:'html':'UTF-8'}">
{/foreach}
<p>{l s='You will be redirected to Komfortkasse. Log in there and confirm the connection.' mod='ltckomfortkasse'}</p>
<button type="submit">{l s='Continue to Komfortkasse' mod='ltckomfortkasse'}</button>
</form>
<script>document.getElementById('komfortkasse_connect').submit();</script>
{else}
<p>{l s='The shop cannot be connected because SSL is not enabled for its address (%s). Enable SSL under Shop Parameters > General.' sprintf=[$kk_shop_url] mod='ltckomfortkasse'}</p>
{/if}
</body>
</html>
