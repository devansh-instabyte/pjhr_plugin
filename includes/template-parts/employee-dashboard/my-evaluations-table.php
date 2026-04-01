<?php
/**
 * Employee Dashboard - My Evaluations Table
 *
 * Displays a table of evaluations associated with the logged-in employee.
 *
 * @package EmployeeEvaluationPortal
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

$current_user = wp_get_current_user();
$employee_id  = $current_user->ID;

// Query to fetch Evaluations associated with this employee
$evaluations = new WP_Query( array(
    'post_type'      => 'eep_evaluation',
    'posts_per_page' => 10,
    'post_status'    => 'publish',
    'meta_query'     => array(
        array(
            'key'     => 'associated_employee_id',
            'value'   => $employee_id,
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
                <th><?php esc_html_e( 'Evaluation Date', 'employee-evaluation-portal' ); ?></th>
                <th><?php esc_html_e( 'Score', 'employee-evaluation-portal' ); ?></th>
                <th><?php esc_html_e( 'Manager', 'employee-evaluation-portal' ); ?></th>
                <th><?php esc_html_e( 'Actions', 'employee-evaluation-portal' ); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php
            while ( $evaluations->have_posts() ) : $evaluations->the_post();
                $evaluation_date  = get_post_meta( get_the_ID(), 'evaluation_date', true );
                $evaluation_score = get_post_meta( get_the_ID(), 'evaluation_score', true );
                $manager_id       = get_post_meta( get_the_ID(), 'manager_id', true );
                $manager          = get_userdata( $manager_id );
                ?>
                <tr>
                    <td><?php the_title(); ?></td>
                    <td><?php echo esc_html( $evaluation_date ); ?></td>
                    <td><?php echo esc_html( $evaluation_score ); ?></td>
                    <td><?php echo $manager ? esc_html( $manager->display_name ) : esc_html__( 'N/A', 'employee-evaluation-portal' ); ?></td>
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
    esc_html_e( 'No evaluations found for you.', 'employee-evaluation-portal' );
endif;
?>
