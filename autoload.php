<?php
/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

spl_autoload_register(function ($class) {
    if (preg_match('/^Moova\w+$/', $class)) {
        $file = __DIR__ . '/classes/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});
