<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('afsc_display_all_listings')) {
    function afsc_display_all_listings($atts)
    {
        $default_limit = get_option('afsc_listings_limit', 6);
        $display_mode = get_option('afsc_display_mode', 'modern');
        
        $atts = shortcode_atts(array(
            'limit' => $default_limit,
            'show_filters' => 'true',
            'columns' => 3,
            'mode' => $display_mode
        ), $atts, 'afsc_listings');
        
        // Convert limit: 0 means use default (6)
        $atts['limit'] = intval($atts['limit']);
        if ($atts['limit'] === 0 || $atts['limit'] > 6) {
            $atts['limit'] = 6;
        }

        $afsc_url = get_option('afsc_appfolio_url');
        if (!$afsc_url) {
            return '<div class="afsc-error"><p>' . esc_html__('AppFolio URL is not configured. Please contact the site administrator.', 'appfolio-listifier-free') . '</p></div>';
        }

        // If iframe mode, return the AppFolio embed code
        if ($atts['mode'] === 'iframe') {
            return afsc_get_iframe_embed($afsc_url);
        }

        // Enqueue scripts
        wp_enqueue_script('afsc-main-script');
        wp_enqueue_script('afsc-single-script');
        wp_enqueue_script('afsc-listings-script');

        // Get pagination settings
        $view_type = get_option('afsc_view_type', 'scroll');
        $items_per_page = get_option('afsc_items_per_page', 12);
        $loader_type = get_option('afsc_loader_type', 'skeleton');

        // Pass attributes to JS
        wp_localize_script('afsc-listings-script', 'afsc_atts', array(
            'limit' => absint($atts['limit']),
            'show_filters' => $atts['show_filters'] === 'true',
            'columns' => absint($atts['columns']),
            'map_enabled' => false,
            'view_type' => $view_type,
            'items_per_page' => absint($items_per_page),
            'loader_type' => $loader_type
        ));

        $primary_color = get_option('afsc_primary_color', '#598fcd');
        $secondary_color = get_option('afsc_secondary_color', '#ff6600');
        $custom_css = get_option('afsc_custom_css', '');
        $show_filters_setting = get_option('afsc_show_filters', '1');
        
        // Individual filter visibility
        $filter_min_rent = get_option('afsc_filter_min_rent', '1');
        $filter_max_rent = get_option('afsc_filter_max_rent', '1');
        $filter_beds = get_option('afsc_filter_beds', '1');
        $filter_baths = get_option('afsc_filter_baths', '1');
        $filter_pets = get_option('afsc_filter_pets', '1');

        // Filters HTML
        $filter_html = '';
        $display_filters = ($atts['show_filters'] === 'true' && $show_filters_setting === '1');
        if ($display_filters) {
            $filter_html = '<div class="afsc-filters">';
            
            if ($filter_min_rent === '1') {
                $filter_html .= '
                    <div class="afsc-filter-group">
                        <span class="afsc-filter-label">' . esc_html__('Min Rent', 'appfolio-listifier-free') . '</span>
                        <select class="afsc-filter afsc-min-rent">
                            <option value="">' . esc_html__('Any', 'appfolio-listifier-free') . '</option>
                        </select>
                    </div>';
            }
            
            if ($filter_max_rent === '1') {
                $filter_html .= '
                    <div class="afsc-filter-group">
                        <span class="afsc-filter-label">' . esc_html__('Max Rent', 'appfolio-listifier-free') . '</span>
                        <select class="afsc-filter afsc-max-rent">
                            <option value="">' . esc_html__('Any', 'appfolio-listifier-free') . '</option>
                        </select>
                    </div>';
            }
            
            if ($filter_beds === '1') {
                $filter_html .= '
                    <div class="afsc-filter-group">
                        <span class="afsc-filter-label">' . esc_html__('Bedrooms', 'appfolio-listifier-free') . '</span>
                        <select class="afsc-filter afsc-beds">
                            <option value="">' . esc_html__('Any', 'appfolio-listifier-free') . '</option>
                            <option value="0">' . esc_html__('Studio', 'appfolio-listifier-free') . '</option>
                            <option value="1">1+</option>
                            <option value="2">2+</option>
                            <option value="3">3+</option>
                            <option value="4">4+</option>
                            <option value="5">5+</option>
                        </select>
                    </div>';
            }
            
            if ($filter_baths === '1') {
                $filter_html .= '
                    <div class="afsc-filter-group">
                        <span class="afsc-filter-label">' . esc_html__('Bathrooms', 'appfolio-listifier-free') . '</span>
                        <select class="afsc-filter afsc-baths">
                            <option value="">' . esc_html__('Any', 'appfolio-listifier-free') . '</option>
                            <option value="1">1+</option>
                            <option value="2">2+</option>
                            <option value="3">3+</option>
                        </select>
                    </div>';
            }
            
            if ($filter_pets === '1') {
                $filter_html .= '
                    <div class="afsc-filter-group">
                        <span class="afsc-filter-label">' . esc_html__('Pet Policy', 'appfolio-listifier-free') . '</span>
                        <select class="afsc-filter afsc-pets">
                            <option value="">' . esc_html__('Any', 'appfolio-listifier-free') . '</option>
                            <option value="yes">' . esc_html__('Pets Allowed', 'appfolio-listifier-free') . '</option>
                            <option value="no">' . esc_html__('No Pets', 'appfolio-listifier-free') . '</option>
                        </select>
                    </div>';
            }
            
            $filter_html .= '
                    <button type="button" class="afsc-reset-filters">
                        <i class="fas fa-undo"></i> ' . esc_html__('Reset', 'appfolio-listifier-free') . '
                    </button>
                </div>
            ';
        }

        $columns_class = 'afsc-cols-' . absint($atts['columns']);

        // Scope custom CSS to plugin elements only
        $scoped_custom_css = '';
        if (!empty($custom_css)) {
            $scoped_custom_css = '
            /* Custom CSS */
            ' . $custom_css;
        }

        $html = '
            <style>
                :root {
                    --afsc-primary: ' . esc_attr($primary_color) . ';
                    --afsc-secondary: ' . esc_attr($secondary_color) . ';
                }
                ' . $scoped_custom_css . '
            </style>
            <div id="afsc-listings-container" class="afsc-container ' . esc_attr($columns_class) . '">
                <div class="afsc-banner">
                    ' . $filter_html . '
                </div>
                <div class="afsc-listings-wrapper"></div>
                <div class="afsc-no-results" style="display: none;">
                    <i class="fas fa-search"></i>
                    <p>' . esc_html__('No listings found matching your criteria.', 'appfolio-listifier-free') . '</p>
                </div>
                <div class="afsc-pagination" style="display: none;"></div>
                <div class="afsc-load-more" style="display: none;">
                    <button type="button" class="afsc-btn afsc-btn-load-more">
                        <i class="fas fa-plus"></i> ' . esc_html__('Load More', 'appfolio-listifier-free') . '
                    </button>
                </div>
                <div class="afsc-scroll-loading" style="display: none;">
                    <div class="afsc-spinner-small"></div>
                    <span>' . esc_html__('Loading more listings...', 'appfolio-listifier-free') . '</span>
                </div>
            </div>
            <div class="afsc-single-wrapper" style="display: none;"></div>
            <div class="afsc-loading afsc-loading-circular" style="display: none;">
                <div class="afsc-spinner"></div>
                <p>' . esc_html__('Loading listings...', 'appfolio-listifier-free') . '</p>
            </div>
            <div class="afsc-loading afsc-loading-skeleton" style="display: none;">
                <div class="afsc-skeleton-grid">
                    <div class="afsc-skeleton-card">
                        <div class="afsc-skeleton-image"></div>
                        <div class="afsc-skeleton-content">
                            <div class="afsc-skeleton-line afsc-skeleton-title"></div>
                            <div class="afsc-skeleton-line afsc-skeleton-address"></div>
                            <div class="afsc-skeleton-specs">
                                <div class="afsc-skeleton-line afsc-skeleton-spec"></div>
                                <div class="afsc-skeleton-line afsc-skeleton-spec"></div>
                                <div class="afsc-skeleton-line afsc-skeleton-spec"></div>
                            </div>
                            <div class="afsc-skeleton-buttons">
                                <div class="afsc-skeleton-line afsc-skeleton-btn"></div>
                                <div class="afsc-skeleton-line afsc-skeleton-btn"></div>
                            </div>
                        </div>
                    </div>
                    <div class="afsc-skeleton-card">
                        <div class="afsc-skeleton-image"></div>
                        <div class="afsc-skeleton-content">
                            <div class="afsc-skeleton-line afsc-skeleton-title"></div>
                            <div class="afsc-skeleton-line afsc-skeleton-address"></div>
                            <div class="afsc-skeleton-specs">
                                <div class="afsc-skeleton-line afsc-skeleton-spec"></div>
                                <div class="afsc-skeleton-line afsc-skeleton-spec"></div>
                                <div class="afsc-skeleton-line afsc-skeleton-spec"></div>
                            </div>
                            <div class="afsc-skeleton-buttons">
                                <div class="afsc-skeleton-line afsc-skeleton-btn"></div>
                                <div class="afsc-skeleton-line afsc-skeleton-btn"></div>
                            </div>
                        </div>
                    </div>
                    <div class="afsc-skeleton-card">
                        <div class="afsc-skeleton-image"></div>
                        <div class="afsc-skeleton-content">
                            <div class="afsc-skeleton-line afsc-skeleton-title"></div>
                            <div class="afsc-skeleton-line afsc-skeleton-address"></div>
                            <div class="afsc-skeleton-specs">
                                <div class="afsc-skeleton-line afsc-skeleton-spec"></div>
                                <div class="afsc-skeleton-line afsc-skeleton-spec"></div>
                                <div class="afsc-skeleton-line afsc-skeleton-spec"></div>
                            </div>
                            <div class="afsc-skeleton-buttons">
                                <div class="afsc-skeleton-line afsc-skeleton-btn"></div>
                                <div class="afsc-skeleton-line afsc-skeleton-btn"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        ';

        return $html;
    }
}

// Generate AppFolio iframe embed code
if (!function_exists('afsc_get_iframe_embed')) {
    function afsc_get_iframe_embed($afsc_url) {
        // Extract hostname from URL
        $parsed = wp_parse_url($afsc_url);
        $host = isset($parsed['host']) ? $parsed['host'] : str_replace(array('https://', 'http://'), '', $afsc_url);
        $host = rtrim($host, '/');
        
        $primary_color = get_option('afsc_primary_color', '#598fcd');
        // Remove # from color for AppFolio
        $theme_color = ltrim($primary_color, '#');
        
        $html = '
        <div class="afsc-iframe-container">
            <script type="text/javascript" charset="utf-8">
                document.write(unescape("%3Cscript src=\'" + ((\'https:\' == document.location.protocol) ? \'https:\' : \'http:\') + "//' . esc_js($host) . '/javascripts/listing.js\' type=\'text/javascript\'%3E%3C/script%3E"));
            </script>
            <script type="text/javascript" charset="utf-8">
                Appfolio.Listing({
                    hostUrl: \'' . esc_js($host) . '\',
                    themeColor: \'#' . esc_js($theme_color) . '\',
                    width: \'100%\',
                    defaultOrder: \'date_posted\'
                });
            </script>
        </div>
        <style>
            .afsc-iframe-container {
                width: 100%;
                max-width: 1400px;
                margin: 0 auto;
                padding: 20px;
                box-sizing: border-box;
            }
        </style>
        ';
        
        return $html;
    }
}
