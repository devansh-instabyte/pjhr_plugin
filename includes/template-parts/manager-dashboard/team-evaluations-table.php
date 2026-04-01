<?php
/**
 * Manager Dashboard - Team Evaluations Table
 *
 * Displays a table of evaluations assigned to the manager's team.
 *
 * @package EmployeeEvaluationPortal
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

$current_user = wp_get_current_user();
$manager_id   = $current_user->ID;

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
