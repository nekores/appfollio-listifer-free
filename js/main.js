jQuery(document).ready(function($) {
    'use strict';

    // Share buttons functionality
    $(document).on('click', '.afsc-share', function(e) {
        e.preventDefault();
        
        const site = $(this).data('site');
        const $listing = $(this).closest('.afsc-single-listing');
        const url = $listing.data('url') || window.location.href;
        const title = $listing.data('name') || document.title;
        
        let shareUrl = '';

        switch (site) {
            case 'facebook':
                shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}`;
                window.open(shareUrl, '_blank', 'width=600,height=400');
                break;
            case 'twitter':
                shareUrl = `https://twitter.com/share?url=${encodeURIComponent(url)}&text=${encodeURIComponent(title)}`;
                window.open(shareUrl, '_blank', 'width=600,height=400');
                break;
            case 'pinterest':
                shareUrl = `https://pinterest.com/pin/create/button/?url=${encodeURIComponent(url)}&description=${encodeURIComponent(title)}`;
                window.open(shareUrl, '_blank', 'width=600,height=400');
                break;
            case 'email':
                window.location.href = `mailto:?subject=${encodeURIComponent(title)}&body=${encodeURIComponent('Check out this property: ' + url)}`;
                break;
            case 'copy':
                navigator.clipboard.writeText(url).then(function() {
                    const $btn = $(e.currentTarget);
                    const originalHtml = $btn.html();
                    $btn.html('<i class="fas fa-check"></i>');
                    setTimeout(function() {
                        $btn.html(originalHtml);
                    }, 2000);
                }).catch(function(err) {
                    console.error('Failed to copy link:', err);
                    prompt('Copy this link:', url);
                });
                break;
        }
    });

    // Smooth scroll for anchor links
    $(document).on('click', 'a[href^="#"]', function(e) {
        const target = $(this.getAttribute('href'));
        if (target.length) {
            e.preventDefault();
            $('html, body').animate({
                scrollTop: target.offset().top - 100
            }, 500);
        }
    });

    // Lazy loading images fallback
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver(function(entries, observer) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                        img.classList.add('loaded');
                        observer.unobserve(img);
                    }
                }
            });
        });

        document.querySelectorAll('img[data-src]').forEach(function(img) {
            imageObserver.observe(img);
        });
    }
});
