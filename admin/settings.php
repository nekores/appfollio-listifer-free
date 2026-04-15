<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('afsc_listifier_free_settings_page')) {
    function afsc_listifier_free_settings_page()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'appfolio-listifier-free'));
        }

        // Handle form submission (nonce verified before any option writes).
        if (isset($_POST['afsc_settings_submit'])) {
            check_admin_referer('afsc_settings_nonce');

            // Save settings
            if (isset($_POST['afsc_appfolio_url'])) {
                $url = esc_url_raw(wp_unslash($_POST['afsc_appfolio_url']));
                update_option('afsc_appfolio_url', $url);
            }

            if (isset($_POST['afsc_display_mode'])) {
                $mode = sanitize_text_field(wp_unslash($_POST['afsc_display_mode']));
                if (in_array($mode, array('modern', 'iframe'), true)) {
                    update_option('afsc_display_mode', $mode);
                }
            }

            if (isset($_POST['afsc_listings_limit'])) {
                $limit = absint($_POST['afsc_listings_limit']);
                if ($limit > 6) {
                    $limit = 6;
                }
                update_option('afsc_listings_limit', $limit);
            }

            if (isset($_POST['afsc_view_type'])) {
                $view_type = sanitize_text_field(wp_unslash($_POST['afsc_view_type']));
                if (in_array($view_type, array('scroll', 'pagination'), true)) {
                    update_option('afsc_view_type', $view_type);
                }
            }

            if (isset($_POST['afsc_items_per_page'])) {
                $items = absint($_POST['afsc_items_per_page']);
                if (in_array($items, array(6, 9, 12, 18, 24, 36), true)) {
                    update_option('afsc_items_per_page', $items);
                }
            }

            if (isset($_POST['afsc_loader_type'])) {
                $loader = sanitize_text_field(wp_unslash($_POST['afsc_loader_type']));
                if (in_array($loader, array('skeleton', 'circular'), true)) {
                    update_option('afsc_loader_type', $loader);
                }
            }

            if (isset($_POST['afsc_primary_color'])) {
                update_option('afsc_primary_color', sanitize_hex_color(wp_unslash($_POST['afsc_primary_color'])));
            }

            if (isset($_POST['afsc_secondary_color'])) {
                update_option('afsc_secondary_color', sanitize_hex_color(wp_unslash($_POST['afsc_secondary_color'])));
            }

            // Button integration settings
            if (isset($_POST['afsc_button_type'])) {
                $button_type = sanitize_text_field(wp_unslash($_POST['afsc_button_type']));
                if (in_array($button_type, array('custom', 'whatsapp'), true)) {
                    update_option('afsc_button_type', $button_type);
                }
            }

            if (isset($_POST['afsc_custom_contact_url'])) {
                update_option('afsc_custom_contact_url', esc_url_raw(wp_unslash($_POST['afsc_custom_contact_url'])));
            }

            if (isset($_POST['afsc_custom_contact_text'])) {
                update_option('afsc_custom_contact_text', sanitize_text_field(wp_unslash($_POST['afsc_custom_contact_text'])));
            }

            if (isset($_POST['afsc_whatsapp_number'])) {
                $whatsapp_number = preg_replace('/[^0-9+]/', '', sanitize_text_field(wp_unslash($_POST['afsc_whatsapp_number'])));
                update_option('afsc_whatsapp_number', $whatsapp_number);
            }

            if (isset($_POST['afsc_custom_css'])) {
                $custom_css = wp_strip_all_tags(wp_unslash($_POST['afsc_custom_css']));
                update_option('afsc_custom_css', $custom_css);
            }

            // Show filters toggle
            $show_filters = isset($_POST['afsc_show_filters']) ? '1' : '0';
            update_option('afsc_show_filters', $show_filters);

            // Individual filter visibility
            $filter_min_rent = isset($_POST['afsc_filter_min_rent']) ? '1' : '0';
            update_option('afsc_filter_min_rent', $filter_min_rent);
            
            $filter_max_rent = isset($_POST['afsc_filter_max_rent']) ? '1' : '0';
            update_option('afsc_filter_max_rent', $filter_max_rent);
            
            $filter_beds = isset($_POST['afsc_filter_beds']) ? '1' : '0';
            update_option('afsc_filter_beds', $filter_beds);
            
            $filter_baths = isset($_POST['afsc_filter_baths']) ? '1' : '0';
            update_option('afsc_filter_baths', $filter_baths);
            
            $filter_pets = isset($_POST['afsc_filter_pets']) ? '1' : '0';
            update_option('afsc_filter_pets', $filter_pets);

            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Settings saved successfully!', 'appfolio-listifier-free') . '</p></div>';
        }
        
        // Get current settings
        $appfolio_url = get_option('afsc_appfolio_url', '');
        $display_mode = get_option('afsc_display_mode', 'modern');
        $listings_limit = get_option('afsc_listings_limit', 6);
        $view_type = get_option('afsc_view_type', 'scroll');
        $items_per_page = get_option('afsc_items_per_page', '12');
        $loader_type = get_option('afsc_loader_type', 'skeleton');
        $primary_color = get_option('afsc_primary_color', '#598fcd');
        $secondary_color = get_option('afsc_secondary_color', '#ff6600');
        $custom_contact_url = get_option('afsc_custom_contact_url', '');
        $custom_contact_text = get_option('afsc_custom_contact_text', '');
        $button_type = get_option('afsc_button_type', 'custom');
        $whatsapp_number = get_option('afsc_whatsapp_number', '');
        $custom_css = get_option('afsc_custom_css', '');
        $show_filters = get_option('afsc_show_filters', '1');
        
        // Individual filter visibility
        $filter_min_rent = get_option('afsc_filter_min_rent', '1');
        $filter_max_rent = get_option('afsc_filter_max_rent', '1');
        $filter_beds = get_option('afsc_filter_beds', '1');
        $filter_baths = get_option('afsc_filter_baths', '1');
        $filter_pets = get_option('afsc_filter_pets', '1');
        ?>

        <div class="wrap">
            <div class="afsc-header">
                <h1>
                    <span class="dashicons dashicons-building"></span>
                    <?php esc_html_e('Appfolio Listifier Free', 'appfolio-listifier-free'); ?>
                </h1>
                <div class="afsc-header-meta">
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=afsc#upgrade' ) ); ?>" class="afsc-header-upgrade">
                        <span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
                        <?php esc_html_e('Upgrade to Pro', 'appfolio-listifier-free'); ?>
                    </a>
                    <span class="afsc-version">v<?php echo esc_html(AFSC_VERSION); ?></span>
                </div>
            </div>

            <div class="afsc-tabs">
                <a href="#settings" class="afsc-tab active" data-tab="settings">
                    <span class="dashicons dashicons-admin-settings"></span> <?php esc_html_e('Settings', 'appfolio-listifier-free'); ?>
                </a>
                <a href="#customize" class="afsc-tab" data-tab="customize">
                    <span class="dashicons dashicons-art"></span> <?php esc_html_e('Customize', 'appfolio-listifier-free'); ?>
                </a>
                <a href="#button" class="afsc-tab" data-tab="button">
                    <span class="dashicons dashicons-phone"></span> <?php esc_html_e('Button', 'appfolio-listifier-free'); ?>
                </a>
                <a href="#shortcode" class="afsc-tab" data-tab="shortcode">
                    <span class="dashicons dashicons-shortcode"></span> <?php esc_html_e('Shortcode', 'appfolio-listifier-free'); ?>
                </a>
                <a href="#upgrade" class="afsc-tab" data-tab="upgrade">
                    <span class="dashicons dashicons-star-filled"></span> <?php esc_html_e('Upgrade to Pro', 'appfolio-listifier-free'); ?>
                </a>
                <a href="#about" class="afsc-tab" data-tab="about">
                    <span class="dashicons dashicons-info"></span> <?php esc_html_e('About', 'appfolio-listifier-free'); ?>
                </a>
            </div>

            <form method="POST" action="">
                <?php wp_nonce_field('afsc_settings_nonce'); ?>

                <!-- Settings Tab -->
                <div id="settings" class="afsc-tab-content active">
                    <div class="afsc-card">
                        <h2><?php esc_html_e('AppFolio Configuration', 'appfolio-listifier-free'); ?></h2>
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="afsc_appfolio_url"><?php esc_html_e('AppFolio URL', 'appfolio-listifier-free'); ?> *</label>
                                </th>
                                <td>
                                    <input type="url" 
                                           name="afsc_appfolio_url" 
                                           id="afsc_appfolio_url" 
                                           class="regular-text" 
                                           placeholder="https://yourcompany.appfolio.com"
                                           value="<?php echo esc_attr($appfolio_url); ?>">
                                    <p class="description">
                                        <?php esc_html_e('Enter your AppFolio listings URL (e.g., https://yourcompany.appfolio.com)', 'appfolio-listifier-free'); ?>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php esc_html_e('Display Mode', 'appfolio-listifier-free'); ?></th>
                                <td>
                                    <fieldset>
                                        <label style="display: block; margin-bottom: 10px;">
                                            <input type="radio" 
                                                   name="afsc_display_mode" 
                                                   value="modern"
                                                   <?php checked($display_mode, 'modern'); ?>>
                                            <strong><?php esc_html_e('Modern', 'appfolio-listifier-free'); ?></strong> <span class="afsc-mode-badge afsc-mode-recommended"><?php esc_html_e('Recommended', 'appfolio-listifier-free'); ?></span>
                                            <p class="description" style="margin-left: 24px; margin-top: 5px;">
                                                <?php esc_html_e('Beautiful, customizable design with filters and interactive features.', 'appfolio-listifier-free'); ?>
                                            </p>
                                        </label>
                                        <label style="display: block;">
                                            <input type="radio" 
                                                   name="afsc_display_mode" 
                                                   value="iframe"
                                                   <?php checked($display_mode, 'iframe'); ?>>
                                            <strong><?php esc_html_e('Iframe', 'appfolio-listifier-free'); ?></strong> <span class="afsc-mode-badge afsc-mode-fallback"><?php esc_html_e('Fallback', 'appfolio-listifier-free'); ?></span>
                                            <p class="description" style="margin-left: 24px; margin-top: 5px;">
                                                <?php esc_html_e("Uses AppFolio's official embed. Use this if Modern mode stops working.", 'appfolio-listifier-free'); ?>
                                            </p>
                                        </label>
                                    </fieldset>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="afsc_listings_limit"><?php esc_html_e('Listings Limit', 'appfolio-listifier-free'); ?></label>
                                </th>
                                <td>
                                    <input type="number" 
                                           name="afsc_listings_limit" 
                                           id="afsc_listings_limit" 
                                           class="small-text" 
                                           min="1" 
                                           max="6"
                                           value="<?php echo esc_attr($listings_limit ? $listings_limit : 6); ?>">
                                    <p class="description">
                                        <?php esc_html_e('Maximum number of listings to display (1-6).', 'appfolio-listifier-free'); ?>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php esc_html_e('View Type', 'appfolio-listifier-free'); ?></th>
                                <td>
                                    <fieldset>
                                        <label style="display: block; margin-bottom: 8px;">
                                            <input type="radio" 
                                                   name="afsc_view_type" 
                                                   value="scroll"
                                                   <?php checked($view_type, 'scroll'); ?>>
                                            <strong><?php esc_html_e('Infinite Scroll', 'appfolio-listifier-free'); ?></strong>
                                            <span class="description" style="margin-left: 5px;"><?php esc_html_e('Load more listings as user scrolls down', 'appfolio-listifier-free'); ?></span>
                                        </label>
                                        <label style="display: block;">
                                            <input type="radio" 
                                                   name="afsc_view_type" 
                                                   value="pagination"
                                                   <?php checked($view_type, 'pagination'); ?>>
                                            <strong><?php esc_html_e('Pagination', 'appfolio-listifier-free'); ?></strong>
                                            <span class="description" style="margin-left: 5px;"><?php esc_html_e('Show page numbers for navigation', 'appfolio-listifier-free'); ?></span>
                                        </label>
                                    </fieldset>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="afsc_items_per_page"><?php esc_html_e('Items Per Page', 'appfolio-listifier-free'); ?></label>
                                </th>
                                <td>
                                    <select name="afsc_items_per_page" id="afsc_items_per_page">
                                        <option value="6" <?php selected($items_per_page, '6'); ?>>6</option>
                                        <option value="9" <?php selected($items_per_page, '9'); ?>>9</option>
                                        <option value="12" <?php selected($items_per_page, '12'); ?>>12</option>
                                        <option value="18" <?php selected($items_per_page, '18'); ?>>18</option>
                                        <option value="24" <?php selected($items_per_page, '24'); ?>>24</option>
                                        <option value="36" <?php selected($items_per_page, '36'); ?>>36</option>
                                    </select>
                                    <p class="description">
                                        <?php esc_html_e('Number of listings to show per page or per scroll load.', 'appfolio-listifier-free'); ?>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php esc_html_e('Loader Type', 'appfolio-listifier-free'); ?></th>
                                <td>
                                    <fieldset>
                                        <label style="display: block; margin-bottom: 8px;">
                                            <input type="radio" 
                                                   name="afsc_loader_type" 
                                                   value="skeleton"
                                                   <?php checked($loader_type, 'skeleton'); ?>>
                                            <strong><?php esc_html_e('Skeleton Modern', 'appfolio-listifier-free'); ?></strong>
                                            <span class="description" style="margin-left: 5px;"><?php esc_html_e('Modern animated skeleton placeholders', 'appfolio-listifier-free'); ?></span>
                                        </label>
                                        <label style="display: block;">
                                            <input type="radio" 
                                                   name="afsc_loader_type" 
                                                   value="circular"
                                                   <?php checked($loader_type, 'circular'); ?>>
                                            <strong><?php esc_html_e('Circular Loader', 'appfolio-listifier-free'); ?></strong>
                                            <span class="description" style="margin-left: 5px;"><?php esc_html_e('Classic spinning loader', 'appfolio-listifier-free'); ?></span>
                                        </label>
                                    </fieldset>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Customize Tab -->
                <div id="customize" class="afsc-tab-content">
                    <div class="afsc-card">
                        <h2><?php esc_html_e('Appearance Settings', 'appfolio-listifier-free'); ?></h2>
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="afsc_show_filters"><?php esc_html_e('Show Filters', 'appfolio-listifier-free'); ?></label>
                                </th>
                                <td>
                                    <label class="afsc-toggle">
                                        <input type="checkbox" 
                                               name="afsc_show_filters" 
                                               id="afsc_show_filters" 
                                               value="1"
                                               <?php checked($show_filters, '1'); ?>>
                                        <span class="afsc-toggle-slider"></span>
                                    </label>
                                    <span class="afsc-toggle-label"><?php esc_html_e('Display filter bar on listings page', 'appfolio-listifier-free'); ?></span>
                                    <p class="description">
                                        <?php esc_html_e('Enable to show filters above the listings.', 'appfolio-listifier-free'); ?>
                                    </p>
                                </td>
                            </tr>
                            <tr class="afsc-filter-options" <?php echo $show_filters !== '1' ? 'style="display:none;"' : ''; ?>>
                                <th scope="row">
                                    <label><?php esc_html_e('Visible Filters', 'appfolio-listifier-free'); ?></label>
                                </th>
                                <td>
                                    <div class="afsc-checkbox-group">
                                        <label class="afsc-checkbox-item">
                                            <input type="checkbox" 
                                                   name="afsc_filter_min_rent" 
                                                   value="1"
                                                   <?php checked($filter_min_rent, '1'); ?>>
                                            <span><?php esc_html_e('Min Rent', 'appfolio-listifier-free'); ?></span>
                                        </label>
                                        <label class="afsc-checkbox-item">
                                            <input type="checkbox" 
                                                   name="afsc_filter_max_rent" 
                                                   value="1"
                                                   <?php checked($filter_max_rent, '1'); ?>>
                                            <span><?php esc_html_e('Max Rent', 'appfolio-listifier-free'); ?></span>
                                        </label>
                                        <label class="afsc-checkbox-item">
                                            <input type="checkbox" 
                                                   name="afsc_filter_beds" 
                                                   value="1"
                                                   <?php checked($filter_beds, '1'); ?>>
                                            <span><?php esc_html_e('Beds', 'appfolio-listifier-free'); ?></span>
                                        </label>
                                        <label class="afsc-checkbox-item">
                                            <input type="checkbox" 
                                                   name="afsc_filter_baths" 
                                                   value="1"
                                                   <?php checked($filter_baths, '1'); ?>>
                                            <span><?php esc_html_e('Baths', 'appfolio-listifier-free'); ?></span>
                                        </label>
                                        <label class="afsc-checkbox-item">
                                            <input type="checkbox" 
                                                   name="afsc_filter_pets" 
                                                   value="1"
                                                   <?php checked($filter_pets, '1'); ?>>
                                            <span><?php esc_html_e('Pets', 'appfolio-listifier-free'); ?></span>
                                        </label>
                                    </div>
                                    <p class="description">
                                        <?php esc_html_e('Select which filters to display on the listings page.', 'appfolio-listifier-free'); ?>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="afsc_primary_color"><?php esc_html_e('Primary Color', 'appfolio-listifier-free'); ?></label>
                                </th>
                                <td>
                                    <input type="text" 
                                           name="afsc_primary_color" 
                                           id="afsc_primary_color" 
                                           class="afsc-color-picker"
                                           value="<?php echo esc_attr($primary_color); ?>">
                                    <p class="description">
                                        <?php esc_html_e('Main color for buttons, headers, and accents', 'appfolio-listifier-free'); ?>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="afsc_secondary_color"><?php esc_html_e('Secondary Color', 'appfolio-listifier-free'); ?></label>
                                </th>
                                <td>
                                    <input type="text" 
                                           name="afsc_secondary_color" 
                                           id="afsc_secondary_color" 
                                           class="afsc-color-picker"
                                           value="<?php echo esc_attr($secondary_color); ?>">
                                    <p class="description">
                                        <?php esc_html_e('Secondary color for highlights and availability badges', 'appfolio-listifier-free'); ?>
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="afsc_custom_css"><?php esc_html_e('Custom CSS', 'appfolio-listifier-free'); ?></label>
                                </th>
                                <td>
                                    <textarea name="afsc_custom_css" 
                                              id="afsc_custom_css" 
                                              class="large-text code" 
                                              rows="12"
                                              placeholder="/* Your custom CSS here */"><?php echo esc_textarea($custom_css); ?></textarea>
                                    <p class="description">
                                        <?php esc_html_e('Add custom CSS to style the plugin. All styles are automatically scoped to plugin elements only.', 'appfolio-listifier-free'); ?>
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Button Integration Tab -->
                <div id="button" class="afsc-tab-content">
                    <div class="afsc-card">
                        <h2><?php esc_html_e('Button Integration', 'appfolio-listifier-free'); ?></h2>
                        <p class="description" style="margin-bottom: 20px;">
                            <?php esc_html_e('Configure the contact button displayed on listing detail pages. Choose between a custom button or WhatsApp integration.', 'appfolio-listifier-free'); ?>
                        </p>
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row"><?php esc_html_e('Button Type', 'appfolio-listifier-free'); ?></th>
                                <td>
                                    <fieldset>
                                        <label style="display: block; margin-bottom: 15px; padding: 15px; background: <?php echo $button_type === 'custom' ? '#f0f7ff' : '#f8f9fa'; ?>; border: 2px solid <?php echo $button_type === 'custom' ? '#598fcd' : '#e9ecef'; ?>; border-radius: 8px; cursor: pointer;">
                                            <input type="radio" 
                                                   name="afsc_button_type" 
                                                   value="custom"
                                                   <?php checked($button_type, 'custom'); ?>
                                                   style="margin-right: 10px;">
                                            <strong><?php esc_html_e('Custom Button', 'appfolio-listifier-free'); ?></strong>
                                            <p class="description" style="margin: 8px 0 0 24px;">
                                                <?php esc_html_e('Display a custom contact button with your own URL and text.', 'appfolio-listifier-free'); ?>
                                            </p>
                                        </label>
                                        <label style="display: block; padding: 15px; background: <?php echo $button_type === 'whatsapp' ? '#f0fff4' : '#f8f9fa'; ?>; border: 2px solid <?php echo $button_type === 'whatsapp' ? '#25d366' : '#e9ecef'; ?>; border-radius: 8px; cursor: pointer;">
                                            <input type="radio" 
                                                   name="afsc_button_type" 
                                                   value="whatsapp"
                                                   <?php checked($button_type, 'whatsapp'); ?>
                                                   style="margin-right: 10px;">
                                            <span style="color: #25d366; font-weight: bold;">
                                                <span class="dashicons dashicons-whatsapp" style="font-size: 18px; vertical-align: middle;"></span>
                                                <?php esc_html_e('WhatsApp Button', 'appfolio-listifier-free'); ?>
                                            </span>
                                            <p class="description" style="margin: 8px 0 0 24px;">
                                                <?php esc_html_e('Display a WhatsApp button that opens a chat with property details pre-filled.', 'appfolio-listifier-free'); ?>
                                            </p>
                                        </label>
                                    </fieldset>
                                </td>
                            </tr>
                        </table>
                        
                        <!-- Custom Button Settings -->
                        <div id="afsc-custom-button-settings" class="afsc-button-settings" style="<?php echo $button_type !== 'custom' ? 'display:none;' : ''; ?>">
                            <h3 style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e9ecef;">
                                <span class="dashicons dashicons-admin-links" style="color: #598fcd;"></span>
                                <?php esc_html_e('Custom Button Settings', 'appfolio-listifier-free'); ?>
                            </h3>
                            <table class="form-table">
                                <tr>
                                    <th scope="row">
                                        <label for="afsc_custom_contact_text"><?php esc_html_e('Button Text', 'appfolio-listifier-free'); ?></label>
                                    </th>
                                    <td>
                                        <input type="text" 
                                               name="afsc_custom_contact_text" 
                                               id="afsc_custom_contact_text" 
                                               class="regular-text" 
                                               placeholder="Contact Us"
                                               value="<?php echo esc_attr($custom_contact_text); ?>">
                                        <p class="description">
                                            <?php esc_html_e('Text displayed on the button (default: "Contact Us")', 'appfolio-listifier-free'); ?>
                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <label for="afsc_custom_contact_url"><?php esc_html_e('Button URL', 'appfolio-listifier-free'); ?></label>
                                    </th>
                                    <td>
                                        <input type="text" 
                                               name="afsc_custom_contact_url" 
                                               id="afsc_custom_contact_url" 
                                               class="regular-text" 
                                               placeholder="https://yoursite.com/contact or tel:+1234567890"
                                               value="<?php echo esc_attr($custom_contact_url); ?>">
                                        <p class="description">
                                            <?php esc_html_e('URL for the button. Supports https://, tel:, mailto: formats. Leave empty to use the default AppFolio contact link.', 'appfolio-listifier-free'); ?>
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        
                        <!-- WhatsApp Button Settings -->
                        <div id="afsc-whatsapp-button-settings" class="afsc-button-settings" style="<?php echo $button_type !== 'whatsapp' ? 'display:none;' : ''; ?>">
                            <h3 style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e9ecef;">
                                <span class="dashicons dashicons-whatsapp" style="color: #25d366;"></span>
                                <?php esc_html_e('WhatsApp Button Settings', 'appfolio-listifier-free'); ?>
                            </h3>
                            <table class="form-table">
                                <tr>
                                    <th scope="row">
                                        <label for="afsc_whatsapp_number"><?php esc_html_e('WhatsApp Number', 'appfolio-listifier-free'); ?></label>
                                    </th>
                                    <td>
                                        <input type="text" 
                                               name="afsc_whatsapp_number" 
                                               id="afsc_whatsapp_number" 
                                               class="regular-text" 
                                               placeholder="+1234567890"
                                               value="<?php echo esc_attr($whatsapp_number); ?>">
                                        <p class="description">
                                            <?php esc_html_e('Enter your WhatsApp number with country code (e.g., +1234567890). Do not include spaces or dashes.', 'appfolio-listifier-free'); ?>
                                        </p>
                                    </td>
                                </tr>
                            </table>
                            
                            <div style="background: #f0fff4; border: 1px solid #25d366; border-radius: 8px; padding: 20px; margin-top: 20px;">
                                <h4 style="margin: 0 0 10px; color: #128c7e;">
                                    <span class="dashicons dashicons-visibility"></span> <?php esc_html_e('Message Preview', 'appfolio-listifier-free'); ?>
                                </h4>
                                <p style="margin: 0 0 10px; color: #666; font-size: 13px;">
                                    <?php esc_html_e("When visitors click the WhatsApp button, they'll see a pre-filled message like this:", 'appfolio-listifier-free'); ?>
                                </p>
                                <div style="background: #fff; border-radius: 8px; padding: 15px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 14px; color: #333; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                                    <p style="margin: 0 0 8px;">Hi there</p>
                                    <p style="margin: 0 0 8px;">I am interested in:</p>
                                    <p style="margin: 0 0 5px;"><strong>123 Example Street, Apt 4</strong></p>
                                    <p style="margin: 0 0 8px; color: #25d366; font-weight: 600;">$1,500/mo</p>
                                    <p style="margin: 0; color: #598fcd; word-break: break-all;">https://yoursite.com/listing/123</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Shortcode Tab -->
                <div id="shortcode" class="afsc-tab-content">
                    <div class="afsc-card">
                        <h2><?php esc_html_e('Shortcode Usage', 'appfolio-listifier-free'); ?></h2>
                        <p><?php esc_html_e('Use this shortcode to display your AppFolio listings anywhere on your site.', 'appfolio-listifier-free'); ?></p>
                        <code class="afsc-shortcode">[afsc_listings]</code>
                        
                        <h3 style="margin-top: 20px;"><?php esc_html_e('Options', 'appfolio-listifier-free'); ?></h3>
                        <table class="widefat">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('Attribute', 'appfolio-listifier-free'); ?></th>
                                    <th><?php esc_html_e('Description', 'appfolio-listifier-free'); ?></th>
                                    <th><?php esc_html_e('Default', 'appfolio-listifier-free'); ?></th>
                                    <th><?php esc_html_e('Example', 'appfolio-listifier-free'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><code>limit</code></td>
                                    <td><?php esc_html_e('Number of listings to show (1-6)', 'appfolio-listifier-free'); ?></td>
                                    <td>6</td>
                                    <td><code>[afsc_listings limit="4"]</code></td>
                                </tr>
                                <tr>
                                    <td><code>show_filters</code></td>
                                    <td><?php esc_html_e('Show/hide filter bar', 'appfolio-listifier-free'); ?></td>
                                    <td>true</td>
                                    <td><code>[afsc_listings show_filters="false"]</code></td>
                                </tr>
                                <tr>
                                    <td><code>columns</code></td>
                                    <td><?php esc_html_e('Number of columns (1-4)', 'appfolio-listifier-free'); ?></td>
                                    <td>3</td>
                                    <td><code>[afsc_listings columns="2"]</code></td>
                                </tr>
                                <tr>
                                    <td><code>mode</code></td>
                                    <td><?php esc_html_e('Display mode (modern/iframe)', 'appfolio-listifier-free'); ?></td>
                                    <td><?php esc_html_e('From settings', 'appfolio-listifier-free'); ?></td>
                                    <td><code>[afsc_listings mode="iframe"]</code></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="afsc-card" style="margin-top: 20px;">
                        <h3 style="margin-top: 0;">
                            <span class="dashicons dashicons-lightbulb" style="color: #598fcd;"></span>
                            <?php esc_html_e('Tips', 'appfolio-listifier-free'); ?>
                        </h3>
                        <ul style="margin: 0;">
                            <li><?php esc_html_e('Use a full-width page template for best results', 'appfolio-listifier-free'); ?></li>
                            <li><?php esc_html_e('The plugin automatically handles mobile responsiveness', 'appfolio-listifier-free'); ?></li>
                            <li><?php esc_html_e('Listings are fetched directly from AppFolio in real-time', 'appfolio-listifier-free'); ?></li>
                            <li><?php esc_html_e('Combine shortcodes with page builders like Elementor or Gutenberg', 'appfolio-listifier-free'); ?></li>
                        </ul>
                    </div>
                </div>

                <!-- Upgrade tab: admin-only commercial link (WordPress.org–friendly; not shown on the public site). -->
                <div id="upgrade" class="afsc-tab-content">
                    <div class="afsc-card afsc-upgrade-hero">
                        <div class="afsc-upgrade-hero-inner">
                            <div class="afsc-upgrade-icon" aria-hidden="true">
                                <span class="dashicons dashicons-star-filled"></span>
                            </div>
                            <div class="afsc-upgrade-hero-text">
                                <h2 class="afsc-upgrade-title"><?php esc_html_e('AppFolio Listifier Pro', 'appfolio-listifier-free'); ?></h2>
                                <p class="afsc-upgrade-tagline"><?php esc_html_e('Unlock unlimited listings and premium features', 'appfolio-listifier-free'); ?></p>
                            </div>
                        </div>
                        <div class="afsc-upgrade-notice" role="status">
                            <span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
                            <div>
                                <strong><?php esc_html_e('Free version', 'appfolio-listifier-free'); ?></strong>
                                <p><?php esc_html_e('You are using the free version with limited features (max 6 listings).', 'appfolio-listifier-free'); ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="afsc-upgrade-compare">
                        <div class="afsc-upgrade-col afsc-upgrade-col-free">
                            <h3><?php esc_html_e('Free version', 'appfolio-listifier-free'); ?></h3>
                            <ul class="afsc-upgrade-list">
                                <li class="afsc-yes"><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e('Up to 6 listings', 'appfolio-listifier-free'); ?></li>
                                <li class="afsc-yes"><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e('Search filters', 'appfolio-listifier-free'); ?></li>
                                <li class="afsc-yes"><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e('Modern design', 'appfolio-listifier-free'); ?></li>
                                <li class="afsc-no"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span> <?php esc_html_e('No slider / carousel', 'appfolio-listifier-free'); ?></li>
                                <li class="afsc-no"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span> <?php esc_html_e('No Google Maps', 'appfolio-listifier-free'); ?></li>
                            </ul>
                        </div>
                        <div class="afsc-upgrade-col afsc-upgrade-col-pro">
                            <span class="afsc-upgrade-badge"><?php esc_html_e('Recommended', 'appfolio-listifier-free'); ?></span>
                            <h3><?php esc_html_e('Pro version', 'appfolio-listifier-free'); ?> <span class="afsc-upgrade-sub"><?php esc_html_e('(includes everything in Free)', 'appfolio-listifier-free'); ?></span></h3>
                            <ul class="afsc-upgrade-list">
                                <li class="afsc-yes"><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e('Unlimited listings', 'appfolio-listifier-free'); ?></li>
                                <li class="afsc-yes"><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e('Slider / carousel', 'appfolio-listifier-free'); ?></li>
                                <li class="afsc-yes"><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e('Google Maps integration', 'appfolio-listifier-free'); ?></li>
                                <li class="afsc-yes"><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e('Priority support', 'appfolio-listifier-free'); ?></li>
                                <li class="afsc-yes"><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e('Lifetime updates', 'appfolio-listifier-free'); ?></li>
                            </ul>
                            <p class="afsc-upgrade-cta-wrap">
                                <a href="<?php echo esc_url(AFSC_PRO_UPGRADE_URL); ?>" class="button button-primary button-hero afsc-upgrade-cta" target="_blank" rel="noopener noreferrer">
                                    <?php esc_html_e('Get AppFolio Listifier Pro', 'appfolio-listifier-free'); ?>
                                </a>
                            </p>
                            <p class="afsc-upgrade-legal">
                                <?php esc_html_e('Opens the secure checkout on our seller page (Lemon Squeezy). No personal data is sent from WordPress except what you enter at checkout.', 'appfolio-listifier-free'); ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- About Tab -->
                <div id="about" class="afsc-tab-content">
                    <div class="afsc-card afsc-about-card">
                        <div class="afsc-about-header">
                            <div class="afsc-about-logo">
                                <span class="dashicons dashicons-building"></span>
                            </div>
                            <div class="afsc-about-title">
                                <h2><?php esc_html_e('Appfolio Listifier Free', 'appfolio-listifier-free'); ?></h2>
                                <span class="afsc-about-version"><?php
                                echo esc_html(
                                    sprintf(
                                        /* translators: %s: plugin version number. */
                                        __('Version %s', 'appfolio-listifier-free'),
                                        AFSC_VERSION
                                    )
                                );
                                ?></span>
                            </div>
                        </div>
                        
                        <p class="afsc-about-desc">
                            <?php esc_html_e('Display your AppFolio property listings in a beautiful, customizable way with modern design, filters, and iframe fallback support.', 'appfolio-listifier-free'); ?>
                        </p>
                        
                        <div class="afsc-about-features">
                            <h3><?php esc_html_e('Features', 'appfolio-listifier-free'); ?></h3>
                            <ul>
                                <li><i class="dashicons dashicons-yes"></i> <?php esc_html_e('Modern responsive design', 'appfolio-listifier-free'); ?></li>
                                <li><i class="dashicons dashicons-yes"></i> <?php esc_html_e('Advanced filtering', 'appfolio-listifier-free'); ?></li>
                                <li><i class="dashicons dashicons-yes"></i> <?php esc_html_e('Pagination & infinite scroll', 'appfolio-listifier-free'); ?></li>
                                <li><i class="dashicons dashicons-yes"></i> <?php esc_html_e('Custom CSS support', 'appfolio-listifier-free'); ?></li>
                                <li><i class="dashicons dashicons-yes"></i> <?php esc_html_e('Iframe fallback mode', 'appfolio-listifier-free'); ?></li>
                                <li><i class="dashicons dashicons-yes"></i> <?php esc_html_e('Color customization', 'appfolio-listifier-free'); ?></li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="afsc-card" style="margin-top: 20px;">
                        <h2><?php esc_html_e('Developer Information', 'appfolio-listifier-free'); ?></h2>
                        
                        <div class="afsc-about-info">
                            <div class="afsc-about-row">
                                <div class="afsc-about-label">
                                    <i class="dashicons dashicons-building"></i> <?php esc_html_e('Company', 'appfolio-listifier-free'); ?>
                                </div>
                                <div class="afsc-about-value">
                                    <strong>Appfolio Listifier</strong>
                                </div>
                            </div>
                            
                            <div class="afsc-about-row">
                                <div class="afsc-about-label">
                                    <i class="dashicons dashicons-admin-site-alt3"></i> <?php esc_html_e('Website', 'appfolio-listifier-free'); ?>
                                </div>
                                <div class="afsc-about-value">
                                    <a href="<?php echo esc_url(AFSC_PRO_UPGRADE_URL); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(wp_parse_url(AFSC_PRO_UPGRADE_URL, PHP_URL_HOST)); ?></a>
                                </div>
                            </div>
                            
                            <div class="afsc-about-row">
                                <div class="afsc-about-label">
                                    <i class="dashicons dashicons-email"></i> <?php esc_html_e('Support', 'appfolio-listifier-free'); ?>
                                </div>
                                <div class="afsc-about-value">
                                    <a href="mailto:webexpert9923@gmail.com">webexpert9923@gmail.com</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <p class="submit afsc-settings-submit">
                    <input type="submit" 
                           name="afsc_settings_submit" 
                           class="button button-primary button-large" 
                           value="<?php esc_attr_e('Save Settings', 'appfolio-listifier-free'); ?>">
                </p>
            </form>
        </div>

        <script>
        jQuery(document).ready(function($) {
            // Tab switching
            $('.afsc-tab').on('click', function(e) {
                e.preventDefault();
                var tab = $(this).data('tab');
                
                $('.afsc-tab').removeClass('active');
                $(this).addClass('active');
                
                $('.afsc-tab-content').removeClass('active');
                $('#' + tab).addClass('active');
                
                if (tab === 'upgrade') {
                    $('.afsc-settings-submit').hide();
                } else {
                    $('.afsc-settings-submit').show();
                }
                
                history.replaceState(null, null, '#' + tab);
            });
            
            // Handle URL hash
            if (window.location.hash) {
                var hash = window.location.hash.substring(1);
                if ($('.afsc-tab[data-tab="' + hash + '"]').length) {
                    $('.afsc-tab').removeClass('active');
                    $('.afsc-tab[data-tab="' + hash + '"]').addClass('active');
                    $('.afsc-tab-content').removeClass('active');
                    $('#' + hash).addClass('active');
                    if (hash === 'upgrade') {
                        $('.afsc-settings-submit').hide();
                    } else {
                        $('.afsc-settings-submit').show();
                    }
                }
            }
            
            // Color picker
            if ($.fn.wpColorPicker) {
                $('.afsc-color-picker').wpColorPicker();
            }
            
            // Show/hide filter options
            $('#afsc_show_filters').on('change', function() {
                if ($(this).is(':checked')) {
                    $('.afsc-filter-options').slideDown();
                } else {
                    $('.afsc-filter-options').slideUp();
                }
            });
            
            // Button type toggle
            $('input[name="afsc_button_type"]').on('change', function() {
                var buttonType = $(this).val();
                
                // Update styling
                $('input[name="afsc_button_type"]').each(function() {
                    var $label = $(this).closest('label');
                    if ($(this).val() === buttonType) {
                        if (buttonType === 'custom') {
                            $label.css({'background': '#f0f7ff', 'border-color': '#598fcd'});
                        } else {
                            $label.css({'background': '#f0fff4', 'border-color': '#25d366'});
                        }
                    } else {
                        $label.css({'background': '#f8f9fa', 'border-color': '#e9ecef'});
                    }
                });
                
                // Show/hide settings
                if (buttonType === 'custom') {
                    $('#afsc-whatsapp-button-settings').slideUp(200);
                    $('#afsc-custom-button-settings').slideDown(200);
                } else {
                    $('#afsc-custom-button-settings').slideUp(200);
                    $('#afsc-whatsapp-button-settings').slideDown(200);
                }
            });
        });
        </script>
        <?php
    }
}
