<?php

namespace PJHR;

class NotificationHandler
{
    public static function handle_reminder($user_id)
    {
        self::send_notification($user_id, 'reminder');
    }

    public static function handle_late_reminder($user_id)
    {
        self::send_notification($user_id, 'late');
    }

    public static function handle_daily_late_reminder($user_id)
    {
        $completed = get_user_meta($user_id, 'evaluation_completed', true);
        $level = get_user_meta($user_id, 'employee_level', true);

        if (strtolower($level) !== 'entry' || $completed) {
            NotificationScheduler::cancel_for_user($user_id);
            return;
        }

        // Daily late reminders go ONLY to area supervisor
        $chain = Helpers::get_supervisor_chain($user_id);
        if (!empty($chain['as'])) {
            Helpers::send_sms($chain['as'], 'late', $user_id);
        }
    }

    private static function send_notification($user_id, $type)
    {
        $completed = get_user_meta($user_id, 'evaluation_completed', true);
        if ($completed) return;

        $chain = Helpers::get_supervisor_chain($user_id);

        // Send to supervisor chain based on type
        if (!empty($chain['agm'])) Helpers::send_notification($chain['agm'], $type, $user_id);
        if (!empty($chain['gm']))  Helpers::send_notification($chain['gm'],  $type, $user_id);

        if ($type === 'late' && !empty($chain['as'])) {
            Helpers::send_notification($chain['as'], $type, $user_id);
        }
    }
}
