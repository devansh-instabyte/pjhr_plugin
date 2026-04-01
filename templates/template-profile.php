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

$allowed_roles = array('manager', 'area_supervisor');
if (empty(array_intersect($allowed_roles, $loginUser->roles))) {
    wp_redirect(home_url());
    exit;
}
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
            <div class="dd-main">
                <div class="dd-org-chat">
                    <div class="dd-sec-main">
                        <div class="dd-user-container">
                            <?php
                            if ($loginUser->ID) {
                                $employee_level = get_user_meta($loginUser->ID, 'employee_level', true);
                                $username = $loginUser->display_name;
                            }
                            $supervisor_id = get_user_meta($loginUser->ID, 'supervisor', true);
                            $supervisor = get_user_by('ID', $supervisor_id);
                            if ($supervisor) {
                                $supervisor_name = trim($supervisor->first_name . ' ' . $supervisor->last_name);
                                $supervisor_username = $supervisor->user_login;
                                $supervisor_email = $supervisor->user_email;
                            }

                            $store_id = get_user_meta($loginUser->ID, 'store', true);
                            $store_names = get_the_title($store_id);
                            
                            $evaluations = new WP_Query($ARGS->ev_args($loginUser->ID, $loginUser->roles));
                            $ev_data = $helperFunctions->get_current_user_data($loginUser->ID);
                            // print_r($ev_data['evalhtml']);

                            ?>
                            <div class="dd-user-box singleuserbox">
                                <div class="dd-user-bottom top-botom">
                                    <div class="dd-user-name">
                                        <p class="name"><?php echo !empty($username) ? esc_html($username) : esc_html($username); ?></p>
                                    </div>
                                    <div class="dd-user-level profile-page">
                                        <p class="level"><?php echo esc_html($employee_level); ?></p>
                                    </div>
                                </div>
                                <div class="dd-user-top">                                  
                                    <div class="dd-user-score">
                                        <div class="evuscore">
                                            <a href="<?php echo get_permalink($ev_data['recent_evaluation']['evaluation_id']); ?>">
                                                <p class="evscore">
                                                    <?php
                                                            //  print_r($ev_data['recent_evaluation']);
                                                            if (!empty($ev_data['recent_evaluation']) && isset($ev_data['recent_evaluation']['score']) ) {
                                                                echo esc_html($ev_data['recent_evaluation']['score']) .'%';
                                                            } else {
                                                                echo 'No score';
                                                            }
                                                    ?>
                                                </p>
                                            </a>
                                        </div>
                                        <div class="dd-user-store">
                                            <p class="store">
                                                <?php
                                                if (!empty($store_names) ) {
                                                    
                                                        echo '<div class="store-name">' . esc_html($store_names) . '</div>';
                                                    
                                                } else {
                                                    echo '<div class="store-name">No stores available</div>';
                                                }
                                                ?>
                                            </p>
                                        </div>
                                        <p class="supervisor-name">
                                            <?php echo !empty($supervisor_name) ? esc_html($supervisor_name) : esc_html($supervisor_username); ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="dd-user-bottom">
                                   <!-- data -->
                                    <?php echo $ev_data['evalhtml']['data'] ; ?>
                                </div>
                            </div>
                            <div class="user-graph"></div>
                        </div>

                    </div>
                </div>
                <div class="dd-recent-evaluations">
                    <div class="dd-sec-main">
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

<?php get_footer(); ?><?php
