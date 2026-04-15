<?php
/**
 * Plugin Name: Appfolio Listifier Free
 * Plugin URI: https://www.asiandevs.com/appfolio-listifier
 * Description: Display your AppFolio property listings in a beautiful, customizable way with modern design or iframe fallback.
 * Version: 1.0.1
 * Author: Appfolio Listifier
 * Author URI: https://appfolio.lemonsqueezy.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: appfolio-listifier
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define constants only once
if (!defined('AFSC_VERSION')) {
    define('AFSC_VERSION', '1.0.1');
}
if (!defined('AFSC_PLUGIN_URL')) {
    define('AFSC_PLUGIN_URL', plugin_dir_url(__FILE__));
}
if (!defined('AFSC_PLUGIN_DIR')) {
    define('AFSC_PLUGIN_DIR', plugin_dir_path(__FILE__));
}
if (!defined('AFSC_PRO_UPGRADE_URL')) {
    define('AFSC_PRO_UPGRADE_URL', 'https://appfolio.lemonsqueezy.com/');
}

// Include simple_html_dom early (with class check inside)
require_once AFSC_PLUGIN_DIR . 'inc/simple_html_dom.php';

// Plugin initialization
add_action('plugins_loaded', 'afsc_load_plugin');

function afsc_load_plugin() {
    // Load text domain for translations
    load_plugin_textdomain('appfolio-listifier', false, dirname(plugin_basename(__FILE__)) . '/languages');
    
    // Include required files
    require_once AFSC_PLUGIN_DIR . 'inc/listings.php';
    require_once AFSC_PLUGIN_DIR . 'inc/functions-front.php';
    
    // Register shortcodes
    add_shortcode('afsc_listings', 'afsc_display_all_listings');
    
    // Load styles and scripts
    add_action('wp_enqueue_scripts', 'afsc_enqueue_frontend_assets');
    
    // Admin assets
    add_action('admin_enqueue_scripts', 'afsc_enqueue_admin_assets');
}

// Admin menu - runs on admin_menu hook
add_action('admin_menu', 'afsc_admin_menu');

function afsc_admin_menu() {
    require_once AFSC_PLUGIN_DIR . 'admin/settings.php';
    
    add_menu_page(
        __('AppFolio Listifier Free', 'appfolio-listifier'),
        __('AppFolio', 'appfolio-listifier'),
        'manage_options',
        'afsc',
        'afsc_listifier_free_settings_page',
        'dashicons-building',
        30
    );
}

// Frontend assets
function afsc_enqueue_frontend_assets() {
    wp_enqueue_style(
        'afsc-style',
        AFSC_PLUGIN_URL . 'css/style.css',
        array(),
        AFSC_VERSION
    );

    wp_enqueue_style(
        'afsc-font-awesome',
        AFSC_PLUGIN_URL . 'vendor/font-awesome/css/all.min.css',
        array(),
        '6.5.1'
    );

    wp_register_script(
        'afsc-main-script',
        AFSC_PLUGIN_URL . 'js/main.js',
        array('jquery'),
        AFSC_VERSION,
        true
    );

    wp_register_script(
        'afsc-listings-script',
        AFSC_PLUGIN_URL . 'js/listings.js',
        array('jquery'),
        AFSC_VERSION,
        true
    );

    wp_localize_script(
        'afsc-listings-script',
        'afsc_obj',
        array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'afsc_url' => get_option('afsc_appfolio_url', ''),
            'plugin_url' => AFSC_PLUGIN_URL,
            'nonce' => wp_create_nonce('afsc_ajax_nonce')
        )
    );

    wp_register_script(
        'afsc-single-script',
        AFSC_PLUGIN_URL . 'js/single.js',
        array('jquery'),
        AFSC_VERSION,
        true
    );

    wp_localize_script(
        'afsc-single-script',
        'afsc_single_obj',
        array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('afsc_ajax_nonce')
        )
    );
}

// Admin assets
function afsc_enqueue_admin_assets($hook) {
    if (strpos($hook, 'afsc') === false && strpos($hook, 'toplevel_page_afsc') === false) {
        return;
    }

    wp_enqueue_style(
        'afsc-admin-style',
        AFSC_PLUGIN_URL . 'css/admin-style.css',
        array(),
        AFSC_VERSION
    );

    wp_enqueue_style('wp-color-picker');

    wp_enqueue_script(
        'afsc-admin-script',
        AFSC_PLUGIN_URL . 'js/admin.js',
        array('jquery', 'wp-color-picker'),
        AFSC_VERSION,
        true
    );
}

// Activation hook
register_activation_hook(__FILE__, 'afsc_activate');

function afsc_activate() {
    add_option('afsc_appfolio_url', '');
    add_option('afsc_display_mode', 'modern');
    add_option('afsc_listings_limit', 6);
    add_option('afsc_view_type', 'scroll');
    add_option('afsc_items_per_page', 12);
    add_option('afsc_loader_type', 'skeleton');
    add_option('afsc_primary_color', '#598fcd');
    add_option('afsc_secondary_color', '#ff6600');
    add_option('afsc_show_filters', '1');
    add_option('afsc_filter_min_rent', '1');
    add_option('afsc_filter_max_rent', '1');
    add_option('afsc_filter_beds', '1');
    add_option('afsc_filter_baths', '1');
    add_option('afsc_filter_pets', '1');
    add_option('afsc_custom_contact_text', '');
    add_option('afsc_button_type', 'custom');
    add_option('afsc_whatsapp_number', '');
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'afsc_deactivate');

function afsc_deactivate() {
    // Cleanup if needed
}
