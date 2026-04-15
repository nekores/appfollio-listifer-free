<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package Appfolio_Listifier
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

$afsc_options = array(
    'afsc_appfolio_url',
    'afsc_display_mode',
    'afsc_listings_limit',
    'afsc_view_type',
    'afsc_items_per_page',
    'afsc_loader_type',
    'afsc_primary_color',
    'afsc_secondary_color',
    'afsc_show_filters',
    'afsc_filter_min_rent',
    'afsc_filter_max_rent',
    'afsc_filter_beds',
    'afsc_filter_baths',
    'afsc_filter_pets',
    'afsc_custom_contact_text',
    'afsc_button_type',
    'afsc_whatsapp_number',
    'afsc_custom_contact_url',
    'afsc_custom_css',
);

foreach ($afsc_options as $afsc_option_name) {
    delete_option($afsc_option_name);
}
