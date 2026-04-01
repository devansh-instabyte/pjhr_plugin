<?php
/**
 * Employee Dashboard - My Files Table
 *
 * Displays a table of files associated with the logged-in employee.
 *
 * @package EmployeeEvaluationPortal
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

$current_user = wp_get_current_user();
$employee_id  = $current_user->ID;

// Query to fetch Files associated with this employee
$files = new WP_Query( array(
    'post_type'      => 'eep_file',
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
    esc_html_e( 'No files found for you.', 'employee-evaluation-portal' );
endif;
?>