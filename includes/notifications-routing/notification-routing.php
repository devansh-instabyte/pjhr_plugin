<?php

/**
 * Admin list table showing notification routing for every employee
 * (Requires WP 5.4+ and Gravity Forms Twilio add-on)
 */

if (! defined('ABSPATH')) exit;


add_filter('gform_notification', function ($notification, $form, $entry) {
    $user = wp_get_current_user();
    $sup_email = null;
    $sup_phone = null;
    $emails = [];
    $phones = [];

    if ($user && $user->ID) {
        $sup_id = (int) get_user_meta($user->ID, 'supervisor', true);
        if ($sup_id) {
            $sup = get_user_by('id', $sup_id);
            if ($sup && is_email($sup->user_email)) {
                $sup_email = sanitize_email($sup->user_email);
            }
            $sup_phone = $sup ? get_user_meta($sup->ID, 'phone_number', true) : '';
        }
    }

    // Always set 'to' as an array (even if empty or one email)
    if ($sup_email) {
        $emails[] = $sup_email;
    }
    $existing_emails = $notification['to'];
    if (is_string($existing_emails)) {
        $existing_emails = array_map('trim', explode(',', $existing_emails));
    } elseif (!is_array($existing_emails)) {
        $existing_emails = [];
    }
    $emails = array_unique(array_merge($existing_emails, $emails));
    $emails = array_filter($emails);
    $notification['to'] = implode(',', $emails); // always string, comma-separated

    // Always set 'phone' as a string for Twilio
    if (isset($notification['event']) && $notification['event'] === 'twilio') {
        if ($sup_phone) {
            $phones[] = preg_replace('/\s+/', '', $sup_phone);
        }
        $notification['phone'] = implode(',', array_values($phones)); // always string, comma-separated
    }
    return $notification;
}, 10, 3);


/* ───────────────────────────────────────────────────────────── */
/* 1.  Make sure WP_List_Table is available                      */
/* ───────────────────────────────────────────────────────────── */
if (! class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/* ───────────────────────────────────────────────────────────── */
/* 2.  Add submenu under Users                                   */
/* ───────────────────────────────────────────────────────────── */
add_action('admin_menu', function () {
    add_users_page(
        'Notification Routing',
        'Notification Routing',
        'list_users',
        'pjc-notification-routing',
        'pjc_render_notification_routing_page'
    );
});

/* ───────────────────────────────────────────────────────────── */
/* 3.  Screen renderer                                           */
/* ───────────────────────────────────────────────────────────── */
function pjc_render_notification_routing_page()
{
    echo '<div class="wrap"><h1>Notification Routing</h1>';

    $table = new PJC_Notification_Routing_Table();
    $table->prepare_items();

    echo '<form method="get">';
    $table->display();
    echo '</form></div>';
}

/* ───────────────────────────────────────────────────────────── */
/* 4.  Helper: build escalation chain from user meta             */
/* ───────────────────────────────────────────────────────────── */
function pjc_get_supervisor_chain($user_id)
{
    $chain   = [];
    $visited = [];

    while ($user_id && ! in_array($user_id, $visited, true)) {
        $visited[] = $user_id;
        $sup_id = (int) get_user_meta($user_id, 'supervisor', true);
        if (! $sup_id) break;

        $sup = get_user_by('id', $sup_id);
        if (! $sup) break;

        $chain[] = [
            'role'  => $sup->roles[0] ?? '',
            'name'  => $sup->display_name,
        ];

        $user_id = $sup_id;
    }
    return $chain;
}

/* ───────────────────────────────────────────────────────────── */
/* 5.  List-table class                                          */
/* ───────────────────────────────────────────────────────────── */
class PJC_Notification_Routing_Table extends WP_List_Table
{

    function get_columns()
    {
        return [
            'employee'  => __('Employee', 'pjc'),
            'role'      => __('Emp Role', 'pjc'),
            'sup_name'  => __('Supervisor', 'pjc'),
            'sup_role'  => __('Sup Role', 'pjc'),
            'sup_email' => __('Sup E-mail', 'pjc'),
            'sup_phone' => __('Sup Phone', 'pjc'),
            'chain'     => __('Escalation Chain', 'pjc'),
        ];
    }

    function prepare_items()
    {
        $per_page = 20;
        $paged    = $this->get_pagenum();
        $offset   = ($paged - 1) * $per_page;

        $query = new WP_User_Query([
            'number' => $per_page,
            'offset' => $offset,
            'orderby' => 'display_name',
            'order'  => 'ASC',
        ]);

        $this->items = array_map(function ($u) {

            $sup_id   = get_user_meta($u->ID, 'supervisor', true);
            $sup      = $sup_id ? get_user_by('id', $sup_id) : null;
            $sup_phone = $sup ? get_user_meta($sup->ID, 'phone_number', true) : '';

            $chain_arr = pjc_get_supervisor_chain($u->ID);
            $chain_txt = implode(' → ', wp_list_pluck($chain_arr, 'role'));

            return [
                'employee'  => $u->display_name,
                'role'      => $u->roles[0] ?? '',
                'sup_name'  => $sup ? $sup->display_name : '—',
                'sup_role'  => $sup ? ($sup->roles[0] ?? '') : '—',
                'sup_email' => $sup ? $sup->user_email : '—',
                'sup_phone' => $sup_phone ? $sup_phone : '—',
                'chain'     => $chain_txt ?: '—',
            ];
        }, $query->get_results());

        $columns  = $this->get_columns();   // Employee, Role, etc.
        $hidden   = [];                     // none hidden
        $sortable = [];                     // not sortable yet
        $this->_column_headers = [$columns, $hidden, $sortable];

        /* pagination bookkeeping (you already have this) */
        $this->set_pagination_args([
            'total_items' => $query->get_total(),
            'per_page'    => $per_page,
            'total_pages' => ceil($query->get_total() / $per_page),
        ]);
    }


    public function get_primary_column_name()
    {
        return 'employee';   // the key you used in get_columns()
    }
    public function column_default($item, $column_name)
    {
        return isset($item[$column_name]) ? esc_html($item[$column_name]) : '&mdash;';
    }
}

add_action('init', function () {
    error_log('notification-routing.php loaded');
});
