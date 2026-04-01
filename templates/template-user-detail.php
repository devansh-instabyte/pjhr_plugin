<?php
/*
Template Name : User Details Template
*/
?>
<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();

require_once EEP_FUNCTION_DIR . 'class-helper.php';
require_once EEP_FUNCTION_DIR . 'class-args.php';


if (is_user_logged_in()) {
    $loginUser = wp_get_current_user();

}
if (isset($_GET['userId'])) {
    $user_id = sanitize_text_field($_GET['userId']); // Sanitize the value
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
                
                <!-- Employee Dashboard Card Component -->
                <?php
                if (file_exists(EEP_TEMPLATE_PART_DIR . 'emp-dashboard-card.php')) {
                    include EEP_TEMPLATE_PART_DIR . 'emp-dashboard-card.php';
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
                if (file_exists(EEP_TEMPLATE_PART_DIR . 'user-files.php')) {
                    include EEP_TEMPLATE_PART_DIR . 'user-files.php';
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