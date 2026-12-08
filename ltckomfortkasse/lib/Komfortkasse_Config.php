<?php
/**
 * Komfortkasse
 * Config Class
 *
 * @author Komfortkasse Integration Team
 * @copyright 2018-2023 LTC Information Services GmbH
 * @license https://creativecommons.org/licenses/by/3.0
 * @version 1.10.10-prestashop */
if (!defined('_PS_VERSION_')) {
    exit;
}

class Komfortkasse_Config
{

    // max 32 char
    const ordernumbers = 'KOMFORTKASSE_ORDERNUMBERS';

    const activate_export = 'KOMFORTKASSE_ACTIVATE_EXPORT';

    const activate_update = 'KOMFORTKASSE_ACTIVATE_UPDATE';

    const payment_methods = 'KOMFORTKASSE_PAYMENT_CODES';

    const status_open = 'KOMFORTKASSE_STATUS_OPEN';

    const status_paid = 'KOMFORTKASSE_STATUS_PAID';

    const status_cancelled = 'KOMFORTKASSE_STATUS_CANCELLED';

    const payment_methods_invoice = 'KOMFORTKASSE_PAYMENT_CODES_INV';

    const status_open_invoice = 'KOMFORTKASSE_STATUS_OPEN_INVOICE';

    const status_paid_invoice = 'KOMFORTKASSE_STATUS_PAID_INVOICE';

    const status_cancelled_invoice = 'KOMFORTKASSE_STATUS_CANCELLED_IN';

    const payment_methods_cod = 'KOMFORTKASSE_PAYMENT_CODES_COD';

    const status_open_cod = 'KOMFORTKASSE_STATUS_OPEN_COD';

    const status_paid_cod = 'KOMFORTKASSE_STATUS_PAID_COD';

    const status_cancelled_cod = 'KOMFORTKASSE_STATUS_CANCELLED_CO';

    const encryption = 'KOMFORTKASSE_ENCRYPTION';

    const accesscode = 'KOMFORTKASSE_ACCESSCODE';

    const apikey = 'KOMFORTKASSE_APIKEY';

    const publickey = 'KOMFORTKASSE_PUBLICKEY';

    const privatekey = 'KOMFORTKASSE_PRIVATEKEY';

    /**
     * Set Config.
     *
     *
     * @param string $constantKey
     *            Constant Key
     * @param string $value
     *            Value
     * @param array $order
     *            optional, array('store_id' => shop ID) to write the value of that shop
     *
     * @return void
     */
    public static function setConfig($constantKey, $value, $order = null)
    {
        if ($order != null && array_key_exists('store_id', $order) && Shop::isFeatureActive()) {
            // write the same shop row getConfig() reads for this store_id
            $id_shop = (int) $order['store_id'];
            Configuration::updateValue($constantKey, $value, false, (int) Shop::getGroupFromShop($id_shop), $id_shop);
        } else {
            Configuration::updateValue($constantKey, $value);
        }
    }

    // end setConfig()

    /**
     * Whether a store ID (request parameter s) is an existing shop.
     * Without multistore every store ID reads and writes the global configuration.
     *
     * @param string $storeId
     *
     * @return bool
     */
    public static function isValidStoreId($storeId)
    {
        if (! Shop::isFeatureActive()) {
            return true;
        }
        return preg_match('/^[1-9][0-9]*$/', (string) $storeId) === 1 && Shop::getShop((int) $storeId) !== false;
    }

    /**
     * All values a configuration key has in this installation: the global value and, with
     * multistore, the value of every shop group and every shop (with PrestaShop's fallback).
     *
     * @param string $constantKey
     *
     * @return array
     */
    public static function getConfigAllShops($constantKey)
    {
        $values = array(
            Configuration::getGlobalValue($constantKey)
        );
        if (Shop::isFeatureActive()) {
            $groups = array();
            foreach (array_keys(Shop::getShops(false)) as $id_shop) {
                $id_group = (int) Shop::getGroupFromShop($id_shop);
                $groups[$id_group] = $id_group;
                $values[] = Configuration::get($constantKey, null, $id_group, (int) $id_shop);
            }
            foreach ($groups as $id_group) {
                $values[] = Configuration::get($constantKey, null, $id_group, 0);
            }
        }
        return $values;
    }

    /**
     * Get Config.
     *
     *
     * @param string $constantKey
     *            Constant Key
     *
     * @return mixed
     */
    public static function getConfig($constantKey, $order = null)
    {
        if ($constantKey === '__ORDER_STATES') {
            $result = Komfortkasse_Config::sql('select s.id_order_state, s.module_name, l.id_lang, l.name, s.deleted from ' . _DB_PREFIX_ . 'order_state s left join ' . _DB_PREFIX_ . 'order_state_lang l on l.id_order_state=s.id_order_state');
            $ret = '';
            foreach ($result as $state)
                $ret = $ret . implode(',', $state) . ' / ';
            return $ret;
        }

        $id_shop = null;
        if ($order != null && array_key_exists('store_id', $order)) {
            $id_shop = $order['store_id'];
        }

        return Configuration::get($constantKey, null, null, $id_shop);
    }

    // end getConfig()

    /**
     * Get Request Parameter.
     *
     *
     * @param string $key
     *            Key
     *
     * @return string
     */
    public static function getRequestParameter($key)
    {
        $var = Tools::getValue($key);
        if (is_array($var)) {
            return $var;
        } else {
            return urldecode($var);
        }
    }

    // end getRequestParameter()

    /**
     * Get Magento Version.
     *
     *
     * @return string
     */
    public static function getVersion()
    {
        return _PS_VERSION_;
    }

    // end getVersion()
    public static function output($s)
    {
        // plain text, so request values in messages are never rendered as HTML
        if (! headers_sent()) {
            header('Content-Type: text/plain; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
        }
        echo $s;
    }

    public static function sql($sql)
    {
        return Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($sql);
    }

    public static function log($s)
    {
        // not implemented
    }
}//end class