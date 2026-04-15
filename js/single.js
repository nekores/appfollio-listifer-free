jQuery(document).ready(function($) {
    'use strict';

    // Keyboard navigation for gallery
    $(document).on('keydown', function(e) {
        if (!$('.afsc-single-wrapper').is(':visible')) return;

        if (e.key === 'ArrowLeft') {
            if (typeof afscGalleryNav === 'function') {
                afscGalleryNav(-1);
            }
        } else if (e.key === 'ArrowRight') {
            if (typeof afscGalleryNav === 'function') {
                afscGalleryNav(1);
            }
        } else if (e.key === 'Escape') {
            $('.afsc-btn-back').trigger('click');
        }
    });

    // Touch swipe support for gallery
    let touchStartX = 0;
    let touchEndX = 0;

    $(document).on('touchstart', '.afsc-gallery', function(e) {
        touchStartX = e.originalEvent.touches[0].screenX;
    });

    $(document).on('touchend', '.afsc-gallery', function(e) {
        touchEndX = e.originalEvent.changedTouches[0].screenX;
        handleSwipe();
    });

    function handleSwipe() {
        const threshold = 50;
        const diff = touchStartX - touchEndX;

        if (Math.abs(diff) > threshold) {
            if (diff > 0) {
                // Swipe left - next slide
                if (typeof afscGalleryNav === 'function') {
                    afscGalleryNav(1);
                }
            } else {
                // Swipe right - previous slide
                if (typeof afscGalleryNav === 'function') {
                    afscGalleryNav(-1);
                }
            }
        }
    }

    // Image lightbox
    $(document).on('click', '.afsc-slide img', function() {
        const src = $(this).data('href') || $(this).attr('src');
        
        if (src.includes('youtube')) {
            // Open YouTube video
            window.open(src, '_blank');
            return;
        }

        // Create lightbox
        const $lightbox = $(`
            <div class="afsc-lightbox">
                <span class="afsc-lightbox-close">&times;</span>
                <img src="${src}" alt="Full size image">
            </div>
        `);

        $('body').append($lightbox);
        $('body').css('overflow', 'hidden');

        // Close lightbox
        $lightbox.on('click', function(e) {
            if (e.target === this || $(e.target).hasClass('afsc-lightbox-close')) {
                $lightbox.remove();
                $('body').css('overflow', '');
            }
        });

        // Close on escape
        $(document).one('keydown.lightbox', function(e) {
            if (e.key === 'Escape') {
                $lightbox.remove();
                $('body').css('overflow', '');
            }
        });
    });

    // Scroll to top when viewing single listing
    $(document).on('click', '.afsc-listing-image, .afsc-btn-details', function() {
        $('html, body').animate({ scrollTop: 0 }, 300);
    });

    // WhatsApp button click handler
    $(document).on('click', '.afsc-whatsapp-btn', function(e) {
        e.preventDefault();
        
        var $btn = $(this);
        var whatsappNumber = $btn.data('whatsapp');
        var propertyName = $btn.data('property-name');
        var propertyRent = $btn.data('property-rent');
        
        // Get the current property URL from the single listing wrapper
        var propertyUrl = window.location.href;
        var $singleListing = $btn.closest('.afsc-single-listing');
        if ($singleListing.length && $singleListing.data('url')) {
            propertyUrl = $singleListing.data('url');
        }
        
        // Build the WhatsApp message
        var message = "Hi there\n\nI am interested in:\n*" + propertyName + "*\n" + propertyRent + "\n" + propertyUrl + "\n\nThanks";
        
        // Encode the message for URL
        var encodedMessage = encodeURIComponent(message);
        
        // Clean the phone number (remove any non-numeric characters except +)
        var cleanNumber = whatsappNumber.replace(/[^0-9+]/g, '');
        // Remove the + if present, WhatsApp API needs just the number
        if (cleanNumber.startsWith('+')) {
            cleanNumber = cleanNumber.substring(1);
        }
        
        // Build WhatsApp URL - works on both desktop and mobile
        var whatsappUrl = 'https://wa.me/' + cleanNumber + '?text=' + encodedMessage;
        
        // Open WhatsApp in new tab/window
        window.open(whatsappUrl, '_blank');
    });
});
