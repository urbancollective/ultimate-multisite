# Custom Admin Dashboard

A standalone WordPress plugin that replaces the default wp-admin dashboard with a custom, feature-rich dashboard optimized for WP Ultimo multisite environments.

## Description

This plugin completely replaces the default WordPress admin dashboard with a beautiful, modern interface that provides:

- **Welcome Section**: Personalized greeting with time-based messages
- **Current Site Overview**: Display current site information with featured image
- **Membership Details**: Show active membership plan and billing information
- **Progress Tracking**: Visual progress tracker for site setup tasks
- **Recommended Actions**: Smart recommendations based on completion status
- **Plans Slider**: Interactive carousel to browse and upgrade plans
- **Statistics Dashboard**: Quick access to website analytics
- **eCommerce Overview**: WooCommerce store performance metrics
- **Support Integration**: Quick access to support tickets and help resources
- **Instant Plan Upgrades**: One-click plan upgrades with AJAX

## Features

### 🎨 Modern Design
- Clean, card-based layout
- Responsive design for all devices
- Gradient backgrounds for visual appeal
- Smooth animations and transitions

### 🚀 Performance
- Optimized asset loading
- Conditional script/style enqueuing
- Minimal database queries
- Efficient AJAX handling

### 🔒 Security
- Nonce verification for AJAX requests
- Capability checks for access control
- Sanitized and escaped output
- WordPress coding standards compliant

### 🎯 WP Ultimo Integration
- Full integration with WP Ultimo v2.x
- Display customer memberships
- Show site information
- Plan upgrade functionality
- Invoice history display

## Installation

### Method 1: Manual Installation
1. Download the `custom-admin-dashboard` folder
2. Upload it to `/wp-content/plugins/` directory
3. Activate the plugin through the 'Plugins' menu in WordPress
4. Navigate to Dashboard to see the new interface

### Method 2: Git Clone
```bash
cd /path/to/wordpress/wp-content/plugins/
git clone [repository-url] custom-admin-dashboard
```

Then activate via WordPress admin.

## Requirements

- WordPress 5.8 or higher
- PHP 7.4 or higher
- WP Ultimo 2.x (recommended for full functionality)
- jQuery (included with WordPress)

## File Structure

```
custom-admin-dashboard/
├── custom-admin-dashboard.php  # Main plugin file
├── README.md                    # This file
├── includes/
│   ├── ajax-handlers.php       # AJAX request handlers
│   └── plans-slider.php        # Plans slider template
├── templates/
│   └── dashboard-template.php  # Main dashboard template
└── assets/
    ├── css/
    │   └── dashboard-styles.css # All dashboard styles
    └── js/
        └── dashboard-scripts.js # JavaScript functionality
```

## Customization

### Modifying Styles
Edit `/assets/css/dashboard-styles.css` to customize the appearance.

Key CSS classes:
- `.startyour-dashboard` - Main container
- `.startyour-site-card` - Site card styling
- `.startyour-membership-card` - Membership card styling
- `.startyour-services-slider` - Plans slider styling

### Modifying Templates
Edit `/templates/dashboard-template.php` to change the dashboard layout and content.

### Adding Custom Sections
You can add custom sections by editing the dashboard template or using WordPress hooks:

```php
add_action('cad_before_dashboard', 'my_custom_section');
function my_custom_section() {
    echo '<div class="my-custom-section">Custom content here</div>';
}
```

## Shortcode Support

The dashboard supports various shortcodes for dynamic content:

- `[syu_wpstats]` - Display website statistics
- `[mywp_ecommerce]` - Display eCommerce overview
- `[startyour_utilities]` - Display utility tools
- `[mywp_support_ui]` - Display support interface
- `[wu_site_maintenance]` - WP Ultimo maintenance mode toggle
- `[wu_domain_mapping]` - WP Ultimo domain mapping

## JavaScript API

### Global Functions

**Slider Control:**
```javascript
slideServices(direction); // direction: -1 or 1
goToSlide(index);         // index: slide number
```

**Modal Control:**
```javascript
openServiceModal(planId);
closeServiceModal();
```

**Plan Upgrade:**
```javascript
startYourInstantUpgrade(planId, checkoutUrl);
```

## AJAX Endpoints

### Plan Change
**Action:** `startyour_change_plan`

**Parameters:**
- `plan_id` (int) - Target plan ID
- `nonce` (string) - Security nonce

**Response:**
```json
{
    "success": true,
    "data": {
        "action": "reload|redirect",
        "url": "checkout-url",
        "msg": "message"
    }
}
```

## Hooks & Filters

### Actions
- `cad_before_dashboard` - Fires before dashboard content
- `cad_after_dashboard` - Fires after dashboard content

### Filters
- `cad_dashboard_data` - Filter dashboard data before rendering
- `cad_plans_query` - Filter plans query arguments

## Troubleshooting

### Dashboard Not Showing
1. Ensure the plugin is activated
2. Clear browser cache
3. Check for JavaScript errors in console
4. Verify WordPress and PHP versions meet requirements

### Styles Not Loading
1. Clear WordPress cache
2. Hard refresh browser (Ctrl+Shift+R)
3. Check file permissions on `/assets/` folder
4. Verify plugin URL is correct

### AJAX Errors
1. Check browser console for errors
2. Verify nonce is being passed correctly
3. Ensure WP Ultimo is installed and active
4. Check PHP error logs for server-side errors

## Browser Support

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)
- Mobile browsers (iOS Safari, Chrome Mobile)

## Changelog

### Version 1.0.0
- Initial release
- Complete dashboard replacement
- WP Ultimo integration
- Plans slider with instant upgrades
- Membership overview
- Progress tracking
- Responsive design
- AJAX plan switching

## Support

For support, please:
1. Check this README for common solutions
2. Review WordPress debug logs
3. Contact your administrator
4. Submit an issue on GitHub (if applicable)

## License

GPL v2 or later

## Credits

Developed for StartYour.website
Built with ❤️ for the WordPress community

## Notes

This plugin is designed to work seamlessly with WP Ultimo but can be adapted for other multisite configurations. Some features may require WP Ultimo to function fully.
