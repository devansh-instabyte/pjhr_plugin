<?php

/**
 * Class Evaluation_CPT
 *
 * Handles the registration and management of the Evaluation Custom Post Type.
 *
 * @package EmployeeEvaluationPortal
 */

namespace EEP\Classes;

use EEP\Traits\Sanitization;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Class Evaluation_CPT
 *
 * Manages the Evaluation Custom Post Type, including registration, meta boxes, and data saving.
 */
class Evaluation_CPT
{

    /**
     * Use the Sanitization trait for handling data sanitization and validation.
     */
    use Sanitization;

    /**
     * Constructor to initialize hooks.
     */
    public function __construct()
    {
        add_action('init', array($this, 'register_evaluation_cpt'));
        add_action('add_meta_boxes', array($this, 'add_evaluation_meta_boxes'));
        add_action('save_post_evaluation', array($this, 'save_evaluation_meta_boxes'));
//         add_action('save_post_evaluation', array($this, 'save_additional_signatures'));
        add_action('admin_menu', array($this, 'remove_meta_boxes')); // Add this line
        add_action('wp_insert_post_data', [$this, 'disable_comments'], 10, 2);
    }

    /**
     * Registers the Evaluation Custom Post Type.
     */
    public function register_evaluation_cpt()
    {
        $labels = [
            'name'               => _x('Evaluations', 'post type general name', 'employee-evaluation-portal'),
            'singular_name'      => _x('Evaluation', 'post type singular name', 'employee-evaluation-portal'),
            'menu_name'          => _x('Evaluations', 'admin menu', 'employee-evaluation-portal'),
            'name_admin_bar'     => _x('Evaluation', 'add new on admin bar', 'employee-evaluation-portal'),
            'add_new'            => _x('Add New', 'evaluation', 'employee-evaluation-portal'),
            'add_new_item'       => __('Add New Evaluation', 'employee-evaluation-portal'),
            'new_item'           => __('New Evaluation', 'employee-evaluation-portal'),
            'edit_item'          => __('Edit Evaluation', 'employee-evaluation-portal'),
            'view_item'          => __('View Evaluation', 'employee-evaluation-portal'),
            'all_items'          => __('All Evaluations', 'employee-evaluation-portal'),
            'search_items'       => __('Search Evaluations', 'employee-evaluation-portal'),
            'parent_item_colon'  => __('Parent Evaluations:', 'employee-evaluation-portal'),
            'not_found'          => __('No evaluations found.', 'employee-evaluation-portal'),
            'not_found_in_trash' => __('No evaluations found in Trash.', 'employee-evaluation-portal')
        ];

        $args = [
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => ['slug' => 'evaluation'],
            'capability_type'    => 'post',
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => null,
            'supports'           => ['title', 'editor', 'author', 'thumbnail', 'excerpt'],
            'menu_icon'          => 'dashicons-clipboard' // Icon for Evaluations CPT
        ];

        register_post_type('evaluation', $args);
    }

    /**
     * Adds custom meta boxes to the Evaluation CPT.
     */
    public function add_evaluation_meta_boxes()
    {
        add_meta_box(
            'evaluation_details',
            __('Evaluation Details', 'employee-evaluation-portal'),
            array($this, 'render_evaluation_meta_box'),
            'evaluation',
            'normal',
            'high'
        );
        // add_meta_box(
        //     'additional_signatures',
        //     __('Additional Signatures', 'employee-evaluation-portal'),
        //     array($this, 'render_additional_signatures_meta_box'),
        //     'evaluation',
        //     'normal',
        //     'high'
        // );
    }

    /**
     * Renders the custom meta box for Evaluation CPT.
     *
     * @param \WP_Post $post The current post object.
     */
    public function render_evaluation_meta_box($post)
    {
        // Retrieve current values
        $last_evaluation_date = get_post_meta($post->ID, 'last_evaluation_date', true);
        $evaluation_date = get_post_meta($post->ID, 'evaluation_date', true);
        // $supervisor_signature_name = get_post_meta($post->ID, 'supervisor_signature_name', true);   // Employee Signature Save
        // $evaluator_signature_name = get_post_meta($post->ID, 'evaluator_signature_name', true);

        $supervisor_signature_image = get_post_meta($post->ID, 'supervisor_signature_image', true);
        $evaluator_signature_image = get_post_meta($post->ID, 'evaluator_signature_image', true);
        $leadership_score = get_post_meta($post->ID, 'leadership_score', true);
        $skills_score = get_post_meta($post->ID, 'skills_score', true);
        $employee_id   = get_post_meta($post->ID, 'associated_employee_id', true);
        $manager_id    = get_post_meta($post->ID, 'manager_id', true);
        $employee_level = get_post_meta($post->ID, 'employee_level', true);
        $test_out = get_post_meta($post->ID, 'test_out', true);
        $supervisor_id = get_post_meta($post->ID, 'supervisor_id', true);
        $edited_evalution = get_post_meta($post->ID, 'edited_evalution', true);
        $edited_by = get_post_meta($post->ID, 'edited_by', true);
        $emp_notes = get_post_meta($post->ID, 'emp_notes', true);
        $exp_eval_date = get_post_meta($post->ID, 'exp_eval_date', true);
        $manager_notes = get_post_meta($post->ID, 'manager_notes', true);


        // Add nonce for security and authentication
        wp_nonce_field('save_evaluation_meta_boxes', 'evaluation_meta_boxes_nonce');

        // Fetch supervisors
        $supervisors = get_users(array(
            'role__in' => array('director', 'area_supervisor', 'manager','assistant_manager'),
            'orderby'  => 'display_name',
            'order'    => 'ASC',
            'number'   => -1, // Retrieve all supervisors
        ));

        // Fetch employees
        $employees = get_users(array(
            'role__not_in' => array('administrator', 'director',),
            'orderby'      => 'display_name',
            'order'        => 'ASC',
            'number'       => -1, // Retrieve all employees
        ));
        // echo "here post meta";
        // print_r('tt' . $supervisor_id);1

?>
        <p>
            <label for="associated_employee_id"><?php esc_html_e('Associated Employee:', 'employee-evaluation-portal'); ?></label><br />
            <select name="associated_employee_id" id="associated_employee_id" class="select2" aria-describedby="associated_employee_id_description">
                <option value=""><?php esc_html_e('Select Employee', 'employee-evaluation-portal'); ?></option>
                <?php foreach ($employees as $employee) : ?>
                    <?php
                    $full_name = trim($employee->first_name . ' ' . $employee->last_name);
                    $user_name = $employee->user_login;
                    ?>
                    <option value="<?php echo esc_attr($employee->ID); ?>" <?php selected($employee_id, $employee->ID); ?>>
                        <?php echo !empty($full_name) ? esc_html($full_name) : esc_html($user_name); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <p id="associated_employee_id_description" class="description"><?php esc_html_e('Select the employee being evaluated.', 'employee-evaluation-portal'); ?></p>
        </p>

        <p>
            <label for="employee_level"><?php esc_html_e('Employee Level:', 'employee-evaluation-portal'); ?></label><br />
            <select name="employee_level" id="employee_level" aria-describedby="employee_level_description">
                <option value=""><?php esc_html_e('Select Level', 'employee-evaluation-portal'); ?></option>
                <option value="entry" <?php selected($employee_level, 'entry'); ?>><?php esc_html_e('Entry Level', 'employee-evaluation-portal'); ?></option>
                <option value="l1" <?php selected($employee_level, 'l1'); ?>><?php esc_html_e('L1', 'employee-evaluation-portal'); ?></option>
                <option value="l2" <?php selected($employee_level, 'l2'); ?>><?php esc_html_e('L2', 'employee-evaluation-portal'); ?></option>
                <option value="l3" <?php selected($employee_level, 'l3'); ?>><?php esc_html_e('L3', 'employee-evaluation-portal'); ?></option>
            </select>
        <p id="employee_level_description" class="description"><?php esc_html_e('Select the current level of the employee.', 'employee-evaluation-portal'); ?></p>
        </p>

        <p>
            <label for="test_out"><?php esc_html_e('Test-Out Evaluation:', 'employee-evaluation-portal'); ?></label><br />
            <input type="checkbox" name="test_out" id="test_out" value="1" <?php checked($test_out, '1'); ?> />
        <p id="test_out_description" class="description"><?php esc_html_e('Check if this is a test-out evaluation.', 'employee-evaluation-portal'); ?></p>
        </p>

        <p>
            <label for="supervisor_id"><?php esc_html_e('Supervisor at Time of Evaluation:', 'employee-evaluation-portal'); ?></label><br />
            <select name="supervisor_id" id="supervisor_id" class="select2" aria-describedby="supervisor_id_description">
                <option value=""><?php esc_html_e('Select Supervisor', 'employee-evaluation-portal'); ?></option>
                <?php foreach ($supervisors as $supervisor) : ?>
                    <?php $full_name = trim($supervisor->first_name . ' ' . $supervisor->last_name);
                    $user_name = $supervisor->user_login;
                    ?>
                    <option value="<?php echo esc_attr($supervisor->ID); ?>" <?php selected($supervisor_id, $supervisor->ID); ?>>
                        <?php echo !empty($full_name) ? esc_html($full_name) : esc_html($user_name); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <p id="supervisor_id_description" class="description"><?php esc_html_e('Select the supervisor at the time of evaluation.', 'employee-evaluation-portal'); ?></p>
        </p>

        <p>
            <label for="last_evaluation_date"><?php esc_html_e('Last Evaluation Date:', 'employee-evaluation-portal'); ?></label><br />
            <input type="date" name="last_evaluation_date" id="last_evaluation_date" value="<?php echo esc_attr($last_evaluation_date); ?>" class="regular-text" aria-describedby="last_evaluation_date_description" />
        <p id="last_evaluation_date_description" class="description"><?php esc_html_e('Select the date of the last evaluation.', 'employee-evaluation-portal'); ?></p>
        </p>

        <p>
            <label for="evaluation_date"><?php esc_html_e('Evaluation Date:', 'employee-evaluation-portal'); ?></label><br />
            <input type="date" name="evaluation_date" id="evaluation_date" value="<?php echo esc_attr($evaluation_date); ?>" class="regular-text" aria-describedby="evaluation_date_description" />
        <p id="evaluation_date_description" class="description"><?php esc_html_e('Select the date of the evaluation.', 'employee-evaluation-portal'); ?></p>
        </p>

        <!-- <p>
            <label for="supervisor_signature_name"><?php esc_html_e('Supervisor Signature Name:', 'employee-evaluation-portal'); ?></label><br />
            <input type="text" name="supervisor_signature_name" id="supervisor_signature_name" value="<?php echo esc_attr($supervisor_signature_name); ?>" class="regular-text" aria-describedby="supervisor_signature_name_description" />
        <p id="supervisor_signature_name_description" class="description"><?php esc_html_e('Enter the name of the supervisor.', 'employee-evaluation-portal'); ?></p>
        </p> -->

        <!-- <p>
        <label for="evaluator_signature_name"><?php esc_html_e('Evaluator Signature Name:', 'employee-evaluation-portal'); ?></label><br />
        <input type="text" name="evaluator_signature_name" id="evaluator_signature_name" value="<?php echo esc_attr($evaluator_signature_name); ?>" class="regular-text" aria-describedby="evaluator_signature_name_description" />
    <p id="evaluator_signature_name_description" class="description"><?php esc_html_e('Enter the name of the evaluator.', 'employee-evaluation-portal'); ?></p>
    </p> -->
        <p>
            <label for="supervisor_signature_image"><?php esc_html_e('Supervisor Signature Image:', 'employee-evaluation-portal'); ?></label><br />
            <input type="file" name="supervisor_signature_image" id="supervisor_signature_image" class="regular-text" aria-describedby="supervisor_signature_image_description" />
            <?php if ($supervisor_signature_image) : ?>
        <p id="supervisor_signature_image_description" class="description">
            <?php esc_html_e('Current Image:', 'employee-evaluation-portal'); ?>
            <a href="<?php echo esc_url($supervisor_signature_image); ?>" target="_blank"><?php echo basename($supervisor_signature_image); ?></a>
        </p>
    <?php endif; ?>
    </p>

    <p>
        <label for="evaluator_signature_image"><?php esc_html_e('Evaluator Signature Image:', 'employee-evaluation-portal'); ?></label><br />
        <input type="file" name="evaluator_signature_image" id="evaluator_signature_image" class="regular-text" aria-describedby="evaluator_signature_image_description" />
        <?php if ($evaluator_signature_image) : ?>
    <p id="evaluator_signature_image_description" class="description">
        <?php esc_html_e('Current Image 2:', 'employee-evaluation-portal'); ?>
        <a href="<?php echo esc_url($evaluator_signature_image); ?>" target="_blank"><?php echo basename($evaluator_signature_image); ?></a>
    </p>
<?php endif; ?>
</p>



<p>
    <label for="leadership_score"><?php esc_html_e('Leadership Score:', 'employee-evaluation-portal'); ?></label><br />
    <input type="number" name="leadership_score" id="leadership_score" value="<?php echo esc_attr($leadership_score); ?>" class="small-text" min="0" max="100" aria-describedby="leadership_score_description" />
<p id="leadership_score_description" class="description"><?php esc_html_e('Enter the leadership score (0-100).', 'employee-evaluation-portal'); ?></p>
</p>



<p>
    <label for="skills_score"><?php esc_html_e('Skills Score:', 'employee-evaluation-portal'); ?></label><br />
    <input type="number" name="skills_score" id="skills_score" value="<?php echo esc_attr($skills_score); ?>" class="small-text" min="0" max="100" aria-describedby="skills_score_description" />
<p id="skills_score_description" class="description"><?php esc_html_e('Enter the skills score (0-100).', 'employee-evaluation-portal'); ?></p>
</p>

<p>
    <label for="edited_by"><?php esc_html_e('Edited by:', 'employee-evaluation-portal'); ?></label><br />
    <input type="text" name="edited_by" id="edited_by" value="<?php echo esc_attr($edited_by); ?>" class="small-text"  />

</p>
<p>
    <label for="edited_evalution"><?php esc_html_e('Edited Evalution id:', 'employee-evaluation-portal'); ?></label><br />
    <input type="text" name="edited_evalution" id="edited_evalution" value="<?php echo esc_attr($edited_evalution); ?>" class="small-text"  />

</p>
<p>
    <label for="emp_notes"><?php esc_html_e('Employee Notes:', 'employee-evaluation-portal'); ?></label><br />
    <textarea name="emp_notes" id="emp_notes" rows="5" style="width:100%"><?php echo esc_attr($emp_notes); ?></textarea>

</p>
<p>
    <label for="manager_notes"><?php esc_html_e('Manager Notes:', 'employee-evaluation-portal'); ?></label><br />
    <textarea name="manager_notes" id="manager_notes" rows="5" style="width:100%" ><?php echo esc_attr($manager_notes); ?></textarea>

</p>
<p>
    <label for="exp_eval_date"><?php esc_html_e('Expected evalution date', 'employee-evaluation-portal'); ?></label><br />
    <input type="date" name="exp_eval_date" id="exp_eval_date" value="<?php echo esc_attr($exp_eval_date); ?>">
</p>
<?php
    }

    public function render_additional_signatures_meta_box($post)
    {
        // Retrieve current values
        $additional_signatures = get_post_meta($post->ID, 'additional_signatures', true);

        // Add nonce for security and authentication
        wp_nonce_field('save_additional_signatures', 'additional_signatures_nonce');

?>
    <!-- Evaluator Signature Save -->
    <!-- <div id="additional-signatures-container">
        <?php if (! empty($additional_signatures) && is_array($additional_signatures)) : ?>
            <?php foreach ($additional_signatures as $index => $signature) : ?>
                <div class="additional-signature">
                    <p>
                        <label for="additional_signature_name_<?php echo $index; ?>"><?php esc_html_e('Signature Name:', 'employee-evaluation-portal'); ?></label><br />
                        <input type="text" name="additional_signatures[<?php echo $index; ?>][name]" id="additional_signature_name_<?php echo $index; ?>" value="<?php echo esc_attr($signature['name']); ?>" class="regular-text" />
                    </p>
                    <p>
                        <label for="additional_signature_image_<?php echo $index; ?>"><?php esc_html_e('Signature Image:', 'employee-evaluation-portal'); ?></label><br />
                        <input type="file" name="additional_signatures[<?php echo $index; ?>][image]" id="additional_signature_image_<?php echo $index; ?>" class="regular-text" />
                        <?php if (! empty($signature['image'])) : ?>
                    <p><?php esc_html_e('Current Image:', 'employee-evaluation-portal'); ?> <a href="<?php echo esc_url($signature['image']); ?>" target="_blank"><?php echo basename($signature['image']); ?></a></p>
                <?php endif; ?>
                </p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <button type="button" id="add-signature-button"><?php esc_html_e('Add Signature', 'employee-evaluation-portal'); ?></button>
    <script>
        document.getElementById('add-signature-button').addEventListener('click', function() {
            var container = document.getElementById('additional-signatures-container');
            var index = container.children.length;
            var div = document.createElement('div');
            div.className = 'additional-signature';
            div.innerHTML = `
                    <p>
                        <label for="additional_signature_name_${index}"><?php esc_html_e('Signature Name:', 'employee-evaluation-portal'); ?></label><br/>
                        <input type="text" name="additional_signatures[${index}][name]" id="additional_signature_name_${index}" class="regular-text" />
                    </p>
                    <p>
                        <label for="additional_signature_image_${index}"><?php esc_html_e('Signature Image:', 'employee-evaluation-portal'); ?></label><br/>
                        <input type="file" name="additional_signatures[${index}][image]" id="additional_signature_image_${index}" class="regular-text" />
                    </p>
                `;
            container.appendChild(div);
        });
    </script> -->
<?php
    }

    /**
     * Saves the custom meta box data for Evaluation CPT.
     *
     * @param int $post_id The ID of the post being saved.
     */
    public function save_evaluation_meta_boxes($post_id)
    {
        // Check if nonce is set
        if (! isset($_POST['evaluation_meta_boxes_nonce'])) {
            return;
        }

        // Verify that the nonce is valid
        if (! wp_verify_nonce($_POST['evaluation_meta_boxes_nonce'], 'save_evaluation_meta_boxes')) {
            return;
        }

        // Check if user has permission to edit the post
        if (! current_user_can('edit_post', $post_id)) {
            return;
        }

        // Prevent auto-saving from triggering the save
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Sanitize and update 'associated_employee_id' if set
        if (isset($_POST['associated_employee_id'])) {
            $new_employee_id = intval($_POST['associated_employee_id']);
            update_post_meta($post_id, 'associated_employee_id', $new_employee_id);
        }

        // Sanitize and update 'employee_level' if set
        if (isset($_POST['employee_level'])) {
            $new_employee_level = sanitize_text_field($_POST['employee_level']);
            update_post_meta($post_id, 'employee_level', $new_employee_level);
        }

        // Sanitize and update 'test_out' if set
        $new_test_out = isset($_POST['test_out']) ? '1' : '0';
        update_post_meta($post_id, 'test_out', $new_test_out);

        // Sanitize and update 'supervisor_id' if set
        if (isset($_POST['supervisor_id'])) {
            $new_supervisor_id = intval($_POST['supervisor_id']);
            update_post_meta($post_id, 'supervisor_id', $new_supervisor_id);
        }

        // Sanitize and update 'last_evaluation_date' if set
        if (isset($_POST['last_evaluation_date'])) {
            $new_last_evaluation_date = sanitize_text_field($_POST['last_evaluation_date']);
            update_post_meta($post_id, 'last_evaluation_date', $new_last_evaluation_date);
        }

        // Sanitize and update 'evaluation_date' if set
        if (isset($_POST['evaluation_date'])) {
            $new_evaluation_date = sanitize_text_field($_POST['evaluation_date']);
            update_post_meta($post_id, 'evaluation_date', $new_evaluation_date);
        }

        if (isset($_POST['exp_eval_date'])) {
            $exp_eval_date = sanitize_text_field($_POST['exp_eval_date']);
            update_post_meta($post_id, 'exp_eval_date', $exp_eval_date);
        }
        
        // Sanitize and update 'supervisor_signature_name' if set
        if (isset($_POST['supervisor_signature_name'])) {
            $new_supervisor_signature_name = sanitize_text_field($_POST['supervisor_signature_name']);
            update_post_meta($post_id, 'supervisor_signature_name', $new_supervisor_signature_name);
        }

        // Handle file upload for 'supervisor_signature_image'
        if (isset($_FILES['supervisor_signature_image']) && $_FILES['supervisor_signature_image']['error'] === UPLOAD_ERR_OK) {
            $upload = wp_handle_upload($_FILES['supervisor_signature_image'], array('test_form' => false));
            if (isset($upload['url'])) {
                update_post_meta($post_id, 'supervisor_signature_image', $upload['url']);
            }
        }

        // Handle file upload for 'evaluator_signature_image'
        if (isset($_FILES['evaluator_signature_image']) && $_FILES['evaluator_signature_image']['error'] === UPLOAD_ERR_OK) {
            $upload = wp_handle_upload($_FILES['evaluator_signature_image'], array('test_form' => false));
            if (isset($upload['url'])) {
                update_post_meta($post_id, 'evaluator_signature_image', $upload['url']);
            }
        }

        // Sanitize and update 'leadership_score' if set and valid
        if (isset($_POST['leadership_score'])) {
            $leadership_score = intval($_POST['leadership_score']);
            if ($leadership_score >= 0 && $leadership_score <= 100) {
                update_post_meta($post_id, 'leadership_score', $leadership_score);
            }
        }

        // Sanitize and update 'skills_score' if set and valid
        if (isset($_POST['skills_score'])) {
            $skills_score = intval($_POST['skills_score']);
            if ($skills_score >= 0 && $skills_score <= 100) {
                update_post_meta($post_id, 'skills_score', $skills_score);
            }
        }
     
        if (isset($_POST['manager_notes'])) {
            $new_manager_notes = sanitize_textarea_field($_POST['manager_notes']);
            update_post_meta($post_id, 'manager_notes', $new_manager_notes);
        }
        if (isset($_POST['emp_notes'])) {
            $new_emp_notes = sanitize_textarea_field($_POST['emp_notes']);
            update_post_meta($post_id, 'emp_notes', $new_emp_notes);
        }
    }

    // public function save_additional_signatures($post_id)
    // {
    //     // Check if nonce is set
    //     if (! isset($_POST['additional_signatures_nonce'])) {
    //         return;
    //     }

    //     // Verify that the nonce is valid
    //     if (! wp_verify_nonce($_POST['additional_signatures_nonce'], 'save_additional_signatures')) {
    //         return;
    //     }

    //     // Check if user has permission to edit the post
    //     if (! current_user_can('edit_post', $post_id)) {
    //         return;
    //     }

    //     // Prevent auto-saving from triggering the save
    //     if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
    //         return;
    //     }

    //     Sanitize and update additional signatures
    //     if (isset($_POST['additional_signatures']) && is_array($_POST['additional_signatures'])) {
    //         $sanitized_signatures = array();
    //         foreach ($_POST['additional_signatures'] as $index => $signature) {
    //             $sanitized_signatures[$index]['name'] = sanitize_text_field($signature['name']);
    //             if (isset($_FILES['additional_signatures']['name'][$index]['image']) && $_FILES['additional_signatures']['error'][$index]['image'] === UPLOAD_ERR_OK) {
    //                 $upload = wp_handle_upload(array(
    //                     'name'     => $_FILES['additional_signatures']['name'][$index]['image'],
    //                     'type'     => $_FILES['additional_signatures']['type'][$index]['image'],
    //                     'tmp_name' => $_FILES['additional_signatures']['tmp_name'][$index]['image'],
    //                     'error'    => $_FILES['additional_signatures']['error'][$index]['image'],
    //                     'size'     => $_FILES['additional_signatures']['size'][$index]['image'],
    //                 ), array('test_form' => false));
    //                 if (isset($upload['url'])) {
    //                     $sanitized_signatures[$index]['image'] = $upload['url'];
    //                 }
    //             } else {
    //                 $sanitized_signatures[$index]['image'] = sanitize_text_field($signature['image']);
    //             }
    //         }
    //         update_post_meta($post_id, 'additional_signatures', $sanitized_signatures);
    //     }
    // }

    /**
     * Displays an admin notice after successfully saving evaluation details.
     */
    public function evaluation_updated_notice()
    {
?>
    <div class="notice notice-success is-dismissible">
        <p><?php esc_html_e('Evaluation details updated successfully.', 'employee-evaluation-portal'); ?></p>
    </div>
<?php
    }

    public function remove_meta_boxes()
    {
        remove_meta_box('commentstatusdiv', 'evaluation', 'normal'); // Hide discussion box
    }

    public function disable_comments($data, $postarr)
    {
        if ($data['post_type'] === 'evaluation') {
            $data['comment_status'] = 'closed';
            $data['ping_status'] = 'closed';
        }
        return $data;
    }
}
