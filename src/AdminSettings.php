<?php

namespace PJHR;

class AdminSettings
{

    public static function register()
    {
        register_setting('pjhr_settings', 'pjhr_twilio_sid');
        register_setting('pjhr_settings', 'pjhr_twilio_token');
        register_setting('pjhr_settings', 'pjhr_twilio_phone');

        register_setting('pjhr_settings', 'pjhr_email_subject_reminder');
        register_setting('pjhr_settings', 'pjhr_email_body_reminder');
        register_setting('pjhr_settings', 'pjhr_sms_body_reminder');

        register_setting('pjhr_settings', 'pjhr_email_subject_late');
        register_setting('pjhr_settings', 'pjhr_email_body_late');
        register_setting('pjhr_settings', 'pjhr_sms_body_late');
    }

    public static function render()
    {
?>
        <div class="wrap">
            <h2>Evaluation Notification Settings</h2>
            <form method="post" action="options.php">
                <?php
                settings_fields('pjhr_settings');
                do_settings_sections('pjhr_settings');

                $fields = [
                    'pjhr_twilio_sid' => 'Account SID',
                    'pjhr_twilio_token' => 'Auth Token',
                    'pjhr_twilio_phone' => 'Twilio Phone Number',

                    'pjhr_email_subject_reminder' => 'Subject For Email',
                    'pjhr_email_body_reminder' => 'Custom Message For Email',
                    'pjhr_sms_body_reminder' => 'Custom Message For Twilio',

                    'pjhr_email_subject_late' => 'Subject For After Email',
                    'pjhr_email_body_late' => 'Custom Message For Email After Due Date',
                    'pjhr_sms_body_late' => 'Custom Message For Twilio After Due Date',
                ];

                foreach ($fields as $key => $label) {
                    echo "<p><label><strong>{$label}</strong><br>";
                    echo (strpos($key, 'body') !== false || strpos($key, 'token') !== false)
                        ? "<textarea name='{$key}' rows='4' style='width: 100%;'>" . esc_textarea(get_option($key)) . "</textarea>"
                        : "<input type='text' name='{$key}' value='" . esc_attr(get_option($key)) . "' style='width: 100%;' />";
                    echo "</label></p>";
                }

                submit_button('Save Changes');
                ?>
            </form>
        </div>
<?php
    }
}
