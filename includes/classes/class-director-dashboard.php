<?php
// Template Name: Director Dashboard

if (!defined('ABSPATH')) {
    exit;
}

// Ensure the user is a Director
$current_user = wp_get_current_user();
if (!in_array('director', $current_user->roles)) {
    wp_redirect(home_url());
    exit;
}

get_header(); ?>

<div class="director-dashboard">
    <header>
        <h1>Director Dashboard</h1>
    </header>
    <main>
        <section id="overview">
            <h2>Overview</h2>
            <!-- Overview content goes here -->
        </section>
        <section id="employee-evaluations">
            <h2>Employee Evaluations</h2>
            <!-- Employee evaluations content goes here -->
        </section>
        <section id="reports">
            <h2>Reports</h2>
            <!-- Reports content goes here -->
        </section>
        <section id="recent-files">
            <h2>Recent Files</h2>
            <?php
            $file_query = new WP_Query(array(
                'post_type' => 'file',
                'posts_per_page' => 5,
                'order' => 'DESC',
                'orderby' => 'date'
            ));
            if ($file_query->have_posts()) {
                echo '<ul>';
                while ($file_query->have_posts()) {
                    $file_query->the_post();
                    echo '<li><a href="' . get_permalink() . '">' . get_the_title() . '</a></li>';
                }
                echo '</ul>';
                wp_reset_postdata();
            } else {
                echo '<p>No recent files found.</p>';
            }
            ?>
        </section>
    </main>
</div>

<?php get_footer(); ?>

<?php
// File: class-director-dashboard-shortcode.php

class Director_Dashboard_Shortcode {
    public function __construct() {
        add_shortcode('director_dashboard', [$this, 'render_dashboard']);
    }

    public function render_dashboard() {
        ob_start();
        // Include the Director Dashboard template
        include locate_template('director-dashboard-template.php');
        return ob_get_clean();
    }
}

// Initialize the shortcode class
new Director_Dashboard_Shortcode();
?>