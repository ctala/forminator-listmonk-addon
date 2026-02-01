<?php
/**
 * Plugin Name: Forminator Listmonk Addon
 * Plugin URI: https://github.com/ctala/forminator-listmonk-addon
 * Description: Integrates Forminator forms with Listmonk newsletter platform
 * Version: 1.0.0
 * Author: Cristian Tala
 * Author URI: https://cristiantala.com
 * License: MIT
 * Text Domain: forminator-listmonk
 *
 * @package Forminator_Listmonk_Addon
 */

if ( ! defined( 'WPINC' ) ) {
    die;
}

define( 'FORMINATOR_ADDON_LISTMONK_VERSION', '1.0.0' );

/**
 * Get plugin URL
 *
 * @return string
 */
function forminator_addon_listmonk_url() {
    return trailingslashit( plugin_dir_url( __FILE__ ) );
}

add_action( 'forminator_addons_loaded', 'load_forminator_addon_listmonk' );

/**
 * Load addon
 */
function load_forminator_addon_listmonk() {
    require_once __DIR__ . '/class-forminator-integration-listmonk.php';
    require_once __DIR__ . '/class-forminator-listmonk-form-settings.php';
    require_once __DIR__ . '/class-forminator-listmonk-form-hooks.php';
    if ( class_exists( 'Forminator_Integration_Loader' ) ) {
        Forminator_Integration_Loader::get_instance()->register( 'Forminator_Integration_Listmonk' );
    }
}
