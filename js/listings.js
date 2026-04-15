jQuery(document).ready(function($) {
    'use strict';

    // Global variables
    let clientListingsUrl = afsc_obj.afsc_url;
    let pluginUrl = afsc_obj.plugin_url;
    let listingsLimit = typeof afsc_atts !== 'undefined' ? parseInt(afsc_atts.limit) : 0;
    let mapEnabled = typeof afsc_atts !== 'undefined' ? afsc_atts.map_enabled : false;
    let viewType = typeof afsc_atts !== 'undefined' ? afsc_atts.view_type : 'scroll';
    let itemsPerPage = typeof afsc_atts !== 'undefined' ? parseInt(afsc_atts.items_per_page) : 12;
    let loaderType = typeof afsc_atts !== 'undefined' ? afsc_atts.loader_type : 'skeleton';
    
    let allListings = [];
    let displayedListings = [];
    let currentPage = 1;
    let totalPages = 1;
    let isLoading = false;
    
    let map = null;
    let markers = [];
    let infoWindow = null;
    let geocoder = null;

    if (!clientListingsUrl) {
        console.error('AppFolio URL not configured');
        return;
    }

    // Clean up URL
    clientListingsUrl = clientListingsUrl.replace('/listings', '');
    if (clientListingsUrl.endsWith('/')) {
        clientListingsUrl = clientListingsUrl.slice(0, -1);
    }

    // Fetch listings HTML from AppFolio
    async function fetchListings() {
        try {
            const response = await fetch(clientListingsUrl + '/listings');
            if (!response.ok) throw new Error('Network response was not ok');
            return await response.text();
        } catch (error) {
            console.error('Error fetching listings:', error);
            return null;
        }
    }

    // Extract data from a single listing element
    function extractListingData(listing) {
        const data = {
            id: '',
            img: pluginUrl + 'images/placeholder.jpg',
            beds: 'N/A',
            baths: 'N/A',
            title: '',
            address: '',
            area: '',
            available: '',
            rent: '',
            description: '',
            applyLink: '',
            pets: false
        };

        const listingBody = listing.querySelector('.listing-item__body');
        const listingActions = listing.querySelector('.listing-item__actions');
        const listingImg = listing.querySelector('img.listing-item__image');

        // Get image
        if (listingImg) {
            data.img = listingImg.getAttribute('data-original') || listingImg.src;
        }

        if (listingBody) {
            // Get detail items
            const detailItems = listingBody.querySelectorAll('.detail-box__item');
            detailItems.forEach(item => {
                const label = item.querySelector('.detail-box__label');
                const value = item.querySelector('.detail-box__value');
                if (!label || !value) return;

                const labelText = label.innerText.trim();
                const valueText = value.innerText.trim();

                if (labelText === 'Bed / Bath') {
                    const parts = valueText.split('/');
                    if (parts.length >= 1) {
                        const bedPart = parts[0].trim();
                        if (bedPart.toLowerCase().includes('studio')) {
                            data.beds = 'Studio';
                        } else {
                            data.beds = bedPart.replace('bd', '').trim() + ' Bed';
                        }
                    }
                    if (parts.length >= 2) {
                        data.baths = parts[1].replace('ba', '').trim() + ' Bath';
                    }
                } else if (labelText === 'Square Feet') {
                    data.area = valueText;
                } else if (labelText === 'Available') {
                    data.available = valueText;
                } else if (labelText === 'RENT' || labelText === 'Rent') {
                    data.rent = valueText;
                }
            });

            // Title
            const titleEl = listingBody.querySelector('.js-listing-title a');
            if (titleEl) data.title = titleEl.innerText.trim();

            // Address
            const addressEl = listingBody.querySelector('.js-listing-address');
            if (addressEl) data.address = addressEl.innerText.trim();

            // Description
            const descEl = listingBody.querySelector('.js-listing-description');
            if (descEl) data.description = descEl.innerText.trim();

            // Pets
            const petEl = listingBody.querySelector('.js-listing-pet-policy');
            if (petEl) data.pets = true;
        }

        // Get listing ID and apply link
        if (listingActions) {
            const detailsLink = listingActions.querySelector('.js-link-to-detail');
            if (detailsLink) {
                const href = detailsLink.getAttribute('href');
                data.id = href.split('/').pop();
            }

            const applyLink = listingActions.querySelector('.js-listing-apply');
            if (applyLink) {
                let href = applyLink.getAttribute('href');
                if (href && !href.startsWith('http')) {
                    href = clientListingsUrl + href;
                }
                data.applyLink = href;
            }
        }

        return data;
    }

    // Format available text properly
    function formatAvailableText(available) {
        if (!available) return '';
        const text = available.trim().toLowerCase();
        if (text === 'now' || text === 'available' || text === 'available now') {
            return 'Available';
        }
        return 'Available ' + available;
    }

    // Generate HTML for a listing card
    function generateListingCard(data) {
        const bedsNum = data.beds.replace(/[^0-9]/g, '') || 0;
        const bathsNum = data.baths.replace(/[^0-9]/g, '') || 0;
        const rentNum = parseInt(data.rent.replace(/[^0-9]/g, '')) || 0;
        const petsAllowed = data.pets ? 'yes' : 'no';
        const availableText = formatAvailableText(data.available);

        return `
            <div class="afsc-listing-card" 
                 data-id="${data.id}"
                 data-beds="${bedsNum}"
                 data-baths="${bathsNum}"
                 data-rent="${rentNum}"
                 data-pets="${petsAllowed}">
                <div class="afsc-listing-image" style="cursor: pointer;">
                    <img src="${data.img}" alt="${data.address}" loading="lazy">
                    <span class="afsc-listing-rent">${data.rent}</span>
                    ${availableText ? `<span class="afsc-listing-available">${availableText}</span>` : ''}
                </div>
                <div class="afsc-listing-details">
                    ${data.title ? `<h4 class="afsc-listing-title">${data.title}</h4>` : ''}
                    <h3 class="afsc-listing-address">${data.address}</h3>
                    <div class="afsc-listing-specs">
                        <span class="afsc-spec" title="Bedrooms">
                            <i class="fas fa-bed"></i> ${data.beds}
                        </span>
                        <span class="afsc-spec" title="Bathrooms">
                            <i class="fas fa-bath"></i> ${data.baths}
                        </span>
                        ${data.area ? `
                        <span class="afsc-spec" title="Square Feet">
                            <i class="fas fa-vector-square"></i> ${data.area}
                        </span>` : ''}
                        <span class="afsc-spec afsc-pet-policy ${data.pets ? 'pets-allowed' : 'no-pets'}" data-tooltip="${data.pets ? 'Pets Allowed' : 'No Pets Allowed'}">
                            <i class="fas fa-paw"></i>
                            ${!data.pets ? '<i class="fas fa-times afsc-pet-cross"></i>' : ''}
                        </span>
                    </div>
                    <div class="afsc-listing-actions">
                        <a href="javascript:void(0)" class="afsc-btn afsc-btn-details">Details</a>
                        ${data.applyLink ? `<a href="${data.applyLink}" target="_blank" class="afsc-btn afsc-btn-apply">Apply</a>` : ''}
                    </div>
                </div>
            </div>
        `;
    }

    // Update rent filter options based on listings
    function updateRentFilters(listings) {
        const rents = listings.map(l => {
            return parseInt(l.rent.replace(/[^0-9]/g, '')) || 0;
        }).filter(r => r > 0);

        if (rents.length === 0) return;

        let minRent = Math.floor(Math.min(...rents) / 100) * 100;
        let maxRent = Math.ceil(Math.max(...rents) / 100) * 100;

        let options = '';
        for (let i = minRent; i <= maxRent; i += 100) {
            options += `<option value="${i}">$${i.toLocaleString()}</option>`;
        }

        $('.afsc-min-rent').html('<option value="">Min Rent</option>' + options);
        $('.afsc-max-rent').html('<option value="">Max Rent</option>' + options);
    }

    // Show loader based on type
    function showLoader() {
        if (loaderType === 'skeleton') {
            $('.afsc-loading-skeleton').show();
            $('.afsc-loading-circular').hide();
        } else {
            $('.afsc-loading-circular').show();
            $('.afsc-loading-skeleton').hide();
        }
    }

    // Hide all loaders
    function hideLoader() {
        $('.afsc-loading').hide();
    }

    // Load and display listings
    async function loadListings() {
        const $container = $('.afsc-listings-wrapper');
        const $noResults = $('.afsc-no-results');

        showLoader();
        $noResults.hide();
        $('.afsc-pagination').hide();
        $('.afsc-load-more').hide();

        const htmlContent = await fetchListings();
        if (!htmlContent) {
            hideLoader();
            $container.html('<p class="afsc-error">Failed to load listings. Please try again later.</p>');
            return;
        }

        const parser = new DOMParser();
        const doc = parser.parseFromString(htmlContent, 'text/html');
        const listingElements = doc.querySelectorAll('#result_container .listing-item');

        if (listingElements.length === 0) {
            hideLoader();
            $noResults.show();
            return;
        }

        // Extract all listings
        allListings = [];
        listingElements.forEach((el, index) => {
            // If listingsLimit is 0 or not set, include all listings
            if (listingsLimit > 0 && index >= listingsLimit) return;
            
            const data = extractListingData(el);
            allListings.push(data);
        });

        // Calculate total pages
        totalPages = Math.ceil(allListings.length / itemsPerPage);
        currentPage = 1;

        // Display first page
        displayListings(1, false);

        hideLoader();

        // Update filters
        updateRentFilters(allListings);

        // Setup pagination or infinite scroll
        setupPagination();

        // Initialize map if enabled
        if (mapEnabled && typeof google !== 'undefined') {
            initMap();
        }
    }

    // Display listings for a specific page
    function displayListings(page, append) {
        const $container = $('.afsc-listings-wrapper');
        const start = (page - 1) * itemsPerPage;
        const end = start + itemsPerPage;
        const pageListings = allListings.slice(start, end);

        if (pageListings.length === 0) return;

        let html = '';
        pageListings.forEach(data => {
            html += generateListingCard(data);
            displayedListings.push(data);
        });

        if (append) {
            $container.find('.afsc-listings-grid').append(html);
        } else {
            displayedListings = [...pageListings];
            $container.html('<div class="afsc-listings-grid">' + html + '</div>');
        }

        currentPage = page;
        updatePaginationState();
    }

    // Setup pagination or infinite scroll
    function setupPagination() {
        if (totalPages <= 1) {
            $('.afsc-pagination').hide();
            $('.afsc-load-more').hide();
            return;
        }

        if (viewType === 'pagination') {
            renderPagination();
            $('.afsc-pagination').show();
            $('.afsc-load-more').hide();
        } else {
            $('.afsc-pagination').hide();
            if (currentPage < totalPages) {
                $('.afsc-load-more').show();
            }
            setupInfiniteScroll();
        }
    }

    // Render pagination buttons
    function renderPagination() {
        let html = '<div class="afsc-pagination-inner">';
        
        // Previous button
        html += `<button class="afsc-page-btn afsc-page-prev" ${currentPage === 1 ? 'disabled' : ''}>
            <i class="fas fa-chevron-left"></i>
        </button>`;

        // Page numbers
        const maxVisible = 5;
        let startPage = Math.max(1, currentPage - Math.floor(maxVisible / 2));
        let endPage = Math.min(totalPages, startPage + maxVisible - 1);
        
        if (endPage - startPage < maxVisible - 1) {
            startPage = Math.max(1, endPage - maxVisible + 1);
        }

        if (startPage > 1) {
            html += `<button class="afsc-page-btn" data-page="1">1</button>`;
            if (startPage > 2) {
                html += `<span class="afsc-page-dots">...</span>`;
            }
        }

        for (let i = startPage; i <= endPage; i++) {
            html += `<button class="afsc-page-btn ${i === currentPage ? 'active' : ''}" data-page="${i}">${i}</button>`;
        }

        if (endPage < totalPages) {
            if (endPage < totalPages - 1) {
                html += `<span class="afsc-page-dots">...</span>`;
            }
            html += `<button class="afsc-page-btn" data-page="${totalPages}">${totalPages}</button>`;
        }

        // Next button
        html += `<button class="afsc-page-btn afsc-page-next" ${currentPage === totalPages ? 'disabled' : ''}>
            <i class="fas fa-chevron-right"></i>
        </button>`;

        html += '</div>';
        html += `<div class="afsc-pagination-info">Page ${currentPage} of ${totalPages}</div>`;

        $('.afsc-pagination').html(html);
    }

    // Update pagination state
    function updatePaginationState() {
        if (viewType === 'pagination') {
            renderPagination();
        } else {
            if (currentPage >= totalPages) {
                $('.afsc-load-more').hide();
            } else {
                $('.afsc-load-more').show();
            }
        }
    }

    // Setup infinite scroll
    function setupInfiniteScroll() {
        $(window).off('scroll.afscInfinite').on('scroll.afscInfinite', function() {
            if (isLoading || currentPage >= totalPages) return;
            
            const $loadMore = $('.afsc-load-more');
            if ($loadMore.length === 0 || !$loadMore.is(':visible')) return;

            const loadMoreTop = $loadMore.offset().top;
            const windowBottom = $(window).scrollTop() + $(window).height();

            if (windowBottom > loadMoreTop - 200) {
                loadMoreListings();
            }
        });
    }

    // Load more listings
    function loadMoreListings() {
        if (isLoading || currentPage >= totalPages) return;

        isLoading = true;
        $('.afsc-scroll-loading').show();
        $('.afsc-load-more').hide();

        // Simulate loading delay for smooth UX
        setTimeout(function() {
            displayListings(currentPage + 1, true);
            isLoading = false;
            $('.afsc-scroll-loading').hide();
            
            if (currentPage < totalPages) {
                $('.afsc-load-more').show();
            }
        }, 300);
    }

    // Get current filter values
    function getFilterValues() {
        return {
            minRent: parseInt($('.afsc-min-rent').val()) || 0,
            maxRent: parseInt($('.afsc-max-rent').val()) || Infinity,
            beds: parseInt($('.afsc-beds').val()),
            baths: parseInt($('.afsc-baths').val()),
            pets: $('.afsc-pets').val()
        };
    }

    // Check if a listing matches filter criteria
    function listingMatchesFilters(listing, filters) {
        const rentNum = parseInt(listing.rent.replace(/[^0-9]/g, '')) || 0;
        const bedsNum = parseInt(listing.beds.replace(/[^0-9]/g, '')) || 0;
        const bathsNum = parseInt(listing.baths.replace(/[^0-9]/g, '')) || 0;
        const petsAllowed = listing.pets ? 'yes' : 'no';

        if (filters.minRent && rentNum < filters.minRent) return false;
        if (filters.maxRent !== Infinity && rentNum > filters.maxRent) return false;
        if (!isNaN(filters.beds) && bedsNum < filters.beds) return false;
        if (!isNaN(filters.baths) && bathsNum < filters.baths) return false;
        if (filters.pets && petsAllowed !== filters.pets) return false;

        return true;
    }

    // Filter map markers based on current filters
    function filterMapMarkers() {
        if (!map || markers.length === 0) return;

        const filters = getFilterValues();
        let visibleMarkerCount = 0;
        const bounds = new google.maps.LatLngBounds();

        markers.forEach(function(marker) {
            const listing = marker.listingData;
            const show = listingMatchesFilters(listing, filters);

            if (show) {
                marker.setVisible(true);
                bounds.extend(marker.getPosition());
                visibleMarkerCount++;
            } else {
                marker.setVisible(false);
            }
        });

        // Fit map to visible markers
        if (visibleMarkerCount > 0) {
            map.fitBounds(bounds);
            // Don't zoom in too much
            google.maps.event.addListenerOnce(map, 'idle', function() {
                if (map.getZoom() > 15) {
                    map.setZoom(15);
                }
            });
        }
    }

    // Filter listings
    function filterListings() {
        const filters = getFilterValues();
        let visibleCount = 0;

        $('.afsc-listing-card').each(function() {
            const $card = $(this);
            const cardRent = parseInt($card.data('rent')) || 0;
            const cardBeds = parseInt($card.data('beds')) || 0;
            const cardBaths = parseInt($card.data('baths')) || 0;
            const cardPets = $card.data('pets');

            let show = true;

            if (filters.minRent && cardRent < filters.minRent) show = false;
            if (filters.maxRent !== Infinity && cardRent > filters.maxRent) show = false;
            if (!isNaN(filters.beds) && cardBeds < filters.beds) show = false;
            if (!isNaN(filters.baths) && cardBaths < filters.baths) show = false;
            if (filters.pets && cardPets !== filters.pets) show = false;

            if (show) {
                $card.show();
                visibleCount++;
            } else {
                $card.hide();
            }
        });

        if (visibleCount === 0) {
            $('.afsc-no-results').show();
        } else {
            $('.afsc-no-results').hide();
        }

        // Also filter map markers
        filterMapMarkers();
    }

    // Event handlers
    $(document).on('change', '.afsc-filter', function() {
        filterListings();
        // Reset pagination after filtering
        if (viewType === 'pagination') {
            currentPage = 1;
            renderPagination();
        }
    });

    $(document).on('click', '.afsc-reset-filters', function() {
        $('.afsc-filter').val('');
        filterListings();
        if (viewType === 'pagination') {
            currentPage = 1;
            renderPagination();
        }
    });

    // Pagination click handlers
    $(document).on('click', '.afsc-page-btn[data-page]', function() {
        const page = parseInt($(this).data('page'));
        if (page !== currentPage) {
            displayListings(page, false);
            // Scroll to top of listings
            $('html, body').animate({
                scrollTop: $('#afsc-listings-container').offset().top - 20
            }, 300);
        }
    });

    $(document).on('click', '.afsc-page-prev', function() {
        if (currentPage > 1) {
            displayListings(currentPage - 1, false);
            $('html, body').animate({
                scrollTop: $('#afsc-listings-container').offset().top - 20
            }, 300);
        }
    });

    $(document).on('click', '.afsc-page-next', function() {
        if (currentPage < totalPages) {
            displayListings(currentPage + 1, false);
            $('html, body').animate({
                scrollTop: $('#afsc-listings-container').offset().top - 20
            }, 300);
        }
    });

    // Load more button click
    $(document).on('click', '.afsc-btn-load-more', function() {
        loadMoreListings();
    });

    // Click on image or details button to show single listing
    $(document).on('click', '.afsc-listing-image, .afsc-btn-details', function(e) {
        e.preventDefault();
        
        const $card = $(this).closest('.afsc-listing-card');
        const listingId = $card.data('id');
        const listingName = $card.find('.afsc-listing-address').text().trim();

        if (!listingId) return;

        // Hide listings, show loading
        $('#afsc-listings-container').hide();
        showLoader();

        // AJAX call to get listing details
        $.ajax({
            url: afsc_obj.ajaxurl,
            type: 'POST',
            data: {
                action: 'afsc_get_listing_detail',
                listing_id: listingId,
                listing_name: listingName,
                nonce: afsc_obj.nonce
            },
            dataType: 'json'
        })
        .done(function(response) {
            hideLoader();
            if (response.success && response.data.html) {
                $('.afsc-single-wrapper').html(response.data.html).show();
            } else {
                alert('Failed to load listing details');
                $('#afsc-listings-container').show();
            }
        })
        .fail(function() {
            hideLoader();
            alert('Failed to load listing details');
            $('#afsc-listings-container').show();
        });
    });

    // Back to all listings
    $(document).on('click', '.afsc-btn-back', function(e) {
        e.preventDefault();
        $('.afsc-single-wrapper').html('').hide();
        $('#afsc-listings-container').show();
    });

    // View toggle handlers
    $(document).on('click', '.afsc-view-map', function() {
        if ($(this).hasClass('active')) return;
        
        $('.afsc-view-btn').removeClass('active');
        $(this).addClass('active');
        
        $('.afsc-listings-wrapper').hide();
        $('.afsc-no-results').hide();
        $('#afsc-map-container').show();
        
        // Hide pagination/scroll controls in map view
        $('.afsc-pagination').hide();
        $('.afsc-load-more').hide();
        $('.afsc-scroll-loading').hide();
        
        // Trigger map resize and apply filters
        if (map) {
            google.maps.event.trigger(map, 'resize');
            // Apply current filters to map markers
            filterMapMarkers();
        }
    });

    $(document).on('click', '.afsc-view-list', function() {
        if ($(this).hasClass('active')) return;
        
        $('.afsc-view-btn').removeClass('active');
        $(this).addClass('active');
        
        $('#afsc-map-container').hide();
        $('.afsc-listings-wrapper').show();
        
        // Show pagination/scroll controls in list view
        if (viewType === 'pagination') {
            $('.afsc-pagination').show();
        } else {
            if (displayedListings < allListings.length) {
                $('.afsc-load-more').show();
            }
        }
        
        filterListings();
    });

    // Initialize Google Map
    function initMap() {
        const mapContainer = document.getElementById('afsc-map');
        if (!mapContainer) return;

        // Default center (will be adjusted to fit markers)
        const defaultCenter = { lat: 39.8283, lng: -98.5795 }; // Center of USA
        
        map = new google.maps.Map(mapContainer, {
            zoom: 10,
            center: defaultCenter,
            mapTypeControl: true,
            streetViewControl: false,
            fullscreenControl: true,
            styles: [
                {
                    featureType: 'poi',
                    elementType: 'labels',
                    stylers: [{ visibility: 'off' }]
                }
            ]
        });

        infoWindow = new google.maps.InfoWindow();
        geocoder = new google.maps.Geocoder();

        // Add markers for each listing
        addMarkersToMap();
    }

    // Add markers to the map
    function addMarkersToMap() {
        if (!map || !geocoder) return;

        markers = [];
        let geocodeIndex = 0;

        function geocodeNext() {
            if (geocodeIndex >= allListings.length) {
                if (markers.length > 0) {
                    fitMapToBounds();
                }
                return;
            }

            const listing = allListings[geocodeIndex];
            const address = listing.address;

            geocoder.geocode({ address: address }, function(results, status) {
                if (status === 'OK' && results[0]) {
                    const position = results[0].geometry.location;
                    
                    const marker = new google.maps.Marker({
                        position: position,
                        map: map,
                        title: listing.address,
                        animation: google.maps.Animation.DROP
                    });

                    marker.listingData = listing;
                    markers.push(marker);

                    marker.addListener('click', function() {
                        showInfoWindow(marker);
                    });
                }

                geocodeIndex++;
                // Add delay to avoid hitting geocoding rate limits
                setTimeout(geocodeNext, 200);
            });
        }

        geocodeNext();
    }

    // Fit map to show all markers
    function fitMapToBounds() {
        if (!map || markers.length === 0) return;

        const bounds = new google.maps.LatLngBounds();
        markers.forEach(function(marker) {
            bounds.extend(marker.getPosition());
        });
        map.fitBounds(bounds);

        // Don't zoom in too much
        const listener = google.maps.event.addListener(map, 'idle', function() {
            if (map.getZoom() > 15) {
                map.setZoom(15);
            }
            google.maps.event.removeListener(listener);
        });
    }

    // Show info window for a marker
    function showInfoWindow(marker) {
        const data = marker.listingData;
        const availableText = formatAvailableText(data.available);
        
        const content = `
            <div class="afsc-map-info">
                <img src="${data.img}" alt="${data.address}">
                <div class="afsc-map-info-content">
                    <p class="afsc-map-rent">${data.rent}</p>
                    <h4>${data.address}</h4>
                    <p class="afsc-map-specs">${data.beds} • ${data.baths}</p>
                    ${availableText ? `<p class="afsc-map-available">${availableText}</p>` : ''}
                    <button type="button" class="afsc-map-details-btn" data-id="${data.id}" data-address="${data.address}">Details</button>
                </div>
            </div>
        `;

        infoWindow.setContent(content);
        infoWindow.open(map, marker);
    }

    // Click on map info window details button
    $(document).on('click', '.afsc-map-details-btn', function(e) {
        e.preventDefault();
        
        const listingId = $(this).data('id');
        const listingName = $(this).data('address');

        if (!listingId) return;

        // Hide map view, show loading
        $('#afsc-listings-container').hide();
        showLoader();

        // AJAX call to get listing details
        $.ajax({
            url: afsc_obj.ajaxurl,
            type: 'POST',
            data: {
                action: 'afsc_get_listing_detail',
                listing_id: listingId,
                listing_name: listingName,
                nonce: afsc_obj.nonce
            },
            dataType: 'json'
        })
        .done(function(response) {
            hideLoader();
            if (response.success && response.data.html) {
                $('.afsc-single-wrapper').html(response.data.html).show();
            } else {
                alert('Failed to load listing details');
                $('#afsc-listings-container').show();
            }
        })
        .fail(function() {
            hideLoader();
            alert('Failed to load listing details');
            $('#afsc-listings-container').show();
        });
    });

    // Initialize
    loadListings();
});
