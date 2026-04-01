<?php

namespace EEP\Classes;

if (!defined('ABSPATH')) {
    exit;
}

class QuestionsImporter
{
    public function __construct()
    {
        add_action('admin_menu', [$this, 'add_import_page']);
        add_action('admin_post_import_questions_csv', [$this, 'handle_csv_import']);
    }

    public function add_import_page()
    {
        add_submenu_page(
            'edit.php?post_type=questions',
            __('Import Questions', 'employee-evaluation-portal'),
            __('Import Questions', 'employee-evaluation-portal'),
            'manage_options',
            'import-questions',
            [$this, 'render_import_page']
        );
    }

    public function render_import_page()
    {
        ?>
        <div class="wrap">
            <h1><?php _e('Import Questions', 'employee-evaluation-portal'); ?></h1>
            <form action="<?php echo admin_url('admin-post.php'); ?>" method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="import_questions_csv">
                <?php wp_nonce_field('import_questions_nonce', 'import_questions_nonce'); ?>
                <table class="form-table">
                    <tr>
                        <th><label for="questions_csv"><?php _e('CSV File', 'employee-evaluation-portal'); ?></label></th>
                        <td><input type="file" name="questions_csv" id="questions_csv" accept=".csv" required></td>
                    </tr>
                </table>
                <?php submit_button(__('Import Questions', 'employee-evaluation-portal')); ?>
            </form>
            <p style="margin-top:8px;opacity:.75">
                <strong><?php _e('Columns:', 'employee-evaluation-portal'); ?></strong>
                title, level, criteria, test_out (yes/no), open_ended (yes/no), description (optional), then any number of label/value pairs.
            </p>
        </div>
        <?php
    }

    public function handle_csv_import()
    {
        if (!isset($_POST['import_questions_nonce']) || !wp_verify_nonce($_POST['import_questions_nonce'], 'import_questions_nonce')) {
            wp_die(__('Invalid nonce', 'employee-evaluation-portal'));
        }
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'employee-evaluation-portal'));
        }
        if (empty($_FILES['questions_csv']['tmp_name'])) {
            wp_die(__('Please upload a valid CSV file.', 'employee-evaluation-portal'));
        }

        $fh = fopen($_FILES['questions_csv']['tmp_name'], 'r');
        if (!$fh) {
            wp_die(__('Could not open CSV file.', 'employee-evaluation-portal'));
        }

        // Read header (if present)
        $header = fgetcsv($fh);
        $has_header = false;
        $map = [];

        if ($header && $this->looks_like_header($header)) {
            $has_header = true;
            // Normalize header keys to lowercase, underscore
            foreach ($header as $i => $h) {
                $key = $this->norm((string)$h);
                $map[$key] = $i;
            }
        } else {
            // No header → rewind to treat first row as data
            rewind($fh);
        }

        $row_count = 0;
        while (($row = fgetcsv($fh)) !== false) {
            // Extract basic fields
            $title       = $this->csv_val($row, $map, 0, 'title');
            $level       = $this->csv_val($row, $map, 1, 'level');
            $criteria    = $this->csv_val($row, $map, 2, 'criteria');
            $test_out    = $this->csv_val($row, $map, 3, 'test_out');
            $open_ended  = $this->csv_val($row, $map, 4, 'open_ended'); // <-- NEW
            $description = $this->csv_val($row, $map, 5, 'description'); // optional

            if ($title === '') {
                continue; // skip empty rows
            }

            // Create Questions post
            $post_id = wp_insert_post([
                'post_title'   => sanitize_text_field($title),
                'post_type'    => 'questions',
                'post_status'  => 'publish',
                'post_content' => wp_kses_post($description),
            ]);
            if (is_wp_error($post_id) || !$post_id) {
                continue;
            }

            // Taxonomies
            if (!empty($level)) {
                wp_set_post_terms($post_id, $this->get_term_from_input($level, 'level'), 'level', false);
            }
            if (!empty($criteria)) {
                wp_set_post_terms($post_id, $this->get_term_from_input($criteria, 'criteria'), 'criteria', false);
            }

            // Flags
            if (!empty($test_out) && strtolower(trim($test_out)) === 'yes') {
                update_post_meta($post_id, '_test_out_checkbox', '1');
            }

            // Open-ended meta
            $is_open_ended = (!empty($open_ended) && strtolower(trim($open_ended)) === 'yes');
            if ($is_open_ended) {
                update_post_meta($post_id, '_open_ended_checkbox', '1');
            } else {
                // Parse repeater pairs only if NOT open-ended
                // Start index for pairs: if headered we try to find first 'label' after known columns
                $startIndex = $has_header ? $this->first_label_index($map, 6) : 4;
                $acf_rows = [];

                for ($i = $startIndex; $i < count($row); $i += 2) {
                    $label = isset($row[$i]) ? sanitize_text_field($row[$i]) : '';
                    $value = isset($row[$i + 1]) ? sanitize_text_field($row[$i + 1]) : '';
                    if ($label === '' && $value === '') {
                        continue;
                    }
                    $acf_rows[] = [
                        'label' => $label,
                        'value' => $value,
                    ];
                }

                // Save ACF repeater field (field name 'value' as in your code)
                // If you have the field key (e.g. 'field_abc123'), you can use it instead of 'value' for reliability.
                if (!empty($acf_rows)) {
                    update_field('value', $acf_rows, $post_id);
                } else {
                    // Ensure no stale data
                    delete_field('value', $post_id);
                }
            }

            $row_count++;
        }

        fclose($fh);

        wp_redirect(admin_url('edit.php?post_type=questions&page=import-questions&imported=' . (int)$row_count));
        exit;
    }

    /** Helpers **/

    private function looks_like_header(array $header): bool
    {
        $norm = array_map([$this, 'norm'], $header);
        $must_have = ['title','level','criteria']; // minimal signal
        $found = 0;
        foreach ($must_have as $m) {
            if (in_array($m, $norm, true)) $found++;
        }
        return $found >= 2; // tolerant
    }

    private function norm(string $s): string
    {
        $s = strtolower(trim($s));
        $s = preg_replace('/\s+/', '_', $s);
        $s = str_replace(['-', '__'], ['_', '_'], $s);
        return $s;
    }

    private function csv_val(array $row, array $map, int $fallbackIndex, string $headerKey): string
    {
        if (!empty($map)) {
            $key = $this->norm($headerKey);
            if (array_key_exists($key, $map) && isset($row[$map[$key]])) {
                return trim((string)$row[$map[$key]]);
            }
        }
        return isset($row[$fallbackIndex]) ? trim((string)$row[$fallbackIndex]) : '';
    }

    private function first_label_index(array $map, int $default): int
    {
        if (empty($map)) return $default;
        // Find the first column name that starts with 'label' AFTER known fixed columns
        // Known fixed columns: title, level, criteria, test_out, open_ended, description
        $fixed = ['title','level','criteria','test_out','open_ended','description'];
        $highestFixed = -1;
        foreach ($fixed as $fx) {
            if (isset($map[$fx])) $highestFixed = max($highestFixed, (int)$map[$fx]);
        }
        // Now find the smallest index > highestFixed that contains "label"
        $candidate = PHP_INT_MAX;
        foreach ($map as $k => $i) {
            if ($i > $highestFixed && strpos($k, 'label') === 0) {
                $candidate = min($candidate, (int)$i);
            }
        }
        return ($candidate === PHP_INT_MAX) ? $default : $candidate;
    }

    private function get_term_from_input($input, $taxonomy)
    {
        $input = trim((string)$input);
        if ($input === '') return null;

        // Allow id, slug, or name
        if (ctype_digit($input)) {
            $term = get_term((int)$input, $taxonomy);
            if ($term && !is_wp_error($term)) return (int)$term->term_id;
        }

        $maybe = term_exists($input, $taxonomy);
        if ($maybe && !is_wp_error($maybe)) {
            return is_array($maybe) ? (int)$maybe['term_id'] : (int)$maybe;
        }

        $new = wp_insert_term($input, $taxonomy);
        if (!is_wp_error($new)) {
            return (int)$new['term_id'];
        }

        return null;
    }
}

// Initialize
if (class_exists('EEP\Classes\QuestionsImporter')) {
    new QuestionsImporter();
}
