<?php
/**
 * Komfortkasse
 * Config Class
 *
 * @author Komfortkasse Integration Team
 * @copyright 2018-2023 LTC Information Services GmbH
 * @license https://creativecommons.org/licenses/by/3.0
 * @version 1.11.0-prestashop */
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

    // One-time pairing token: only its hash and the expiry time are stored, globally
    // (not in the settings form, not in readconfig).
    const pairingtoken_hash = 'KOMFORTKASSE_PAIRING_HASH';

    const pairingtoken_expires = 'KOMFORTKASSE_PAIRING_EXPIRES';

    const PAIRINGTOKEN_LIFETIME = 3600;

    const CONNECT_URL = 'https://ssl.komfortkasse.eu/public/shop-connect';

    /**
     * The connection fields that init sets.
     *
     * @return array
     */
    public static function getConnectionKeys()
    {
        return array(
            self::encryption,
            self::accesscode,
            self::apikey,
            self::publickey,
            self::privatekey
        );
    }

    /**
     * Create a new one-time pairing token. It replaces an older one.
     *
     * @return string the token; only its hash is stored
     */
    public static function createPairingToken()
    {
        if (function_exists('random_bytes')) {
            $bytes = random_bytes(32);
        } else {
            $strong = false;
            $bytes = openssl_random_pseudo_bytes(32, $strong);
            if ($bytes === false || ! $strong) {
                throw new Exception('No secure random number generator available');
            }
        }
        $token = bin2hex($bytes);
        Configuration::updateGlobalValue(self::pairingtoken_expires, (string) (time() + self::PAIRINGTOKEN_LIFETIME));
        Configuration::updateGlobalValue(self::pairingtoken_hash, hash('sha256', $token));
        return $token;
    }

    // end createPairingToken()

    /**
     * Check a pairing token without using it up.
     *
     * @param string $token
     *
     * @return bool
     */
    public static function isPairingTokenValid($token)
    {
        if (! is_string($token) || $token === '') {
            return false;
        }
        $hash = self::getStoredGlobalValue(self::pairingtoken_hash);
        $expires = self::getStoredGlobalValue(self::pairingtoken_expires);
        if (! self::hasValue($hash) || ! self::hasValue($expires) || (int) $expires <= time()) {
            return false;
        }
        return hash_equals((string) $hash, hash('sha256', $token));
    }

    // end isPairingTokenValid()

    /**
     * Use up a pairing token. Only one request can succeed, even if several arrive at the same time.
     *
     * @param string $token
     *
     * @return bool
     */
    public static function consumePairingToken($token)
    {
        if (! self::isPairingTokenValid($token)) {
            return false;
        }
        $db = Db::getInstance();
        $deleted = $db->delete('configuration', '`name` = \'' . pSQL(self::pairingtoken_hash) . '\' AND `value` = \'' . pSQL(hash('sha256', $token)) . '\'');
        if (! $deleted || $db->Affected_Rows() < 1) {
            return false;
        }
        Configuration::deleteByName(self::pairingtoken_expires);
        return true;
    }

    // end consumePairingToken()

    /**
     * Is an access code stored for any scope (global, shop group, shop)?
     *
     * @return bool
     */
    public static function hasAccessCode()
    {
        return count(self::getStoredValues(self::accesscode)) > 0;
    }

    // end hasAccessCode()

    /**
     * Store the connection globally, for all shops: removes the values of all scopes first, so
     * that no shop or shop group keeps different connection data (with any access code,
     * Komfortkasse can read the orders of all shops).
     *
     * @return void
     */
    public static function clearConnection()
    {
        foreach (self::getConnectionKeys() as $key) {
            Configuration::deleteByName($key);
        }
    }

    // end clearConnection()

    /**
     * Set a value in the global configuration, for all shops.
     *
     * @param string $constantKey
     * @param string $value
     *
     * @return void
     */
    public static function setGlobalConfig($constantKey, $value)
    {
        Configuration::updateGlobalValue($constantKey, $value);
    }

    // end setGlobalConfig()

    /**
     * Is this a real value? Old versions stored 'undefined'.
     *
     * @param mixed $value
     *
     * @return bool
     */
    public static function hasValue($value)
    {
        return $value !== null && $value !== false && $value !== '' && $value !== 'undefined';
    }

    // end hasValue()

    /**
     * All values of a configuration key in the database (all scopes), past the configuration cache.
     *
     * @param string $constantKey
     *
     * @return array
     */
    public static function getStoredValues($constantKey)
    {
        $rows = Db::getInstance()->executeS('SELECT `value` FROM `' . _DB_PREFIX_ . 'configuration` WHERE `name` = \'' . pSQL($constantKey) . '\'', true, false);
        $values = array();
        foreach ((array) $rows as $row) {
            if (self::hasValue($row['value'])) {
                $values[] = $row['value'];
            }
        }
        return $values;
    }

    // end getStoredValues()

    /**
     * Global value of a configuration key in the database, past the configuration cache.
     *
     * @param string $constantKey
     *
     * @return string|false
     */
    private static function getStoredGlobalValue($constantKey)
    {
        return Db::getInstance()->getValue('SELECT `value` FROM `' . _DB_PREFIX_ . 'configuration` WHERE `name` = \'' . pSQL($constantKey) . '\' AND (`id_shop_group` IS NULL OR `id_shop_group` = 0) AND (`id_shop` IS NULL OR `id_shop` = 0)', false);
    }

    // end getStoredGlobalValue()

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