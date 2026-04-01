<?php

/**
 * Template Name: Full ORG CHART Template
 * 
 * @package YourPlugin
 */

if (!defined('ABSPATH')) {
    exit;
}
require_once EEP_FUNCTION_DIR . 'class-helper.php';
require_once EEP_FUNCTION_DIR . 'class-args.php';
get_header();

if (is_user_logged_in()) {    
    $loginUser = wp_get_current_user();
}

if (!array_intersect(['director', 'administrator'], $loginUser->roles)) {
}
?>

<section class="director-dashboard">
    <div class="dd-container">
        <!-- Sidebar Component -->
        <div class="dd-row">
            <?php
            if (file_exists(EEP_TEMPLATE_PART_DIR . 'dashboard-sidebar.php')) {
                include EEP_TEMPLATE_PART_DIR . 'dashboard-sidebar.php';
            } else {
                echo '<p>Sidebar content not available.</p>';
            }
            ?>

            <!-- Filter Component -->
            <div class="dd-main">
                <?php
                if (array_intersect(['director', 'administrator', 'area_supervisor', 'manager' , 'assistant_manager'], $loginUser->roles)) {
                    if (file_exists(EEP_TEMPLATE_PART_DIR . 'filter.php')) {
                        include EEP_TEMPLATE_PART_DIR . 'filter.php';
                    }
                }
                ?>

                <!-- User listing Cards Component-->
                <?php
                if (array_intersect(['director', 'administrator', 'area_supervisor', 'manager' , 'assistant_manager'], $loginUser->roles)) {
                    if (file_exists(EEP_TEMPLATE_PART_DIR . 'user-listing.php')) {
                        include EEP_TEMPLATE_PART_DIR . 'user-listing.php';
                    }
                }
                ?>


                <!-- Recent Updates Component -->
                <?php
                if (file_exists(EEP_TEMPLATE_PART_DIR . 'recent-updates.php')) {
                    include EEP_TEMPLATE_PART_DIR . 'recent-updates.php';
                }
                ?>

            </div>
        </div>
    </div>
</section>

<?php
// echo do_shortcode('[evaluation_form]');
?>

<?php get_footer(); ?>