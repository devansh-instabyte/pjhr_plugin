<?php
class Restrict_Terminated_Users
{

    public function __construct()
    {
        // Apply restrictions
        add_filter('authenticate', [$this, 'block_login'], 30, 3);
        add_action('admin_init', [$this, 'block_admin_access']);
        add_filter('show_admin_bar', [$this, 'maybe_hide_admin_bar']);
        add_filter('wp_mail', [$this, 'block_email_to_terminated']);
        add_action('pre_get_users', [$this, 'exclude_terminated_from_user_query']);
        add_filter('user_has_cap', [$this, 'remove_capabilities'], 10, 4);
    }

    //  Check if the user is marked as terminated
    private function is_terminated($user_id)
    {
        $terminated = get_user_meta($user_id, 'terminated', true);
        return !empty($terminated) && $terminated === '1';
    }

    //  Block login if terminated
    public function block_login($user, $username, $password)
    {
        if ($user instanceof WP_User && $this->is_terminated($user->ID)) {
            return new WP_Error('terminated_user', __('Your account has been terminated.'));
        }
        return $user;
    }

    //  Redirect away from wp-admin if terminated
    public function block_admin_access()
    {
        $user = wp_get_current_user();
        if ($user && $this->is_terminated($user->ID)) {
            wp_redirect(home_url());
            exit;
        }
    }

    //  Hide admin bar if terminated
    public function maybe_hide_admin_bar($show)
    {
        $user = wp_get_current_user();
        return $this->is_terminated($user->ID) ? false : $show;
    }

    //  Block outgoing emails to terminated users
    public function block_email_to_terminated($args)
    {
        if (!empty($args['to']) && is_email($args['to'])) {
            $user = get_user_by('email', $args['to']);
            if ($user && $this->is_terminated($user->ID)) {
                $args['to'] = ''; // Prevent email
            }
        }
        return $args;
    }

    public function exclude_terminated_from_user_query($query)
    {
        // Only apply to frontend
        if (is_admin() || ! $query instanceof WP_User_Query) {
            return;
        }

        // Optional: apply only for non-admins
        $current_user = wp_get_current_user();
        if (in_array('administrator', $current_user->roles)) {
            return;
        }

        // Optional: apply only to specific role
        // if ($query->get('role') !== 'employee') {
        //     return;
        // }

        $meta_query = [
            'relation' => 'OR',
            [
                'key'     => 'terminated',
                'value'   => '1',
                'compare' => '!=',
            ],
            [
                'key'     => 'terminated',
                'compare' => 'NOT EXISTS',
            ],
        ];

        $existing_meta_query = $query->get('meta_query') ?: [];
        $existing_meta_query[] = $meta_query;
        $query->set('meta_query', $existing_meta_query);
    }


    //  Remove capabilities from terminated users
    public function remove_capabilities($allcaps, $caps, $args, $user)
    {
        if ($this->is_terminated($user->ID)) {
            foreach ($allcaps as $cap => $val) {
                $allcaps[$cap] = false;
            }
        }
        return $allcaps;
    }
}

// Initialize the restriction logic
new Restrict_Terminated_Users();
