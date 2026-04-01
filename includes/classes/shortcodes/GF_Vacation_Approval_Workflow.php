<?php
if (!defined('ABSPATH')) exit;

/**
 * GF Vacation Approval Workflow
 * - Admin menu: Vacation Requests, Calendar, Add Request
 * - Frontend shortcodes:
 *   [vacation_requests_dashboard]
 *   [vacation_requests_calendar engine="basic|fullcalendar"]
 *
 * FIXES:
 * - Status filter robust (contains-based matching)
 * - Pagination stable (vrd_p query param)
 * - Supervisors (area_supervisor) can view ALL approved calendars
 * - Rejected/Denied never show on calendar (Approved-only calendar)
 */

$autoload = dirname(__FILE__, 4) . '/vendor/twilio/sdk/src/Twilio/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
    error_log("[VRD] ✅ Twilio SDK loaded: " . $autoload);
} else {
    error_log("[VRD] ❌ Twilio SDK missing: " . $autoload);
}

$twilio_wrapper = dirname(__FILE__, 4) . '/src/TwilioClient.php';
if (file_exists($twilio_wrapper)) {
    require_once $twilio_wrapper;
    error_log("[VRD] ✅ TwilioClient loaded: " . $twilio_wrapper);
} else {
    error_log("[VRD] ❌ TwilioClient missing: " . $twilio_wrapper);
}

// Views/Assets split file (File 2)
require_once __DIR__ . '/GF_Vacation_Approval_Workflow.Views.php';

if (!class_exists('GF_Vacation_Approval_Workflow')) {

class GF_Vacation_Approval_Workflow {

    use GF_Vacation_Approval_Workflow_Views;

    /** =========================
     * CONFIG
     * ========================= */
    private $form_id = 10;

    // Gravity Forms field IDs (update if needed)
    private $FIELD_STORE  = '9';   // select store text
    private $FIELD_START  = '7';
    private $FIELD_END    = '10';
    private $FIELD_FN     = '11';
    private $FIELD_LN     = '12';
    private $FIELD_SUP    = '13';  // select supervisor user_id
    private $FIELD_REASON = '16';

    private $FIELD_STATUS = '19';  // hidden status
    private $FIELD_M_CMT  = '20';  // hidden manager comment
    private $FIELD_S_CMT  = '21';  // hidden supervisor comment
    private $FIELD_EMP    = '22';  // hidden user_id (employee_id)
    private $FIELD_A_CMT  = '23';  // hidden admin comment

    private $admin_main_slug = 'vrd-requests';
    private $admin_cal_slug  = 'vrd-requests-cal';
    private $admin_add_slug  = 'vrd-requests-add';

    public function __construct() {
        add_shortcode('vacation_requests_dashboard', [$this, 'render_dashboard']);
        add_action('init', [$this, 'handle_form_actions']);

        // Pre-fill + lock store/supervisor
        add_filter("gform_pre_render_{$this->form_id}", [$this, 'populate_store_and_supervisor']);
        add_filter("gform_pre_validation_{$this->form_id}", [$this, 'populate_store_and_supervisor']);
        add_filter("gform_pre_submission_filter_{$this->form_id}", [$this, 'populate_store_and_supervisor']);
        add_action('wp_footer', [$this, 'disable_dropdowns_js']);

        // Default status + notify on submission
        add_action("gform_after_submission_{$this->form_id}", [$this, 'set_default_status_on_submit'], 9, 2);
        add_action("gform_after_submission_{$this->form_id}", [$this, 'handle_initial_submission_notifications'], 10, 2);

        // Assets
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
		//add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);

        // Calendar-only shortcode + REST for FullCalendar
        $this->register_calendar_shortcode();
        add_action('rest_api_init', [$this, 'register_events_rest']);

        // Admin pages
        add_action('admin_menu',            [$this, 'register_admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
    }

    /** =========================
     * ROLE HELPERS
     * ========================= */
    private function can_view_all_calendar(array $roles) : bool {
        // Requirement: Supervisors should be able to view ALL calendars
        if (in_array('administrator', $roles, true)) return true;
        if (in_array('area_supervisor', $roles, true)) return true;
        return false;
    }

    private function is_approved_status($status) : bool {
        return (stripos((string)$status, 'approved') !== false);
    }

    private function is_denied_status($status) : bool {
        $s = strtolower(trim((string)$status));
        return (strpos($s, 'denied') !== false || strpos($s, 'rejected') !== false);
    }

    private function is_pending_status($status) : bool {
        return (stripos((string)$status, 'pending') !== false);
    }

    /** =========================
     * ADMIN MENU
     * ========================= */
    public function register_admin_menu() {
        $cap = 'manage_options'; // Admin-only CRUD (HR Director = administrator)

        add_menu_page(
            __('Vacation Requests','default'),
            __('Vacation Requests','default'),
            $cap,
            $this->admin_main_slug,
            [$this, 'render_admin_requests_page'],
            'dashicons-calendar-alt',
            26
        );

        add_submenu_page(
            $this->admin_main_slug,
            __('Vacation Calendar','default'),
            __('Calendar','default'),
            $cap,
            $this->admin_cal_slug,
            [$this, 'render_admin_calendar_page']
        );

        add_submenu_page(
            $this->admin_main_slug,
            __('Add Vacation Request','default'),
            __('Add Request','default'),
            $cap,
            $this->admin_add_slug,
            [$this, 'render_admin_add_page']
        );
    }

    public function enqueue_admin_assets($hook) {
        $page = isset($_GET['page']) ? sanitize_key($_GET['page']) : '';
        if (!in_array($page, [$this->admin_main_slug, $this->admin_cal_slug, $this->admin_add_slug], true)) {
            return;
        }

        $this->enqueue_assets();

        if ($page === $this->admin_cal_slug) {
            $this->enqueue_fullcalendar_assets();

            if (!wp_script_is('vrd-cal-fc-init', 'registered')) {
                wp_register_script(
                    'vrd-cal-fc-init',
                    false,
                    ['fullcalendar-core','fullcalendar-daygrid','fullcalendar-timegrid','fullcalendar-list'],
                    false,
                    true
                );
            }

            $rest_pretty   = rest_url('vrd/v1/events');
            $rest_fallback = add_query_arg('rest_route', '/vrd/v1/events', home_url('/'));

            wp_localize_script('vrd-cal-fc-init', 'VRD_FC', [
                'endpoint' => esc_url_raw($rest_pretty),
                'fallback' => esc_url_raw($rest_fallback),
                'nonce'    => wp_create_nonce('wp_rest'),
                'default'  => 'dayGridMonth',
                'height'   => 'auto',
            ]);
            wp_add_inline_script('vrd-cal-fc-init', $this->fullcalendar_init_js());
            wp_enqueue_script('vrd-cal-fc-init');
        }
    }

    public function render_admin_requests_page() {
        // if (!current_user_can('manage_options')) {
        //     wp_die(__('You do not have permission to view this page.'));
        // }
        if (!is_user_logged_in()) {
    wp_die('Please login to perform this action.');
}


		 
		error_log('[VRD] roles: ' . wp_json_encode($roles));

		$current_user = wp_get_current_user();
		$roles = (array) $current_user->roles;

		if (
			!in_array('administrator', $roles, true) &&
			!in_array('manager', $roles, true) &&
			!in_array('area_supervisor', $roles, true)
		) {
			wp_die('Unauthorized action.');
		}


        echo '<div class="wrap"><h1>' . esc_html__('Vacation Requests', 'default') . '</h1>';

        if (!empty($_GET['vrd_deleted'])) {
            echo '<div class="notice notice-success"><p>Request deleted successfully.</p></div>';
        }
        if (!empty($_GET['vrd_added'])) {
            echo '<div class="notice notice-success"><p>Request added successfully.</p></div>';
        }

        echo $this->render_dashboard(['context' => 'admin']);
        echo '</div>';
    }

    public function render_admin_calendar_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to view this page.'));
        }

        if (!empty($_GET['vacation_updated'])) {
            $msg = ($_GET['vacation_updated'] === 'approve')
                ? 'Vacation request approved successfully.'
                : 'Vacation request denied successfully.';
            echo '<div class="notice notice-success" style="margin-bottom:15px;"><p>' . esc_html($msg) . '</p></div>';
        }

        $this->enqueue_fullcalendar_assets();

        echo '<div class="wrap"><h1>' . esc_html__('Vacation Calendar', 'default') . '</h1>';
        echo '<p style="margin-top:-6px;color:#666">Calendar shows Approved only.</p>';
        echo '<div id="vrd-fc"></div>';
        echo '<style>
            .fc .approved{background:#e7f5ff!important;border-color:#cfe8fb!important}
            .fc-event-title{color:#000}
        </style>';
        echo '</div>';
    }

    public function render_admin_add_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to view this page.'));
        }

        if (!empty($_POST['vrd_add_request'])) {
            check_admin_referer('vrd_add_request');

            $employee_id = absint($_POST['employee_id'] ?? 0);
            $start       = sanitize_text_field($_POST['start_date'] ?? '');
            $end         = sanitize_text_field($_POST['end_date'] ?? '');
            $reason      = sanitize_textarea_field($_POST['reason'] ?? '');
            $status_key  = sanitize_key($_POST['status'] ?? 'approved');

            $status_value = 'Approved';
            if ($status_key === 'pending') $status_value = 'Pending Manager Approval';
            if ($status_key === 'denied')  $status_value = 'Denied';

            $emp = $employee_id ? get_userdata($employee_id) : null;

            if ($employee_id && $emp && class_exists('GFAPI')) {
                $entry = [
                    'form_id' => $this->form_id,
                    $this->FIELD_EMP    => (string) $employee_id,
                    $this->FIELD_FN     => $emp->first_name ?: $emp->display_name,
                    $this->FIELD_LN     => $emp->last_name ?: '',
                    $this->FIELD_START  => $start,
                    $this->FIELD_END    => $end,
                    $this->FIELD_REASON => $reason,
                    $this->FIELD_STATUS => $status_value,
                ];

                $res = GFAPI::add_entry($entry);
                if (!is_wp_error($res)) {
                    wp_safe_redirect(add_query_arg(['page'=>$this->admin_add_slug,'vrd_added'=>1], admin_url('admin.php')));
                    exit;
                }
            }

            echo '<div class="notice notice-error"><p>Could not add request. Please check Employee, dates, and form fields.</p></div>';
        }

        echo '<div class="wrap"><h1>' . esc_html__('Add Vacation Request', 'default') . '</h1>';

        $users = get_users(['fields' => ['ID','display_name']]);

        echo '<form method="post" style="max-width:700px;background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px;">';
        wp_nonce_field('vrd_add_request');

        echo '<table class="form-table"><tbody>';

        echo '<tr><th><label>Employee</label></th><td><select name="employee_id" required style="min-width:320px">';
        echo '<option value="">Select employee</option>';
        foreach ($users as $u) {
            echo '<option value="'.(int)$u->ID.'">'.esc_html($u->display_name).' (#'.(int)$u->ID.')</option>';
        }
        echo '</select></td></tr>';

        echo '<tr><th><label>Start Date</label></th><td><input type="text" name="start_date" placeholder="mm/dd/yyyy" required style="min-width:220px"></td></tr>';
        echo '<tr><th><label>End Date</label></th><td><input type="text" name="end_date" placeholder="mm/dd/yyyy" required style="min-width:220px"></td></tr>';

        echo '<tr><th><label>Reason</label></th><td><textarea name="reason" rows="4" style="width:100%" required></textarea></td></tr>';

        echo '<tr><th><label>Status</label></th><td>
            <select name="status">
                <option value="approved">Approved</option>
                <option value="pending">Pending</option>
                <option value="denied">Denied</option>
            </select>
        </td></tr>';

        echo '</tbody></table>';

        echo '<p><button class="button button-primary" type="submit" name="vrd_add_request" value="1">Add Request</button></p>';

        echo '</form></div>';
    }

    /** =========================
     * DASHBOARD + LIST + STATUS TABS
     * ========================= */
    public function render_dashboard($atts = []) {
        if (!is_user_logged_in()) return '<p>Please log in to view vacation requests.</p>';
        if (!class_exists('GFAPI')) return '<p>Gravity Forms plugin is not active.</p>';

        // Optional hierarchy helper
        if (defined('EEP_PLUGIN_DIR')) {
            $helper_path = trailingslashit(EEP_PLUGIN_DIR) . 'includes/classes/helper/class-args.php';
            if (file_exists($helper_path)) require_once $helper_path;
        }

        $current_user = wp_get_current_user();
        $roles   = (array) $current_user->roles;
        $user_id = (int) get_current_user_id();

        $visible_user_ids = $this->get_visible_user_ids($user_id, $roles);

        // Status tab param
        $status_key  = isset($_GET['vrd_status']) ? sanitize_key($_GET['vrd_status']) : 'pending';

        // Pagination FIX: use query param vrd_p (not WP query var)
        $current_page     = isset($_GET['vrd_p']) ? max(1, absint($_GET['vrd_p'])) : 1;
        $entries_per_page = 10;
        $offset           = ($current_page - 1) * $entries_per_page;

        // Build GF search criteria
        $field_filters = [];

        // Non-admin visibility filter
        // if (!in_array('administrator', $roles, true)) {
        //     $field_filters[] = [
        //         'key'      => $this->FIELD_EMP,
        //         'value'    => $visible_user_ids,
        //         'operator' => 'in'
        //     ];
        // }

        if (!in_array('administrator', $roles, true)) {

    if (!empty($visible_user_ids)) {

        $field_filters[] = [
            'key'      => $this->FIELD_EMP,
            'value'    => $visible_user_ids,
            'operator' => 'in'
        ];

    } else {
        // ❌ no users → return empty safely
        return '<p>No data available.</p>';
    }
}

        // Status filter FIX: use contains so it still matches if text differs slightly
        // $status_filters = $this->build_status_field_filters($status_key);
        // if (!empty($status_filters)) {
            // $field_filters[] = [
                // 'mode'    => 'any',
                // 'filters' => $status_filters
            // ];
        // }

        $search_criteria = [];
        if (!empty($field_filters)) {
            $search_criteria['field_filters'] = $field_filters;
        }

        $paging      = ['offset' => $offset, 'page_size' => $entries_per_page];
        $total_count = 0;

        $entries = GFAPI::get_entries(
            $this->form_id,
            $search_criteria,
            ['key' => 'date_created', 'direction' => 'DESC'],
            $paging,
            $total_count
        );
		
		if ($status_key !== 'all') {
			$entries = array_filter($entries, function($entry) use ($status_key) {

				$status = (string) rgar($entry, $this->FIELD_STATUS);

				switch ($status_key) {
					case 'pending':
						return stripos($status, 'Pending') !== false;

					case 'approved':
						return stripos($status, 'Approved') !== false;

					case 'denied':
						return stripos($status, 'Denied') !== false;

					default:
						return true;
				}
			});
		}

        // Calendar tab events FIX:
        // - Approved only
        // - Supervisors (area_supervisor) see ALL approved across all areas
        $calendar_entries = $this->get_calendar_entries_for_user($user_id, $roles, $visible_user_ids);

        $events = [];
        foreach ($calendar_entries as $e) {
            $status = (string) rgar($e, $this->FIELD_STATUS);
            if (!$this->is_approved_status($status)) continue;

            $start = $this->normalize_date(rgar($e, $this->FIELD_START));
            $end   = $this->normalize_date(rgar($e, $this->FIELD_END)) ?: $start;
            if (!$start) continue;

            $events[] = [
                'id'     => (int) $e['id'],
                'title'  => esc_html(trim((string)rgar($e, $this->FIELD_FN) . ' ' . (string)rgar($e, $this->FIELD_LN))),
                'start'  => $start,
                'end'    => $end,
                'status' => 'Approved',
            ];
        }

		if (!wp_script_is('vrd-dashboard', 'registered')) {
			wp_register_script('vrd-dashboard', '', [], false, true);
		}

        wp_localize_script('vrd-dashboard', 'VRD_DATA', [
            'events'     => $events,
            'monthNames' => [
                __('January'), __('February'), __('March'), __('April'), __('May'), __('June'),
                __('July'), __('August'), __('September'), __('October'), __('November'), __('December')
            ],
            'dow'        => [__('Sun'), __('Mon'), __('Tue'), __('Wed'), __('Thu'), __('Fri'), __('Sat')],
        ]);

        $tab_url = function($key){
            return esc_url(add_query_arg(['vrd_status' => $key, 'vrd_p' => 1], remove_query_arg(['vrd_p'])));
        };

        ob_start(); ?>
        <div class="vrd-wrap">
            <h2 class="vrd-title"><?php esc_html_e('Vacation Requests'); ?></h2>

            <div class="vrd-status-tabs">
                <a class="vrd-stab <?php echo ($status_key==='pending'?'is-active':''); ?>" href="<?php echo $tab_url('pending'); ?>">Pending</a>
                <a class="vrd-stab <?php echo ($status_key==='approved'?'is-active':''); ?>" href="<?php echo $tab_url('approved'); ?>">Approved</a>
                <a class="vrd-stab <?php echo ($status_key==='denied'?'is-active':''); ?>" href="<?php echo $tab_url('denied'); ?>">Denied</a>
                <a class="vrd-stab <?php echo ($status_key==='all'?'is-active':''); ?>" href="<?php echo $tab_url('all'); ?>">All</a>

                <?php if (current_user_can('manage_options')): ?>
                    <span style="flex:1"></span>
                    <a class="button" href="<?php echo esc_url(admin_url('admin.php?page='.$this->admin_add_slug)); ?>">+ Add Request</a>
                <?php endif; ?>
            </div>

            <div class="vrd-tabs">
                <button class="vrd-tab vrd-tab--active" data-target="#vrd-list"><?php esc_html_e('List'); ?></button>
                <button class="vrd-tab" data-target="#vrd-calendar"><?php esc_html_e('Calendar'); ?></button>
            </div>

            <div id="vrd-list" class="vrd-panel vrd-panel--active">
                <?php
                if (empty($entries)) {
                    echo '<p>' . esc_html__('No vacation requests found.') . '</p>';
                } else {
                    foreach ($entries as $entry) {
                        $this->render_entry_card($entry, $roles, $user_id);
                    }

                    $total_pages = max(1, (int) ceil(((int)$total_count) / $entries_per_page));
                    if ($total_pages > 1) {
                        echo '<div class="vrd-pages"><strong>' . esc_html__('Pages:') . '</strong> ';
                        for ($i = 1; $i <= $total_pages; $i++) {
                            $url = esc_url(add_query_arg(['vrd_p'=>$i], remove_query_arg(['vrd_p'])));
                            echo ($i === $current_page)
                                ? "<span class='vrd-page vrd-page--current'>{$i}</span>"
                                : "<a class='vrd-page' href='{$url}'>{$i}</a>";
                        }
                        echo '</div>';
                    }
                }
                ?>
            </div>

            <div id="vrd-calendar" class="vrd-panel">
                <p style="margin:6px 0 10px;color:#666">Calendar shows Approved only.</p>
                <div class="vrd-calendar-controls">
                    <button id="vrd-prev-month" type="button">&larr;</button>
                    <div id="vrd-month-label"></div>
                    <button id="vrd-next-month" type="button">&rarr;</button>
                </div>
                <div id="vrd-calendar-grid" class="vrd-calendar"></div>
                <p class="vrd-legend">
                    <span class="vrd-badge vrd-badge--approved"><?php esc_html_e('Approved'); ?></span>
                </p>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

	private function build_status_field_filters($status_key) : array {

		switch ($status_key) {
			case 'pending':
				return [
					[
						'key'      => $this->FIELD_STATUS,
						'value'    => ['Pending Manager Approval', 'Pending Supervisor Approval'],
						'operator' => 'in'
					],
				];

			case 'approved':
				return [
					[
						'key'      => $this->FIELD_STATUS,
						'value'    => 'Approved',
						'operator' => 'is'
					],
				];

			case 'denied':
				return [
					[
						'key'      => $this->FIELD_STATUS,
						'value'    => 'Denied',
						'operator' => 'is'
					],
				];

			case 'all':
			default:
				return [];
		}
	}

    private function render_entry_card($entry, $roles, $current_user_id) {
        $employee_id = (int) rgar($entry, $this->FIELD_EMP);
        $status      = (string) rgar($entry, $this->FIELD_STATUS);
        $employee    = trim(esc_html(rgar($entry, $this->FIELD_FN) . ' ' . rgar($entry, $this->FIELD_LN)));
        $start_date  = esc_html(rgar($entry, $this->FIELD_START));
        $end_date    = esc_html(rgar($entry, $this->FIELD_END));
        $reason      = esc_html(rgar($entry, $this->FIELD_REASON));
        $entry_id    = (int) $entry['id'];

        $m_cmt = trim((string) rgar($entry, $this->FIELD_M_CMT));
        $s_cmt = trim((string) rgar($entry, $this->FIELD_S_CMT));
        $a_cmt = trim((string) rgar($entry, $this->FIELD_A_CMT));

        echo "<div class='vrd-card' id='entry-{$entry_id}'>";
        echo "<div class='vrd-meta'>";
        echo "<div><strong>" . esc_html__('Employee:') . "</strong> {$employee}</div>";
        echo "<div><strong>" . esc_html__('Dates:') . "</strong> {$start_date} – {$end_date}</div>";
        echo "<div><strong>" . esc_html__('Reason:') . "</strong> {$reason}</div>";
        echo "<div><strong>" . esc_html__('Status:') . "</strong> " . esc_html($status) . "</div>";
        echo "</div>";

        if ($m_cmt || $s_cmt || $a_cmt) {
            echo "<div class='vrd-comments'>";
            if ($m_cmt) echo "<div><strong>" . esc_html__('Manager Comment:') . "</strong> " . esc_html($m_cmt) . "</div>";
            if ($s_cmt) echo "<div><strong>" . esc_html__('Supervisor Comment:') . "</strong> " . esc_html($s_cmt) . "</div>";
            if ($a_cmt) echo "<div><strong>" . esc_html__('Admin Comment:') . "</strong> " . esc_html($a_cmt) . "</div>";
            echo "</div>";
        }

        echo "<div class='vrd-actions'>";

        $allowed = $this->allowed_action_for($entry, $roles, $current_user_id);
        if ($allowed) {
            $this->render_action_form($allowed, $entry_id);
        } else {
            echo "<div><strong>" . esc_html__('No Actions Available') . "</strong></div>";
        }

        if (current_user_can('manage_options')) {
            $edit_url = admin_url('admin.php?page=gf_entries&view=entry&id='.$this->form_id.'&lid='.$entry_id);
            echo '<div style="margin-top:10px;display:flex;gap:10px;align-items:center;">';
            echo '<a class="button" href="'.esc_url($edit_url).'">Edit</a>';

            echo '<form method="post" style="display:inline;margin:0">';
            echo '<input type="hidden" name="vrd_entry_id" value="'.esc_attr($entry_id).'">';
            echo '<input type="hidden" name="vrd_admin_action" value="delete">';
            wp_nonce_field('vrd_delete_'.$entry_id, 'vrd_admin_nonce');
            echo '<button type="submit" class="button button-link-delete" onclick="return confirm(\'Delete this request?\')">Delete</button>';
            echo '</form>';

            echo '</div>';
        }

        echo "</div>";
        echo "</div>";
    }

    private function render_action_form($role, $entry_id) {
        $nonce = wp_create_nonce('vrd_action_' . $entry_id);
        echo "<form method='post' class='vrd-action-form'>";
        echo "<input type='hidden' name='vrd_entry_id' value='" . esc_attr($entry_id) . "'>";
        echo "<input type='hidden' name='vrd_role' value='" . esc_attr($role) . "'>";
        echo "<input type='hidden' name='vrd_nonce' value='" . esc_attr($nonce) . "'>";
        echo "<textarea name='vrd_comment' placeholder='" . esc_attr__('Comment (optional)') . "' rows='2' class='vrd-textarea'></textarea><br>";
        echo "<button type='submit' name='vrd_decision' value='approve' class='vrd-btn vrd-btn--approve'>✅ " . esc_html__('Approve') . "</button> ";
        echo "<button type='submit' name='vrd_decision' value='reject'  class='vrd-btn vrd-btn--reject'>❌ " . esc_html__('Deny') . "</button>";
        echo "</form>";
    }

    /** =========================
     * VISIBILITY
     * ========================= */
    // private function get_visible_user_ids($user_id, $roles) {
    //     if (in_array('administrator', $roles, true)) return $this->get_all_user_ids();

    //     if (class_exists('ARGS')) {
    //         $user_args = ARGS::user_args($user_id, $roles);
    //         $user_ids = [$user_id];
    //         if (!empty($user_args)) {
    //             $user_query = new WP_User_Query($user_args);
    //             foreach ($user_query->get_results() as $u) $user_ids[] = $u->ID;
    //         }
    //         return array_values(array_unique(array_map('intval', $user_ids)));
    //     }

    //     $ids = [$user_id];
    //     $ids = array_merge($ids, $this->get_subordinates_by_meta((int)$user_id));
    //     return array_values(array_unique(array_map('intval', $ids)));
    // }

//     private function get_visible_user_ids($user_id, $roles) {

//     // Admin → all users
//     if (in_array('administrator', $roles, true)) {
//         return $this->get_all_user_ids();
//     }

//     // Assistant Manager → only self + subordinates
//     if (in_array('assistant_manager', $roles, true)) {
//         $ids = [$user_id];
//         $ids = array_merge($ids, $this->get_subordinates_by_meta($user_id));
//         return array_values(array_unique($ids));
//     }

//     // Manager → Assistant Manager + their employees
//     if (in_array('manager', $roles, true)) {

//         $assistant_managers = get_users([
//             'meta_key'   => 'supervisor',
//             'meta_value' => $user_id,
//             'fields'     => 'ID'
//         ]);

//         $all_ids = [];

//         foreach ($assistant_managers as $am_id) {
//             $all_ids[] = $am_id;

//             // employees under assistant manager
//             $subs = $this->get_subordinates_by_meta($am_id);
//             $all_ids = array_merge($all_ids, $subs);
//         }

//         return array_values(array_unique($all_ids));
//     }

//     // Supervisor → Manager + Assistant Manager + all employees
//     if (in_array('area_supervisor', $roles, true)) {

//         $managers = get_users([
//             'meta_key'   => 'supervisor',
//             'meta_value' => $user_id,
//             'fields'     => 'ID'
//         ]);

//         $all_ids = [];

//         foreach ($managers as $manager_id) {

//             $all_ids[] = $manager_id;

//             // assistant managers
//             $assistant_managers = get_users([
//                 'meta_key'   => 'supervisor',
//                 'meta_value' => $manager_id,
//                 'fields'     => 'ID'
//             ]);

//             foreach ($assistant_managers as $am_id) {
//                 $all_ids[] = $am_id;

//                 // employees
//                 $subs = $this->get_subordinates_by_meta($am_id);
//                 $all_ids = array_merge($all_ids, $subs);
//             }
//         }

//         return array_values(array_unique($all_ids));
//     }

//     // Default → only self
//     return [$user_id];
// }


// private function get_visible_user_ids($user_id, $roles) {

//     // Admin → all
//     if (in_array('administrator', $roles, true)) {
//         return $this->get_all_user_ids();
//     }

//     // 🔥 ALL roles → same hierarchy logic
//     $ids = [$user_id];

//     $subs = $this->get_subordinates_by_meta($user_id);

//     if (!empty($subs)) {
//         $ids = array_merge($ids, $subs);
//     }

//     $ids = array_values(array_unique(array_map('intval', $ids)));

//     error_log('User ' . $user_id . ' hierarchy: ' . print_r($ids, true));

//     return $ids;
// }

private function get_visible_user_ids($user_id, $roles) {

    // Admin → all users
    if (in_array('administrator', $roles, true)) {
        return $this->get_all_user_ids();
    }

    global $wpdb;

    $ids = [$user_id];

    // 🔥 DIRECT QUERY (FIXED)
    $subordinates = $wpdb->get_col($wpdb->prepare("
        SELECT user_id 
        FROM {$wpdb->usermeta} 
        WHERE meta_key = 'supervisor' 
        AND meta_value = %s
    ", $user_id));

    if (!empty($subordinates)) {
        $ids = array_merge($ids, array_map('intval', $subordinates));
    }

    // Optional: recursive (multi-level)
    foreach ($subordinates as $sub_id) {
        $childs = $wpdb->get_col($wpdb->prepare("
            SELECT user_id 
            FROM {$wpdb->usermeta} 
            WHERE meta_key = 'supervisor' 
            AND meta_value = %s
        ", $sub_id));

        if (!empty($childs)) {
            $ids = array_merge($ids, array_map('intval', $childs));
        }
    }

    $ids = array_values(array_unique($ids));

    error_log('User ' . $user_id . ' hierarchy FIXED: ' . print_r($ids, true));

    return $ids;
}

    private function get_calendar_entries_for_user($user_id, array $roles, array $visible_user_ids) : array {
        // FIX: supervisors (area_supervisor) see ALL calendars (Approved-only still applied later)
        if ($this->can_view_all_calendar($roles)) {
            return $this->fetch_all_entries([], ['key' => 'date_created', 'direction' => 'DESC']);
        }
        return $this->fetch_entries_respecting_visibility($visible_user_ids, $roles);
    }

    private function fetch_entries_respecting_visibility(array $visible_user_ids, array $roles) {
        if (in_array('administrator', $roles, true)) {
            return $this->fetch_all_entries([], ['key' => 'date_created', 'direction' => 'DESC']);
        }

        $search_criteria = [
            'field_filters' => [
                ['key' => $this->FIELD_EMP, 'value' => $visible_user_ids, 'operator' => 'in']
            ]
        ];
        $entries = $this->fetch_all_entries($search_criteria, ['key' => 'date_created', 'direction' => 'DESC']);
        if (!empty($entries)) return $entries;

        $all = $this->fetch_all_entries([], ['key' => 'date_created', 'direction' => 'DESC']);
        $ids = array_map('strval', array_map('intval', $visible_user_ids));

        return array_values(array_filter($all, function($e) use ($ids) {
            $raw = rgar($e, $this->FIELD_EMP);
            if (is_numeric($raw) && in_array((string) intval($raw), $ids, true)) return true;
            return in_array(trim((string) $raw), $ids, true);
        }));
    }

    private function fetch_all_entries(array $search_criteria = [], $sorting = null) {
        $entries   = [];
        $offset    = 0;
        $page_size = 200;
        $total     = 0;

        do {
            $paging = ['offset' => $offset, 'page_size' => $page_size];
            $batch  = GFAPI::get_entries($this->form_id, $search_criteria, $sorting, $paging, $total);
            if (is_wp_error($batch) || empty($batch)) break;
            $entries = array_merge($entries, $batch);
            $offset += $page_size;
        } while (count($entries) < (int) $total);

        return $entries;
    }

    private function get_subordinates_by_meta($manager_id, $depth = 0, $seen = []) {
        if ($depth > 5) return [];
        $seen[] = (int)$manager_id;

        $subs = [];
        $directs = get_users([
            'meta_key'   => 'supervisor',
            'meta_value' => (string)$manager_id,
            'fields'     => ['ID'],
            'number'     => 9999,
        ]);
        foreach ($directs as $u) {
            $uid = is_object($u) ? (int)$u->ID : (int)$u;
            if (in_array($uid, $seen, true)) continue;
            $subs[] = $uid;
            $subs = array_merge($subs, $this->get_subordinates_by_meta($uid, $depth + 1, array_merge($seen, [$uid])));
        }
        return array_values(array_unique($subs));
    }

    private function get_all_user_ids() {
        $users = get_users(['fields' => 'ID']);
        return array_map('intval', $users);
    }

    /** =========================
     * INITIAL SUBMISSION
     * ========================= */
    public function set_default_status_on_submit($entry, $form) {
        if (empty($entry[$this->FIELD_STATUS])) {
            $entry[$this->FIELD_STATUS] = 'Pending Manager Approval';
            GFAPI::update_entry($entry);
        }
    }

    public function handle_initial_submission_notifications($entry, $form) {
        $this->vrd_log("GF Submitted - Initial Notifications Running", [
            "entry_id" => $entry['id'] ?? null,
            "user_id"  => get_current_user_id(),
        ]);

        $user    = wp_get_current_user();
        $roles   = (array) $user->roles;
        $user_id = (int) $user->ID;

        $recipients = [];

        $supervisor_id = (int) get_user_meta($user_id, 'supervisor', true);
        if ($supervisor_id) {
            $recipients[] = $supervisor_id;

            if (in_array('assistant_manager', $roles, true)) {
                $area_supervisor_id = (int) get_user_meta($supervisor_id, 'supervisor', true);
                if ($area_supervisor_id) $recipients[] = $area_supervisor_id;
            }
        }

        $admins = get_users(['role' => 'administrator']);
        foreach ($admins as $a) $recipients[] = (int) $a->ID;

        $recipients = array_values(array_unique($recipients));

        $entry_id      = (int) rgar($entry, 'id');
        $employee_name = trim((string) rgar($entry, $this->FIELD_FN) . ' ' . (string) rgar($entry, $this->FIELD_LN));
        $start_date    = (string) rgar($entry, $this->FIELD_START);
        $end_date      = (string) rgar($entry, $this->FIELD_END);
        $reason        = (string) rgar($entry, $this->FIELD_REASON);

        $approve_url = $this->build_action_link($entry_id, 'approve');
        $deny_url    = $this->build_action_link($entry_id, 'deny');

        $message  = "New Vacation Request Submitted\n\n";
        $message .= "Employee: {$employee_name}\n";
        $message .= "Dates: {$start_date} to {$end_date}\n";
        $message .= "Reason: {$reason}\n\n";
        $message .= "Approve Request:\n{$approve_url}\n\n";
        $message .= "Deny Request:\n{$deny_url}\n\n";
        $message .= "Open Calendar:\n" . $this->get_calendar_page_url();

        $this->notify_users($recipients, 'New Vacation Request', $message);
    }

    /** =========================
     * LOG + NOTIFY + TWILIO
     * ========================= */
    private function vrd_log($msg, $data = null) {
        if (!defined('WP_DEBUG') || !WP_DEBUG) return;

        $line = "[VRD] " . $msg;

        if ($data !== null) {
            if (is_array($data) || is_object($data)) {
                $line .= " | " . wp_json_encode($data);
            } else {
                $line .= " | " . $data;
            }
        }
        error_log($line);
    }

    private function notify_users(array $user_ids, $subject, $message) {
        $this->vrd_log("Notify started", ["subject" => $subject, "users" => $user_ids]);

        foreach ($user_ids as $rid) {
            $ud = get_userdata($rid);

            $this->vrd_log("Processing user", [
                "user_id" => $rid,
                "email"   => $ud ? $ud->user_email : "NO_USER",
            ]);

            if ($ud && $ud->user_email) {
                $mail_sent = wp_mail($ud->user_email, $subject, $message);
                $this->vrd_log("Email sent result", [
                    "to"     => $ud->user_email,
                    "result" => $mail_sent ? "SUCCESS" : "FAILED",
                ]);
            }

            $phone = get_user_meta($rid, 'phone_number', true);
            $this->vrd_log("Phone meta fetched", [
                "user_id" => $rid,
                "phone"   => $phone ? $phone : "EMPTY",
            ]);

            if ($phone) $this->send_twilio_sms($phone, $message);
        }

        $this->vrd_log("Notify finished");
    }

    private function format_phone_e164($phone) {
        $phone = trim((string) $phone);
        $phone = preg_replace('/[^\d\+]/', '', $phone);
        if ($phone === '') return '';

        if (strpos($phone, '+') === 0) return $phone;

        $phone = ltrim($phone, '0');

        if (preg_match('/^91\d{10}$/', $phone)) return '+' . $phone;
        if (preg_match('/^\d{10}$/', $phone)) return '+91' . $phone;

        return '+' . $phone;
    }

    private function send_twilio_sms($to, $message) {
        $this->vrd_log("Twilio SMS function called", [
            "to"  => $to,
            "msg" => substr($message, 0, 120),
        ]);

        $to = $this->format_phone_e164($to);
        if (!$to || strpos($to, '+') !== 0) {
            $this->vrd_log("❌ Invalid phone format after formatting", $to);
            return;
        }

        if (!class_exists('\PJHR\TwilioClient')) {
            $this->vrd_log("❌ TwilioClient wrapper class not found");
            return;
        }

        try {
            $twilio = new \PJHR\TwilioClient();
            $sent = $twilio->send_sms($to, $message);

            $this->vrd_log("Twilio wrapper send_sms result", [
                "to"     => $to,
                "result" => $sent ? "SUCCESS" : "FAILED",
            ]);
        } catch (\Exception $e) {
            $this->vrd_log("❌ Twilio SMS ERROR", $e->getMessage());
        }
    }

    /** =========================
     * APPROVAL LOGIC (Manager/Supervisor/Admin)
     * ========================= */
    private function allowed_action_for($entry, $viewer_roles, $viewer_id) {
        $status      = (string) rgar($entry, $this->FIELD_STATUS);
        $employee_id = (int) rgar($entry, $this->FIELD_EMP);

        if ($employee_id === (int) $viewer_id) return false;
        if (in_array('administrator', $viewer_roles, true)) return 'admin';

        if ($status === 'Pending Manager Approval' && in_array('manager', $viewer_roles, true)) {
            return 'manager';
        }
        if ($status === 'Pending Supervisor Approval' && in_array('area_supervisor', $viewer_roles, true)) {
            return 'area_supervisor';
        }
        return false;
    }

    /** =========================
     * ACTION HANDLER
     * ========================= */
    public function handle_form_actions() {
        if (!class_exists('GFAPI')) return;

        // Admin-only delete
        if (!empty($_POST['vrd_admin_action']) && $_POST['vrd_admin_action'] === 'delete') {
            if (!current_user_can('manage_options')) return;

            $entry_id = absint($_POST['vrd_entry_id'] ?? 0);
            $nonce    = sanitize_text_field($_POST['vrd_admin_nonce'] ?? '');

            if (!$entry_id || !wp_verify_nonce($nonce, 'vrd_delete_'.$entry_id)) return;

            GFAPI::delete_entry($entry_id);

            $redirect = wp_get_referer() ?: admin_url('admin.php?page='.$this->admin_main_slug);
            wp_safe_redirect(add_query_arg(['vrd_deleted'=>1], $redirect));
            exit;
        }

        // Magic links (Approve/Deny) — Admin-only
        if (!empty($_GET['vac_action']) && !empty($_GET['entry_id'])) {
            $action   = sanitize_text_field($_GET['vac_action']);
            $entry_id = absint($_GET['entry_id']);

            if (!in_array($action, ['approve', 'deny'], true)) return;

            // $nonce_action = "vacation_action_{$action}_{$entry_id}";
            // if (empty($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], $nonce_action)) {
            //     wp_die('Invalid or expired approval link.');
            // }
            $token = sanitize_text_field($_GET['token'] ?? '');
// $saved_token = get_post_meta($entry_id, '_approval_token_' . $action, true);
$saved_token = gform_get_meta($entry_id, '_approval_token_' . $action);


if (!$token || $token !== $saved_token) {
    wp_die('Invalid or expired approval link.');
}


            // if (!current_user_can('manage_options')) {
            //     wp_die('Unauthorized action.');
            // }

            if (!current_user_can('approve_vacation_requests')) {
    wp_die('Unauthorized action.');
}


            $entry = GFAPI::get_entry($entry_id);
            if (is_wp_error($entry)) wp_die('Vacation request not found.');

            // Standardize: deny => "Denied"
            $entry[(string)$this->FIELD_STATUS] = ($action === 'approve') ? 'Approved' : 'Denied';
            GFAPI::update_entry($entry);

            wp_safe_redirect(add_query_arg(['vacation_updated' => $action], $this->get_calendar_page_url()));
            exit;
        }

        if (!is_user_logged_in()) return;

        if (empty($_POST['vrd_entry_id']) || empty($_POST['vrd_role']) || empty($_POST['vrd_decision']) || empty($_POST['vrd_nonce'])) return;

        $entry_id = (int) $_POST['vrd_entry_id'];
        if (!wp_verify_nonce(sanitize_text_field($_POST['vrd_nonce']), 'vrd_action_' . $entry_id)) return;

        $entry = GFAPI::get_entry($entry_id);
        if (is_wp_error($entry)) return;

        $role     = sanitize_text_field($_POST['vrd_role']);
        $decision = sanitize_text_field($_POST['vrd_decision']); // approve|reject
        $comment  = isset($_POST['vrd_comment']) ? wp_kses_post($_POST['vrd_comment']) : '';

        $current_user = wp_get_current_user();
        $viewer_roles = (array) $current_user->roles;
        $viewer_id    = (int) $current_user->ID;

        $allowed = $this->allowed_action_for($entry, $viewer_roles, $viewer_id);
        if ($allowed !== $role) {
            if (!in_array('administrator', $viewer_roles, true) || $role !== 'admin') {
                return;
            }
        }

        $status   = (string) rgar($entry, $this->FIELD_STATUS);
        $is_final = ($this->is_approved_status($status) || $this->is_denied_status($status));
        if ($is_final && !in_array('administrator', $viewer_roles, true)) return;

        $updates = [];

        if ($role === 'manager') {
            $updates[$this->FIELD_M_CMT] = $comment;
        } elseif ($role === 'area_supervisor') {
            $updates[$this->FIELD_S_CMT] = $comment;
        } elseif ($role === 'admin') {
            $updates[$this->FIELD_A_CMT] = $comment;
        }

        // Standardize deny wording: always "Denied"
        if ($decision === 'reject') {
            $new_status = 'Denied';
        } else {
            if ($role === 'manager' || ($role === 'admin' && $status === 'Pending Manager Approval')) {
                $new_status = 'Pending Supervisor Approval';
            } elseif ($role === 'area_supervisor' || ($role === 'admin' && $status === 'Pending Supervisor Approval')) {
                $new_status = 'Approved';
            } else {
                $new_status = 'Approved';
            }
        }

        $updates[$this->FIELD_STATUS] = $new_status;

        foreach ($updates as $fid => $val) {
            $entry[$fid] = $val;
        }
        GFAPI::update_entry($entry);

        $this->notify_after_decision($entry, $role, $decision, $new_status);
		
		wp_safe_redirect( wp_get_referer() ?: home_url('/vacation-form/?vrd_status=pending') );

        //wp_safe_redirect(remove_query_arg([]));
        exit;
    }

    private function notify_after_decision($entry, $role, $decision, $new_status) {
        $employee_id = (int) rgar($entry, $this->FIELD_EMP);
        $employee    = get_userdata($employee_id);

        $subject = 'Vacation Request ' . ($decision === 'reject' ? 'Denied' : 'Updated');

        $msg_base = sprintf(
            'Vacation request for %s (%s – %s) updated by %s.',
            $employee ? $employee->display_name : 'employee',
            rgar($entry, $this->FIELD_START),
            rgar($entry, $this->FIELD_END),
            ucfirst(str_replace('_', ' ', $role))
        );

        $notify_ids = [];

        if ($new_status === 'Pending Supervisor Approval') {
            $manager_id = $this->get_manager_id_for_employee($employee_id);
            $area_supervisor_id = $manager_id ? (int) get_user_meta($manager_id, 'supervisor', true) : 0;
            if ($area_supervisor_id) $notify_ids[] = $area_supervisor_id;
        } else {
            if ($employee) $notify_ids[] = $employee->ID;
        }

        $admins = get_users(['role' => 'administrator']);
        foreach ($admins as $a) $notify_ids[] = (int) $a->ID;

        $this->notify_users(array_unique($notify_ids), $subject, $msg_base . ' Current status: ' . $new_status);
    }

    private function get_manager_id_for_employee($employee_id) {
        $supervisor_id = (int) get_user_meta($employee_id, 'supervisor', true);
        return $supervisor_id ?: 0;
    }

    /** =========================
     * PREFILL + LOCK STORE/SUPERVISOR
     * ========================= */
    public function populate_store_and_supervisor($form) {
        $current_user  = wp_get_current_user();
        $store_id      = get_user_meta($current_user->ID, 'store', true);
        $supervisor_id = (int) get_user_meta($current_user->ID, 'supervisor', true);

        $store_name = $store_id ? get_the_title($store_id) : 'No Store Assigned';

        // Supervisor label: show HR Director if supervisor is admin OR supervisor missing
        $supervisor_name = 'HR Director';
        if ($supervisor_id) {
            $sup_user = get_user_by('ID', $supervisor_id);
            if ($sup_user) {
                $sup_roles = array_map('strtolower', (array) $sup_user->roles);
                if (!in_array('administrator', $sup_roles, true)) {
                    $supervisor_name = $sup_user->display_name;
                } else {
                    $supervisor_name = 'HR Director';
                }
            }
        }

        foreach ($form['fields'] as &$field) {
            if ((int)$field->id === (int)$this->FIELD_STORE && $field->type === 'select') {
                $field->choices      = [['text' => $store_name, 'value' => $store_name]];
                $field->defaultValue = $store_name;
            }

            if ((int)$field->id === (int)$this->FIELD_SUP && $field->type === 'select') {
                $val = $supervisor_id ? (string)$supervisor_id : '';
                $field->choices      = [['text' => $supervisor_name, 'value' => $val]];
                $field->defaultValue = $val;
            }

            if ((int)$field->id === (int)$this->FIELD_EMP && $field->type === 'hidden') {
                $field->defaultValue = (string) $current_user->ID;
            }
        }

        return $form;
    }

    public function disable_dropdowns_js() {
        if (!is_page()) return;
        ?>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const s = document.querySelector('select[name="input_<?php echo esc_js($this->FIELD_STORE); ?>"]');
            const u = document.querySelector('select[name="input_<?php echo esc_js($this->FIELD_SUP); ?>"]');
            if (s) s.disabled = true;
            if (u) u.disabled = true;
        });
        </script>
        <?php
    }

    private function normalize_date($v) {
        $v = trim((string)$v);
        if (!$v) return '';
        if (preg_match('~^\d{4}-\d{2}-\d{2}$~', $v)) return $v;
        $dt = DateTime::createFromFormat('m/d/Y', $v);
        if ($dt) return $dt->format('Y-m-d');
        $dt = DateTime::createFromFormat('d/m/Y', $v);
        if ($dt) return $dt->format('Y-m-d');
        $ts = strtotime($v);
        return $ts ? date('Y-m-d', $ts) : '';
    }

    /** =========================
     * URLs for magic links
     * ========================= */
    private function get_calendar_page_url() {
        return site_url('/vacation-calendar/');
    }

//     private function build_action_link($entry_id, $action) {
//         // $nonce = wp_create_nonce("vacation_action_{$action}_{$entry_id}");
//         $token = wp_generate_password(32, false);
// update_post_meta($entry_id, '_approval_token_' . $action, $token);

//         return add_query_arg([
//             'vac_action' => $action,
//             'entry_id'  => $entry_id,
//             '_wpnonce'  => $nonce,
//         ], $this->get_calendar_page_url());
//     }

private function build_action_link($entry_id, $action) {

    $token = wp_generate_password(32, false);

    // IMPORTANT: Gravity Forms entry hai, post meta nahi chalega
    gform_update_meta($entry_id, '_approval_token_' . $action, $token);

    return add_query_arg([
        'vac_action' => $action,
        'entry_id'   => $entry_id,
        'token'      => $token,   // ✅ YE BHEJNA HAI
    ], $this->get_calendar_page_url());
}


    /** =========================
     * CALENDAR SHORTCODE + REST
     * ========================= */
    public function register_calendar_shortcode() {
        add_shortcode('vacation_requests_calendar', [$this, 'render_calendar_shortcode']);
    }

    public function render_calendar_shortcode($atts = []) {
        if (!is_user_logged_in()) return '<p>Please log in to view the calendar.</p>';
        if (!class_exists('GFAPI')) return '<p>Gravity Forms is not active.</p>';

        $a = shortcode_atts([
            'engine'       => 'basic',
            'default_view' => 'dayGridMonth',
            'height'       => 'auto',
        ], $atts, 'vacation_requests_calendar');

        $current = wp_get_current_user();
        $roles   = (array) $current->roles;
        $visible_user_ids = $this->get_visible_user_ids((int)$current->ID, $roles);

        // FIX: supervisors can see ALL calendars
        $entries = $this->get_calendar_entries_for_user((int)$current->ID, $roles, $visible_user_ids);

        if ($a['engine'] === 'basic') {
            $events  = [];
            foreach ($entries as $e) {
                $status = (string) rgar($e, $this->FIELD_STATUS);
                if (!$this->is_approved_status($status)) continue;

                $start = $this->normalize_date(rgar($e, $this->FIELD_START));
                $end   = $this->normalize_date(rgar($e, $this->FIELD_END)) ?: $start;
                if (!$start) continue;

                $events[] = [
                    'id'     => (int) $e['id'],
                    'title'  => esc_html(trim((string)rgar($e, $this->FIELD_FN) . ' ' . (string)rgar($e, $this->FIELD_LN))),
                    'start'  => $start,
                    'end'    => $end,
                    'status' => 'Approved',
                ];
            }

            if (!wp_script_is('vrd-cal-basic', 'registered')) {
                wp_register_script('vrd-cal-basic', false, [], false, true);
            }
            wp_add_inline_script('vrd-cal-basic', $this->basic_calendar_js());
            wp_enqueue_script('vrd-cal-basic');
            wp_enqueue_style('vrd-dashboard');

            wp_localize_script('vrd-cal-basic', 'VRD_CAL_BASIC', ['events' => $events]);

            ob_start(); ?>
            <div class="vrd-only-cal" style="border:1px solid #e5e7eb;padding:12px;border-radius:12px;background:#fff">
                <p style="margin:0 0 10px;color:#666">Calendar shows Approved only.</p>
                <div class="vrd-calendar-controls">
                    <button id="vrd-prev-month" type="button">&larr;</button>
                    <div id="vrd-month-label"></div>
                    <button id="vrd-next-month" type="button">&rarr;</button>
                </div>
                <div id="vrd-calendar-grid" class="vrd-calendar"></div>
            </div>
            <?php
            return ob_get_clean();
        }

        // FullCalendar engine
        $this->enqueue_fullcalendar_assets();
        $rest_pretty   = rest_url('vrd/v1/events');
        $rest_fallback = add_query_arg('rest_route', '/vrd/v1/events', home_url('/'));

        if (!wp_script_is('vrd-cal-fc-init', 'registered')) {
            wp_register_script('vrd-cal-fc-init', false, ['fullcalendar-core', 'fullcalendar-daygrid', 'fullcalendar-timegrid', 'fullcalendar-list'], false, true);
        }

        wp_localize_script('vrd-cal-fc-init', 'VRD_FC', [
            'endpoint' => esc_url_raw($rest_pretty),
            'fallback' => esc_url_raw($rest_fallback),
            'nonce'    => wp_create_nonce('wp_rest'),
            'default'  => $a['default_view'],
            'height'   => $a['height'],
        ]);
        wp_add_inline_script('vrd-cal-fc-init', $this->fullcalendar_init_js());
        wp_enqueue_script('vrd-cal-fc-init');

        ob_start(); ?>
        <div class="vrd-fc-wrap" style="border:1px solid #e5e7eb;padding:8px;border-radius:12px;background:#fff">
            <p style="margin:0 0 10px;color:#666">Calendar shows Approved only.</p>
            <div id="vrd-fc"></div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function register_events_rest() {
        register_rest_route('vrd/v1', '/events', [
            'methods'  => 'GET',
            'permission_callback' => function(){ return is_user_logged_in(); },
            'callback' => function($request){
                if (!class_exists('GFAPI')) return new WP_REST_Response([], 200);

                $current = wp_get_current_user();
                $roles   = (array) $current->roles;
                $visible_user_ids = $this->get_visible_user_ids((int)$current->ID, $roles);

                // FIX: supervisors can see ALL calendars
                $entries = $this->get_calendar_entries_for_user((int)$current->ID, $roles, $visible_user_ids);

                // Approved only
                $events = [];
                foreach ($entries as $e) {
                    $status = (string) rgar($e, $this->FIELD_STATUS);
                    if (stripos($status, 'Approved') === false) continue;

                    $start = $this->normalize_date(rgar($e, $this->FIELD_START));
                    $end   = $this->normalize_date(rgar($e, $this->FIELD_END)) ?: $start;
                    if (!$start) continue;

                    $events[] = [
                        'id'        => (int) $e['id'],
                        'title'     => trim((string)rgar($e, $this->FIELD_FN) . ' ' . (string)rgar($e, $this->FIELD_LN)),
                        'start'     => $start,
                        // 'end'       => $end,
                        'end' => date('Y-m-d', strtotime($end . ' +1 day')),
                        'className' => ['approved'],
                        'extendedProps' => [
                            'status' => 'Approved',
                            'reason' => rgar($e, $this->FIELD_REASON),
                        ],
                    ];
                }
                return new WP_REST_Response($events, 200);
            }
        ]);
    }
}

new GF_Vacation_Approval_Workflow();

}
