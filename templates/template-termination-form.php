<?php

/**
 * Template Name: Dummy Form Template
 * 
 * @package YourPlugin
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

function get_store_names_by_supervisor($supervisor_id)
{
    $store_query = new WP_Query(array(
        'post_type'      => 'store',
        'meta_query'     => array(
            array(
                'key'   => '_area_supervisor',
                'value' => $supervisor_id,
                'compare' => '='
            )
        ),
        'posts_per_page' => -1
    ));

    $store_names = array();


    if ($store_query->have_posts()) {
        while ($store_query->have_posts()) {
            $store_query->the_post();
            $store_names[] = get_the_title();
        }
        wp_reset_postdata();
    }

    return !empty($store_names) ? $store_names : array('No Store Found');
}

?>

<section class="director-dashboard">
    <div class="dd-container">
        <div class="dd-row">

            <?php
            if (file_exists(EEP_TEMPLATE_PART_DIR . 'dashboard-sidebar.php')) {
                include EEP_TEMPLATE_PART_DIR . 'dashboard-sidebar.php';
            } else {
                echo '<p>Sidebar content not available.</p>';
            }
            ?>
            <div class="dd-main"><?php the_content(); ?></div>

        </div>
    </div>
</section>

<?php get_footer(); ?>