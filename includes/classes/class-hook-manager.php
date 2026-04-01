<?php

/**
 * Hook Manager Class
 *
 * Manages the initialization of hooks, activation, and deactivation processes.
 *
 * @package EmployeeEvaluationPortal
 */

namespace EEP\Classes;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

class Hook_Manager
{

    public static function initialize()
    {
        // Initialization code here
    }

    /**
     * Handle Plugin Activation
     *
     * @return void
     */
    public static function on_activation($network_wide)
    {
        // Ensure the Capabilities class is loaded
        if (class_exists('EEP\Classes\Capabilities')) {
            // Register capabilities and assign them to roles.
            $capabilities = new Capabilities();
            // Additional code here

        } else {
            
        }

        // Ensure the Main class is instantiated
        Main::get_instance();

        // Flush rewrite rules
        flush_rewrite_rules();
    }
    /**
     * Handle Plugin Deactivation
     *
     * @return void
     */
    public static function on_deactivation()
    {


        // Flush rewrite rules to remove CPT URLs.
        flush_rewrite_rules();
    }
}
