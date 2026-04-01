<?php
/*
Template Name : User profile Template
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
?>
<style>
    .head-left {
        display: grid;
        gap: 20px;
        grid-template-columns: 80% 1fr;
    }
</style>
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
            <div class="dd-main">
                <div class="dd-recent-evaluations">
                    <div>
                        <div class="dd-evaluations-container">
                            <?php
                            if (file_exists(EEP_TEMPLATE_PART_DIR . 'recent-evaluations.php')) {
                                include EEP_TEMPLATE_PART_DIR . 'recent-evaluations.php';
                            }
                            ?>
                        </div>
                    </div>
                    <div class="dd-sec-footer"></div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php get_footer(); ?>