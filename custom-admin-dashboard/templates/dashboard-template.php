<?php
/**
 * Custom Dashboard Template
 * Optimized for subsite admin context
 * Version: 2.0 - Fixed with Services Modal and Google Site Kit Check
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// ==========================================
// DYNAMIC DATA PREPARATION
// ==========================================

$site_url   = get_site_url();
$site_name  = get_bloginfo('name');
$current_user = wp_get_current_user();

// Determine display URL
if (is_subdomain_install()) {
    $display_url = parse_url($site_url, PHP_URL_HOST);
} else {
    $path   = trim(parse_url($site_url, PHP_URL_PATH), '/');
    $domain = parse_url($site_url, PHP_URL_HOST);
    $display_url = $path ? $domain . '/' . $path : $domain;
}

// Determine username
if ($current_user && $current_user->ID) {
    if (!empty($current_user->user_firstname)) {
        $user_name = $current_user->user_firstname;
    } elseif (!empty($current_user->display_name)) {
        $user_name = $current_user->display_name;
    } else {
        $user_name = $current_user->user_login;
    }
} else {
    $user_name = 'there';
}

// Greeting by time
$hour = (int) current_time('H');
if ($hour < 12) {
    $greeting = 'Good morning';
    $emoji = '☀️';
} elseif ($hour < 18) {
    $greeting = 'Good afternoon';
    $emoji = '👋';
} else {
    $greeting = 'Good evening';
    $emoji = '🌙';
}

// Get customer for MU data - Allow super admin to see the page
$customer = function_exists('wu_get_current_customer') ? wu_get_current_customer() : null;

// If super admin and no customer (viewing as super admin), get site owner's customer
if (!$customer) {
    $site_id = get_current_blog_id();
    if (function_exists('wu_get_site')) {
        $site_obj = wu_get_site($site_id);
        if ($site_obj && method_exists($site_obj, 'get_customer_id')) {
            $customer_id = $site_obj->get_customer_id();
            if ($customer_id && function_exists('wu_get_customer')) {
                $customer = wu_get_customer($customer_id);
            }
        }
    }
}

// ==========================================
// GET CURRENT USER'S MEMBERSHIP INFO
// ==========================================
$current_membership_id = null;
$membership_hash = null;

if ($customer && method_exists($customer, 'get_memberships')) {
    $memberships = $customer->get_memberships();

    if (!empty($memberships)) {
        // Get the first/primary membership
        $membership = $memberships[0];

        if ($membership && method_exists($membership, 'get_id')) {
            $current_membership_id = $membership->get_id();

            // Get membership hash if available (used in URLs)
            if (method_exists($membership, 'get_hash')) {
                $membership_hash = $membership->get_hash();
            }
        }
    }
}

// ==========================================
// IMPROVED PROGRESS TRACKING WITH GOOGLE SITE KIT
// ==========================================
$completed_steps = array(1); // Step 1 always completed

// Step 2: Site title set
if ($site_name && $site_name !== 'My Site') {
    $completed_steps[] = 2;
}

// Step 4: Pages created
if (get_posts(array('post_type' => 'page', 'numberposts' => 1))) {
    $completed_steps[] = 4;
}

// Step 5: Contact forms configured
if (function_exists('wpcf7_contact_form') && get_posts(array('post_type' => 'wpcf7_contact_form', 'numberposts' => 1))) {
    $completed_steps[] = 5;
}

// Step 6: Blog post published
if (get_posts(array('post_type' => 'post', 'numberposts' => 1))) {
    $completed_steps[] = 6;
}

// Step 7: All previous tasks completed
if (count($completed_steps) >= 6) {
    $completed_steps[] = 7;
}

$total_steps = 7;
$completed_count = count($completed_steps);
$progress_percent = round(($completed_count / $total_steps) * 100);

?>

<div class="startyour-dashboard">

<!-- ========================================== -->
<!-- CURRENT SITE SECTION -->
<!-- ========================================== -->
<?php if ($customer) : ?>
    <?php
    $sites = $customer->get_sites();
    $current_blog_id = get_current_blog_id();
    $current_site = null;

    // Find the current site
    foreach ($sites as $site) {
        if (!$site || !method_exists($site, 'get_id')) continue;

        if ($site->get_id() == $current_blog_id) {
            $current_site = $site;
            break;
        }
    }

    // Get site name for greeting
    $site_name = $current_site ? $current_site->get_title() : get_bloginfo('name');

    // Get next uncompleted step for recommendation
    $checklist = array(
        array('text' => 'Create your account and log in', 'step' => 1, 'link' => ''),
        array('text' => 'Set your site title, icon, and tagline', 'step' => 2, 'link' => 'options-general.php'),
        array('text' => 'Connect Google Console', 'step' => 3, 'link' => 'admin.php?page=surerank#/search-console'),
        array('text' => 'Edit your homepage and add your content', 'step' => 4, 'link' => 'edit.php?post_type=page'),
        array('text' => 'Configure your contact forms', 'step' => 5, 'link' => 'admin.php?page=wpcf7'),
        array('text' => 'Publish your first blog post', 'step' => 6, 'link' => 'post-new.php'),
        array('text' => 'Share your website with the world 🎉', 'step' => 7, 'link' => '')
    );

    // Find incomplete tasks for recommendations
    $incomplete_tasks = array();
    foreach ($checklist as $item) {
        if (!in_array($item['step'], $completed_steps)) {
            $incomplete_tasks[] = $item;
        }
    }

    // Get current recommendation (rotate through incomplete tasks)
    $current_recommendation_index = 0;
    if (!empty($incomplete_tasks)) {
        // Use time-based rotation (changes every 10 seconds)
        $current_recommendation_index = floor(time() / 10) % count($incomplete_tasks);
    }
    ?>

    <?php if ($current_site) : ?>
        <div class="startyour-welcome-header">
            <div class="startyour-welcome-content">
                <div class="current-site-container">

                    <!-- Current Site Card -->
                    <div class="startyour-site-card current-site-card-single">

                        <div class="site-card-image current-site-hero">

                            <!-- Greeting Overlay -->
                            <div class="site-hero-overlay">
								<div class="left-greeting">
                                <h1 class="hero-greeting"><?php echo $emoji; ?> <?php echo esc_html($greeting); ?>, <?php echo esc_html($user_name); ?>!</h1>
                                <p class="hero-subtitle">Everything you need to manage <strong><?php echo esc_html($site_name); ?></strong> in one place</p>
                                </div>

								<div class="actions">
                                <!-- Recommended Action Section -->
                                <?php if (!empty($incomplete_tasks)) : ?>
                                    <div class="recommended-action-container">
                                        <div class="recommended-action-slider">
                                            <?php foreach ($incomplete_tasks as $index => $task) : ?>
                                                <div class="recommended-action-item <?php echo $index === 0 ? 'active' : ''; ?>" data-index="<?php echo $index; ?>">
                                                    <span class="recommended-label">Here's your next recommended action:</span>
                                                    <?php if (!empty($task['link'])) : ?>
                                                        <a href="<?php echo admin_url($task['link']); ?>" class="recommended-task">
                                                            <?php echo esc_html($task['text']); ?>
                                                        </a>
                                                    <?php else : ?>
                                                        <span class="recommended-task-no-link">
                                                            <?php echo esc_html($task['text']); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>

                                        <!-- Progress Bar -->
                                        <div class="recommended-progress">
                                            <div class="recommended-progress-bar">
                                                <div class="recommended-progress-fill" style="width: <?php echo $progress_percent; ?>%;"></div>
                                            </div>
                                            <span class="recommended-progress-text">
                                                <?php echo $completed_count; ?> of <?php echo $total_steps; ?> completed
                                            </span>
                                        </div>

                                        <!-- Slider Dots (only show if more than 1 incomplete task) -->
                                        <?php if (count($incomplete_tasks) > 1) : ?>
                                            <div class="recommended-dots">
                                                <?php foreach ($incomplete_tasks as $index => $task) : ?>
                                                    <span class="recommended-dot <?php echo $index === 0 ? 'active' : ''; ?>" data-slide="<?php echo $index; ?>"></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php else : ?>
                                    <!-- All tasks completed message -->
                                    <div class="recommended-action-container completed-all">
                                        <div class="recommended-completed-message">
                                            <span class="recommended-completed-icon">🎉</span>
                                            <span class="recommended-completed-text">Great job! You've completed all setup tasks!</span>
                                        </div>
                                    </div>
                                <?php endif; ?>
							  </div>
                            </div>

                            <!-- Status badges -->
                            <div class="site-badges">
                                <?php if ($current_site->get_membership()) : ?>
                                    <span class="site-badge <?php echo esc_attr($current_site->get_membership()->get_status_class()); ?>">
                                        <?php echo esc_html($current_site->get_membership()->get_status_label()); ?>
                                    </span>
                                <?php endif; ?>
                                <?php if ($current_site->is_customer_primary_site()) : ?>
                                    <span class="site-badge site-badge-primary">
                                        <?php _e('Primary', 'wp-ultimo'); ?>
                                    </span>
                                <?php endif; ?>
                                <span class="maintenance">
                                    <?php
                                    if (shortcode_exists('wu_site_maintenance')) {
                                        echo do_shortcode('[wu_site_maintenance]');
                                    }
                                    ?>
                                </span>
                            </div>

							  <img
								  class="site-image"
								  src="<?php echo esc_url($current_site->get_featured_image('wu-thumb-large')); ?>"
								  alt="<?php echo esc_attr($current_site->get_title()); ?>"
							  >
                        </div>

                        <div class="site-card-content">
                            <a href="<?php echo esc_url($current_site->get_active_site_url()); ?>" class="site-link" target="_blank">
                                <span class="site-title">
                                    <?php echo esc_html($current_site->get_title()); ?>
                                    <span class="text-xl" style="display: block; height: 1em; width: 1em; min-height: 1em; min-width: 1em; background-color: currentcolor; mask: url(&quot;<?php echo esc_url(plugins_url('uixpress/assets/icons/home.svg', dirname(__FILE__))); ?>&quot;) center center / contain no-repeat;"></span>
                                </span>
                            </a>
                        </div>

                        <div class="site-card-footer">
                            <?php
                            if (shortcode_exists('wu_domain_mapping')) {
                                echo do_shortcode('[wu_domain_mapping]');
                            }
                            ?>
                        </div>
                    </div>

                </div>
            </div>



<!-- RIGHT: Membership Section -->
<div class="startyour-membership-box">
    <?php if ($customer && method_exists($customer, 'get_memberships')) :
        $memberships = $customer->get_memberships();
        // Get the primary/first membership
        $membership = !empty($memberships) ? $memberships[0] : null;

        if ($membership && method_exists($membership, 'get_plan')) :
            $product = $membership->get_plan();

            // Get featured image from product or use default gradient
            $membership_image = $product && method_exists($product, 'get_featured_image') ? $product->get_featured_image('wu-thumb-large') : '';

            // If no image, we'll use CSS gradient background
            $use_gradient = empty($membership_image);

            // Get all membership data
            $membership_status = $membership->get_status_label();
            $membership_status_class = $membership->get_status_class();
            $initial_amount = method_exists($membership, 'get_initial_amount') ? $membership->get_initial_amount() : 0;
            $times_billed = method_exists($membership, 'get_times_billed') ? $membership->get_times_billed() : 0;
            $billing_cycles = method_exists($membership, 'get_billing_cycles') ? $membership->get_billing_cycles() : 0;
            $is_lifetime = method_exists($membership, 'is_lifetime') ? $membership->is_lifetime() : false;
            $is_recurring = method_exists($membership, 'is_recurring') ? $membership->is_recurring() : false;
            $date_created = method_exists($membership, 'get_date_created') ? $membership->get_date_created() : '';
            $date_expiration = method_exists($membership, 'get_date_expiration') ? $membership->get_date_expiration() : '';
            $date_trial_end = method_exists($membership, 'get_date_trial_end') ? $membership->get_date_trial_end() : '';
            $currency = method_exists($membership, 'get_currency') ? $membership->get_currency() : 'EUR';
            $amount = method_exists($membership, 'get_amount') ? $membership->get_amount() : 0;

            // Format dates
            $formatted_date_created = $date_created ? date_i18n(get_option('date_format'), strtotime($date_created)) : '—';
            $formatted_date_expiration = !$is_lifetime && $date_expiration ? date_i18n(get_option('date_format'), strtotime($date_expiration)) : '—';
            $formatted_date_trial_end = $date_trial_end ? date_i18n(get_option('date_format'), strtotime($date_trial_end)) : '—';

            // Format amounts
            $formatted_initial_amount = function_exists('wu_format_currency') ? wu_format_currency($initial_amount, $currency) : '€' . number_format($initial_amount, 2);
            $formatted_amount = function_exists('wu_format_currency') ? wu_format_currency($amount, $currency) : '€' . number_format($amount, 2);

            // Get billing description
            $billing_description = $is_lifetime ? __('Lifetime', 'wp-ultimo') : ($is_recurring ? $membership->get_recurring_description() : __('One-time', 'wp-ultimo'));

            // Get times billed description
            if ($billing_cycles > 0) {
                $times_billed_desc = sprintf(__('%d of %d cycles', 'wp-ultimo'), $times_billed, $billing_cycles);
            } else {
                $times_billed_desc = sprintf(__('%d cycles', 'wp-ultimo'), $times_billed);
            }

            // Get addon products
            $addon_products = method_exists($membership, 'get_addon_products') ? $membership->get_addon_products() : array();
            $has_addons = !empty($addon_products);

            // Get last invoice
            $last_invoice = null;
            $last_invoice_date = '—';
            $last_invoice_amount = '—';
            $last_invoice_status = '';
            $last_invoice_url = '';

            if (method_exists($membership, 'get_payments')) {
                $payments = $membership->get_payments(array(
                    'number' => 1,
                    'orderby' => 'date_created',
                    'order' => 'DESC'
                ));

                if (!empty($payments)) {
                    $last_invoice = $payments[0];

                    if ($last_invoice) {
                        // Get invoice data
                        if (method_exists($last_invoice, 'get_date_created')) {
                            $invoice_date = $last_invoice->get_date_created();
                            $last_invoice_date = date_i18n(get_option('date_format'), strtotime($invoice_date));
                        }

                        if (method_exists($last_invoice, 'get_total')) {
                            $invoice_total = $last_invoice->get_total();
                            $invoice_currency = method_exists($last_invoice, 'get_currency') ? $last_invoice->get_currency() : $currency;
                            $last_invoice_amount = function_exists('wu_format_currency') ?
                                wu_format_currency($invoice_total, $invoice_currency) :
                                '€' . number_format($invoice_total, 2);
                        }

                        if (method_exists($last_invoice, 'get_status')) {
                            $last_invoice_status = $last_invoice->get_status();
                        }

                        if (method_exists($last_invoice, 'get_id')) {
                            // Generate invoice URL
                            $last_invoice_url = admin_url('admin.php?page=wu-my-account&tab=invoices');
                        }
                    }
                }
            }
            ?>

            <!-- Membership Details Card -->
            <div class="startyour-membership-card">

                <div class="membership-card-image <?php echo $use_gradient ? 'membership-gradient' : ''; ?>">

                                    <!-- Plan Name & Price Overlay -->
                                    <div class="membership-hero-overlay">
                                        <?php if ($product) : ?>
                                            <h3 class="membership-plan-name">
                                                <?php echo esc_html($product->get_name()); ?>
                                            </h3>
                                            <p class="membership-price">
                                                <?php echo esc_html($product->get_price_description()); ?>
                                            </p>
                                        <?php endif; ?>
										<?php if ($has_addons) : ?>
											<div class="membership-detail-item membership-detail-item-full">
												<div class="membership-detail-label">
													<?php _e('Active Add-ons', 'wp-ultimo'); ?>
												</div>
												<div class="membership-addons-list">
													<?php foreach ($addon_products as $addon) : ?>
														<div class="membership-addon-item">
															<span class="addon-name"><?php echo esc_html($addon['product']->get_name()); ?></span>
															<?php if ($addon['quantity'] > 1) : ?>
																<span class="addon-quantity">×<?php echo esc_html($addon['quantity']); ?></span>
															<?php endif; ?>
														</div>
													<?php endforeach; ?>
												</div>
											</div>
										<?php endif; ?>
										<!-- Last Invoice -->
										<?php if ($last_invoice) : ?>
											<div class="membership-detail-item invoice">
												<div class="membership-detail-label">
													<?php _e('Last Invoice', 'wp-ultimo'); ?>
												</div>
												<div class="membership-detail-value">
													<div class="last-invoice-info">
														<span class="invoice-date"><?php echo esc_html($last_invoice_date); ?></span>
														<span class="invoice-amount"></span>
														<?php if ($last_invoice_url) : ?>
															<a href="<?php echo esc_url($last_invoice_url); ?>" class="invoice-link">
																<?php echo esc_html($last_invoice_amount); ?> →
															</a>
														<?php endif; ?>
													</div>
												</div>
											</div>
										<?php endif; ?>

                                    </div>

                    <!-- Status Badge -->
                    <div class="membership-badge-container">
                        <span class="membership-badge <?php echo esc_attr($membership_status_class); ?>">
                            <?php echo esc_html($membership_status); ?>
                        </span>
                    </div>

                    <?php if (!$use_gradient) : ?>
                        <img
                            class="membership-image"
                            src="<?php echo esc_url($membership_image); ?>"
                            alt="<?php echo esc_attr($product->get_name()); ?>"
                        >
                    <?php endif; ?>
                </div>

                <div class="membership-card-content membership-card-content-scrollable">
                    <div class="membership-details membership-details-expanded">


                        <div class="membership-detail-item">
                            <div class="membership-detail-label">
                                <?php _e('Member Since', 'wp-ultimo'); ?>
                            </div>
                            <div class="membership-detail-value">
                                <?php echo esc_html($formatted_date_created); ?>
                            </div>
                        </div>

                        <?php if (!$is_lifetime) : ?>
                            <div class="membership-detail-item">
                                <div class="membership-detail-label">
                                    <?php _e('Expires', 'wp-ultimo'); ?>
                                </div>
                                <div class="membership-detail-value">
                                    <?php echo esc_html($formatted_date_expiration); ?>
                                </div>
                            </div>
                        <?php else : ?>
                            <div class="membership-detail-item">
                                <div class="membership-detail-label">
                                    <?php _e('Type', 'wp-ultimo'); ?>
                                </div>
                                <div class="membership-detail-value">
                                    <strong><?php _e('Lifetime Access', 'wp-ultimo'); ?></strong>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($date_trial_end && strtotime($date_trial_end) > current_time('timestamp')) : ?>
                            <div class="membership-detail-item">
                                <div class="membership-detail-label">
                                    <?php _e('Trial Ends', 'wp-ultimo'); ?>
                                </div>
                                <div class="membership-detail-value">
                                    <?php echo esc_html($formatted_date_trial_end); ?>
                                </div>
                            </div>
                        <?php endif; ?>





                    </div>
                </div>

                            <div class="membership-card-footer">
                                <?php
                                // Link to account/billing page
                                $billing_url = admin_url('admin.php?page=account');
                                ?>
                                <a href="<?php echo esc_url($billing_url); ?>" class="button button-secondary membership-button">
                                    <?php _e('View Full Account Details', 'wp-ultimo'); ?>
                                </a>
                            </div>
            </div>

        <?php endif; ?>
    <?php endif; ?>
</div>

<!--End Membership section-->


            </div>
        <?php endif; ?>
    <?php endif; ?>




<!-- Statistics -->
<div class="startyour-section statistics">
<h2>Statistics</h2>
<p class="subtitle">View detailed data about your website traffic: <a href="<?php echo esc_url( admin_url( 'admin.php?page=wps_overview_page' ) ); ?>">
  Open Website Statistics
</a></p>
<?php echo do_shortcode('[syu_wpstats]'); ?>
</div>
<!-- END Statistics -->


<!-- eCommerce Dashboard Section -->
<div class="startyour-section">
    <h2 class="startyour-section-heading">
        <?php _e('Store Overview', 'wp-ultimo'); ?>
    </h2>
    <p class="subtitle">
        <?php _e('Monitor your WooCommerce store performance', 'wp-ultimo'); ?>
    </p>

    <?php echo do_shortcode('[mywp_ecommerce]'); ?>
</div>




<!-- UTILITIES -->
<div class="startyour-section">
<?php echo do_shortcode('[startyour_utilities]'); ?>
</div>
<!-- END UTILITIES -->


    <!-- ========================================== -->
    <!-- TWO COLUMN SECTION: MY SITES & GETTING STARTED -->
    <!-- ========================================== -->
    <div class="startyour-two-column">
       <!-- Getting Started -->
        <!-- Need Help -->
        <div class="startyour-section help">
            <h2>Need Help?</h2>
<span>
<!-- Feedback Button -->
<div class="startyour-feedback-button" style="margin-top: -20px;text-align: right;margin-bottom: 7px;">
    <a href="<?php echo esc_url( get_site_url() . '/?feedback=true' ); ?>"
       target="_blank"
       class="button button-primary"
       style="padding: 10px 20px; font-size: 16px; border-radius: 8px;">
        💬 Give Feedback
    </a>
</div>
</span>
<p class="subtitle">We typically respond within 4 hours. Our team is here to help you succeed!</p>


<div class="my-dashboard-support">
    <?php echo do_shortcode('[mywp_support_ui]'); ?>
</div>


        </div>
<?php
// Plans Slider Section - Include the plans slider functionality
include CAD_PLUGIN_DIR . 'includes/plans-slider.php';
?>
</div>

    <!-- ========================================== -->
    <!-- TWO COLUMN SECTION: SERVICES & SUPPORT -->
    <!-- ========================================== -->
    <div class="startyour-section">


    <!-- ========================================== -->
    <!-- HELP BANNER -->
    <!-- ========================================== -->
    <div class="startyour-help-banner">
        <h3>💡 Additional Resources</h3>
        <p>Check out our <a href="#">documentation</a>, watch <a href="#">video tutorials</a>, or browse <a href="<?php echo admin_url('admin.php?page=msts_plugin'); ?>">your support tickets</a>. Still stuck? Use the support form above!</p>
    </div>

</div>
</div>
