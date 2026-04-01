<?php

namespace PJHR;

class UserEvaluationMeta
{

    public static function init()
    {
        add_action('show_user_profile', [self::class, 'render']);
        add_action('edit_user_profile', [self::class, 'render']);
    }

    public static function render($user)
    {
        if (!current_user_can('edit_users')) return;

        $user_id = $user->ID;
        $level = get_user_meta($user_id, 'employee_level', true);
        $due   = get_user_meta($user_id, 'evaluation_due_date', true);
        $status = get_user_meta($user_id, 'evaluation_completed', true);
        $last_change = get_user_meta($user_id, 'last_eval_or_level_change', true);

        // Action Scheduler checks
        $reminder = as_next_scheduled_action('pjhr_send_reminder', [$user_id]);
        $late     = as_next_scheduled_action('pjhr_send_late_reminder', [$user_id]);
        $daily    = as_next_scheduled_action('pjhr_send_daily_late_reminder', [$user_id]);

?>
        <h2>Evaluation Notification Status</h2>
        <table class="form-table">
            <tr>
                <th><label>Current Level</label></th>
                <td><?php echo esc_html($level ?: 'Not Set'); ?></td>
            </tr>
            <tr>
                <th><label>Next Evaluation Due</label></th>
                <td><?php echo $due ? date('F j, Y', $due) : 'Not Scheduled'; ?></td>
            </tr>
            <tr>
                <th><label>Evaluation Completed?</label></th>
                <td><?php echo $status ? '✅ Yes' : '❌ No'; ?></td>
            </tr>
            <tr>
                <th><label>Last Level Change</label></th>
                <td><?php echo $last_change ? date('F j, Y', strtotime($last_change)) : 'N/A'; ?></td>
            </tr>
            <tr>
                <th><label>Reminder Scheduled?</label></th>
                <td><?php echo $reminder ? '✅ ' . date('F j, Y H:i', $reminder) : '❌ Not Scheduled'; ?></td>
            </tr>
            <tr>
                <th><label>Late Reminder?</label></th>
                <td><?php echo $late ? '✅ ' . date('F j, Y H:i', $late) : '❌ Not Scheduled'; ?></td>
            </tr>
            <tr>
                <th><label>Daily Late Reminder to AS (Entry Level Only)</label></th>
                <td><?php echo $daily ? '✅ ' . date('F j, Y H:i', $daily) : '❌ Not Scheduled'; ?></td>
            </tr>
        </table>
<?php
    }
}
