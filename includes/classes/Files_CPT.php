<?php

/**
 * Files CPT Class
 *
 * Manages the Files Custom Post Type, including registration, meta boxes, and data handling.
 *
 * @package EmployeeEvaluationPortal
 */

namespace EEP\Classes;

use EEP\Traits\Sanitization;

//require_once EEP_PLUGIN_DIR . 'includes/traits/trait-sanitization.php';

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class Files_CPT
{
    use Sanitization;

 

    public function __construct()
    {
        add_action('init', [$this, 'register_files_cpt']);
        add_action('add_meta_boxes', [$this, 'add_meta_boxes']);
        add_action('save_post_file', [$this, 'save_meta_box_data']);
        add_action('save_post_file', [$this, 'save_user_select_meta_box']);
        add_action('admin_menu', [$this, 'remove_meta_boxes']);
        add_action('wp_insert_post_data', [$this, 'disable_comments'], 10, 2);
        add_action('post_edit_form_tag', [$this, 'add_enctype_to_form']);
    }

    public function register_files_cpt()
    {
        $labels = [
            'name'               => _x('Files', 'post type general name', 'employee-evaluation-portal'),
            'singular_name'      => _x('File', 'post type singular name', 'employee-evaluation-portal'),
            'menu_name'          => _x('Files', 'admin menu', 'employee-evaluation-portal'),
            'name_admin_bar'     => _x('File', 'add new on admin bar', 'employee-evaluation-portal'),
            'add_new'            => _x('Add New', 'file', 'employee-evaluation-portal'),
            'add_new_item'       => __('Add New File', 'employee-evaluation-portal'),
            'new_item'           => __('New File', 'employee-evaluation-portal'),
            'edit_item'          => __('Edit File', 'employee-evaluation-portal'),
            'view_item'          => __('View File', 'employee-evaluation-portal'),
            'all_items'          => __('All Files', 'employee-evaluation-portal'),
            'search_items'       => __('Search Files', 'employee-evaluation-portal'),
            'parent_item_colon'  => __('Parent Files:', 'employee-evaluation-portal'),
            'not_found'          => __('No files found.', 'employee-evaluation-portal'),
            'not_found_in_trash' => __('No files found in Trash.', 'employee-evaluation-portal')
        ];

        $args = [
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => ['slug' => 'file'],
            'capability_type'    => 'post',
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => null,
            'supports'           => ['title', 'editor', 'author', 'thumbnail', 'excerpt'],
            'menu_icon'          => 'dashicons-media-document' // Icon for Files CPT
        ];

        register_post_type('file', $args);
    }

    public function add_meta_boxes()
    {
        add_meta_box(
            'file_document',
            __('File Document', 'employee-evaluation-portal'),
            [$this, 'render_meta_box'],
            'file',
            'normal',
            'high'
        );
        add_meta_box(
            'user_select',
            __('Assign User', 'employee-evaluation-portal'),
            [$this, 'render_user_select_meta_box'],
            'file',
            'normal',
            'high'
        );
    }


    public function add_enctype_to_form()
    {
        echo ' enctype="multipart/form-data"';
    }

    public function render_meta_box($post)
    {
        wp_nonce_field('save_file_document', 'file_document_nonce');

        $attachment_id = get_post_meta($post->ID, '_file_document_id', true);
        $file_url = $attachment_id ? wp_get_attachment_url($attachment_id) : '';

        echo '<label for="file_document">';
        _e('Upload a PDF document for this file:', 'employee-evaluation-portal');
        echo '</label>';
        echo '<input type="file" id="file_document" name="file_document" accept=".pdf" />';

        if ($file_url) {
            echo '<p>' . __('Current file:', 'employee-evaluation-portal') . ' <a href="' . esc_url($file_url) . '" target="_blank">' . basename($file_url) . '</a></p>';
        }

        echo '<p>' . __('Only PDF files are allowed.', 'employee-evaluation-portal') . '</p>';
    }
    


    public function save_meta_box_data($post_id)
    {

        // Security checks
        if (!isset($_POST['file_document_nonce']) || 
            !wp_verify_nonce($_POST['file_document_nonce'], 'save_file_document')) {
            return;
        }
    
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Check if the file input exists and has a file
        if (!isset($_FILES['file_document']) || empty($_FILES['file_document']['name'])) {
            return;
        }
        
        $file = $_FILES['file_document'];

        // Ensure there's no upload error
        if ($file['error'] !== UPLOAD_ERR_OK) {
            wp_die(__('File upload error.', 'employee-evaluation-portal'));
            return;
        }

        // Check file type - allow only PDF
        $file_type = wp_check_filetype($file['name']);
        if ($file_type['ext'] !== 'pdf' || $file_type['type'] !== 'application/pdf') {
            wp_die(__('Error: Only PDF files are allowed.', 'employee-evaluation-portal'));
            return;
        }

        // Upload the file
        $upload = wp_handle_upload($file, ['test_form' => false]);

        if (isset($upload['error']) && !empty($upload['error'])) {
            wp_die(__('Error uploading file: ' . $upload['error'], 'employee-evaluation-portal'));
            return;
        }
        
        if (isset($upload['file'])) {
            $file_path = $upload['file'];
            $file_url = $upload['url'];
            $attachment = [
                'post_mime_type' => $file_type['type'],
                'post_title'     => sanitize_file_name(basename($file_path)),
                'post_content'   => '',
                'post_status'    => 'inherit',
            ];

            // Insert into Media Library
            $attachment_id = wp_insert_attachment($attachment, $file_path, $post_id);
            print_r($attachment_id);
        
            if (is_wp_error($attachment_id)) {
                wp_die(__('Failed to insert attachment into the media library.', 'employee-evaluation-portal'));
                return;
            }

            // Generate metadata and attach it
            require_once ABSPATH . 'wp-admin/includes/image.php';
            $attach_data = wp_generate_attachment_metadata($attachment_id, $file_path);
            wp_update_attachment_metadata($attachment_id, $attach_data);

            // Save the attachment ID and URL in post meta
            update_post_meta($post_id, '_file_document_id', $attachment_id);
            update_post_meta($post_id, '_file_document_url', $file_url);
        }
    }



    public function remove_meta_boxes()
    {
        remove_meta_box('commentstatusdiv', 'file', 'normal'); // Hide discussion box
    }


  
    public function render_user_select_meta_box($post)
{
    $users = get_users([
        'role__in' => ['Subscriber', 'Employee']
    ]);
    $selected_user = get_post_meta($post->ID, '_assigned_user', true);

    echo '<select name="assigned_user" id="assigned_user" style="width: 100%;">';
    echo '<option value="">' . __('-- Select a User --', 'employee-evaluation-portal') . '</option>';

    foreach ($users as $user) {
        $selected = selected($selected_user, $user->ID, false);
        echo '<option value="' . esc_attr($user->ID) . '"' . $selected . '>' . esc_html($user->display_name) . '</option>';
    }

    echo '</select>';
}

    public function save_user_select_meta_box($post_id)
    {
        if (!isset($_POST['assigned_user'])) {
            return;
        }
        $assigned_user = sanitize_text_field($_POST['assigned_user']);
        update_post_meta($post_id, '_assigned_user', $assigned_user);
    }



    public function disable_comments($data, $postarr)
    {
        if ($data['post_type'] === 'file') {
            $data['comment_status'] = 'closed';
            $data['ping_status'] = 'closed';
        }
        return $data;
    }
}