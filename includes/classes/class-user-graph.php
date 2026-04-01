<?php
if (!defined('ABSPATH')) exit;

/**
 * Register Admin Page
 */
add_action('admin_menu', function() {
    add_menu_page(
        'User Graph',
        'User Graph',
        'manage_options',
        'user-graph',
        'render_user_graph',
        'dashicons-networking',
        3
    );
});

/**
 * Render User Graph Page
 */
function render_user_graph() {
    ?>
    <div class="wrap">
        <h1>User Graph</h1>

        <?php
        $supervisors = get_users(['role' => 'area_supervisor']);
        if (empty($supervisors)) {
            echo '<p>No supervisors found.</p>';
            return;
        }
        ?>

        <h2 class="nav-tab-wrapper">
            <?php foreach ($supervisors as $i => $supervisor): ?>
                <a href="#supervisor-<?php echo esc_attr($supervisor->ID); ?>"
                   class="nav-tab<?php echo $i === 0 ? ' nav-tab-active' : ''; ?>">
                    <?php echo esc_html($supervisor->display_name); ?>
                </a>
            <?php endforeach; ?>
        </h2>

        <?php foreach ($supervisors as $i => $supervisor): ?>
            <div id="supervisor-<?php echo esc_attr($supervisor->ID); ?>"
                 class="supervisor-tab-content"
                 style="<?php echo $i === 0 ? '' : 'display:none;'; ?>">

                <h3>Managers under <?php echo esc_html($supervisor->display_name); ?></h3>

                <?php
                $managers = get_users([
                    'role'       => 'manager',
                    'meta_key'   => 'supervisor',
                    'meta_value' => $supervisor->ID,
                ]);

                if ($managers) :
                    foreach ($managers as $manager) :
                        ?>
                        <div style="margin-bottom:20px;padding-left:20px;">
                            <strong>Manager: <?php echo esc_html($manager->display_name); ?></strong>

                            <?php
                            // ✅ CORRECT FUNCTION
                            ug_render_eval($manager->ID);

                            $assistants = get_users([
                                'role'       => 'assistant_manager',
                                'meta_key'   => 'supervisor',
                                'meta_value' => $manager->ID,
                            ]);

                            if ($assistants) :
                                echo '<ul style="margin-left:20px;">';
                                foreach ($assistants as $assistant) :
                                    echo '<li>';
                                    echo esc_html($assistant->display_name);
                                    ug_render_eval($assistant->ID); // ✅ CORRECT
                                    echo '</li>';
                                endforeach;
                                echo '</ul>';
                            else :
                                echo '<p style="margin-left:20px;">No Assistant Managers</p>';
                            endif;
                            ?>
                        </div>
                        <?php
                    endforeach;
                else :
                    echo '<p>No managers assigned.</p>';
                endif;
                ?>
            </div>
        <?php endforeach; ?>
    </div>

    <script>
    jQuery(function($){
        $('.nav-tab-wrapper a').on('click', function(e){
            e.preventDefault();
            $('.nav-tab').removeClass('nav-tab-active');
            $(this).addClass('nav-tab-active');
            $('.supervisor-tab-content').hide();
            $($(this).attr('href')).show();
        });
    });
    </script>

    <style>
        .supervisor-tab-content {
            margin-top:20px;
            border:1px solid #ccd0d4;
            padding:20px;
            background:#fff;
        }
        .evaluation-table {
            width:100%;
            border-collapse:collapse;
            margin-top:10px;
        }
        .evaluation-table th,
        .evaluation-table td {
            border:1px solid #ccc;
            padding:6px;
        }
    </style>
    <?php
}

/**
 * Evaluation Table (FINAL, SYNCED LOGIC)
 */
function ug_render_eval($user_id) {

    if (get_user_meta($user_id,'employee_status',true) === 'terminated') {
        return;
    }

    global $wpdb;

    $eval = $wpdb->get_row($wpdb->prepare("
        SELECT p.ID, p.post_date
        FROM {$wpdb->posts} p
        JOIN {$wpdb->postmeta} m ON p.ID = m.post_id
        WHERE p.post_type = 'evaluation'
          AND m.meta_key = 'associated_employee_id'
          AND m.meta_value = %d
        ORDER BY p.post_date DESC
        LIMIT 1
    ", $user_id));

    echo '<table class="evaluation-table">
        <tr>
            <th>User</th>
            <th>Last</th>
            <th>Next</th>
            <th>Status</th>
        </tr>';

    if ($eval) {
        $last   = date('Y-m-d', strtotime($eval->post_date));
        $next   = date('Y-m-d', strtotime('+30 days', strtotime($last)));
        $status = get_post_meta($eval->ID,'evaluation_status',true) ?: 'Completed';

        echo '<tr>
            <td>'.esc_html(get_userdata($user_id)->display_name).'</td>
            <td>'.esc_html($last).'</td>
            <td>'.esc_html($next).'</td>
            <td>'.esc_html($status).'</td>
        </tr>';
    } else {
        echo '<tr>
            <td>'.esc_html(get_userdata($user_id)->display_name).'</td>
            <td>N/A</td>
            <td>N/A</td>
            <td>Not Filled</td>
        </tr>';
    }

    echo '</table>';
}
