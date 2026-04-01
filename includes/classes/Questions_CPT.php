<?php
namespace EEP\Classes;

use EEP\Traits\Sanitization;

if (! defined('ABSPATH')) { exit; }

class Questions_CPT {
    use Sanitization;

    public function __construct() {
        add_action('init', [$this, 'register_questions_cpt']);
        add_action('wp_insert_post_data', [$this, 'disable_comments'], 10, 2);
        add_action('init', [$this, 'register_testing_level_taxonomy']);
        add_action('init', [$this, 'register_criteria_taxonomy']);
        add_action('restrict_manage_posts', [$this, 'add_taxonomy_filters']);
        add_action('pre_get_posts', [$this, 'filter_questions_by_taxonomy']);

        // Test Out meta + list toggle
        add_action('add_meta_boxes', [$this, 'add_test_out_checkbox_meta_box']);
        add_action('save_post', [$this, 'save_test_out_checkbox_meta_box']);
        add_filter('manage_questions_posts_columns', [$this, 'add_test_out_column']);
        add_action('manage_questions_posts_custom_column', [$this, 'render_test_out_column'], 10, 2);

        // OPEN-ENDED: meta + list toggle
        add_action('add_meta_boxes', [$this, 'add_open_ended_checkbox_meta_box']);
        add_action('save_post', [$this, 'save_open_ended_checkbox_meta_box']);
        add_filter('manage_questions_posts_columns', [$this, 'add_open_ended_column']);
        add_action('manage_questions_posts_custom_column', [$this, 'render_open_ended_column'], 10, 2);

        // Shared admin JS + AJAX for both toggles
        add_action('admin_enqueue_scripts', [$this, 'enqueue_test_out_admin_script']);
        add_action('wp_ajax_update_test_out_checkbox', [$this, 'ajax_update_test_out_checkbox']);
        add_action('wp_ajax_update_open_ended_checkbox', [$this, 'ajax_update_open_ended_checkbox']);
    }

    public function add_taxonomy_filters() {
        global $typenow;
        if ($typenow === 'questions') {
            $this->add_taxonomy_filter('level', 'Select Level');
            $this->add_taxonomy_filter('criteria', 'Select Criteria');
        }
    }

    private function add_taxonomy_filter($taxonomy, $label) {
        $taxonomy_obj = get_taxonomy($taxonomy);
        if (!$taxonomy_obj) { return; }

        $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false]);
        if (!empty($terms)) {
            echo '<select name="' . esc_attr($taxonomy) . '" id="' . esc_attr($taxonomy) . '" class="postform">';
            echo '<option value="">' . esc_html($label) . '</option>';
            foreach ($terms as $term) {
                $selected = (isset($_GET[$taxonomy]) && $_GET[$taxonomy] == $term->slug) ? ' selected="selected"' : '';
                echo '<option value="' . esc_attr($term->slug) . '"' . $selected . '>' . esc_html($term->name) . '</option>';
            }
            echo '</select>';
        }
    }

    // Allow BOTH Level and Criteria together
    public function filter_questions_by_taxonomy($query) {
        global $pagenow, $typenow;
        if ($pagenow === 'edit.php' && $typenow === 'questions' && $query->is_main_query()) {
            $tax_query = [];

            if (!empty($_GET['level'])) {
                $tax_query[] = [
                    'taxonomy' => 'level',
                    'field'    => 'slug',
                    'terms'    => sanitize_text_field($_GET['level']),
                ];
            }
            if (!empty($_GET['criteria'])) {
                $tax_query[] = [
                    'taxonomy' => 'criteria',
                    'field'    => 'slug',
                    'terms'    => sanitize_text_field($_GET['criteria']),
                ];
            }
            if (!empty($tax_query)) {
                if (count($tax_query) > 1) { $tax_query['relation'] = 'AND'; }
                $query->set('tax_query', $tax_query);
            }
        }
    }

    public function register_questions_cpt() {
        $labels = [
            'name'               => _x('Questions', 'post type general name', 'employee-evaluation-portal'),
            'singular_name'      => _x('Question', 'post type singular name', 'employee-evaluation-portal'),
            'menu_name'          => _x('Questions', 'admin menu', 'employee-evaluation-portal'),
            'name_admin_bar'     => _x('Question', 'add new on admin bar', 'employee-evaluation-portal'),
            'add_new'            => _x('Add New', 'Question', 'employee-evaluation-portal'),
            'add_new_item'       => __('Add New Question', 'employee-evaluation-portal'),
            'new_item'           => __('New Question', 'employee-evaluation-portal'),
            'edit_item'          => __('Edit Question', 'employee-evaluation-portal'),
            'view_item'          => __('View Question', 'employee-evaluation-portal'),
            'all_items'          => __('All Questions', 'employee-evaluation-portal'),
            'search_items'       => __('Search Questions', 'employee-evaluation-portal'),
            'not_found'          => __('No questions found.', 'employee-evaluation-portal'),
            'not_found_in_trash' => __('No questions found in Trash.', 'employee-evaluation-portal'),
        ];

        $args = [
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => ['slug' => 'questions'],
            'capability_type'    => 'post',
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => 5,
            'supports'           => ['title', 'editor', 'author', 'thumbnail', 'excerpt'],
            'menu_icon'          => 'dashicons-editor-help',
        ];
        register_post_type('questions', $args);
    }

    public function register_testing_level_taxonomy() {
        $labels = [
            'name'              => _x('Levels', 'taxonomy general name', 'employee-evaluation-portal'),
            'singular_name'     => _x('Level', 'taxonomy singular name', 'employee-evaluation-portal'),
            'search_items'      => __('Search Levels', 'employee-evaluation-portal'),
            'all_items'         => __('All Levels', 'employee-evaluation-portal'),
            'parent_item'       => __('Parent Level', 'employee-evaluation-portal'),
            'parent_item_colon' => __('Parent Level:', 'employee-evaluation-portal'),
            'edit_item'         => __('Edit Level', 'employee-evaluation-portal'),
            'update_item'       => __('Update Level', 'employee-evaluation-portal'),
            'add_new_item'      => __('Add New Level', 'employee-evaluation-portal'),
            'new_item_name'     => __('New Level Name', 'employee-evaluation-portal'),
            'menu_name'         => __('Levels', 'employee-evaluation-portal'),
        ];
        $args = [
            'hierarchical'      => true,
            'labels'            => $labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => ['slug' => 'level'],
        ];
        register_taxonomy('level', ['questions'], $args);
    }

    public function register_criteria_taxonomy() {
        $labels = [
            'name'              => _x('Criteria', 'taxonomy general name', 'employee-evaluation-portal'),
            'singular_name'     => _x('Criteria', 'taxonomy singular name', 'employee-evaluation-portal'),
            'search_items'      => __('Search Criteria', 'employee-evaluation-portal'),
            'all_items'         => __('All Criteria', 'employee-evaluation-portal'),
            'parent_item'       => __('Parent Criteria', 'employee-evaluation-portal'),
            'parent_item_colon' => __('Parent Criteria:', 'employee-evaluation-portal'),
            'edit_item'         => __('Edit Criteria', 'employee-evaluation-portal'),
            'update_item'       => __('Update Criteria', 'employee-evaluation-portal'),
            'add_new_item'      => __('Add New Criteria', 'employee-evaluation-portal'),
            'new_item_name'     => __('New Criteria Name', 'employee-evaluation-portal'),
            'menu_name'         => __('Criteria', 'employee-evaluation-portal'),
        ];
        $args = [
            'hierarchical'      => true,
            'labels'            => $labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => ['slug' => 'criteria'],
        ];
        register_taxonomy('criteria', ['questions'], $args);
    }

    /* =========================
     * Test Out checkbox (existing)
     * ========================= */
    public function add_test_out_checkbox_meta_box() {
        add_meta_box(
            'test_out_checkbox_meta_box',
            __('Test Out Question', 'employee-evaluation-portal'),
            [$this, 'render_test_out_checkbox_meta_box'],
            'questions',
            'side',
            'high'
        );
    }

    public function render_test_out_checkbox_meta_box($post) {
        $value = get_post_meta($post->ID, '_test_out_checkbox', true);
        wp_nonce_field('save_test_out_checkbox_nonce', 'test_out_checkbox_nonce'); ?>
        <label>
            <input type="checkbox" name="test_out_checkbox" value="1" <?php checked($value, '1'); ?> />
            <?php _e('Mark as Test Out Question', 'employee-evaluation-portal'); ?>
        </label>
    <?php }

    public function save_test_out_checkbox_meta_box($post_id) {
        if (!isset($_POST['test_out_checkbox_nonce']) || !wp_verify_nonce($_POST['test_out_checkbox_nonce'], 'save_test_out_checkbox_nonce')) { return; }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (isset($_POST['test_out_checkbox'])) {
            update_post_meta($post_id, '_test_out_checkbox', '1');
        } else {
            delete_post_meta($post_id, '_test_out_checkbox');
        }
    }

    public function add_test_out_column($columns) {
        $columns['test_out'] = __('Test Out', 'employee-evaluation-portal');
        return $columns;
    }

    public function render_test_out_column($column, $post_id) {
        if ($column === 'test_out') {
            $value = get_post_meta($post_id, '_test_out_checkbox', true);
            $checked = $value === '1' ? 'checked' : '';
            echo '<input type="checkbox" class="eep-toggle" data-id="' . esc_attr($post_id) . '" data-action="update_test_out_checkbox" ' . $checked . ' />';
        }
    }

    public function ajax_update_test_out_checkbox() {
        if (!current_user_can('edit_posts') || !check_ajax_referer('test_out_nonce', 'nonce', false)) {
            wp_send_json_error();
        }
        $post_id = absint($_POST['post_id']);
        $checked = sanitize_text_field($_POST['checked']);
        if ($checked === '1') {
            update_post_meta($post_id, '_test_out_checkbox', '1');
        } else {
            delete_post_meta($post_id, '_test_out_checkbox');
        }
        wp_send_json_success();
    }

    /* =========================
     * Open-Ended checkbox (NEW)
     * ========================= */
    public function add_open_ended_checkbox_meta_box() {
        add_meta_box(
            'open_ended_checkbox_meta_box',
            __('Open-Ended Question', 'employee-evaluation-portal'),
            [$this, 'render_open_ended_checkbox_meta_box'],
            'questions',
            'side',
            'high'
        );
    }

    public function render_open_ended_checkbox_meta_box($post) {
        $value = get_post_meta($post->ID, '_open_ended_checkbox', true);
        wp_nonce_field('save_open_ended_checkbox_nonce', 'open_ended_checkbox_nonce'); ?>
        <label>
            <input type="checkbox" name="open_ended_checkbox" value="1" <?php checked($value, '1'); ?> />
            <?php _e('Mark as Open-Ended Question', 'employee-evaluation-portal'); ?>
        </label>
    <?php }

    public function save_open_ended_checkbox_meta_box($post_id) {
        if (!isset($_POST['open_ended_checkbox_nonce']) || !wp_verify_nonce($_POST['open_ended_checkbox_nonce'], 'save_open_ended_checkbox_nonce')) { return; }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (isset($_POST['open_ended_checkbox'])) {
            update_post_meta($post_id, '_open_ended_checkbox', '1');
        } else {
            delete_post_meta($post_id, '_open_ended_checkbox');
        }
    }

    public function add_open_ended_column($columns) {
        $columns['open_ended'] = __('Open-Ended', 'employee-evaluation-portal');
        return $columns;
    }

    public function render_open_ended_column($column, $post_id) {
        if ($column === 'open_ended') {
            $value = get_post_meta($post_id, '_open_ended_checkbox', true);
            $checked = $value === '1' ? 'checked' : '';
            echo '<input type="checkbox" class="eep-toggle" data-id="' . esc_attr($post_id) . '" data-action="update_open_ended_checkbox" ' . $checked . ' />';
        }
    }

    public function ajax_update_open_ended_checkbox() {
        if (!current_user_can('edit_posts') || !check_ajax_referer('test_out_nonce', 'nonce', false)) {
            wp_send_json_error();
        }
        $post_id = absint($_POST['post_id']);
        $checked = sanitize_text_field($_POST['checked']);
        if ($checked === '1') {
            update_post_meta($post_id, '_open_ended_checkbox', '1');
        } else {
            delete_post_meta($post_id, '_open_ended_checkbox');
        }
        wp_send_json_success();
    }

    // Enqueue once; handle both toggles via shared class & data-action
    public function enqueue_test_out_admin_script($hook) {
        global $post_type;
        if ($hook === 'edit.php' && $post_type === 'questions') {
            wp_enqueue_script(
                'eep-toggle-js',
                EEP_PLUGIN_URL . 'assets/js/test-out-toggle.js',
                ['jquery'],
                null,
                true
            );
            wp_localize_script('eep-toggle-js', 'eepToggleAjax', [
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce('test_out_nonce'),
            ]);
        }
    }

    public function disable_comments($data, $postarr) {
        if ($data['post_type'] === 'questions') {
            $data['comment_status'] = 'closed';
        }
        return $data;
    }
}
