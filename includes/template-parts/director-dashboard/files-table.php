<?php
/**
 * Director Dashboard - Files Table
 *
 * Displays a table of all files.
 *
 * @package EmployeeEvaluationPortal
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// Query to fetch all File CPTs
$files = new WP_Query( array(
    'post_type'      => 'eep_file',
    'posts_per_page' => 10,
    'post_status'    => 'publish',
) );

if ( $files->have_posts() ) :
    ?>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Title', 'employee-evaluation-portal' ); ?></th>
                <th><?php esc_html_e( 'Author', 'employee-evaluation-portal' ); ?></th>
                <th><?php esc_html_e( 'File Type', 'employee-evaluation-portal' ); ?></th>
                <th><?php esc_html_e( 'Manager', 'employee-evaluation-portal' ); ?></th>
                <th><?php esc_html_e( 'Actions', 'employee-evaluation-portal' ); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php
            while ( $files->have_posts() ) : $files->the_post();
                $file_type = get_post_meta( get_the_ID(), 'file_type', true );
                $manager_id = get_post_meta( get_the_ID(), 'manager_id', true );
                $manager = get_userdata( $manager_id );
                ?>
                <tr>
                    <td><?php the_title(); ?></td>
                    <td><?php the_author(); ?></td>
                    <td><?php echo esc_html( ucfirst( $file_type ) ); ?></td>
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
    esc_html_e( 'No files found.', 'employee-evaluation-portal' );
endif;
?>