<?php

/**
 * Employee Evaluation Portal Functions
 *
 * Contains utility functions used throughout the plugin, including
 * the autoloader, template loader, and other helper functions.
 *
 * @package EmployeeEvaluationPortal
 */

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * PSR-4 Autoloader
 *
 * Automatically loads classes and traits based on their namespace and class name.
 *
 * @param string $class The fully-qualified class or trait name.
 */
spl_autoload_register(function ($class) {
    // Namespace prefix to base directory mappings.
    $prefixes = [
        'EEP\\Classes\\' => EEP_PLUGIN_DIR . 'includes/classes/',
        'EEP\\Traits\\'  => EEP_PLUGIN_DIR . 'includes/traits/',
    ];

    foreach ($prefixes as $prefix => $base_dir) {
        // Does the class use the namespace prefix?
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            continue; // Move to the next registered autoloader.
        }

        // Get the relative class name.
        $relative_class = substr($class, $len);

        // Replace namespace separators with directory separators, append with .php
        $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

        // If the file exists, require it.
        if (file_exists($file)) {
            require $file;
            return;
        }
    }
});

/**
 * Template Part Loader Function
 *
 * Allows inclusion of template parts from the plugin or override by themes.
 *
 * @param string $slug The slug name for the generic template.
 * @param string $name Optional. The name of the specialized template.
 * @param array  $args Optional. Additional arguments to pass to the template.
 */
function eep_get_template_part($slug, $name = '', $args = array())
{
    $templates = array();
    $name      = (string) $name;

    if ('' !== $name) {
        $templates[] = "{$slug}-{$name}.php";
    }

    $templates[] = "{$slug}.php";

    /**
     * Filter the list of template files to search for.
     *
     * @param array  $templates List of template files.
     * @param string $slug      Slug name for the generic template.
     * @param string $name      Name of the specialized template.
     * @param array  $args      Additional arguments passed to the template.
     */
    $templates = apply_filters('eep_get_template_part', $templates, $slug, $name, $args);

    // Look for the template in the theme first.
    $located = locate_template($templates, false);

    if (! $located) {
        // If not found in theme, load from plugin.
        foreach ($templates as $template) {
            $plugin_path = EEP_PLUGIN_DIR . 'templates/' . $template;
            if (file_exists($plugin_path)) {
                $located = $plugin_path;
                break;
            }
        }
    }

    if ($located) {
        if (! empty($args) && is_array($args)) {
            // Extract variables to be used within the template.
            // Note: Using extract() can be risky if not handled properly.
            // Ensure that data is sanitized before extraction.
            extract($args); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        include $located;
    }
}

/**
 * Enqueue Additional Assets
 *
 * While your `Hook_Manager` class handles enqueuing, this function ensures
 * that any additional global scripts or styles can be loaded if necessary.
 *
 * @return void
 */
function eep_enqueue_additional_assets()
{
    // Enqueue Select2 library
    wp_enqueue_style('fontawsome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css');

    // Add a timestamp to avoid caching
    $script_version = time(); // Current timestamp as version

    wp_enqueue_style(
        'dd-custom',
        EEP_PLUGIN_URL . 'assets/css/dd-custom.css',
        array(),
        $script_version
    );
    wp_enqueue_style('simplebar', EEP_PLUGIN_URL . 'assets/css/simplebar/6.3.1/simplebar.css');
    wp_enqueue_style('flatpickr-css', 'https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css', array(),'4.6.13');
    wp_enqueue_script('flatpickr-js', 'https://cdn.jsdelivr.net/npm/flatpickr', array(), '4.6.13', true);
    wp_enqueue_script('dd-custom', EEP_PLUGIN_URL . 'assets/js/dd-custom.js', array('jquery'), $script_version, true);
    wp_enqueue_script('google-charts', 'https://www.gstatic.com/charts/loader.js', [], null, false);
    wp_enqueue_script('simplebar', EEP_PLUGIN_URL . 'assets/js/simplebar/6.3.1/simplebar.min.js', [], '6.3.1', false);


    // 768 = page ID of the edit evaluation form
    if (is_page(768)) {
        wp_enqueue_script(
            'edit-evaluation',
            EEP_PLUGIN_URL . 'assets/js/edit-evaluation.js',
            array(),
            '1.0',
            true
        );
    }

    // Fetch user-specific evaluation data

    wp_localize_script('dd-custom', 'ajax_object', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('file_upload_nonce'),
        // 'filter_posts_nonce'    => wp_create_nonce('filter_posts_nonce'),
    ]);

    // Initialize Select2

}
function admin_eep_enqueue_additional_assets()
{
    // Enqueue Select2 library

    wp_enqueue_style('select2-css', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css', array(), '4.1.0-rc.0');
    wp_enqueue_style('fontawsome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css');
    wp_enqueue_script('select2-js', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', array('jquery'), '4.1.0-rc.0', true);
    wp_enqueue_style('flatpickr-css', 'https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css', array(),'4.6.13');
    wp_enqueue_script('flatpickr-js', 'https://cdn.jsdelivr.net/npm/flatpickr', array(), '4.6.13', true);
    wp_enqueue_style('dd-custom', EEP_PLUGIN_URL . 'assets/css/dd-custom.css');
    wp_enqueue_script('dd-custom', EEP_PLUGIN_URL . 'assets/js/dd-custom.js', array('jquery'), null, true);
    wp_enqueue_script('google-charts', 'https://www.gstatic.com/charts/loader.js', [], null, false);

    // Fetch user-specific evaluation data

    wp_localize_script('dd-custom', 'ajax_object', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('file_upload_nonce'),
        // 'filter_posts_nonce'    => wp_create_nonce('filter_posts_nonce'),
    ]);

    // Initialize Select2
    wp_add_inline_script('select2-js', 'jQuery(document).ready(function($) { $(".select2").select2(); });');
}
add_action('wp_enqueue_scripts', 'eep_enqueue_additional_assets');
add_action('admin_enqueue_scripts', 'admin_eep_enqueue_additional_assets');





/**
 * Load Plugin Text Domain
 *
 * Enables localization for the plugin, allowing it to support multiple languages.
 *
 * @return void
 */
function eep_load_textdomain()
{
    load_plugin_textdomain('employee-evaluation-portal', false, basename(dirname(__FILE__)) . '/../languages/');
}
add_action('plugins_loaded', 'eep_load_textdomain');

/**
 * Example Utility Function: Get Manager's Display Name
 *
 * Retrieves the display name of a manager based on their user ID.
 *
 * @param int $manager_id The user ID of the manager.
 * @return string The display name of the manager or 'N/A' if not found.
 */
function eep_get_manager_display_name($manager_id)
{
    $manager = get_userdata($manager_id);
    return ($manager) ? esc_html($manager->display_name) : esc_html__('N/A', 'employee-evaluation-portal');
}

/**
 * Example Utility Function: Get Employee's Department
 *
 * Retrieves the department of an employee based on their user ID.
 *
 * @param int $employee_id The user ID of the employee.
 * @return string The department of the employee or 'N/A' if not found.
 */
function eep_get_employee_department($employee_id)
{
    $department = get_user_meta($employee_id, 'department', true);
    return (! empty($department)) ? esc_html($department) : esc_html__('N/A', 'employee-evaluation-portal');
}

/**
 * Example Utility Function: Sanitize and Validate Input
 *
 * Sanitizes a string input using WordPress's sanitize_text_field.
 *
 * @param string $input The input string to sanitize.
 * @return string The sanitized string.
 */
function eep_sanitize_input($input)
{
    return sanitize_text_field($input);
}

// function restrict_profile_page_access()
// {
//     if (is_page('profile')) {
//         $user = wp_get_current_user();
//         $allowed_roles = array('manager', 'area_supervisor');
//         if (empty(array_intersect($allowed_roles, $user->roles))) {
//             wp_redirect(home_url());
//             exit;
//         }
//     }
// }
// add_action('template_redirect', 'restrict_profile_page_access');

//Populate Fields
//add_filter('gform_pre_render', 'populate_supervisors_dropdown');
//add_filter('gform_pre_validation', 'populate_supervisors_dropdown');
//add_filter('gform_pre_submission_filter', 'populate_supervisors_dropdown');
//add_filter('gform_admin_pre_render', 'populate_supervisors_dropdown');

function populate_supervisors_dropdown($form)
{
    $target_form_id = 10;
    $target_field_id = 13;
    $hidden_email_field_id = 14;

    $user = wp_get_current_user();
    $current_user_email = $user->user_email;

    foreach ($form['fields'] as &$field) {
        if ($field->id == $hidden_email_field_id) {
            $field->defaultValue = $current_user_email;
        }

        if ($field->id == $target_field_id && $field->type == 'select') {
            $choices = array();
            $choices[] = array(
                'text' => esc_html__('Select Supervisor', 'employee-evaluation-portal'),
                'value' => ''
            );

            $supervisors = get_users(array(
                'role__in' => array('area_supervisor', 'manager')
            ));

            foreach ($supervisors as $supervisor) {
                $choices[] = array(
                    'text' => esc_html($supervisor->display_name),
                    'value' => esc_attr($supervisor->ID)
                );
            }

            $field->choices = $choices;
        }
    }
    return $form;
}



add_action('transition_post_status', 'update_event_frontend_on_publish', 10, 3);

function update_event_frontend_on_publish($new_status, $old_status, $post)
{
    // Check if the post type is 'mec-events' and the status is changed to 'publish'
    if ($post->post_type === 'mec-events' && $old_status !== 'publish' && $new_status === 'publish') {

        // Ensure the event is published
        if ($post->post_status === 'published') {
            // Clear cache if any caching is being used for events
            // For example, MEC has caching, so clear cache if needed:
            if (function_exists('mec_clear_cache')) {
                mec_clear_cache();  // Clear MEC cache (or similar function depending on your setup)
            }

            // You can also trigger the page to refresh with JavaScript if needed:
?>
            <script type="text/javascript">
                // Force MEC to refresh and show updated events
                location.reload();
            </script>
<?php
        }
    }
}

    function get_supervisor_slug($username)
    {
        return sanitize_title($username);
    }


add_filter('gform_pre_render_18', 'populate_users_dropdown_18');
add_filter('gform_pre_validation_18', 'populate_users_dropdown_18');
add_filter('gform_pre_submission_filter_18', 'populate_users_dropdown_18');
add_filter('gform_admin_pre_render_18', 'populate_users_dropdown_18');

function populate_users_dropdown_18($form)
{
    foreach ($form['fields'] as &$field) {
        if ($field->id == 25 && $field->type == 'select') {
            $field->choices = [];

            // placeholder
            $field->choices[] = [
                'text'       => 'Select User',
                'value'      => '',
                'isSelected' => true,
            ];

            $users = get_users([
                'orderby'   => 'display_name',
                'order'     => 'ASC',
                'role__in'  => ['assistant_manager', 'manager', 'employee', 'area_supervisor'],
                'meta_query' => [
                    'relation' => 'AND',

                    // �Kand must NOT be terminated
                    [
                        'relation' => 'OR',
                        [
                            'key'     => 'terminated',
                            'compare' => 'NOT EXISTS',
                        ],
                        [
                            'key'     => 'terminated',
                            'value'   => '1',
                            'compare' => '!=',
                        ],
                    ],
                ],
            ]);

            foreach ($users as $user) {
                $field->choices[] = [
                    'text'  => $user->display_name,
                    'value' => $user->ID,
                ];
            }
        }
        if(($field->id == 26) && $field->type == 'select' ){
            $field->choices = [];
            $stores = get_posts(array(
                'post_type' => 'store',
                'numberposts' => -1,
                'post__not_in' => [1497],
                'orderby' => 'ID',
                'order'   => 'ASC',
            ));
            foreach ($stores as $store) {
                $field->choices[] = [
                    'text'  => esc_html($store->post_title),
                    'value' => esc_attr($store->ID),
                ];
            }
        }
    }
    return $form;
}

add_filter('gform_pre_render_9', 'populate_users_dropdown_9');
add_filter('gform_pre_validation_9', 'populate_users_dropdown_9');
add_filter('gform_pre_submission_filter_9', 'populate_users_dropdown_9');
add_filter('gform_admin_pre_render_9', 'populate_users_dropdown_9');

function populate_users_dropdown_9($form)
{
    foreach ($form['fields'] as &$field) {
        if ($field->id == 26 && $field->type == 'select') {
            $field->choices = [];

            // placeholder
            $field->choices[] = [
                'text'       => 'Select User',
                'value'      => '',
                'isSelected' => true,
            ];

            $users = get_users([
                'orderby'   => 'display_name',
                'order'     => 'ASC',
                'role__in'  => ['assistant_manager', 'manager', 'employee', 'area_supervisor'],
                'meta_query' => [
                    'relation' => 'AND',

                    // �Kand must NOT be terminated
                    [
                        'relation' => 'OR',
                        [
                            'key'     => 'terminated',
                            'compare' => 'NOT EXISTS',
                        ],
                        [
                            'key'     => 'terminated',
                            'value'   => '1',
                            'compare' => '!=',
                        ],
                    ],
                ],
            ]);

            foreach ($users as $user) {
                $field->choices[] = [
                    'text'  => $user->display_name,
                    'value' => $user->ID,
                ];
            }
        }
        if(($field->id == 25) && $field->type == 'select' ){
            $field->choices = [];
            $stores = get_posts(array(
                'post_type' => 'store',
                'numberposts' => -1,
                'post__not_in' => [1497],
                'orderby' => 'ID',
                'order'   => 'ASC',
            ));
            foreach ($stores as $store) {
                $field->choices[] = [
                    'text'  => esc_html($store->post_title),
                    'value' => esc_attr($store->ID),
                ];
            }
        }
    }
    return $form;
}

add_filter('gform_pre_render_11', 'populate_users_dropdown_11');
add_filter('gform_pre_validation_11', 'populate_users_dropdown_11');
add_filter('gform_pre_submission_filter_11', 'populate_users_dropdown_11');
add_filter('gform_admin_pre_render_11', 'populate_users_dropdown_11');

function populate_users_dropdown_11($form)
{
    foreach ($form['fields'] as &$field) {
        if($field->id == 36){
            $current_user = wp_get_current_user();
            $field->defaultValue = $current_user->display_name;
        }
        if ($field->id == 33 && $field->type == 'select') {
            $field->choices = [];

            // placeholder
            $field->choices[] = [
                'text'       => 'Select User',
                'value'      => '',
                'isSelected' => true,
            ];

            $users = get_users([
                'orderby'   => 'display_name',
                'order'     => 'ASC',
                'role__in'  => ['assistant_manager', 'manager', 'employee', 'area_supervisor'],
                'meta_query' => [
                    'relation' => 'AND',

                    // �Kand must NOT be terminated
                    [
                        'relation' => 'OR',
                        [
                            'key'     => 'terminated',
                            'compare' => 'NOT EXISTS',
                        ],
                        [
                            'key'     => 'terminated',
                            'value'   => '1',
                            'compare' => '!=',
                        ],
                    ],
                ],
            ]);

            foreach ($users as $user) {
                $field->choices[] = [
                    'text'  => $user->display_name,
                    'value' => $user->ID,
                ];
            }
        }
        if(($field->id == 30 || $field->id == 32) && $field->type == 'select' ){
            $field->choices = [];
            $stores = get_posts(array(
                'post_type' => 'store',
                'numberposts' => -1,
                'post__not_in' => [1497],
                'orderby' => 'ID',
                'order'   => 'ASC',
            ));
            foreach ($stores as $store) {
                $field->choices[] = [
                    'text'  => esc_html($store->post_title),
                    'value' => esc_attr($store->ID),
                ];
            }
        }
        
    }
    return $form;
}

add_action('gform_after_submission_11', 'set_selected_user_inactive_status', 10, 2);

function set_selected_user_inactive_status($entry, $form) {
    $selected_user_id = rgar($entry, '33');
    if (!$selected_user_id) {
        return;
    }

    // Always mark them inactive
    // update_user_meta($selected_user_id, 'inactive_status', '1');
    $is_termination = strtolower(trim(sanitize_text_field(rgar($entry, '14'))));

if ($is_termination === 'yes') {
    update_user_meta($selected_user_id, 'inactive_status', '1');
    update_user_meta($selected_user_id, 'terminated', '1');
} else {
    // yahan inactive ko touch hi mat karo
    // (taaki apne-aap tick na ho)
    delete_user_meta($selected_user_id, 'terminated');
}




    // See if this submission is a termination (field 14)
    $is_termination = sanitize_text_field(rgar($entry, '14'));
    if (strtolower($is_termination) === 'yes') {

        update_user_meta($selected_user_id, 'terminated', '1');

        // Track who made the change (field 36)
        $raw_name = sanitize_text_field(rgar($entry, '36'));
        $changer_name = ucwords(strtolower($raw_name));
        $date = date_i18n('F j, Y');

        $entry_text = sprintf(
            'Termination status updated by %s on %s: Terminated',
            $changer_name,
            $date
        );

        $history = get_user_meta($selected_user_id, 'termination_history', true);
        if (!is_array($history)) {
            $history = [];
        }
        $history[] = $entry_text;

        update_user_meta($selected_user_id, 'termination_history', $history);
    } else {
        // In case user was reactivated (terminated field not set to 'yes')
        delete_user_meta($selected_user_id, 'terminated');
    }

    // Update store assignment logic
    maybe_handle_terminated_store_status($selected_user_id, $entry);
}

function maybe_handle_terminated_store_status($user_id, $entry = null) {
    $terminated          = get_user_meta($user_id, 'terminated', true);
    $terminated_store_id = 1497;
    $current_store       = get_user_meta($user_id, 'store', true);

    // Defaults when no GF entry (admin profile saves have no $entry)
    $store_choose = null;
    $new_store_id = null;

    // If called from Gravity Forms (has $entry), read fields safely
    if (is_array($entry)) {
        if (function_exists('rgar')) {
            $store_choose = sanitize_text_field(rgar($entry, '7'));   // Yes/No
            $new_store_id = sanitize_text_field(rgar($entry, '32'));  // Store ID
        } else {
            $store_choose = isset($entry['7'])  ? sanitize_text_field($entry['7'])  : null;
            $new_store_id = isset($entry['32']) ? sanitize_text_field($entry['32']) : null;
        }
    } else {
        // Optional: if you post fields from the admin profile, read them here
        if (isset($_POST['store_choose'])) {
            $store_choose = sanitize_text_field($_POST['store_choose']);
        }
        if (isset($_POST['new_store_id'])) {
            $new_store_id = sanitize_text_field($_POST['new_store_id']);
        }
    }

    // If terminated ? move to "Terminated" store and remember previous
    if ($terminated === '1') {
        if (
            ! get_user_meta($user_id, 'store_before_termination', true) &&
            $current_store &&
            (int) $current_store !== (int) $terminated_store_id
        ) {
            update_user_meta($user_id, 'store_before_termination', $current_store);
        }
        update_user_meta($user_id, 'store', $terminated_store_id);
        return;
    }

    // Not terminated:
    // Explicit store change (from GF/admin form)
    if ($store_choose === 'Yes' && ! empty($new_store_id)) {
        update_user_meta($user_id, 'store', $new_store_id);
        delete_user_meta($user_id, 'store_before_termination');
        return;
    }

    // Otherwise restore previous store if we have a backup
    $previous_store = get_user_meta($user_id, 'store_before_termination', true);
    if (! empty($previous_store)) {
        update_user_meta($user_id, 'store', $previous_store);
        delete_user_meta($user_id, 'store_before_termination');
    }
}

function handle_terminated_user_store_logic() {

    // Handle store switch logic when admin updates profile
    add_action('profile_update', function ($user_id, $old_user_data) {
        maybe_handle_terminated_store_status($user_id);
    }, 10, 2);

    // Disable store field in admin if user is terminated
    $disable_store_field = function ($user) {
        if (get_user_meta($user->ID, 'terminated', true) === '1') {
            echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                const storeField = document.querySelector('[name=\"store\"]');
                if (storeField) {
                    storeField.setAttribute('disabled', 'disabled');
                    const label = storeField.closest('tr');
                    if (label) {
                        label.style.opacity = '0.6';
                        const note = document.createElement('p');
                        note.textContent = 'Store field is locked for terminated users.';
                        note.style.fontSize = '13px';
                        note.style.color = '#666';
                        label.appendChild(note);
                    }
                }
            });
            </script>";
        }
    };

    add_action('show_user_profile', $disable_store_field);
    add_action('edit_user_profile', $disable_store_field);
}

// Boot logic
handle_terminated_user_store_logic();
function encode_id($id) {
    return rtrim(strtr(base64_encode($id), '+/', '-_'), '=');
}
function decode_id($string) {
    return base64_decode(strtr($string, '-_', '+/'));
}
add_action('init', function () {
    add_rewrite_rule(
        '^employee-forms/([^/]+)/([^/]+)/?$',
        'index.php?employee_form=1&form_code=$matches[1]&entry_code=$matches[2]',
        'top'
    );
});
add_filter('query_vars', function ($vars) {
    $vars[] = 'employee_form';
    $vars[] = 'form_code';
    $vars[] = 'entry_code';
    return $vars;
});
add_action('template_include', function ($template) {
    if (get_query_var('employee_form') === '1'){
        $template_file = plugin_dir_path(__DIR__) . 'templates/template-employee-view.php';
        if (file_exists($template_file)) {
            return $template_file;
            exit;
        }
    }
    return $template;
});
add_filter('pre_get_document_title', function ($title) {
    if (get_query_var('employee_form') === '1') {
        return 'Employee Form View | '.get_bloginfo('name');
    }
    return $title;
});

add_action('wp_ajax_get_user_info', 'get_user_info_by_id');
add_action('wp_ajax_nopriv_get_user_info', 'get_user_info_by_id');

function get_user_info_by_id() {
    $user_id = intval($_GET['user_id']);
    $user = get_user_by('ID', $user_id);

    if (!$user) {
        wp_send_json_error(['message' => 'User not found']);
    }

    $store = get_user_meta($user_id, 'store', true);
    $role_key = !empty($user->roles) ? $user->roles[0] : '';
    $job_title = get_role_label($role_key);
    //$display_name = $user->display_name;

    wp_send_json_success([
        'store' => $store,
        'job_title' => $job_title
        //'display_name' => $display_name
    ]);
}
function get_role_label($role_key) {
    global $wp_roles;
    if (!isset($wp_roles)) {
        $wp_roles = new WP_Roles();
    }

    $roles = $wp_roles->get_names();
    return isset($roles[$role_key]) ? $roles[$role_key] : $role_key;
}
