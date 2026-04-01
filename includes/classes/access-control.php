<?php
/*
Plugin Name: Employee Evaluation Portal
Description: Adds custom user roles, capabilities, and fields for managing employee evaluations and files.
Version: 1.0
Author: Xponent21 Inc
Text Domain: employee-evaluation-portal
Domain Path: /languages
License: GPL-2.0-or-later
Requires at least: 5.0
Tested up to: 6.2
Requires PHP: 7.4
*/

// Prevent direct access to the file
if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Include Traits First
 */
require_once EEP_PLUGIN_DIR . 'includes/traits/Sanitization.php';

/**
 * Include Additional Functions (Autoloader and Template Loader)
 */
require_once EEP_PLUGIN_DIR . 'includes/functions.php';

/**
 * Register Activation and Deactivation Hooks
 */
register_activation_hook(__FILE__, array('EEP\Hook_Manager', 'on_activation'));
register_deactivation_hook(__FILE__, array('EEP\Hook_Manager', 'on_deactivation'));

/**
 * Initialize the Plugin
 */
if (class_exists('EEP\Main')) {
    \EEP\Main::get_instance();
}
