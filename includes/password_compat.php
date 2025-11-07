<?php

if (!function_exists('password_hash')) {
    if (!defined('PASSWORD_BCRYPT')) {
        define('PASSWORD_BCRYPT', 1);
    }
    if (!defined('PASSWORD_DEFAULT')) {
        define('PASSWORD_DEFAULT', PASSWORD_BCRYPT);
    }

    function password_hash($password, $algo, $options = array()) {
        if ($algo !== PASSWORD_BCRYPT) {
            trigger_error("Only PASSWORD_BCRYPT is supported in this polyfill.", E_USER_WARNING);
            return null;
        }

        $cost = isset($options['cost']) ? (int)$options['cost'] : 10;

        // Generate a proper salt (22 chars, valid for bcrypt)
        if (isset($options['salt'])) {
            $salt = $options['salt'];
        } else {
            $salt = strtr(base64_encode(openssl_random_pseudo_bytes(16)), '+', '.');
        }

        $salt = substr($salt, 0, 22);

        return crypt($password, sprintf('$2y$%02d$%s', $cost, $salt));
    }

    function password_verify($password, $hash) {
        return crypt($password, $hash) === $hash;
    }

    function password_needs_rehash($hash, $algo, $options = array()) {
        if ($algo !== PASSWORD_BCRYPT) {
            return true;
        }
        $cost = isset($options['cost']) ? (int)$options['cost'] : 10;
        $info = substr($hash, 4, 2);
        return ($info != sprintf('%02d', $cost));
    }
}
?>
