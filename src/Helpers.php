<?php

namespace PJHR;

class Helpers
{

    public static function merge_tags($message, $display_name)
    {
        return str_replace('{display_name}', $display_name, $message);
    }

    public static function get_supervisor_chain($user_id)
    {
        $agm = $user_id;
        $gm  = get_user_meta($agm, 'supervisor', true);
        $as  = $gm ? get_user_meta($gm, 'supervisor', true) : null;

        return [
            'agm' => $agm,
            'gm'  => $gm,
            'as'  => $as
        ];
    }

    public static function format_message($user_id, $type)
    {
        $user = get_userdata($user_id);
        $name = $user ? $user->display_name : 'Employee';

        switch ($type) {
            case 'reminder':
                return self::merge_tags(get_option('pjhr_sms_body_reminder'), $name);
            case 'late':
                return self::merge_tags(get_option('pjhr_sms_body_late'), $name);
        }
    }

    /**
     * Unified notification method: email + SMS
     */
    public static function send_notification($recipient_user_id, $type = 'reminder', $evaluated_user_id = null)
    {
        Helpers::send_sms($recipient_user_id, $type, $evaluated_user_id);
        Helpers::send_email($recipient_user_id, $type, $evaluated_user_id);
    }

    public static function send_sms($user_id, $type = 'reminder', $evaluated_user_id = null)
    {
        $phone = get_user_meta($user_id, 'phone_number', true);
        if (!$phone) {
            error_log("SMS skipped – no phone for user $user_id.");
            return;
        }

        $message = $type === 'late'
            ? get_option('pjhr_sms_body_late')
            : get_option('pjhr_sms_body_reminder');

        $evaluated_user = get_userdata($evaluated_user_id ?: $user_id);
        $evaluated_name = $evaluated_user ? $evaluated_user->display_name : 'Employee';

        $message = self::merge_tags($message, $evaluated_name);

        $twilio = new TwilioClient();
        $twilio->send_sms($phone, $message);
    }


    public static function send_email($user_id, $type = 'reminder', $evaluated_user_id = null)
    {
        $user = get_userdata($user_id);
        if (!$user || empty($user->user_email)) {
            error_log("Email skipped – missing email for user $user_id.");
            return;
        }

        // Get subject and message from admin settings
        $subject = $type === 'late'
            ? get_option('pjhr_email_subject_late')
            : get_option('pjhr_email_subject_reminder');

        $body = $type === 'late'
            ? get_option('pjhr_email_body_late')
            : get_option('pjhr_email_body_reminder');

        // Use the name of the person being evaluated
        $evaluated_user = get_userdata($evaluated_user_id ?: $user_id);
        $evaluated_name = $evaluated_user ? $evaluated_user->display_name : 'Employee';

        // Replace placeholder
        $body = self::merge_tags($body, $evaluated_name);

        wp_mail($user->user_email, $subject, $body, ['Content-Type: text/html; charset=UTF-8']);
    }

}
