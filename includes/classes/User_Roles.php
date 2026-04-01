<?php
/**
 * User Roles Class
 *
 * Manages the addition and removal of custom user roles.
 *
 * @package EmployeeEvaluationPortal
 */

namespace EEP\Classes;

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class User_Roles {

    /**
     * Constructor to initialize user roles.
     */
    public function __construct() {
        add_action('init', array($this, 'add_custom_roles'));
        add_action('show_user_profile', array($this, 'show_custom_roles'));
        add_action('edit_user_profile', array($this, 'show_custom_roles'));
        add_action('personal_options_update', array($this, 'save_custom_roles'));
        add_action('edit_user_profile_update', array($this, 'save_custom_roles'));
    }

    /**
     * Add Custom Roles
     *
     * @return void
     */
    public function add_custom_roles() {
        add_role( 'director', 'Director', [
            'read'         => true,
            'edit_posts'   => true,
            'edit_others_posts' => true,
            'delete_posts' => true,
            'delete_others_posts' => true,
            'manage_options' => true,
            // Add other capabilities as needed
        ]);

        add_role( 'area_supervisor', 'Area Supervisor', [
            'read'         => true,
            'edit_posts'   => true,
            'edit_others_posts' => true,
            'delete_posts' => true,
            'delete_others_posts' => true,
            // Add other capabilities as needed
        ]);

        add_role( 'manager', 'Manager', [
            'read'         => true,
            'edit_posts'   => true,
            'edit_others_posts' => true,
            'delete_posts' => true,
            'delete_others_posts' => true,
            // Add other capabilities as needed
        ]);
		
        add_role( 'assisant_manager', 'Assisant Manager', [
            'read'         => true,
            'edit_posts'   => true,
            'edit_others_posts' => true,
            'delete_posts' => true,
            'delete_others_posts' => true,
            // Add other capabilities as needed
        ]);

        add_role( 'employee', 'Employee', [
            'read'         => true,
            'edit_posts'   => false,
            'delete_posts' => false,
            // Add other capabilities as needed
        ]);
    }

    /**
     * Remove Custom Roles
     *
     * @return void
     */
    public function remove_custom_roles() {
        remove_role( 'director' );
        remove_role( 'area_supervisor' );
        remove_role( 'manager' );
		remove_role( 'assistant_manager' );
        remove_role( 'employee' );
    }

    /**
     * Show Custom Roles
     *
     * Displays custom roles as checkboxes on the user profile page.
     *
     * @param \WP_User $user The current user object.
     * @return void
     */
    public function show_custom_roles( $user ) {
        $roles = get_editable_roles();
        ?>
        <h3><?php esc_html_e( 'Additional Roles', 'employee-evaluation-portal' ); ?></h3>
        <table class="form-table">
            <tr>
                <th><?php esc_html_e( 'Roles', 'employee-evaluation-portal' ); ?></th>
                <td>
                    <?php foreach ( $roles as $role_name => $role_info ) : ?>
                        <label>
                            <input type="checkbox" name="additional_roles[]" value="<?php echo esc_attr( $role_name ); ?>" <?php checked( in_array( $role_name, $user->roles ) ); ?> />
                            <?php echo esc_html( $role_info['name'] ); ?>
                        </label><br />
                    <?php endforeach; ?>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Save Custom Roles
     *
     * Saves the custom roles when the user profile is updated.
     *
     * @param int $user_id The ID of the user being saved.
     * @return void
     */
    public function save_custom_roles( $user_id ) {
        // Verify that the current user has permission to edit the user.
        if ( ! current_user_can( 'edit_user', $user_id ) ) {
            return;
        }

        // Get the current user object.
        $user = get_userdata( $user_id );

        // Remove all custom roles.
        $roles = get_editable_roles();
        foreach ( $roles as $role_name => $role_info ) {
            if ( in_array( $role_name, $user->roles ) ) {
                $user->remove_role( $role_name );
            }
        }

        // Add selected custom roles.
        if ( isset( $_POST['additional_roles'] ) && is_array( $_POST['additional_roles'] ) ) {
            foreach ( $_POST['additional_roles'] as $role_name ) {
                $user->add_role( sanitize_text_field( $role_name ) );
            }
        }
    }
}
