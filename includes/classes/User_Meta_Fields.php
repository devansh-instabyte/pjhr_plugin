<?php

/**
 * User Meta Fields Class
 *
 * Manages the addition and saving of custom user meta fields.
 *
 * @package EmployeeEvaluationPortal
 */

namespace EEP\Classes;

use EEP\Traits\Sanitization;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

class User_Meta_Fields
{

    use Sanitization;

    /**
     * Constructor
     *
     * Hooks into WordPress actions to add and save user meta fields.
     */
    public function __construct()
    {
        add_action('show_user_profile', [$this, 'add_custom_user_meta_fields']);
        add_action('edit_user_profile', [$this, 'add_custom_user_meta_fields']);

        add_action('personal_options_update', [$this, 'save_custom_user_meta_fields']);
        add_action('edit_user_profile_update', [$this, 'save_custom_user_meta_fields']);
    }

    /**
     * Add Custom User Meta Fields
     *
     * Displays custom fields on the user profile page.
     *
     * @param \WP_User $user The current user object.
     * @return void
     */
    public function add_custom_user_meta_fields($user)
    {
?>
        <h3><?php esc_html_e('Extra Profile Information', 'employee-evaluation-portal'); ?></h3>

        <table class="form-table">

            <tr>
                <th><label for="supervisor"><?php esc_html_e('Supervisor', 'employee-evaluation-portal'); ?></label></th>
                <td>
                    <select name="supervisor" id="supervisor" class="select2">
                        <option value=""><?php esc_html_e('Select Supervisor', 'employee-evaluation-portal'); ?></option>
                        <?php
                        $supervisors = get_users(array('role__in' => array('administrator','director', 'area_supervisor', 'manager')));
                        $selected_supervisor = get_user_meta($user->ID, 'supervisor', true);
                        foreach ($supervisors as $supervisor) {
                            echo '<option value="' . esc_attr($supervisor->ID) . '" ' . selected($selected_supervisor, $supervisor->ID, false) . '>' . esc_html($supervisor->display_name) . '</option>';
                        }
                        ?>
                    </select>
                    <br />
                    <span class="description"><?php esc_html_e('Please select your supervisor.', 'employee-evaluation-portal'); ?></span>
                </td>
            </tr>
            <tr>
                <th><label for="area"><?php esc_html_e('Area', 'employee-evaluation-portal'); ?></label></th>
                <td>
                    <select name="area" id="area" class="select2">
                        <option value=""><?php esc_html_e('Select Area', 'employee-evaluation-portal'); ?></option>
                        <?php
                        $areas = get_terms(array(
                            'taxonomy' => 'area',
                            'hide_empty' => false
                        ));
                        $selected_area = get_user_meta($user->ID, 'area', true);
                        foreach ($areas as $area) {
                            echo '<option value="' . esc_attr($area->term_id) . '" ' . selected($selected_area, $area->term_id, false) . '>' . esc_html($area->name) . '</option>';
                        }
                        ?>
                    </select>
                    <br />
                    <span class="description"><?php esc_html_e('Please select your area.', 'employee-evaluation-portal'); ?></span>
                </td>
            </tr>
            <tr>
                <th><label for="store"><?php esc_html_e('Store', 'employee-evaluation-portal'); ?></label></th>
                <td>
                    <select name="store" id="store" class="select2">
                        <option value=""><?php esc_html_e('Select Store', 'employee-evaluation-portal'); ?></option>
                        <?php
                        $stores = get_posts(array(
                            'post_type' => 'store',
                            'numberposts' => -1
                        ));
                        $selected_store = get_user_meta($user->ID, 'store', true);
                        foreach ($stores as $store) {
                            echo '<option value="' . esc_attr($store->ID) . '" ' . selected($selected_store, $store->ID, false) . '>' . esc_html($store->post_title) . '</option>';
                        }
                        ?>
                    </select>
                    <br />
                    <span class="description"><?php esc_html_e('Please select your store.', 'employee-evaluation-portal'); ?></span>
                </td>
            </tr>
            <tr>
                <th><label for="employee_level"><?php esc_html_e('Employee Level', 'employee-evaluation-portal'); ?></label></th>
                <td>
                    <select name="employee_level" id="employee_level">
                        <option value=""><?php esc_html_e('Select Level', 'employee-evaluation-portal'); ?></option>
                        <option value="entry" <?php selected(get_user_meta($user->ID, 'employee_level', true), 'entry'); ?>><?php esc_html_e('Entry Level', 'employee-evaluation-portal'); ?></option>
                        <option value="l1" <?php selected(get_user_meta($user->ID, 'employee_level', true), 'l1'); ?>><?php esc_html_e('L1', 'employee-evaluation-portal'); ?></option>
                        <option value="l2" <?php selected(get_user_meta($user->ID, 'employee_level', true), 'l2'); ?>><?php esc_html_e('L2', 'employee-evaluation-portal'); ?></option>
                        <option value="l3" <?php selected(get_user_meta($user->ID, 'employee_level', true), 'l3'); ?>><?php esc_html_e('L3', 'employee-evaluation-portal'); ?></option>
                        <option value="agm" <?php selected(get_user_meta($user->ID, 'employee_level', true), 'gm'); ?>><?php esc_html_e('AGM', 'employee-evaluation-portal'); ?></option>
			<option value="gm" <?php selected(get_user_meta($user->ID, 'employee_level', true), 'gm'); ?>><?php esc_html_e('GM', 'employee-evaluation-portal'); ?></option>
			<option value="as" <?php selected(get_user_meta($user->ID, 'employee_level', true), 'as'); ?>><?php esc_html_e('AS', 'employee-evaluation-portal'); ?></option>
                    </select>
                    <br />
                    <span class="description"><?php esc_html_e('Please select the employee level.', 'employee-evaluation-portal'); ?></span>
                </td>
            </tr>
            <!-- <tr>
                <th><label for="phone_number"><?php esc_html_e('Phone Number', 'employee-evaluation-portal'); ?></label></th>
                <td>
                    <input type="tel" name="phone_number" id="phone_number" value="<?php echo esc_attr(get_user_meta($user->ID, 'phone_number', true)); ?>" class="regular-text" pattern="[0-9]{3}-[0-9]{3}-[0-9]{4}" />
                    <br />
                    <span class="description"><?php esc_html_e('Please enter your phone number in the format: 123-456-7890.', 'employee-evaluation-portal'); ?></span>
                </td>
            </tr> -->
            <!-- ServSafe Certified -->
            <tr>
                <th><label for="ServSafe"><?php esc_html_e('ServSafe Certified', 'employee-evaluation-portal'); ?></label></th>
                <td>
                    <?php
                    $serv_safe_certified = get_user_meta($user->ID, 'servSafe_certified', true);
                    ?>
                    <input type="radio" name="servSafe_certified" id="servSafe_certified_yes" value="1" <?php echo checked($serv_safe_certified, '1', false); ?> /> Yes
                    <input type="radio" name="servSafe_certified" id="servSafe_certified_no" value="0" <?php echo checked($serv_safe_certified, '0', false); ?> /> No

                    <br />
                </td>
            </tr>
            <!-- Food Handlers Certified  -->
            <tr>
                <th><label for="foodhandler"><?php esc_html_e('Food Handler', 'employee-evaluation-portal'); ?></label></th>
                <td>
                    <?php
                    $foodHandler_certified = get_user_meta($user->ID, 'foodhandler_certified', true);
                    ?>
                    <input type="radio" name="foodhandler_certified" id="foodhandler_certified_yes" value="1" <?php echo checked($foodHandler_certified, '1', false); ?> />Yes
                    <input type="radio" name="foodhandler_certified" id="foodhandler_certified_no" value="0" <?php echo checked($foodHandler_certified, '0', false); ?> /> No
                    <br />
                </td>
            </tr>

            <!-- Hourly or Salary field -->
            <tr>
                <th><label for="salary"><?php esc_html_e('Salary', 'employee-evaluation-portal'); ?></label></th>
                <td>
                    <?php
                    $salary = get_user_meta($user->ID, 'salary', true);
                    ?>
                    <input type="radio" name="salary" id="hourly_yes" value="1" <?php echo checked($salary, '1'); ?> />Hourly
                    <input type="radio" name="salary" id="salary_no" value="0" <?php echo checked($salary, '0'); ?> />Salary
                    <br>
                </td>
            </tr>

            <!-- Start Date Field -->
            <tr>
                <th><label for="startdate"><?php esc_html_e('Start Date', 'employee-evaluation-portal'); ?></label></th>
                <td>
                    <input type="date" name="start_date" id="start_date" value="<?php echo esc_attr(get_user_meta($user->ID, 'start_date', true)); ?>" class="regular-text" />
                </td>
            </tr>

            <!-- driving ability  -->

            <tr>
                <th><label for="drivingability"><?php esc_html_e('Driving Ability', 'employee-evaluation-portal'); ?></label></th>
                <td>
                    <?php
                    $driving = get_user_meta($user->ID, 'driving_ability', true);
                    ?>
                    <input type="radio" name="driving_ability" id="driving_yes" value="1" <?php echo checked($driving, '1'); ?> />Yes
                    <input type="radio" name="driving_ability" id="driving_no" value="0" <?php echo checked($driving, '0'); ?> />No
                    <br>
                </td>
            </tr>

            <tr>
                <th><label for="inactive_status"><?php esc_html_e('Inactive Status', 'employee-evaluation-portal'); ?></label></th>
                <td>
                    <?php
                    $inactive_status = get_user_meta($user->ID, 'inactive_status', true);
                    ?>
                  <input type="checkbox" name="inactive_status" id="inactive_status" value="1" <?php checked($inactive_status, '1'); ?>>
                  <br>
                </td>
            </tr>

            <tr>
                <th><label for="terminated"><?php esc_html_e('Terminated', 'employee-evaluation-portal'); ?></label></th>
                <td>
                    <?php
                        $terminated          = get_user_meta( $user->ID, 'terminated', true );
                        $termination_history = get_user_meta( $user->ID, 'termination_history', true );
                    ?>
                    <input type="checkbox" name="terminated" id="terminated" value="1" <?php checked( $terminated, '1' ); ?> />
                    <br>

                    <?php if ( is_array( $termination_history ) && ! empty( $termination_history ) ) : ?>
                        <ul class="termination-history">
                            <?php foreach ( $termination_history as $entry ) : ?>
                            <li><?php echo esc_html( $entry ); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </td>
            </tr>

        </table>
<?php
    }

    /**
     * Save Custom User Meta Fields
     *
     * Saves the custom fields when the user profile is updated.
     *
     * @param int $user_id The ID of the user being saved.
     * @return void
     */
//     public function save_custom_user_meta_fields($user_id)
//     {
//         // Verify that the current user has permission to edit the user.
//         if (! current_user_can('edit_user', $user_id)) {
//             return;
//         }

//         // Check if 'hire_date' is set in the POST request.
//         if (isset($_POST['hire_date'])) {
//             $sanitized_hire_date = sanitize_text_field($_POST['hire_date']);
//             update_user_meta($user_id, 'hire_date', $sanitized_hire_date);
//         }

//         // Check if 'supervisor' is set in the POST request.
//         if (isset($_POST['supervisor'])) {
//             $sanitized_supervisor = intval($_POST['supervisor']);
//             update_user_meta($user_id, 'supervisor', $sanitized_supervisor);
//         }

//         // Check if 'area' is set in the POST request.
//         if (isset($_POST['area'])) {
//             $sanitized_area = intval($_POST['area']);
//             wp_set_object_terms($user_id, $sanitized_area, 'area', false);
//             update_user_meta($user_id, 'area', $sanitized_area);
//         }

//         // Check if 'store' is set in the POST request.
//         if (isset($_POST['store'])) {
//             $sanitized_store = intval($_POST['store']);
//             update_user_meta($user_id, 'store', $sanitized_store);
//         }

//         // Check if 'employee_level' is set in the POST request.
//         // if (isset($_POST['employee_level'])) {
//         //     $sanitized_employee_level = sanitize_text_field($_POST['employee_level']);
//         //     update_user_meta($user_id, 'employee_level', $sanitized_employee_level);
//         // }

//         if (isset($_POST['employee_level'])) {

//     $sanitized_employee_level = sanitize_text_field($_POST['employee_level']);

//     // Get old level
//     $old_level = get_user_meta($user_id, 'employee_level', true);

//     // Update new level
//     update_user_meta($user_id, 'employee_level', $sanitized_employee_level);

//     // ✅ IF LEVEL CHANGED → update Last Level Change
//     if ($old_level !== $sanitized_employee_level) {

//         update_user_meta($user_id, 'last_eval_or_level_change', current_time('mysql'));

//         // OPTIONAL: also update next evaluation date
//         $next_due = strtotime('+30 days');
//         update_user_meta($user_id, 'evaluation_due_date', $next_due);
//     }
// }

//         // Check if 'store_area' is set in the POST request.
//         if (isset($_POST['store_area'])) {
//             // Sanitize the input using the Sanitization trait.
//             $sanitized_store_area = $this->sanitize_string($_POST['store_area']);

//             // Update the user meta.
//             update_user_meta($user_id, 'store_area', $sanitized_store_area);
//         }

//         // Check if 'phone_number' is set in the POST request.
//         if (isset($_POST['phone_number'])) {
//             $sanitized_phone_number = sanitize_text_field($_POST['phone_number']);
//             update_user_meta($user_id, 'phone_number', $sanitized_phone_number);
//         }

//         //Save servecertified field 
//         if (isset($_POST['servSafe_certified'])) {
//             $serv_safe_certified = sanitize_text_field($_POST['servSafe_certified']);

//             update_user_meta($user_id, 'servSafe_certified', $serv_safe_certified);
//         }
//         // Foodhandler certified field
//         if (isset($_POST['foodhandler_certified'])) {
//             $sanitized_foodhandler_certified = sanitize_text_field($_POST['foodhandler_certified']);
//             update_user_meta($user_id, 'foodhandler_certified', $sanitized_foodhandler_certified);
//         }

//         // start date field
//         if (isset($_POST['start_date'])) {
//             $sanitized_start_date = sanitize_text_field($_POST['start_date']);
//             update_user_meta($user_id, 'start_date', $sanitized_start_date);
//         }

//         // Hourly Or Salary field
//         if (isset($_POST['salary'])) {
//             $sanitized_salary = sanitize_text_field($_POST['salary']);
//             update_user_meta($user_id, 'salary', $sanitized_salary);
//         }

//         // Driving Ability post
//         if (isset($_POST['driving_ability'])) {
//             $sanitized_driving = sanitize_text_field($_POST['driving_ability']);
//             update_user_meta($user_id, 'driving_ability', $sanitized_driving);
//         }
//         //inactive_status field
//         if (isset($_POST['inactive_status'])) {
//             $emp_status = '1';
//         } else {
//             $emp_status = '0';
//         }
//         update_user_meta($user_id, 'inactive_status', $emp_status);

//         // grab the new value from the form
//         $new_status = isset( $_POST['terminated'] ) ? '1' : '0';

//         // get the old status
//         $old_status = get_user_meta( $user_id, 'terminated', true );

//         // only record history if it actually changed
//         if ( $new_status !== $old_status ) {

//             // get the user who’s making this change
//             $current_user = wp_get_current_user();
//             $user_name    = $current_user->display_name;

//             // build a human-readable, translatable entry
//             $date  = date_i18n( 'F j, Y' );
//             $label = ( $new_status === '1' )
//                 ? esc_html__( 'Terminated', 'employee-evaluation-portal' )
//                 : esc_html__( 'Rehired',     'employee-evaluation-portal' );

//             $entry = sprintf(
//                 /* translators: 1: user name, 2: date, 3: status label */
//                 esc_html__( 'Termination status updated by %1$s on %2$s: %3$s', 'employee-evaluation-portal' ),
//                 esc_html( $user_name ),
//                 esc_html( $date ),
//                 $label
//             );

//             // fetch existing history (as an array), or start fresh
//             $history = get_user_meta( $user_id, 'termination_history', true );
//             if ( ! is_array( $history ) ) {
//                 $history = [];
//             }

//             // append and save it
//             $history[] = $entry;
//             update_user_meta( $user_id, 'termination_history', $history );
//         }

//         // now update the current status
//         update_user_meta( $user_id, 'terminated', $new_status );
//     }


public function save_custom_user_meta_fields($user_id)
{
    if (! current_user_can('edit_user', $user_id)) {
        return;
    }

    // ---------------- BASIC FIELDS ----------------

    if (isset($_POST['hire_date'])) {
        update_user_meta($user_id, 'hire_date', sanitize_text_field($_POST['hire_date']));
    }

    if (isset($_POST['supervisor'])) {
        update_user_meta($user_id, 'supervisor', intval($_POST['supervisor']));
    }

    if (isset($_POST['area'])) {
        $area = intval($_POST['area']);
        wp_set_object_terms($user_id, $area, 'area', false);
        update_user_meta($user_id, 'area', $area);
    }

    if (isset($_POST['store'])) {
        update_user_meta($user_id, 'store', intval($_POST['store']));
    }

    // ================== 🔥 MAIN FIX START ==================

    if (isset($_POST['employee_level'])) {

        $new_level = sanitize_text_field($_POST['employee_level']);
        $old_level = get_user_meta($user_id, 'employee_level', true);

        // Update level
        update_user_meta($user_id, 'employee_level', $new_level);

        // Only if level changed
        if ($old_level !== $new_level) {

            // 🔹 Last Level Change
            update_user_meta($user_id, 'last_eval_or_level_change', current_time('mysql'));

            // 🔹 Settings
//             $settings = get_option('evaluation_notifications_settings', []);
//             // $days_before = $settings['days_before'] ?? 3;
//             // $days_after  = $settings['days_after'] ?? 1;
//             $days_before = !empty($settings['days_before']) ? intval($settings['days_before']) : 3;
// $days_after  = !empty($settings['days_after']) ? intval($settings['days_after']) : 1;

//             // 🔹 Due date
//             $due_timestamp = strtotime('+30 days', current_time('timestamp'));
//             update_user_meta($user_id, 'evaluation_due_date', $due_timestamp);

//             // 🔹 Reminder dates
//             $reminder_timestamp = strtotime("-{$days_before} days", $due_timestamp);
//             $late_reminder_timestamp = strtotime("+{$days_after} days", $due_timestamp);

// ================= LEVEL BASED LOGIC =================

switch ($new_level) {

    case 'entry':
        $due_days = 30;
        $before_days = 5;
        $after_days = 1;
        break;

    case 'l1':
        $due_days = 60;
        $before_days = 7;
        $after_days = 2;
        break;

    case 'l2':
        $due_days = 90;
        $before_days = 10;
        $after_days = 3;
        break;

    case 'l3':
        $due_days = 120;
        $before_days = 10;
        $after_days = 3;
        break;

    case 'as':
        $due_days = 30;
        $before_days = 3;
        $after_days = 1;
        break;

    default:
        // fallback (settings)
        $settings = get_option('evaluation_notifications_settings', []);
        $due_days = 30;
        $before_days = !empty($settings['days_before']) ? intval($settings['days_before']) : 3;
        $after_days  = !empty($settings['days_after']) ? intval($settings['days_after']) : 1;
}

// ================= DATE CALCULATION =================

$due_timestamp = strtotime("+{$due_days} days", current_time('timestamp'));

$reminder_timestamp = strtotime("-{$before_days} days", $due_timestamp);

$late_reminder_timestamp = strtotime("+{$after_days} days", $due_timestamp);

update_user_meta($user_id, 'evaluation_due_date', $due_timestamp);

            // 🔹 SAVE (optional UI backup)
            update_user_meta($user_id, 'reminder_scheduled', $reminder_timestamp);
            update_user_meta($user_id, 'late_reminder_scheduled', $late_reminder_timestamp);

            // ================== 🔥 ACTION SCHEDULER ==================

            // Remove old schedules (VERY IMPORTANT)
            as_unschedule_all_actions('pjhr_send_reminder', [$user_id]);
            as_unschedule_all_actions('pjhr_send_late_reminder', [$user_id]);
            as_unschedule_all_actions('pjhr_send_daily_late_reminder', [$user_id]);

            // Schedule reminder
            as_schedule_single_action(
                $reminder_timestamp,
                'pjhr_send_reminder',
                [$user_id]
            );

            // Schedule late reminder
            as_schedule_single_action(
                $late_reminder_timestamp,
                'pjhr_send_late_reminder',
                [$user_id]
            );

            // Daily late reminder (only entry level)
            if ($new_level === 'entry') {
                as_schedule_recurring_action(
                    $late_reminder_timestamp,
                    DAY_IN_SECONDS,
                    'pjhr_send_daily_late_reminder',
                    [$user_id]
                );
            }
        }
    }

    // ================== 🔥 MAIN FIX END ==================

    // ---------------- OTHER FIELDS ----------------

    if (isset($_POST['store_area'])) {
        update_user_meta($user_id, 'store_area', $this->sanitize_string($_POST['store_area']));
    }

    if (isset($_POST['phone_number'])) {
        update_user_meta($user_id, 'phone_number', sanitize_text_field($_POST['phone_number']));
    }

    if (isset($_POST['servSafe_certified'])) {
        update_user_meta($user_id, 'servSafe_certified', sanitize_text_field($_POST['servSafe_certified']));
    }

    if (isset($_POST['foodhandler_certified'])) {
        update_user_meta($user_id, 'foodhandler_certified', sanitize_text_field($_POST['foodhandler_certified']));
    }

    if (isset($_POST['start_date'])) {
        update_user_meta($user_id, 'start_date', sanitize_text_field($_POST['start_date']));
    }

    if (isset($_POST['salary'])) {
        update_user_meta($user_id, 'salary', sanitize_text_field($_POST['salary']));
    }

    if (isset($_POST['driving_ability'])) {
        update_user_meta($user_id, 'driving_ability', sanitize_text_field($_POST['driving_ability']));
    }

    $emp_status = isset($_POST['inactive_status']) ? '1' : '0';
    update_user_meta($user_id, 'inactive_status', $emp_status);

    // Termination logic (unchanged)
    $new_status = isset($_POST['terminated']) ? '1' : '0';
    $old_status = get_user_meta($user_id, 'terminated', true);

    if ($new_status !== $old_status) {

        $current_user = wp_get_current_user();
        $user_name = $current_user->display_name;

        $date = date_i18n('F j, Y');
        $label = ($new_status === '1') ? 'Terminated' : 'Rehired';

        $entry = sprintf(
            'Termination status updated by %s on %s: %s',
            $user_name,
            $date,
            $label
        );

        $history = get_user_meta($user_id, 'termination_history', true);
        if (!is_array($history)) {
            $history = [];
        }

        $history[] = $entry;
        update_user_meta($user_id, 'termination_history', $history);
    }

    update_user_meta($user_id, 'terminated', $new_status);
}
}
