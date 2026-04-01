<?php
namespace EEP\Classes;

use Twilio\Rest\Client;

class Evaluation_Notifications {
    private $days_before;
    private $days_after;
    private $twilio_sid;
    private $twilio_token;
    private $twilio_number;

    public function __construct() {
        add_action('init', [$this, 'schedule_cron']);
        add_action('check_evaluation_notifications', [$this, 'send_notifications']);
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        register_activation_hook(__FILE__, [$this, 'create_evaluation_table']);
        register_deactivation_hook(__FILE__, [$this, 'unschedule_cron']);
    }

    // Create custom table
    public function create_evaluation_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'employee_evaluations';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            employee_id mediumint(9) NOT NULL,
            manager_id mediumint(9) NOT NULL,
            last_evaluation_date datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
            PRIMARY KEY  (id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    // Unschedule cron job on deactivation
    public function unschedule_cron() {
        $timestamp = wp_next_scheduled('check_evaluation_notifications');
        if ($timestamp) {
            wp_unschedule_event($timestamp, 'check_evaluation_notifications');
        }
    }

  public function schedule_cron() {
    if (!wp_next_scheduled('check_evaluation_notifications')) {
        wp_schedule_event(time() + 300, 'daily', 'check_evaluation_notifications');
    }
}


    public function send_notifications() {
    global $wpdb;

    $table = $wpdb->prefix . 'employee_evaluations';

    $settings = get_option('evaluation_notifications_settings', []);
    $this->days_before = $settings['days_before'] ?? 3;
    $this->days_after  = $settings['days_after'] ?? 1;

    $this->twilio_sid    = get_option('twilio_sid');
    $this->twilio_token = get_option('twilio_token');
    $this->twilio_number = get_option('twilio_number');

    $current = current_time('mysql');

    // ❗ Skip records with empty evaluation date (fixes "Not Scheduled" confusion)
    $upcoming = date('Y-m-d H:i:s', strtotime("+{$this->days_before} days"));
    $overdue  = date('Y-m-d H:i:s', strtotime("-{$this->days_after} days"));

    $upcoming_evals = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $table 
         WHERE last_evaluation_date != '0000-00-00 00:00:00'
         AND last_evaluation_date BETWEEN %s AND %s",
        $current,
        $upcoming
    ));

    $overdue_evals = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $table 
         WHERE last_evaluation_date != '0000-00-00 00:00:00'
         AND last_evaluation_date < %s",
        $overdue
    ));

    foreach ($upcoming_evals as $eval) {
        $this->notify_manager($eval, 'upcoming');
    }

    foreach ($overdue_evals as $eval) {
        $this->notify_manager($eval, 'overdue');
    }
}


    private function notify_manager($eval, $type) {
    $manager  = get_userdata($eval->manager_id);
    if (!$manager) return;

    $employee = get_userdata($eval->employee_id);

    $settings    = get_option('evaluation_notifications_settings', []);
    $custom_text = $settings['notification_text'] ?? '';

    $subject = sprintf(
        '%s Evaluation – %s',
        ucfirst($type),
        $employee ? $employee->display_name : 'Employee'
    );

    $message = $custom_text ?: (
        $type === 'upcoming'
            ? 'An employee evaluation is due soon.'
            : 'An employee evaluation is overdue.'
    );

    // Email
    $headers = ['Content-Type: text/plain; charset=UTF-8'];
wp_mail($manager->user_email, $subject, $message, $headers);


    // SMS (only if configured)
    $phone = get_user_meta($manager->ID, 'phone_number', true);
    if ($phone && $this->twilio_sid && $this->twilio_token && $this->twilio_number) {
        $this->send_sms($phone, $message);
    }
}


    private function send_sms($phone, $message) {
        try {
            $client = new Client($this->twilio_sid, $this->twilio_token);
            $client->messages->create($phone, [
                'from' => $this->twilio_number,
                'body' => $message
            ]);
        } catch (Exception $e) {
           
        }
    }

    // public function add_admin_menu() {
    //     add_menu_page(
    //         __('HR Portal', 'employee-evaluation-portal'),
    //         __('HR Portal', 'employee-evaluation-portal'),
    //         'manage_options',
    //         'hr-portal',
    //         null,
    //         'dashicons-businessman',
    //         20
    //     );

    //     add_submenu_page(
    //         'hr-portal',
    //         __('Notifications', 'employee-evaluation-portal'),
    //         __('Notifications', 'employee-evaluation-portal'),
    //         'manage_options',
    //         'evaluation-notifications',
    //         [$this, 'settings_page']
    //     );

    //     add_submenu_page(
    //         'evaluation-notifications',
    //         __('Settings', 'employee-evaluation-portal'),
    //         __('Settings', 'employee-evaluation-portal'),
    //         'manage_options',
    //         'evaluation-notifications-settings',
    //         [$this, 'settings_page']
    //     );

    //     add_submenu_page(
    //         'evaluation-notifications',
    //         __('Authentication', 'employee-evaluation-portal'),
    //         __('Authentication', 'employee-evaluation-portal'),
    //         'manage_options',
    //         'evaluation-notifications-authentication',
    //         [$this, 'authentication_page']
    //     );
    // }

    public function add_admin_menu() {

    add_menu_page(
        __('HR Portal', 'employee-evaluation-portal'),
        __('HR Portal', 'employee-evaluation-portal'),
        'manage_options',
        'hr-portal',
        [$this, 'settings_page'], // ✅ root page callback
        'dashicons-businessman',
        20
    );

    // Notifications / Test Out settings
    add_submenu_page(
        'hr-portal',                     // ✅ CORRECT parent
        __('Notifications', 'employee-evaluation-portal'),
        __('Notifications', 'employee-evaluation-portal'),
        'manage_options',
        'hr-portal-notifications',
        [$this, 'settings_page']
    );

    // Twilio auth
    add_submenu_page(
        'hr-portal',                     // ✅ SAME parent
        __('Authentication', 'employee-evaluation-portal'),
        __('Authentication', 'employee-evaluation-portal'),
        'manage_options',
        'hr-portal-authentication',
        [$this, 'authentication_page']
    );
}


    public function register_settings() {
        register_setting('evaluation_notifications', 'evaluation_notifications_settings');
        

        add_settings_section(
            'evaluation_notifications_section',
            __('Notification Settings', 'employee-evaluation-portal'),
            null,
            'evaluation-notifications-settings'
        );

        add_settings_field(
    'test_out_password',
    __('Test-Out Password', 'employee-evaluation-portal'),
    [$this, 'render_test_out_password'],
    'evaluation-notifications-settings',
    'evaluation_notifications_section'
);


        add_settings_field(
            'days_before',
            __('Days Before Due', 'employee-evaluation-portal'),
            [$this, 'days_before_render'],
            'evaluation-notifications-settings',
            'evaluation_notifications_section'
        );

        add_settings_field(
            'days_after',
            __('Days After Overdue', 'employee-evaluation-portal'),
            [$this, 'days_after_render'],
            'evaluation-notifications-settings',
            'evaluation_notifications_section'
        );

        add_settings_field(
            'notification_text',
            __('Notification Text', 'employee-evaluation-portal'),
            [$this, 'notification_text_render'],
            'evaluation-notifications-settings',
            'evaluation_notifications_section'
        );

        add_settings_section(
            'evaluation_notifications_auth_section',
            __('Twilio Authentication', 'employee-evaluation-portal'),
            null,
            'evaluation-notifications-authentication'
        );

        add_settings_field(
            'twilio_sid',
            __('Twilio SID', 'employee-evaluation-portal'),
            [$this, 'twilio_sid_render'],
            'evaluation-notifications-authentication',
            'evaluation_notifications_auth_section'
        );

        add_settings_field(
            'twilio_token',
            __('Twilio Token', 'employee-evaluation-portal'),
            [$this, 'twilio_token_render'],
            'evaluation-notifications-authentication',
            'evaluation_notifications_auth_section'
        );

        add_settings_field(
            'twilio_phone_number',
            __('Twilio Phone Number', 'employee-evaluation-portal'),
            [$this, 'twilio_phone_number_render'],
            'evaluation-notifications-authentication',
            'evaluation_notifications_auth_section'
        );
    }

    public function render_test_out_password() {
    $opts = get_option('evaluation_notifications_settings', []);
    ?>
    <input type="password"
           name="evaluation_notifications_settings[test_out_password]"
           value="<?php echo esc_attr($opts['test_out_password'] ?? ''); ?>" />
    <p class="description">
        Password required when user selects <strong>Testing Out = Yes</strong>.
    </p>
    <?php
}


    public function days_before_render() {
        $options = get_option('evaluation_notifications_settings');
        ?>
        <input type='number' name='evaluation_notifications_settings[days_before]' value='<?php echo $options['days_before']; ?>'>
        <?php
    }

    public function days_after_render() {
        $options = get_option('evaluation_notifications_settings');
        ?>
        <input type='number' name='evaluation_notifications_settings[days_after]' value='<?php echo $options['days_after']; ?>'>
        <?php
    }

    public function notification_text_render() {
        $options = get_option('evaluation_notifications_settings');
        ?>
        <textarea name='evaluation_notifications_settings[notification_text]'><?php echo $options['notification_text']; ?></textarea>
        <?php
    }

    public function twilio_sid_render() {
        $options = get_option('evaluation_notifications_settings');
        ?>
        <input type='text' name='evaluation_notifications_settings[twilio_sid]' value='<?php echo $options['twilio_sid']; ?>'>
        <?php
    }

    public function twilio_token_render() {
        $options = get_option('evaluation_notifications_settings');
        ?>
        <input type='text' name='evaluation_notifications_settings[twilio_token]' value='<?php echo $options['twilio_token']; ?>'>
        <?php
    }

    public function twilio_phone_number_render() {
        $options = get_option('evaluation_notifications_settings');
        ?>
        <input type='text' name='evaluation_notifications_settings[twilio_phone_number]' value='<?php echo $options['twilio_phone_number']; ?>'>
        <?php
    }

    public function settings_page() {
        ?>
        <form action='options.php' method='post'>
            <h2><?php _e('Notification Settings', 'employee-evaluation-portal'); ?></h2>
            <?php
            settings_fields('evaluation_notifications');
            do_settings_sections('evaluation-notifications-settings');
            submit_button();
            ?>
        </form>
        <?php
    }

    public function authentication_page() {
        ?>
        <form action='options.php' method='post'>
            <h2><?php _e('Twilio Authentication', 'employee-evaluation-portal'); ?></h2>
            <?php
            settings_fields('evaluation_notifications');
            do_settings_sections('evaluation-notifications-authentication');
            submit_button();
            ?>
        </form>
        <?php
    }
}