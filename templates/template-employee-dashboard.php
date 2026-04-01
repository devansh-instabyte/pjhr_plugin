<?php
/*
Template Name: Employee Dashboard
*/
?>

<?php
if (!defined('ABSPATH')) {
    exit;
}

// Ensure the user is a Director or Administrator
$current_user = wp_get_current_user();

if (!array_intersect(['subscriber', 'employee'], $current_user->roles)) {
    wp_redirect(home_url());
    exit;
}
get_header();

function get_store_names_by_supervisor($supervisor_id)
{
    $store_query = new WP_Query(array(
        'post_type' => 'store',
        'meta_query' => array(
            array(
                'key' => '_area_supervisor',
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
            <div class="dd-side">
                <div class="dd-sec-head">
                    <div class="dd-title">
                        <h2>Menu</h2>
                    </div>
                </div>
                <div class="btn-box">
                    <a href="/director-dashboard/" class="btnn btnn-black"> Dashboard (Home)</a>
                </div>
                <div class="btn-box">
                    <a href="/all-team-members/" class="btnn btnn-black"> Full Org Chart</a>
                </div>
                <div class="btn-box">
                    <a href="" class="btnn btnn-black"> Employee Action Form</a>
                </div>
                <div class="btn-box">
                    <a href="" class="btnn btnn-black"> Vacation Form</a>
                </div>
                <div class="btn-box">
                    <a href="" class="btnn btnn-black"> Resources</a>
                </div>
                <div class="btn-box">
                    <a href="" class="btnn btnn-black"> Training</a>
                </div>
            </div>
            <div class="dd-main">
                <div class="dd-org-chat">
                    <div class="dd-sec-main">
                        <div class="dd-user-container">
                            <?php
                            $current_user_id = $current_user->ID;
                            $query = new WP_Query([
                                'post_type' => 'evaluation', // Replace with your CPT name
                                'meta_key' => 'associated_employee_id',
                                'meta_value' => $current_user_id,
                                'posts_per_page' => 1,
                                'order' => 'DESC'
                            ]);
                            if ($query->have_posts()) {
                                while ($query->have_posts()) {
                                    $query->the_post();

                                    $skills_score = get_post_meta(get_the_ID(), 'skills_score', true);
                                    $employee = get_user_by('ID', $current_user_id);

                                    if ($employee) {
                                        $employee_image = get_avatar_url($employee->ID);
                                        $employee_name = trim($employee->first_name . ' ' . $employee->last_name);
                                        $employee_username = $employee->user_login;
                                        $employee_level = get_post_meta(get_the_ID(), 'employee_level', true);
                                    }

                                    $supervisor_id = get_post_meta(get_the_ID(), 'supervisor_id', true);
                                    $supervisor = get_user_by('ID', $supervisor_id);
                                    if ($supervisor) {
                                        $supervisor_name = trim($supervisor->first_name . ' ' . $supervisor->last_name);
                                        $supervisor_username = $supervisor->user_login;
                                    }
                                    $store_names = get_store_names_by_supervisor($supervisor_id);
                                    ?>
                                    <div class="dd-user-box singleuserbox">
                                        <div class="dd-user-bottom top-botom">
                                            <div class="dd-user-name">
                                                <p class="name">
                                                    <?php echo !empty($employee_name) ? esc_html($employee_name) : esc_html($employee_username); ?>
                                                </p> <!-- Employee Name -->
                                            </div>
                                            <div class="dd-user-level">
                                                <p class="level"><?php echo esc_html($employee_level); ?></p>
                                                <!-- Employee Level -->
                                            </div>
                                        </div>
                                        <div class="dd-user-top">
                                            <div class="dd-user-img">
                                                <img src="<?php echo esc_url($employee_image); ?>" alt="Employee Image">
                                            </div>
                                            <div class="dd-user-score">
                                                <h3><?php echo esc_html($skills_score) . '%'; ?></h3>
                                                <div class="dd-user-store">
                                                    <p class="store">
                                                        <?php
                                                        $first = true;
                                                        foreach ($store_names as $store_name) {
                                                            if (!$first) {
                                                                echo ', ';
                                                            }
                                                            echo esc_html($store_name);
                                                            $first = false;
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
                                            <p class="excerpt">
                                                <?php
                                                if (has_excerpt()) {
                                                    echo get_the_excerpt();
                                                } else {
                                                    $content = wp_strip_all_tags(get_the_content());
                                                    $content = wp_trim_words($content, 20, '...');
                                                    echo $content;
                                                }
                                                ?>
                                            </p>
                                        </div>
                                    </div>
                                    <?php
                                }
                                wp_reset_postdata();
                            } else {
                                echo "No posts found for the current user.";
                            }
                            ?>

                            <div class="user-graph"></div>
                        </div>

                    </div>
                </div>
                <div class="dd-recent-evaluations">
                    <div class="dd-sec-head">
                        <div class="dd-title">
                            <h2>Recent Evaluations</h2>
                        </div>
                        <div class="dd-other"></div>
                    </div>
                    <div class="dd-sec-main">
                        <div class="dd-evaluations-container">
                            <?php

                            $query = new WP_Query([
                                'post_type' => 'evaluation', // Replace with your CPT name
                                'meta_key' => 'associated_employee_id',
                                'meta_value' => $current_user_id,
                                'posts_per_page' => 2,
                                'order' => 'DESC'
                            ]);
                            $evaluations = new WP_Query($query);

                            if ($query->have_posts()) {
                                while ($query->have_posts()) {
                                    $query->the_post();

                                    $skills_score = get_post_meta(get_the_ID(), 'skills_score', true);
                                    $employee = get_user_by('ID', $current_user_id);

                                    if ($employee) {
                                        $employee_image = get_avatar_url($employee->ID);
                                        $employee_name = trim($employee->first_name . ' ' . $employee->last_name);
                                        $employee_username = $employee->user_login;
                                        $employee_level = get_post_meta(get_the_ID(), 'employee_level', true);
                                    }

                                    $supervisor_id = get_post_meta(get_the_ID(), 'supervisor_id', true);
                                    $supervisor = get_user_by('ID', $supervisor_id);
                                    if ($supervisor) {
                                        $supervisor_name = trim($supervisor->first_name . ' ' . $supervisor->last_name);
                                        $supervisor_username = $supervisor->user_login;
                                    }

                                    $store_names = get_store_names_by_supervisor($supervisor_id);
                                    ?>

                                    <div class="dd-evaluation-box">
                                        <div class="valuation-list">
                                            <div class="uname">
                                                <p class="name">
                                                    <?php echo !empty($employee_name) ? esc_html($employee_name) : esc_html($employee_username); ?>
                                                </p>
                                            </div>
                                            <div class="ulevel">
                                                <p class="level"><?php echo esc_html($employee_level); ?></p>
                                            </div>
                                            <div class="evstore">
                                                <p class="store">
                                                    <?php
                                                    $first = true;
                                                    foreach ($store_names as $store_name) {
                                                        if (!$first) {
                                                            echo ', ';
                                                        }
                                                        echo esc_html($store_name);
                                                        $first = false;
                                                    }
                                                    ?>
                                                </p>
                                            </div>
                                            <div class="evuscore">
                                                <p class="evscore"><?php echo esc_html($skills_score) . '%'; ?></p>
                                            </div>
                                        </div>
                                    </div>
                                    <?php
                                }
                                wp_reset_postdata();
                            } else {
                                echo "No posts found for the current user.";
                            }
                            ?>

                        </div>
                        <div class="valuationside">
                            <div class="dd-title">
                                <h2>Quick Actions</h2>
                            </div>
                            <div class="btn-box">
                                <a href="<?php echo get_edit_post_link(); ?>" class="btnn btnn-black"> Update Level</a>
                            </div>
                        </div>
                    </div>
                </div>


                <div class="dd-employee-files">
                    <div class="dd-sec-head">
                        <div class="dd-title">
                            <h2>Employee Files</h2>
                        </div>
                        <div class="dd-other"></div>
                    </div>
                    <div class="card-outer">
                        <?php
                        $args = array(
                            'post_type' => 'file',
                            'posts_per_page' => -1,
                            'post_status' => 'publish',
                        );

                        $query = new WP_Query($args);

                        if ($query->have_posts()):
                            while ($query->have_posts()):
                                $query->the_post();
                               
                                $attachment_id = get_post_meta(get_the_ID(), '_file_document_id', true);
                                $file_url = $attachment_id ? wp_get_attachment_url($attachment_id) : '';
                        
                                
                                ?>

                                <div class="card-main">
                                    <a href="<?php echo esc_url($file_url); ?>" class="btn btn-primary" target="_blank">
                                        <div class="card">
                                            <div class="card-body text-center">
                                                <h5 class="card-title"><?php the_title(); ?></h5>
                                                <p class="card-text"> Added: <?php echo get_the_date(); ?></p>
                                    </a>
                                    <p class="file-meta">
                                        <?php
                                        $categories = get_the_category();
                                        if ($categories) {
                                            echo 'Category: ';
                                            foreach ($categories as $category) {
                                                echo $category->name . ' ';
                                            }
                                        }
                                        ?>
                                    </p>

                                    <?php
                                    $file_size = get_post_meta(get_the_ID(), '_file_size', true); // Assuming custom field '_file_size'
                                    if ($file_size) {
                                        echo '<p class="file-size">Size: ' . esc_html($file_size) . ' KB</p>';
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>

                    <?php endwhile;
                            wp_reset_postdata();
                        else:
                            echo '<p>No files found.</p>';
                        endif;
                        ?>
            </div>
        </div>

        <div class="dd-recent-update">
    <div class="dd-sec-main">
        <div class="recent-posts">
            <div class="dd-sec-head">
                <div class="dd-title">
                    <h2>Recent Updates</h2>
                </div>
            </div>
            <?php
            $args = array(
                'post_type'      => 'post',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
            );
            $all_posts = get_posts($args);
            if (! empty($all_posts)) :
                foreach ($all_posts as $post) :
                    setup_postdata($post);
            ?>
                    <div class="post-box">
                        <h3><?php the_title(); ?></h3>
                        <?php the_excerpt(); ?>
                        <a href="<?php the_permalink(); ?>">Read more</a>
                    </div>
            <?php
                endforeach;
                wp_reset_postdata();
            else :
                echo 'No posts found';
            endif;
            ?>
        </div>
        <div class="recentside">
        </div>
    </div>
</div>


</section>
<?php get_footer(); ?>