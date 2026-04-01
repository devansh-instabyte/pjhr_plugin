<?php
/*
Template Name : vacation Form entries
*/
?>
<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
?>
<section class="Form-table">
    <div class="table-entries">
        <div class="dd-container">
            <div class="dd-row">
                <?php
                if (file_exists(EEP_TEMPLATE_PART_DIR . 'dashboard-sidebar.php')) {
                    include EEP_TEMPLATE_PART_DIR . 'dashboard-sidebar.php';
                } else {
                    echo '<p>Sidebar content not available.</p>';
                }

                if (!class_exists('GFAPI')) {
                    echo '<p>Gravity Forms plugin is not active.</p>';
                    return;
                }
                ?>
                <div class="calendar-view">
                    <?php
                    // Get the current user ID
                    $current_user_id = get_current_user_id();
                    $supervisor_user = get_user_by('ID', $current_user_id);

                    if ($supervisor_user) {
                        // Get the supervisor's slug
                        $supervisor_slug = get_supervisor_slug($supervisor_user->user_login);

                        // Debugging output (remove in production)
                        // print_r($supervisor_slug);

                        // Display the calendar with events tagged by the supervisor
                        //echo do_shortcode('[MEC id="870" layout="grid" tag="' . $supervisor_slug . '"]');
                        echo do_shortcode('[vacation_requests_calendar engine="fullcalendar" default_view="dayGridMonth" height="auto"]');
                    } else {
                        echo '<p>No events available for this supervisor.</p>';
                    }
                    ?>
                </div>

            </div>
        </div>
    </div>
</section>
<?php get_footer(); ?>