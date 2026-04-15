jQuery(document).ready(function($) {
    'use strict';

    // Initialize color pickers
    if ($.fn.wpColorPicker) {
        $('.afsc-color-picker').wpColorPicker();
    }

    // Tab switching
    $('.afsc-tab').on('click', function(e) {
        e.preventDefault();
        
        const tab = $(this).data('tab');
        
        $('.afsc-tab').removeClass('active');
        $(this).addClass('active');
        
        $('.afsc-tab-content').removeClass('active');
        $('#' + tab).addClass('active');

        // Update URL hash
        if (history.pushState) {
            history.pushState(null, null, '#' + tab);
        }
    });

    // Handle URL hash on page load
    const hash = window.location.hash.substring(1);
    if (hash && $('[data-tab="' + hash + '"]').length) {
        $('[data-tab="' + hash + '"]').trigger('click');
    }

    // Copy shortcode to clipboard
    $(document).on('click', '.afsc-shortcode', function() {
        const text = $(this).text();
        
        navigator.clipboard.writeText(text).then(function() {
            const $el = $(this);
            const originalText = $el.text();
            $el.text('Copied!');
            setTimeout(function() {
                $el.text(originalText);
            }, 2000);
        }.bind(this)).catch(function(err) {
            console.error('Failed to copy:', err);
        });
    });

    // URL validation
    $('#afsc_appfolio_url').on('blur', function() {
        const url = $(this).val().trim();
        
        if (url && !url.includes('appfolio.com')) {
            $(this).css('border-color', '#dc3545');
            if (!$(this).next('.afsc-error-msg').length) {
                $(this).after('<p class="afsc-error-msg" style="color: #dc3545; margin-top: 5px;">This doesn\'t look like a valid AppFolio URL</p>');
            }
        } else {
            $(this).css('border-color', '');
            $(this).next('.afsc-error-msg').remove();
        }
    });

    // Settings form validation
    $('form').on('submit', function(e) {
        const url = $('#afsc_appfolio_url').val().trim();
        
        if (!url) {
            e.preventDefault();
            alert('Please enter your AppFolio URL');
            $('#afsc_appfolio_url').focus();
            return false;
        }
    });
});
