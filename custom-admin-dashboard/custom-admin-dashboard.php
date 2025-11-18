<?php
/**
 * Plugin Name: Custom Admin Dashboard
 * Plugin URI: https://startyour.website
 * Description: Replaces the default WordPress admin dashboard with a custom dashboard optimized for WP Ultimo subsites
 * Version: 1.0.0
 * Author: StartYour
 * Author URI: https://startyour.website
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: custom-admin-dashboard
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('CAD_VERSION', '1.0.0');
define('CAD_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CAD_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CAD_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main Custom Admin Dashboard Class
 */
class Custom_Admin_Dashboard {

    /**
     * Single instance of the class
     */
    private static $instance = null;

    /**
     * Get instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
        $this->load_dependencies();
    }

    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        // Remove default dashboard widgets
        add_action('wp_dashboard_setup', array($this, 'remove_dashboard_widgets'), 999);

        // Add custom dashboard widget
        add_action('wp_dashboard_setup', array($this, 'add_custom_dashboard'));

        // Enqueue scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));

        // Load AJAX handlers
        add_action('wp_ajax_startyour_change_plan', array($this, 'handle_plan_change_ajax'));

        // Add custom body class for dashboard page
        add_filter('admin_body_class', array($this, 'add_dashboard_body_class'));
    }

    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        require_once CAD_PLUGIN_DIR . 'includes/ajax-handlers.php';
    }

    /**
     * Remove all default dashboard widgets
     */
    public function remove_dashboard_widgets() {
        global $wp_meta_boxes;

        // Remove all default dashboard widgets
        $wp_meta_boxes['dashboard']['normal']['core'] = array();
        $wp_meta_boxes['dashboard']['side']['core'] = array();
        $wp_meta_boxes['dashboard']['normal']['high'] = array();
        $wp_meta_boxes['dashboard']['side']['high'] = array();
    }

    /**
     * Add custom dashboard widget
     */
    public function add_custom_dashboard() {
        wp_add_dashboard_widget(
            'custom_admin_dashboard_widget',
            __('Dashboard', 'custom-admin-dashboard'),
            array($this, 'render_dashboard'),
            null,
            null,
            'normal',
            'high'
        );
    }

    /**
     * Render custom dashboard
     */
    public function render_dashboard() {
        include CAD_PLUGIN_DIR . 'templates/dashboard-template.php';
    }

    /**
     * Enqueue assets
     */
    public function enqueue_assets($hook) {
        // Only load on dashboard page
        if ('index.php' !== $hook) {
            return;
        }

        // Enqueue styles
        wp_enqueue_style(
            'custom-admin-dashboard-styles',
            CAD_PLUGIN_URL . 'assets/css/dashboard-styles.css',
            array(),
            CAD_VERSION
        );

        // Enqueue scripts
        wp_enqueue_script(
            'custom-admin-dashboard-scripts',
            CAD_PLUGIN_URL . 'assets/js/dashboard-scripts.js',
            array('jquery'),
            CAD_VERSION,
            true
        );

        // Localize script with AJAX URL and nonce
        wp_localize_script(
            'custom-admin-dashboard-scripts',
            'cadAjax',
            array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('startyour_plan_change'),
            )
        );
    }

    /**
     * Add custom body class to dashboard page
     */
    public function add_dashboard_body_class($classes) {
        $screen = get_current_screen();

        if ($screen && 'dashboard' === $screen->id) {
            $classes .= ' custom-admin-dashboard-active';
        }

        return $classes;
    }

    /**
     * Handle plan change AJAX request
     */
    public function handle_plan_change_ajax() {
        // Security: Verify nonce
        check_ajax_referer('startyour_plan_change', 'nonce');

        // Must be logged in
        if (!is_user_logged_in()) {
            wp_send_json_error(array('msg' => 'not_logged_in'));
        }

        $user_id = get_current_user_id();
        $plan_id = isset($_POST['plan_id']) ? intval($_POST['plan_id']) : 0;

        if (!$plan_id) {
            wp_send_json_error(array('msg' => 'no_plan_id'));
        }

        // Get customer (requires WP Ultimo)
        if (!function_exists('wu_get_customer_by_user_id')) {
            wp_send_json_error(array('msg' => 'wp_ultimo_not_active'));
        }

        $customer = wu_get_customer_by_user_id($user_id);

        if (!$customer) {
            wp_send_json_error(array('msg' => 'no_customer'));
        }

        // Get the customer's primary membership
        $membership = $customer->get_membership();

        // If no membership exists → redirect to checkout
        if (!$membership) {
            $checkout_url = function_exists('wu_get_registration_url') ?
                wu_get_registration_url(array('plan_id' => $plan_id)) :
                home_url();

            wp_send_json_success(array(
                'action' => 'redirect',
                'url' => $checkout_url
            ));
            return;
        }

        // Get the target plan
        $plan = function_exists('wu_get_product') ? wu_get_product($plan_id) : null;

        if (!$plan || $plan->get_type() !== 'plan') {
            wp_send_json_error(array('msg' => 'invalid_plan'));
        }

        // Check if instant upgrade is possible
        $current_plan = $membership->get_plan();
        $requires_payment = false;

        // Determine if payment is required
        if ($plan->get_pricing_type() === 'paid' && $plan->get_amount() > 0) {
            if (!$current_plan || $plan->get_amount() > $current_plan->get_amount()) {
                $requires_payment = true;
            }
        }

        // If payment required → redirect to checkout
        if ($requires_payment) {
            $checkout_url = function_exists('wu_get_registration_url') ?
                wu_get_registration_url(array('plan_id' => $plan_id)) :
                home_url();

            wp_send_json_success(array(
                'action' => 'redirect',
                'url' => $checkout_url,
                'msg' => 'payment_required'
            ));
            return;
        }

        // Attempt instant upgrade
        try {
            $membership->set_plan_id($plan_id);
            $saved = $membership->save();

            if ($saved) {
                wp_send_json_success(array(
                    'action' => 'reload',
                    'msg' => 'Plan changed successfully!'
                ));
            } else {
                throw new Exception('Failed to save membership');
            }

        } catch (Exception $e) {
            // If failed, fallback to checkout
            $checkout_url = function_exists('wu_get_registration_url') ?
                wu_get_registration_url(array('plan_id' => $plan_id)) :
                home_url();

            wp_send_json_success(array(
                'action' => 'redirect',
                'url' => $checkout_url,
                'msg' => $e->getMessage()
            ));
        }
    }
}

/**
 * Initialize the plugin
 */
function custom_admin_dashboard_init() {
    return Custom_Admin_Dashboard::get_instance();
}

// Start the plugin
add_action('plugins_loaded', 'custom_admin_dashboard_init');

/**
 * Activation hook
 */
register_activation_hook(__FILE__, function() {
    // Activation tasks if needed
    flush_rewrite_rules();
});

/**
 * Deactivation hook
 */
register_deactivation_hook(__FILE__, function() {
    // Deactivation tasks if needed
    flush_rewrite_rules();
});
