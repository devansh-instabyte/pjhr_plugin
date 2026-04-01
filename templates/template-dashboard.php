<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<?php

/**
 * Template Name: Director Dashboard
 * 
 * @package YourPlugin
 */

if (!defined('ABSPATH')) {
    exit;
}
require_once EEP_FUNCTION_DIR . 'class-helper.php';
require_once EEP_FUNCTION_DIR . 'class-args.php';
get_header();
$helperFunctions = new HelperFunctions();
if (is_user_logged_in()) {    
    $loginUser = wp_get_current_user();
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
            <div class="dd-main">

                <!-- Filter Component -->
                <?php
                if (array_intersect(['director', 'administrator', 'area_supervisor', 'manager'], $loginUser->roles)) {
                    if (file_exists(EEP_TEMPLATE_PART_DIR . 'filter.php')) {
                        include EEP_TEMPLATE_PART_DIR . 'filter.php';
                    }
                }
                ?>

                <!-- User listing Cards Component-->
                <?php
                if (array_intersect(['director', 'administrator', 'area_supervisor', 'manager'], $loginUser->roles)) {
                    if (file_exists(EEP_TEMPLATE_PART_DIR . 'user-listing.php')) {
                        include EEP_TEMPLATE_PART_DIR . 'user-listing.php';
                    }
                }
                ?>

                <!-- Employee Dashboard Card Component -->
                <?php
                if (array_intersect(['subscriber', 'employee' ,'assistant_manager'], $loginUser->roles)) {
                    if (file_exists(EEP_TEMPLATE_PART_DIR . 'emp-dashboard-card.php')) {
                        include EEP_TEMPLATE_PART_DIR . 'emp-dashboard-card.php';
                    }
                }

                ?>

                <!-- Recent Evaluations Component  -->
                <?php
                if (file_exists(EEP_TEMPLATE_PART_DIR . 'recent-evaluations.php')) {
                    include EEP_TEMPLATE_PART_DIR . 'recent-evaluations.php';
                }
                ?>

                <!-- files Component  -->
                <?php
                if (array_intersect(['subscriber', 'employee' ,'assistant_manager'], $loginUser->roles)) {
                    if (file_exists(EEP_TEMPLATE_PART_DIR . 'user-files.php')) {
                        include EEP_TEMPLATE_PART_DIR . 'user-files.php';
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

<?php get_footer(); ?>