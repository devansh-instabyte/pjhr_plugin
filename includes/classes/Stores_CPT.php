<?php
/**
 * Stores CPT Class
 *
 * Manages the Stores Custom Post Type, including registration, meta boxes, and data handling.
 *
 * @package EmployeeEvaluationPortal
 */

namespace EEP\Classes;

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class Stores_CPT {
    public function __construct() {
        add_action('init', [$this, 'register_stores_cpt']);
        add_action('init', [$this, 'register_area_taxonomy']);
        add_action('add_meta_boxes', [$this, 'add_meta_boxes']);
        add_action('save_post', [$this, 'save_meta_box_data']);
        add_action('admin_menu', [$this, 'remove_meta_boxes']);
        add_action('wp_insert_post_data', [$this, 'disable_comments'], 10, 2);
    }

    public function register_stores_cpt() {
        $labels = [
            'name'               => _x('Stores', 'post type general name', 'employee-evaluation-portal'),
            'singular_name'      => _x('Store', 'post type singular name', 'employee-evaluation-portal'),
            'menu_name'          => _x('Stores', 'admin menu', 'employee-evaluation-portal'),
            'name_admin_bar'     => _x('Store', 'add new on admin bar', 'employee-evaluation-portal'),
            'add_new'            => _x('Add New', 'store', 'employee-evaluation-portal'),
            'add_new_item'       => __('Add New Store', 'employee-evaluation-portal'),
            'new_item'           => __('New Store', 'employee-evaluation-portal'),
            'edit_item'          => __('Edit Store', 'employee-evaluation-portal'),
            'view_item'          => __('View Store', 'employee-evaluation-portal'),
            'all_items'          => __('All Stores', 'employee-evaluation-portal'),
            'search_items'       => __('Search Stores', 'employee-evaluation-portal'),
            'parent_item_colon'  => __('Parent Stores:', 'employee-evaluation-portal'),
            'not_found'          => __('No stores found.', 'employee-evaluation-portal'),
            'not_found_in_trash' => __('No stores found in Trash.', 'employee-evaluation-portal')
        ];

        $args = [
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => ['slug' => 'store'],
            'capability_type'    => 'post',
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => null,
            'supports'           => ['title', 'editor', 'author', 'thumbnail', 'excerpt', 'comments'],
            'menu_icon'          => 'dashicons-store' // Icon for Stores CPT
        ];

        register_post_type('store', $args);
    }

    public function register_area_taxonomy() {
        $labels = [
            'name'              => _x('Areas', 'taxonomy general name', 'employee-evaluation-portal'),
            'singular_name'     => _x('Area', 'taxonomy singular name', 'employee-evaluation-portal'),
            'search_items'      => __('Search Areas', 'employee-evaluation-portal'),
            'all_items'         => __('All Areas', 'employee-evaluation-portal'),
            'parent_item'       => __('Parent Area', 'employee-evaluation-portal'),
            'parent_item_colon' => __('Parent Area:', 'employee-evaluation-portal'),
            'edit_item'         => __('Edit Area', 'employee-evaluation-portal'),
            'update_item'       => __('Update Area', 'employee-evaluation-portal'),
            'add_new_item'      => __('Add New Area', 'employee-evaluation-portal'),
            'new_item_name'     => __('New Area Name', 'employee-evaluation-portal'),
            'menu_name'         => __('Areas', 'employee-evaluation-portal'),
        ];

        $args = [
            'hierarchical'      => true,
            'labels'            => $labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => ['slug' => 'area'],
        ];

        register_taxonomy('area', ['store'], $args);
    }

    public function add_meta_boxes() {
        // add_meta_box(
        //     'store_manager',
        //     __('Store Manager', 'employee-evaluation-portal'),
        //     [$this, 'render_meta_box'],
        //     'store',
        //     'normal',
        //     'high'
        // );
        add_meta_box(
            'store_area',
            __('Store Area', 'employee-evaluation-portal'),
            [$this, 'render_area_meta_box'],
            'store',
            'normal',
            'high'
        );
        add_meta_box(
            'area_supervisor',
            __('Area Supervisor', 'employee-evaluation-portal'),
            [$this, 'render_area_supervisor_meta_box'],
            'store',
            'side',
            'default'
        );
    }

    public function render_meta_box($post) {
        wp_nonce_field('save_store_manager', 'store_manager_nonce');

        $value = get_post_meta($post->ID, '_store_manager', true);

        // $users = get_users([
        //     'role__in' => ['administrator', 'manager','area_supervisor','assistant_manager'], 
        // ]);

        // echo '<label for="store_manager">';
        // _e('Select a manager for this store:', 'employee-evaluation-portal');
        // echo '</label> ';
        // echo '<select id="store_manager" name="store_manager">';
        // echo '<option value="">' . __('Select a manager', 'employee-evaluation-portal') . '</option>';
        // foreach ($users as $user) {
        //     $full_name = trim($user->first_name . ' ' . $user->last_name);
        //     $user_name = $user->user_login;
        //     echo '<option value="' . esc_attr($user->ID) . '" ' . selected($value, $user->ID, false) . '>';
        //     echo !empty($full_name) ? esc_html($full_name) : esc_html($user_name);
        //     echo '</option>';
        // }
        // echo '</select>';
    }

    public function render_area_meta_box($post) {
        wp_nonce_field('save_store_area', 'store_area_nonce');

        $terms = wp_get_post_terms($post->ID, 'area', ['fields' => 'ids']);
        $value = !empty($terms) ? $terms[0] : '';

        $areas = get_terms([
            'taxonomy' => 'area',
            'hide_empty' => false,
        ]);

        echo '<label for="store_area">';
        _e('Select an area for this store:', 'employee-evaluation-portal');
        echo '</label> ';
        echo '<select id="store_area" name="store_area">';
        echo '<option value="">' . __('Select an area', 'employee-evaluation-portal') . '</option>';
        foreach ($areas as $area) {
            echo '<option value="' . esc_attr($area->term_id) . '" ' . selected($value, $area->term_id, false) . '>';
            echo esc_html($area->name);
            echo '</option>';
        }
        echo '</select>';
    }

    public function render_area_supervisor_meta_box($post) {
        wp_nonce_field('save_area_supervisor', 'area_supervisor_nonce');

        $value = get_post_meta($post->ID, '_area_supervisor', true);

        $users = get_users([
            'role__in' => ['manager', 'director', 'area_supervisor'], // Adjust roles as needed
        ]);

        echo '<label for="area_supervisor">';
        _e('Select a supervisor for this area:', 'employee-evaluation-portal');
        echo '</label> ';
        echo '<select id="area_supervisor" name="area_supervisor">';
        echo '<option value="">' . __('Select a supervisor', 'employee-evaluation-portal') . '</option>';
        // foreach ($users as $user) {
        //     $full_name = $user->first_name . ' ' . $user->last_name;
        //     echo '<option value="' . esc_attr($user->ID) . '" ' . selected($value, $user->ID, false) . '>' . esc_html($full_name) . '</option>';
        // }
        foreach ($users as $user) {
            // print_r($user);
            $full_name = trim($user->first_name . ' ' . $user->last_name);
            $user_name = $user->user_login;
            echo '<option value="' . esc_attr($user->ID) . '" ' . selected($value, $user->ID, false) . '>';
            echo !empty($full_name) ? esc_html($full_name) : esc_html($user_name);
            echo '</option>';
        }
        
        echo '</select>';
    }

    public function save_meta_box_data($post_id) {
        if (!isset($_POST['store_manager_nonce'])) {
            return;
        }

        if (!wp_verify_nonce($_POST['store_manager_nonce'], 'save_store_manager')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        if (isset($_POST['store_manager'])) {
            $manager_id = sanitize_text_field($_POST['store_manager']);
            update_post_meta($post_id, '_store_manager', $manager_id);
        }

        if (isset($_POST['store_area_nonce']) && wp_verify_nonce($_POST['store_area_nonce'], 'save_store_area')) {
            if (isset($_POST['store_area'])) {
                $area_id = sanitize_text_field($_POST['store_area']);
                wp_set_post_terms($post_id, [$area_id], 'area');
            }
        }

        if (isset($_POST['area_supervisor_nonce']) && wp_verify_nonce($_POST['area_supervisor_nonce'], 'save_area_supervisor')) {
            if (isset($_POST['area_supervisor'])) {
                $supervisor_id = sanitize_text_field($_POST['area_supervisor']);
                update_post_meta($post_id, '_area_supervisor', $supervisor_id);
            }
        }
    }

    public function remove_meta_boxes() {
        remove_meta_box('commentstatusdiv', 'store', 'normal'); // Hide discussion box
    }

    public function disable_comments($data, $postarr) {
        if ($data['post_type'] === 'store') {
            $data['comment_status'] = 'closed';
            $data['ping_status'] = 'closed';
        }
        return $data;
    }
}