<?php
/**
 * Manager Dashboard Template
 *
 * Displays evaluations and files associated with the manager's team.
 *
 * @package EmployeeEvaluationPortal
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

$current_user = wp_get_current_user();

// Verify if the current user has the 'manager' role
if ( ! in_array( 'manager', (array) $current_user->roles, true ) ) {
    wp_redirect( home_url() );
    exit;
}

$manager_id = $current_user->ID;
?>

<div class="eep-dashboard manager-dashboard">
    <h1><?php esc_html_e( 'Manager Dashboard', 'employee-evaluation-portal' ); ?></h1>

    <!-- Evaluations Section -->
    <section class="evaluations-section">
        <h2><?php esc_html_e( 'Your Team\'s Evaluations', 'employee-evaluation-portal' ); ?></h2>
        <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=eep_evaluation' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Add New Evaluation', 'employee-evaluation-portal' ); ?></a>

        <?php
        // Query to fetch Evaluations assigned to this manager
        $evaluations = new WP_Query( array(
            'post_type'      => 'eep_evaluation',
            'posts_per_page' => 10,
            'post_status'    => 'publish',
            'meta_query'     => array(
                array(
                    'key'     => 'manager_id',
                    'value'   => $manager_id,
                    'compare' => '=',
                ),
            ),
        ) );

        if ( $evaluations->have_posts() ) :
            ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Title', 'employee-evaluation-portal' ); ?></th>
                        <th><?php esc_html_e( 'Employee ID', 'employee-evaluation-portal' ); ?></th>
                        <th><?php esc_html_e( 'Evaluation Date', 'employee-evaluation-portal' ); ?></th>
                        <th><?php esc_html_e( 'Score', 'employee-evaluation-portal' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'employee-evaluation-portal' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    while ( $evaluations->have_posts() ) : $evaluations->the_post();
                        $employee_id      = get_post_meta( get_the_ID(), 'associated_employee_id', true );
                        $evaluation_date  = get_post_meta( get_the_ID(), 'evaluation_date', true );
                        $evaluation_score = get_post_meta( get_the_ID(), 'evaluation_score', true );
                        ?>
                        <tr>
                            <td><?php the_title(); ?></td>
                            <td><?php echo esc_html( $employee_id ); ?></td>
                            <td><?php echo esc_html( $evaluation_date ); ?></td>
                            <td><?php echo esc_html( $evaluation_score ); ?></td>
                            <td>
                                <a href="<?php echo esc_url( get_edit_post_link() ); ?>"><?php esc_html_e( 'Edit', 'employee-evaluation-portal' ); ?></a> |
                                <a href="<?php echo esc_url( get_permalink() ); ?>"><?php esc_html_e( 'View', 'employee-evaluation-portal' ); ?></a>
                            </td>
                        </tr>
                        <?php
                    endwhile;
                    ?>
                </tbody>
            </table>
            <?php
            wp_reset_postdata();
        else :
            esc_html_e( 'No evaluations found for your team.', 'employee-evaluation-portal' );
        endif;
        ?>
    </section>

    <!-- Files Section -->
    <section class="files-section">
        <h2><?php esc_html_e( 'Your Team\'s Files', 'employee-evaluation-portal' ); ?></h2>
        <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=eep_file' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Add New File', 'employee-evaluation-portal' ); ?></a>

        <?php
        // Query to fetch Files assigned to this manager
        $files = new WP_Query( array(
            'post_type'      => 'eep_file',
            'posts_per_page' => 10,
            'post_status'    => 'publish',
            'meta_query'     => array(
                array(
                    'key'     => 'manager_id',
                    'value'   => $manager_id,
                    'compare' => '=',
                ),
            ),
        ) );

        if ( $files->have_posts() ) :
            ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Title', 'employee-evaluation-portal' ); ?></th>
                        <th><?php esc_html_e( 'File Type', 'employee-evaluation-portal' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'employee-evaluation-portal' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    while ( $files->have_posts() ) : $files->the_post();
                        $file_type = get_post_meta( get_the_ID(), 'file_type', true );
                        ?>
                        <tr>
                            <td><?php the_title(); ?></td>
                            <td><?php echo esc_html( ucfirst( $file_type ) ); ?></td>
                            <td>
                                <a href="<?php echo esc_url( get_edit_post_link() ); ?>"><?php esc_html_e( 'Edit', 'employee-evaluation-portal' ); ?></a> |
                                <a href="<?php echo esc_url( get_permalink() ); ?>"><?php esc_html_e( 'View', 'employee-evaluation-portal' ); ?></a>
                            </td>
                        </tr>
                        <?php
                    endwhile;
                    ?>
                </tbody>
            </table>
            <?php
            wp_reset_postdata();
        else :
            esc_html_e( 'No files found for your team.', 'employee-evaluation-portal' );
        endif;
        ?>
    </section>
</div>
