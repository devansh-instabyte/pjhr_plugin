<?php
$loginUser = wp_get_current_user(); // Get the current logged-in user.

if (isset($_GET['userId']) && intval($_GET['userId']) > 0) {
    $user_id = intval($_GET['userId']);
    $current_user = get_user_by('ID', $user_id);
} else {
    $current_user = $loginUser;
}

?>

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

        <?php
        if (array_intersect(['director', 'administrator'], $loginUser->roles)) {

        ?>
            <div class="recentside">
                <div class="dd-title">
                    <h2>Quick Actions</h2>
                </div>
                <div class="btn-box">
                    <a href="<?php echo admin_url('edit.php'); ?>" class="btnn btnn-black"> Post an Update</a>
                </div>
            </div>

        <?php
        }
        ?>
    </div>
</div>