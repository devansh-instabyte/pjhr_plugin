<?php
/*
Plugin Name: PJC Employee Evaluation Portal
Description: Adds a Custom Director Dashboard without using shortcodes.
Version: 1.0
Author: Xponent21
*/

// Prevent direct access to the file
if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}
if (! defined('EEP_PLUGIN_DIR')) {
    define('EEP_PLUGIN_DIR', plugin_dir_path(__FILE__));
}

if (! defined('EEP_TEMPLATE_PART_DIR')) {
    define('EEP_TEMPLATE_PART_DIR', plugin_dir_path(__FILE__) . 'templates/template-parts/');
}

if (! defined('EEP_FUNCTION_DIR')) {
    define('EEP_FUNCTION_DIR', plugin_dir_path(__FILE__) . 'includes/classes/helper/');
}


if (! defined('EEP_PLUGIN_URL')) {
    define('EEP_PLUGIN_URL', plugin_dir_url(__FILE__));
}

if (! defined('EEP_PLUGIN_VERSION')) {
    define('EEP_PLUGIN_VERSION', '1.0.0');
}

// if ( ! defined('EEP_TEST_OUT_PASSWORD') ) {
//     define('EEP_TEST_OUT_PASSWORD', 'ilovepizza');
// }

require_once plugin_dir_path(__FILE__) . 'includes/classes/Evaluation_Notifications.php';

if ( class_exists('\EEP\Classes\Evaluation_Notifications') ) {
    new \EEP\Classes\Evaluation_Notifications();
}



function enqueue_font_awesome()
{
    // Enqueue Font Awesome from the CDN
    wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css', array(), '6.5.0');
}
add_action('wp_enqueue_scripts', 'enqueue_font_awesome');

require_once EEP_PLUGIN_DIR . 'includes/functions.php';
require_once EEP_PLUGIN_DIR . 'includes/classes/class-hook-manager.php';

require_once EEP_PLUGIN_DIR . 'includes/classes/helper/class-restrict-inactive-users.php';

// import function
require_once EEP_PLUGIN_DIR . 'includes/classes/helper/class-questions-importer.php';
// shortcode function
require_once EEP_PLUGIN_DIR . 'includes/classes/shortcodes/Evaluation_form.php';
require_once EEP_PLUGIN_DIR . 'includes/classes/shortcodes/GF_Vacation_Approval_Workflow.php';


require_once EEP_PLUGIN_DIR . 'includes/notifications-routing/notification-routing.php';

// user grapg function
require_once EEP_PLUGIN_DIR . 'includes/classes/class-user-graph.php';

register_activation_hook(__FILE__, ['EEP\Classes\Hook_Manager', 'on_activation']);
register_deactivation_hook(__FILE__, ['EEP\Classes\Hook_Manager', 'on_deactivation']);

// Initialize the main plugin class
EEP\Classes\Main::get_instance();


// Autoload classes in the src directory (PJHR namespace & Notification Logic)

spl_autoload_register(function ($class) {
    if (strpos($class, 'PJHR\\') === 0) {
        $path = plugin_dir_path(__FILE__) . 'src/' . str_replace('\\', '/', substr($class, 5)) . '.php';
        if (file_exists($path)) require_once $path;
    }
});

add_action('admin_menu', function () {
    add_options_page(
        'Evaluation Notification Settings',
        'Evaluation Notifications',
        'manage_options',
        'eval_notifications',
        [\PJHR\AdminSettings::class, 'render']
    );
});

add_action('admin_init', [\PJHR\AdminSettings::class, 'register']);

add_action('pjhr_send_reminder', [PJHR\NotificationHandler::class, 'handle_reminder']);
add_action('pjhr_send_late_reminder', [PJHR\NotificationHandler::class, 'handle_late_reminder']);
add_action('pjhr_send_daily_late_reminder', [PJHR\NotificationHandler::class, 'handle_daily_late_reminder']);

add_action('updated_user_meta', function ($meta_id, $object_id, $meta_key, $meta_value) {
    // Only run when updating user meta and when it's the level field
    if (get_post_type($object_id) !== '' || $meta_key !== 'employee_level') return;

    update_user_meta($object_id, 'evaluation_completed', false);
    update_user_meta($object_id, 'last_eval_or_level_change', current_time('mysql'));

    PJHR\NotificationScheduler::cancel_for_user($object_id);
    PJHR\NotificationScheduler::schedule_for_user($object_id);
}, 10, 4);

add_action('pjhr_eval_submitted', function ($user_id) {
    // 1. Mark as completed (this cycle)
    update_user_meta($user_id, 'evaluation_completed', true);

    // 2. Cancel any remaining notifications
    PJHR\NotificationScheduler::cancel_for_user($user_id);

    // 3. Determine user level
    $level = get_user_meta($user_id, 'employee_level', true);

    // 4. Calculate next due date
    if (strtolower($level) === 'entry') {
        $next_due = strtotime('next monday', current_time('timestamp'));
    } else {
        // 30 days from now → rounded to next Monday
        $plus_30 = strtotime('+30 days', current_time('timestamp'));
        $next_due = strtotime('next monday', $plus_30);
    }

    // 5. Save new cycle
    update_user_meta($user_id, 'evaluation_due_date', $next_due);
    update_user_meta($user_id, 'evaluation_completed', false); // ready for next cycle
    update_user_meta($user_id, 'last_eval_or_level_change', current_time('mysql'));

    // 6. Schedule next cycle
    PJHR\NotificationScheduler::schedule_for_user($user_id);
});
add_action('init', [PJHR\UserEvaluationMeta::class, 'init']);

// End of the PHR Notification Plugin

// Function to register all custom templates dynamically
function pjc_register_custom_templates($templates)
{
    // Path to the templates directory in your plugin
    $template_dir = EEP_PLUGIN_DIR . 'templates/';

    // Scan the templates directory for PHP files
    $template_files = glob($template_dir . '*.php');

    // Iterate through each file and add it to the templates array
    foreach ($template_files as $file) {
        $template_name = basename($file); // Get file name
        $human_readable_name = ucfirst(str_replace(['template-', '-', '.php'], ['', ' ', ''], $template_name)); // Generate human-readable name
        $templates[$template_name] = $human_readable_name;
    }

    return $templates;
}
add_filter('theme_page_templates', 'pjc_register_custom_templates');

// Load the appropriate custom template
function pjc_load_custom_template($template)
{
    // Path to the templates directory in your plugin
    $template_dir = EEP_PLUGIN_DIR . 'templates/';

    // Get the current page template
    $page_template = basename(get_page_template_slug());

    // Check if the custom template exists in the plugin directory
    if ($page_template && file_exists($template_dir . $page_template)) {
        return $template_dir . $page_template;
    }

    return $template;
}
add_filter('template_include', 'pjc_load_custom_template');

// load cpt template
function load_cpt_template($template)
{
    // Check if the current post type matches your CPT slug
    if (is_singular('evaluation')) {
        // Path to your plugin's custom single template
        $plugin_template = plugin_dir_path(__FILE__) . 'templates/single-evaluation.php';

        // If the custom template exists, load it
        if (file_exists($plugin_template)) {
            return $plugin_template;
        }
    }

    // Default to the theme's template if no custom template exists
    return $template;
}
add_filter('template_include', 'load_cpt_template');


// file form
function file_upload_form_shortcode()
{
    ob_start();
    $user_id = isset($_GET['userId']) ? sanitize_text_field($_GET['userId']) : '';
?>
    <div id="file-upload-popup" style="display: none;">

        <div class="popup-content">
            <form id="file-upload-form" enctype="multipart/form-data">
                <h2 style="margin-bottom: 22px;">Upload Your File</h2>
                <label for="file-title" style="font-size: 15px;font-weight: 700;">Title:</label>
                <input type="text" id="file-title" name="file_title" style="width: 100%;" required><br>

                <label for="file-upload" style="font-size: 15px;font-weight: 700;">File:</label>
                <input type="file" id="file-upload" name="file_upload" accept=".pdf,.doc,.docx" required><br><br>

                <!-- Hidden field for user ID -->
                <input type="hidden" name="user_id" value="<?php echo esc_attr($user_id); ?>">

                <button type="submit" class="btnn btnn-black" id="save-file-upload-form">Save</button>
                <a href="javascript:void(0)" id="close-file-upload-form" class="btnn btnn-black">Close</a>
            </form>
        </div>
    </div>
    <div class="loadingdiv">
        <div class="loading"></div>
    </div>
    <script>
        jQuery(document).ready(function($) {
            $('#open-file-upload-form').on('click', function() {
                $('#file-upload-popup').show();
            });
            $('#close-file-upload-form').on('click', function() {
                $('#file-upload-popup').hide();
            });
        });
    </script>
<?php
    return ob_get_clean();
}
add_shortcode('file_upload_form', 'file_upload_form_shortcode');

// Handle File Upload via AJAX
function handle_file_upload()
{
    // Check nonce for security
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'file_upload_nonce')) {
        wp_send_json_error(['message' => 'Invalid security token.']);
    }


    // Check if required fields are set
    if (empty($_POST['file_title']) || empty($_POST['user_id']) || empty($_FILES['file_upload'])) {
        wp_send_json_error(['message' => 'Missing required fields.']);
    }

    // Sanitize input data
    $file_title = sanitize_text_field($_POST['file_title']);
    $user_id = intval($_POST['user_id']);
    $uploaded_file = $_FILES['file_upload'];

    // Check for upload errors
    if ($uploaded_file['error'] !== UPLOAD_ERR_OK) {
        wp_send_json_error(['message' => 'File upload error.']);
    }

    // Include WordPress file handling functions
    require_once ABSPATH . 'wp-admin/includes/file.php';

    // Handle file upload
    $upload = wp_handle_upload($uploaded_file, ['test_form' => false]);

    // Handle errors during file upload
    if (isset($upload['error'])) {
        wp_send_json_error(['message' => $upload['error']]);
    }

    $file_url = $upload['url'];

    // Insert the post with the file URL and user ID
    $post_id = wp_insert_post([
        'post_title'   => $file_title,
        'post_type'    => 'file', // Custom post type
        'post_status'  => 'publish',
        'meta_input'   => [
            '_file_document_url' => $file_url, // Store the file URL
            '_assigned_user'     => $user_id, // Store the user ID
        ],
    ]);

    if ($post_id && !is_wp_error($post_id)) {
        wp_send_json_success(['message' => 'File uploaded and saved successfully!']);
    } else {
        wp_send_json_error(['message' => 'Failed to create post.']);
    }
}
add_action('wp_ajax_handle_file_upload', 'handle_file_upload');
add_action('wp_ajax_nopriv_handle_file_upload', 'handle_file_upload');

add_action('wp_ajax_check_file_pwd', function(){
 $fid=$_POST['file_id'];
 $pwd=$_POST['pwd'];
 $saved=get_post_meta($fid,'file_password',true);
 if(wp_check_password($pwd,$saved)){
   wp_send_json_success(wp_get_attachment_url($fid));
 }
 wp_send_json_error();
});
