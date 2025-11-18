/**
 * Custom Admin Dashboard Scripts
 * Version: 1.0.0
 */

(function($) {
    'use strict';

    // ================================================================
    // SERVICES SLIDER FUNCTIONALITY
    // ================================================================

    let currentSlide = 0;
    const slidesPerView = getSlidesPerView();

    /**
     * Get number of slides to show based on screen width
     */
    function getSlidesPerView() {
        const width = window.innerWidth;
        if (width < 640) return 1;
        if (width < 1024) return 2;
        return 3;
    }

    /**
     * Slide services carousel
     */
    window.slideServices = function(direction) {
        const track = document.querySelector('.startyour-services-track');
        if (!track) return;

        const cards = track.querySelectorAll('.startyour-service-card');
        const totalCards = cards.length;
        const maxSlide = Math.max(0, totalCards - slidesPerView);

        currentSlide += direction;

        if (currentSlide < 0) {
            currentSlide = maxSlide;
        } else if (currentSlide > maxSlide) {
            currentSlide = 0;
        }

        updateSlider();
    };

    /**
     * Go to specific slide
     */
    window.goToSlide = function(index) {
        currentSlide = index;
        updateSlider();
    };

    /**
     * Update slider position and dots
     */
    function updateSlider() {
        const track = document.querySelector('.startyour-services-track');
        if (!track) return;

        const cards = track.querySelectorAll('.startyour-service-card');
        if (cards.length === 0) return;

        const cardWidth = cards[0].offsetWidth;
        const gap = 20;
        const offset = -(currentSlide * (cardWidth + gap));

        track.style.transform = `translateX(${offset}px)`;

        // Update dots
        const dots = document.querySelectorAll('.slider-dot');
        dots.forEach((dot, index) => {
            if (index === currentSlide) {
                dot.classList.add('active');
            } else {
                dot.classList.remove('active');
            }
        });
    }

    /**
     * Handle window resize
     */
    let resizeTimer;
    $(window).on('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            const newSlidesPerView = getSlidesPerView();
            if (newSlidesPerView !== slidesPerView) {
                location.reload(); // Reload to recalculate slides
            }
        }, 250);
    });

    // ================================================================
    // SERVICE MODAL FUNCTIONALITY
    // ================================================================

    /**
     * Open service modal
     */
    window.openServiceModal = function(id) {
        console.log('Opening modal for service ID:', id);

        const card = document.querySelector(`.startyour-service-card[data-id="${id}"]`);
        if (!card) {
            console.error('Service card not found for ID:', id);
            return;
        }

        const modal = document.getElementById('serviceModal');
        const inner = document.getElementById('serviceModalInner');

        if (!modal || !inner) {
            console.error('Modal elements not found');
            return;
        }

        const name = card.dataset.name || 'Plan';
        const description = card.dataset.description || '';
        const img = card.dataset.image || '';
        const useGradient = !img || img === '';
        const price = card.dataset.price || '';
        const period = card.dataset.period || '';
        const pricingType = card.dataset.pricingType || 'paid';
        const trial = card.dataset.trial || '';
        const checkout = card.dataset.checkout || '';

        console.log('Plan data:', { name, price, period, pricingType });

        let extras = '';
        if (trial && parseInt(trial) > 0) {
            extras += '<li><strong>Free trial:</strong> ' + trial + ' days</li>';
        }

        const gradientClass = useGradient ? 'gradient-purple' : '';
        const imageHTML = useGradient
            ? '<span class="service-emoji">🚀</span>'
            : '<img src="' + img + '" alt="' + name + '" class="service-thumb">';
        const extrasHTML = extras
            ? '<h4>What\'s included:</h4><ul class="service-steps">' + extras + '</ul>'
            : '';

        // Button with Instant Upgrade
        const buttonHTML = pricingType !== 'contact_us'
            ? '<button class="button button-primary" onclick="startYourInstantUpgrade(' + id + ', \'' + checkout + '\'); return false;">Select Plan</button>'
            : '<a href="#" class="button button-primary">Contact Us</a>';

        inner.innerHTML = '<div class="service-modal-card">' +
            '<div class="service-card-image ' + gradientClass + '">' + imageHTML + '</div>' +
            '<div class="service-modal-body">' +
                '<h3>' + name + '</h3>' +
                '<p>' + description + '</p>' +
                '<div class="service-price">' +
                    '<span class="price-amount">' + price + '</span>' +
                    (period ? '<span class="price-period">' + period + '</span>' : '') +
                '</div>' +
                extrasHTML + buttonHTML +
            '</div>' +
        '</div>';

        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
        console.log('Modal opened successfully');
    };

    /**
     * Close service modal
     */
    window.closeServiceModal = function() {
        const modal = document.getElementById('serviceModal');
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
            console.log('Modal closed');
        }
    };

    /**
     * Instant upgrade handler
     */
    window.startYourInstantUpgrade = function(plan_id, checkout_url) {
        console.log('🚀 Attempting instant upgrade for plan:', plan_id);

        // Disable button to prevent double-clicks
        const buttons = document.querySelectorAll('.service-modal-card button');
        buttons.forEach(btn => {
            btn.disabled = true;
            btn.textContent = 'Processing...';
        });

        $.post(cadAjax.ajaxUrl, {
            action: 'startyour_change_plan',
            plan_id: plan_id,
            nonce: cadAjax.nonce
        }, function(response) {

            if (!response.success) {
                console.error('❌ Upgrade failed:', response.data);
                window.location.href = checkout_url;
                return;
            }

            // Server indicates best action
            if (response.data.action === 'redirect') {
                console.log('💳 Payment required - redirecting to:', response.data.url);
                window.location.href = response.data.url;
            }
            else if (response.data.action === 'reload') {
                console.log('✅ Plan changed successfully - reloading...');
                location.reload();
            }

        }).fail(function(xhr, status, error) {
            console.error('⚠️ AJAX error:', error);
            window.location.href = checkout_url;
        });
    };

    // ================================================================
    // RECOMMENDED ACTIONS SLIDER
    // ================================================================

    let currentRecommendation = 0;
    let recommendationInterval;

    /**
     * Initialize recommended actions slider
     */
    function initRecommendedActions() {
        const items = document.querySelectorAll('.recommended-action-item');
        const dots = document.querySelectorAll('.recommended-dot');

        if (items.length <= 1) return; // No need for slider with 1 or fewer items

        // Start auto-rotation
        startRecommendationRotation();

        // Add click handlers to dots
        dots.forEach((dot, index) => {
            dot.addEventListener('click', function() {
                currentRecommendation = index;
                showRecommendation(index);
                resetRecommendationRotation();
            });
        });
    }

    /**
     * Show specific recommendation
     */
    function showRecommendation(index) {
        const items = document.querySelectorAll('.recommended-action-item');
        const dots = document.querySelectorAll('.recommended-dot');

        items.forEach((item, i) => {
            if (i === index) {
                item.classList.add('active');
            } else {
                item.classList.remove('active');
            }
        });

        dots.forEach((dot, i) => {
            if (i === index) {
                dot.classList.add('active');
            } else {
                dot.classList.remove('active');
            }
        });
    }

    /**
     * Start auto-rotation
     */
    function startRecommendationRotation() {
        const items = document.querySelectorAll('.recommended-action-item');
        if (items.length <= 1) return;

        recommendationInterval = setInterval(function() {
            currentRecommendation = (currentRecommendation + 1) % items.length;
            showRecommendation(currentRecommendation);
        }, 5000); // Rotate every 5 seconds
    }

    /**
     * Reset auto-rotation
     */
    function resetRecommendationRotation() {
        clearInterval(recommendationInterval);
        startRecommendationRotation();
    }

    // ================================================================
    // EVENT LISTENERS
    // ================================================================

    /**
     * Close modal on outside click
     */
    $(document).on('click', function(e) {
        const modal = document.getElementById('serviceModal');
        if (modal && modal.classList.contains('active')) {
            if (e.target === modal || $(e.target).hasClass('service-modal-close')) {
                closeServiceModal();
            }
        }
    });

    /**
     * Close modal on Escape key
     */
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape' || e.keyCode === 27) {
            closeServiceModal();
        }
    });

    // ================================================================
    // INITIALIZATION
    // ================================================================

    $(document).ready(function() {
        console.log('✅ Custom Admin Dashboard scripts loaded');

        // Initialize slider
        updateSlider();

        // Initialize recommended actions slider
        initRecommendedActions();

        console.log('✅ Dashboard initialized successfully');
    });

})(jQuery);
