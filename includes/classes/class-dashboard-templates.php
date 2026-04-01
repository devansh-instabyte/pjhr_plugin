<?php
namespace EEP\Classes;

// Function to load custom dashboard templates based on user role and page slug
function load_custom_dashboard_templates() {
    global $post;
    $current_user = wp_get_current_user();

    // Check if the current page is one of the dashboard pages
    if (is_page('director-dashboard') && in_array('director', $current_user->roles)) {
        include plugin_dir_path(__FILE__) . 'class-director-dashboard.php';
        exit;
    }

    if (is_page('manager-dashboard') && in_array('manager', $current_user->roles)) {
        include plugin_dir_path(__FILE__) . 'class-manager-dashboard.php';
        exit;
    }

    if (is_page('employee-dashboard') && in_array('employee', $current_user->roles)) {
        include plugin_dir_path(__FILE__) . 'class-employee-dashboard.php';
        exit;
    }

    // Redirect if a user tries to access a dashboard page they don't have permissions for
    if ((is_page('director-dashboard') && !in_array('director', $current_user->roles)) ||
        (is_page('manager-dashboard') && !in_array('manager', $current_user->roles)) ||
        (is_page('employee-dashboard') && !in_array('employee', $current_user->roles))) {
        wp_redirect(home_url());
        exit;
    }
}
add_action('template_redirect', 'EEP\Classes\load_custom_dashboard_templates');