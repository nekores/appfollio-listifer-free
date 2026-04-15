<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// AJAX handler for getting single listing details
add_action('wp_ajax_afsc_get_listing_detail', 'afsc_get_listing_detail');
add_action('wp_ajax_nopriv_afsc_get_listing_detail', 'afsc_get_listing_detail');

if (!function_exists('afsc_get_listing_detail')) {
    function afsc_get_listing_detail()
    {
        $response = array();

        // Verify nonce
        $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        if (empty($nonce) || !wp_verify_nonce($nonce, 'afsc_ajax_nonce')) {
            $response['error'] = 'Security check failed';
            wp_send_json_error($response);
            exit;
        }

        $listing_id = isset($_POST['listing_id']) ? sanitize_text_field(wp_unslash($_POST['listing_id'])) : '';
        $listing_name = isset($_POST['listing_name']) ? sanitize_text_field(wp_unslash($_POST['listing_name'])) : '';

        if (empty($listing_id)) {
            $response['error'] = 'Listing ID is required';
            wp_send_json_error($response);
            exit;
        }

        $base_url = get_option('afsc_appfolio_url');
        if (empty($base_url)) {
            $response['error'] = 'AppFolio URL not configured';
            wp_send_json_error($response);
            exit;
        }

        // Clean up the URL
        $base_url = rtrim(str_replace('/listings', '', $base_url), '/');
        $detail_url = $base_url . '/listings/detail/' . $listing_id;

        // Fetch the listing page
        $http_response = wp_remote_get($detail_url, array(
            'timeout' => 30,
            'headers' => array(
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.5',
            )
        ));

        if (is_wp_error($http_response)) {
            $response['error'] = 'Failed to fetch listing details';
            wp_send_json_error($response);
            exit;
        }

        $html_content = wp_remote_retrieve_body($http_response);
        $html = new simple_html_dom();
        $html->load($html_content);

        if (!$html || !$html->root) {
            $response['error'] = 'Failed to parse listing page';
            wp_send_json_error($response);
            exit;
        }

        // Extract listing data
        $listing_images = array();
        $beds = $baths = 'N/A';
        $area = $availability = $rent_price = $description = $title = '';
        $address_link = $apply_link = $contact_link = $schedule_link = '';
        $phone = '';

        // Get gallery images
        $main_gallery = $html->find('main .gallery', 0);
        if ($main_gallery) {
            $gallery_images = $main_gallery->find('a.swipebox');
            if ($gallery_images) {
                foreach ($gallery_images as $img) {
                    $href = $img->{'href'};
                    $style = $img->{'style'};
                    $img_url = '';

                    if ($style) {
                        if (preg_match('/url\(([^)]+)\)/', $style, $matches)) {
                            $img_url = trim($matches[1], '"\'');
                        }
                    } else {
                        $img_el = $img->find('img', 0);
                        if ($img_el) {
                            $img_url = $img_el->{'src'};
                        }
                    }

                    if ($href && $img_url) {
                        $listing_images[] = array(
                            'href' => $href,
                            'thumb' => $img_url
                        );
                    }
                }
            }

            // Hidden extra images
            $extra_imgs = $html->find('div[style="display:none"] a.swipebox');
            if ($extra_imgs) {
                foreach ($extra_imgs as $img) {
                    $img_el = $img->find('img', 0);
                    if ($img_el) {
                        $listing_images[] = array(
                            'href' => $img->{'href'},
                            'thumb' => $img_el->{'src'}
                        );
                    }
                }
            }
        }

        // Get beds and baths from rent banner
        $rent_banner = $html->find('.rent-banner', 0);
        if ($rent_banner) {
            $bed_bath_el = $rent_banner->find('.u-float-right .rent-banner__text', 0);
            if ($bed_bath_el) {
                $bed_bath_text = $bed_bath_el->innertext;
                $parts = explode('/', $bed_bath_text);
                if (count($parts) >= 2) {
                    $beds = trim(str_replace('bd', ' Bed', $parts[0]));
                    $baths = trim(str_replace('ba', ' Bath', $parts[1]));
                }
            }
        }

        // Get listing details
        $listing_detail = $html->find('.listing-detail', 0);
        if ($listing_detail) {
            $body = $listing_detail->find('.listing-detail__body', 0);
            if ($body) {
                // Address link
                $address_el = $body->find('.header .js-show-title a', 0);
                if ($address_el) {
                    $address_link = $address_el->href;
                }

                // Summary (area, availability)
                $summary_el = $body->find('.header .header__summary', 0);
                if ($summary_el) {
                    $summary = $summary_el->innertext;
                    $summary_parts = explode('|', $summary);
                    if (count($summary_parts) >= 1) {
                        if (strpos($summary_parts[0], 'Sq.') !== false) {
                            $area = trim($summary_parts[0]);
                        }
                    }
                    if (count($summary_parts) >= 2) {
                        $availability = trim($summary_parts[1]);
                    }
                }

                // Title
                $title_el = $body->find('.listing-detail__title', 0);
                if ($title_el) {
                    $title = trim($title_el->innertext);
                }

                // Description
                $desc_el = $body->find('.listing-detail__description', 0);
                if ($desc_el) {
                    $description = $desc_el->innertext;
                }
            }

            // Sidebar info
            $sidebar = $listing_detail->find('.sidebar', 0);
            if ($sidebar) {
                // Rent price
                $rent_el = $sidebar->find('h2', 0);
                if ($rent_el) {
                    $rent_price = trim($rent_el->innertext);
                }

                // Buttons
                $buttons = $sidebar->find('.foot-button', 0);
                if ($buttons) {
                    $apply_el = $buttons->find('.btn-warning', 0);
                    if ($apply_el) {
                        $apply_link = $base_url . $apply_el->{'href'};
                    }

                    $contact_el = $buttons->find('.btn-secondary', 0);
                    if ($contact_el) {
                        $contact_link = $base_url . $contact_el->{'href'};
                    }
                }

                // Phone
                $phone_el = $sidebar->find('.u-pad-bl', 0);
                if ($phone_el) {
                    $phone_html = $phone_el->innertext;
                    $phone_html = preg_replace('#<a[^>]*>.*?</a>#s', '', $phone_html);
                    $phone = wp_strip_all_tags($phone_html);
                }
            }
        }

        // Schedule showing link
        $schedule_link = $base_url . '/listings/showings/new?listable_uid=' . $listing_id;

        // Button type setting
        $button_type = get_option('afsc_button_type', 'custom');
        $whatsapp_number = get_option('afsc_whatsapp_number', '');

        // Custom contact URL override
        $custom_contact = get_option('afsc_custom_contact_url');
        if (!empty($custom_contact)) {
            $contact_link = $custom_contact;
        }

        // Custom contact button text
        $custom_contact_text = get_option('afsc_custom_contact_text', '');
        $contact_button_text = !empty($custom_contact_text) ? $custom_contact_text : 'Contact Us';

        // Build HTML response
        $output = afsc_build_single_listing_html(array(
            'id' => $listing_id,
            'name' => $listing_name,
            'url' => $detail_url,
            'images' => $listing_images,
            'beds' => $beds,
            'baths' => $baths,
            'area' => $area,
            'availability' => $availability,
            'rent' => $rent_price,
            'title' => $title,
            'description' => $description,
            'address_link' => $address_link,
            'apply_link' => $apply_link,
            'contact_link' => $contact_link,
            'schedule_link' => $schedule_link,
            'phone' => $phone,
            'base_url' => $base_url,
            'contact_button_text' => $contact_button_text,
            'button_type' => $button_type,
            'whatsapp_number' => $whatsapp_number
        ));

        $response['html'] = $output;
        wp_send_json_success($response);
        exit;
    }
}

if (!function_exists('afsc_build_single_listing_html')) {
    function afsc_build_single_listing_html($data)
    {
        $html = '';

        // Back button
        $html .= '<div class="afsc-back-btn">
            <a href="javascript:void(0)" class="afsc-btn afsc-btn-back">
                <i class="fas fa-arrow-left"></i> All Listings
            </a>
        </div>';

        $html .= '<div class="afsc-single-listing" data-url="' . esc_attr($data['url']) . '" data-name="' . esc_attr($data['name']) . '">';

        // Left column - Gallery
        $html .= '<div class="afsc-single-left">';

        if (!empty($data['images'])) {
            $html .= '<div class="afsc-gallery">';
            $total = count($data['images']);

            foreach ($data['images'] as $i => $img) {
                $is_video = strpos($img['href'], 'youtube') !== false;
                $display_src = $is_video ? $img['thumb'] : $img['href'];

                $html .= '<div class="afsc-slide" style="' . ($i === 0 ? '' : 'display:none;') . '">
                    <span class="afsc-slide-count">' . ($i + 1) . ' / ' . $total . '</span>
                    <img src="' . esc_url($display_src) . '" data-href="' . esc_url($img['href']) . '">
                </div>';
            }

            $html .= '<a class="afsc-gallery-prev" onclick="afscGalleryNav(-1)">
                <i class="fas fa-chevron-left"></i>
            </a>
            <a class="afsc-gallery-next" onclick="afscGalleryNav(1)">
                <i class="fas fa-chevron-right"></i>
            </a>';

            // Thumbnails
            $html .= '<div class="afsc-thumbnails">';
            foreach ($data['images'] as $i => $img) {
                $html .= '<img src="' . esc_url($img['thumb']) . '" class="afsc-thumb' . ($i === 0 ? ' active' : '') . '" onclick="afscGalleryGoTo(' . $i . ')">';
            }
            $html .= '</div>';

            $html .= '</div>';
        }

        $html .= '</div>';

        // Right column - Details
        $html .= '<div class="afsc-single-right">';

        // Header
        $html .= '<div class="afsc-single-header">';
        $html .= '<div class="afsc-single-info">';
        $html .= '<h2 class="afsc-single-address">' . esc_html($data['name']) . '</h2>';

        if (!empty($data['address_link'])) {
            $html .= '<a href="' . esc_url($data['address_link']) . '" target="_blank" class="afsc-map-link">
                <i class="fas fa-map-marker-alt"></i> View on Map
            </a>';
        }

        $html .= '<div class="afsc-single-specs">';
        $html .= '<span><i class="fas fa-bed"></i> ' . esc_html($data['beds']) . '</span>';
        $html .= '<span><i class="fas fa-bath"></i> ' . esc_html($data['baths']) . '</span>';
        if (!empty($data['area'])) {
            $html .= '<span><i class="fas fa-vector-square"></i> ' . esc_html($data['area']) . '</span>';
        }
        $html .= '</div>';
        $html .= '</div>';

        $html .= '<div class="afsc-single-pricing">';
        $html .= '<div class="afsc-single-rent">' . esc_html($data['rent']) . '</div>';

        if (!empty($data['availability'])) {
            $is_now = stripos($data['availability'], 'Now') !== false;
            $html .= '<div class="afsc-single-avail' . ($is_now ? ' available-now' : '') . '">';
            if ($is_now) {
                $html .= '<i class="fas fa-check-circle"></i> ';
            }
            $html .= esc_html($data['availability']) . '</div>';
        }

        if (!empty($data['phone'])) {
            $phone_clean = preg_replace('/[^0-9+]/', '', $data['phone']);
            $html .= '<a href="tel:' . esc_attr($phone_clean) . '" class="afsc-phone-link">
                <i class="fas fa-phone"></i> ' . esc_html(trim($data['phone'])) . '
            </a>';
        }

        $html .= '</div>';
        $html .= '</div>';

        // Description
        if (!empty($data['title'])) {
            $html .= '<h3 class="afsc-single-title">' . esc_html($data['title']) . '</h3>';
        }

        if (!empty($data['description'])) {
            $html .= '<div class="afsc-single-desc">' . wp_kses_post($data['description']) . '</div>';
        }

        // Action buttons
        $html .= '<div class="afsc-single-actions">';

        if (!empty($data['schedule_link'])) {
            $html .= '<a href="' . esc_url($data['schedule_link']) . '" target="_blank" class="afsc-btn afsc-btn-primary">
                <i class="fas fa-calendar-alt"></i> Schedule Showing
            </a>';
        }

        if (!empty($data['apply_link'])) {
            $html .= '<a href="' . esc_url($data['apply_link']) . '" target="_blank" class="afsc-btn afsc-btn-primary">
                <i class="fas fa-file-alt"></i> Apply Now
            </a>';
        }

        // Button type - WhatsApp or Custom
        $button_type = isset($data['button_type']) ? $data['button_type'] : 'custom';
        $whatsapp_number = isset($data['whatsapp_number']) ? $data['whatsapp_number'] : '';

        if ($button_type === 'whatsapp' && !empty($whatsapp_number)) {
            // WhatsApp button - create message with property details
            $property_name = isset($data['name']) ? $data['name'] : '';
            $property_rent = isset($data['rent']) ? $data['rent'] : '';
            $property_url = isset($data['url']) ? $data['url'] : '';
            
            // Store data attributes for JavaScript to build dynamic URL
            $html .= '<a href="#" class="afsc-btn afsc-btn-whatsapp afsc-whatsapp-btn" 
                data-whatsapp="' . esc_attr($whatsapp_number) . '"
                data-property-name="' . esc_attr($property_name) . '"
                data-property-rent="' . esc_attr($property_rent) . '"
                style="background: #25d366; border-color: #25d366;">
                <i class="fab fa-whatsapp"></i> WhatsApp
            </a>';
        } elseif (!empty($data['contact_link'])) {
            $contact_text = isset($data['contact_button_text']) ? $data['contact_button_text'] : 'Contact Us';
            $html .= '<a href="' . esc_url($data['contact_link']) . '" target="_blank" class="afsc-btn afsc-btn-secondary">
                <i class="fas fa-envelope"></i> ' . esc_html($contact_text) . '
            </a>';
        }

        $html .= '</div>';

        // Share buttons
        $html .= '<div class="afsc-share-buttons">
            <span>Share:</span>
            <a href="#" class="afsc-share" data-site="facebook" title="Share on Facebook">
                <i class="fab fa-facebook-f"></i>
            </a>
            <a href="#" class="afsc-share" data-site="twitter" title="Share on Twitter">
                <i class="fab fa-x-twitter"></i>
            </a>
            <a href="#" class="afsc-share" data-site="pinterest" title="Share on Pinterest">
                <i class="fab fa-pinterest"></i>
            </a>
            <a href="#" class="afsc-share" data-site="email" title="Share via Email">
                <i class="fas fa-envelope"></i>
            </a>
            <a href="#" class="afsc-share" data-site="copy" title="Copy Link">
                <i class="fas fa-link"></i>
            </a>
        </div>';

        $html .= '</div>';
        $html .= '</div>';

        // Gallery navigation script
        $html .= '<script>
            var afscSlideIndex = 0;
            
            function afscGalleryNav(n) {
                var slides = document.querySelectorAll(".afsc-slide");
                var thumbs = document.querySelectorAll(".afsc-thumb");
                afscSlideIndex += n;
                if (afscSlideIndex >= slides.length) afscSlideIndex = 0;
                if (afscSlideIndex < 0) afscSlideIndex = slides.length - 1;
                afscShowSlide();
            }
            
            function afscGalleryGoTo(n) {
                afscSlideIndex = n;
                afscShowSlide();
            }
            
            function afscShowSlide() {
                var slides = document.querySelectorAll(".afsc-slide");
                var thumbs = document.querySelectorAll(".afsc-thumb");
                
                for (var i = 0; i < slides.length; i++) {
                    slides[i].style.display = "none";
                    thumbs[i].classList.remove("active");
                }
                
                slides[afscSlideIndex].style.display = "block";
                thumbs[afscSlideIndex].classList.add("active");
                
                // Scroll thumbnails into view
                var visibleThumbs = 5;
                var thumbContainer = document.querySelector(".afsc-thumbnails");
                if (thumbContainer && thumbs.length > visibleThumbs) {
                    var scrollPos = Math.max(0, afscSlideIndex - 2) * (thumbs[0].offsetWidth + 10);
                    thumbContainer.scrollLeft = scrollPos;
                }
            }
        </script>';

        return $html;
    }
}
