<?php

/**
 * Capabilities Class
 *
 * Manages custom capabilities for the plugin.
 *
 * @package EmployeeEvaluationPortal
 */

namespace EEP\Classes;

use EEP\Traits\Sanitization;

//require_once EEP_PLUGIN_DIR . 'includes/traits/trait-sanitization.php';

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

class Capabilities
{
    use Sanitization;

    public function __construct()
    {
        add_action('pre_get_posts', [$this, 'restrict_access']);
        add_action('admin_menu', [$this, 'customize_admin_menu']);
        add_action('admin_init', [$this, 'restrict_admin_access']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_styles']);
    }

    public function restrict_access($query)
    {
        if (!is_admin() && $query->is_main_query() && (is_post_type_archive('employee') || is_post_type_archive('evaluation') || is_post_type_archive('file'))) {
            $user = wp_get_current_user();
            if (in_array('administrator', $user->roles) || in_array('director', $user->roles)) {
                // Directors and administrators can see everything
                return;
            }

            $meta_query = [
                'relation' => 'OR',
                [
                    'key' => '_file_employee_id',
                    'value' => $user->ID,
                    'compare' => '='
                ],
                [
                    'key' => 'associated_employee_id',
                    'value' => $user->ID,
                    'compare' => '='
                ],
                [
                    'key' => 'supervisor',
                    'value' => $user->ID,
                    'compare' => '='
                ]
            ];

            if (in_array('manager', $user->roles)) {
                // Managers can see their own profile, evaluations, and files as well as those who have the manager designated as their supervisor
                $meta_query[] = [
                    'key' => 'supervisor',
                    'value' => $user->ID,
                    'compare' => '='
                ];
            }

            if (in_array('area_supervisor', $user->roles)) {
                // Area supervisors can see the managers and employees in their area
                $area = get_user_meta($user->ID, 'area', true);
                $meta_query[] = [
                    'key' => 'area',
                    'value' => $area,
                    'compare' => '='
                ];
            }

            $query->set('meta_query', $meta_query);
        }
    }

    public function customize_admin_menu()
    {
        $user = wp_get_current_user();

        if (in_array('administrator', $user->roles) || in_array('director', $user->roles) || in_array('manager', $user->roles)) {
            // Rename Users to Employees
            global $menu;
            foreach ($menu as $key => $value) {
                if ($value[0] == 'Users') {
                    $menu[$key][0] = 'Employees';
                }
            }
        }

        if (in_array('area_supervisor', $user->roles)) {
            // Remove Posts and Pages
            remove_menu_page('edit.php'); // Posts
            remove_menu_page('edit.php?post_type=page'); // Pages
        }

        if (in_array('manager', $user->roles) || in_array('area_supervisor', $user->roles)) {
            // Remove all other menu items except Evaluations, Files, and Users (renamed to Employees)
            remove_menu_page('index.php'); // Dashboard
            remove_menu_page('upload.php'); // Media
            remove_menu_page('edit-comments.php'); // Comments
            remove_menu_page('themes.php'); // Appearance
            remove_menu_page('plugins.php'); // Plugins
            remove_menu_page('tools.php'); // Tools
            remove_menu_page('options-general.php'); // Settings
        }
    }

    public function restrict_admin_access()
    {
        $user = wp_get_current_user();

        if (in_array('manager', $user->roles) || in_array('area_supervisor', $user->roles)) {
            global $pagenow;

            if ($pagenow == 'index.php') {
                wp_redirect(admin_url('edit.php?post_type=evaluation'));
                exit;
            }
        }
    }

    public function enqueue_admin_styles()
    {
        $user = wp_get_current_user();

        if (in_array('director', $user->roles) || in_array('area_supervisor', $user->roles) || in_array('manager', $user->roles)) {
            wp_enqueue_style('custom-admin-styles', EEP_PLUGIN_URL . 'assets/css/custom-admin-styles.css');
        }
    }
}
