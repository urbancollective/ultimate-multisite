<?php
/**
 * Plans Slider with Instant Upgrade
 * WP Ultimo v2.x Compatible
 */

use WP_Ultimo\Models\Product;

defined('ABSPATH') || exit;

/**
 * Load plans from WP Ultimo
 */
$plans = [];
if (class_exists('\WP_Ultimo\Models\Product')) {
    $plans = Product::query([
        'type' => 'plan',
        'active' => true,
        'orderby' => 'list_order',
        'order' => 'ASC'
    ]);
}

// Gradient colors for plans without images
$gradients = [
    'gradient-purple',
    'gradient-pink',
    'gradient-blue',
    'gradient-green',
    'gradient-orange',
    'gradient-lavender'
];
?>

<!-- Plans Slider Section -->
<div class="startyour-section">
    <h2 class="startyour-section-heading">
        <?php _e('Choose Your Plan', 'wp-ultimo'); ?>
    </h2>
    <p class="subtitle services-subtitle">
        <?php _e('Pick the plan that fits your goals', 'wp-ultimo'); ?>
    </p>

    <div class="startyour-services-slider-container">

        <!-- Navigation Buttons -->
        <button class="slider-nav slider-prev" onclick="slideServices(-1)">
            <span>‹</span>
        </button>

        <button class="slider-nav slider-next" onclick="slideServices(1)">
            <span>›</span>
        </button>

        <!-- Slider Wrapper -->
        <div class="startyour-services-slider">
            <div class="startyour-services-track">

                <?php if (!empty($plans)) : ?>
                    <?php foreach ($plans as $index => $plan) :
                        // Get plan data
                        $id = $plan->get_id();
                        $name = $plan->get_name();
                        $desc = wp_trim_words(wp_strip_all_tags($plan->get_description()), 20);
                        $full_desc = wp_strip_all_tags($plan->get_description());

                        // Get image
                        $img = $plan->get_featured_image('medium');
                        $use_gradient = empty($img);
                        $gradient_class = $use_gradient ? $gradients[$index % count($gradients)] : '';

                        // Get pricing info
                        $pricing_type = $plan->get_pricing_type();
                        $amount = $plan->get_amount();
                        $currency = $plan->get_currency();
                        $is_recurring = $plan->is_recurring();
                        $duration_unit = $plan->get_duration_unit();

                        // Format price display
                        if ($pricing_type === 'free') {
                            $price_display = __('Free', 'wp-ultimo');
                            $period_display = '';
                        } elseif ($pricing_type === 'contact_us') {
                            $price_display = $plan->get_contact_us_label() ?: __('Contact Us', 'wp-ultimo');
                            $period_display = '';
                        } else {
                            $price_display = wu_format_currency($amount, $currency);
                            if ($is_recurring) {
                                $period_display = sprintf('/%s', $duration_unit);
                            } else {
                                $period_display = '';
                            }
                        }

                        // Get trial info
                        $trial_days = $plan->get_trial_duration();

                        // Generate checkout URL
                        $checkout_url = wu_get_registration_url(['plan_id' => $id]);
                    ?>

                    <div class="startyour-service-card"
                         data-id="<?php echo esc_attr($id); ?>"
                         data-name="<?php echo esc_attr($name); ?>"
                         data-description="<?php echo esc_attr($full_desc); ?>"
                         data-image="<?php echo esc_url($img); ?>"
                         data-price="<?php echo esc_attr($price_display); ?>"
                         data-period="<?php echo esc_attr($period_display); ?>"
                         data-pricing-type="<?php echo esc_attr($pricing_type); ?>"
                         data-trial="<?php echo esc_attr($trial_days); ?>"
                         data-checkout="<?php echo esc_url($checkout_url); ?>">

                        <div class="service-card-image-wrapper">
                            <div class="service-card-image <?php echo esc_attr($gradient_class); ?>">
                                <?php if ($use_gradient) : ?>
                                    <span class="service-emoji">🚀</span>
                                <?php else : ?>
                                    <img src="<?php echo esc_url($img); ?>"
                                         alt="<?php echo esc_attr($name); ?>"
                                         class="service-thumb">
                                <?php endif; ?>
                            </div>

                            <!-- Title and Price Overlay -->
                            <div class="service-card-overlay">
                                <div class="service-overlay-content">
                                    <h3 class="service-title-overlay"><?php echo esc_html($name); ?></h3>
                                    <div class="service-price-overlay">
                                        <span class="price-amount"><?php echo esc_html($price_display); ?></span>
                                        <?php if ($period_display) : ?>
                                            <span class="price-period"><?php echo esc_html($period_display); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="service-card-content">
                            <p class="service-description"><?php echo esc_html($desc); ?></p>

                            <button class="button button-primary service-button"
                                    onclick="openServiceModal(<?php echo esc_js($id); ?>); return false;">
                                <?php _e('View Plan Details', 'wp-ultimo'); ?>
                            </button>
                        </div>
                    </div>

                    <?php endforeach; ?>

                <?php else : ?>
                    <!-- No Plans Found -->
                    <div class="startyour-service-card">
                        <div class="service-card-content">
                            <h3 class="service-title"><?php _e('No plans found', 'wp-ultimo'); ?></h3>
                            <p class="service-description">
                                <?php _e('There are no active plans defined in your Multisite Ultimate setup.', 'wp-ultimo'); ?>
                            </p>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>

        <!-- Dots Indicator -->
        <div class="slider-dots">
            <?php
            $total_slides = ceil(count($plans) / 3);
            for ($i = 0; $i < max($total_slides, 1); $i++) :
            ?>
                <span class="slider-dot <?php echo $i === 0 ? 'active' : ''; ?>"
                      onclick="goToSlide(<?php echo $i; ?>)"></span>
            <?php endfor; ?>
        </div>

    </div>
</div>

<!-- Plan Details Modal -->
<div id="serviceModal" class="service-modal">
    <div class="service-modal-content">
        <button class="service-modal-close" onclick="closeServiceModal()">×</button>
        <div id="serviceModalInner"></div>
    </div>
</div>
