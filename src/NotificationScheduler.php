<?php

namespace PJHR;

class NotificationScheduler
{

    public static function schedule_for_user($user_id)
    {
        if (!self::is_active_user($user_id)) return;

        $level = get_user_meta($user_id, 'employee_level', true); // entry, l1, l2, l3
        $is_entry = strtolower($level) === 'entry';

        $due_date = self::calculate_due_date($user_id, $is_entry);
        if (!$due_date) return;

        // 6 days before (Reminder)
        $reminder = strtotime('-6 days', $due_date);
        as_schedule_single_action($reminder, 'pjhr_send_reminder', [$user_id]);

        // 1 day after (Late)
        $late = strtotime('+1 day', $due_date);
        as_schedule_single_action($late, 'pjhr_send_late_reminder', [$user_id]);

        // Entry-level: Repeat daily late reminder to Area Supervisor only
        if ($is_entry) {
            as_schedule_recurring_action($late + DAY_IN_SECONDS, DAY_IN_SECONDS, 'pjhr_send_daily_late_reminder', [$user_id]);
        }

        // Store due date
        update_user_meta($user_id, 'evaluation_due_date', $due_date);
        update_user_meta($user_id, 'evaluation_completed', false);
    }

    public static function cancel_for_user($user_id)
    {
        as_unschedule_all_actions('pjhr_send_reminder', [$user_id]);
        as_unschedule_all_actions('pjhr_send_late_reminder', [$user_id]);
        as_unschedule_all_actions('pjhr_send_daily_late_reminder', [$user_id]);
    }

    private static function calculate_due_date($user_id, $is_entry)
    {
        if ($is_entry) {
            // Next Monday
            $today = strtotime('today');
            return strtotime('next monday', $today);
        } else {
            // Get last evaluation date or level-up date
            $last_date = get_user_meta($user_id, 'last_eval_or_level_change', true);
            if (!$last_date) return false;

            $target = strtotime('+30 days', strtotime($last_date));
            return strtotime('next monday', $target);
        }
    }

    private static function is_active_user($user_id)
    {
        $status = get_user_meta($user_id, 'terminated', true);
        return strtolower($status) !== 'terminated';
    }
}
