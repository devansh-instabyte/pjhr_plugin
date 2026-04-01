<?php
/**
 * HelperFunctions — evaluation helpers & renderers
 *
 * Notes / fixes vs. provided snippet:
 * - Removed an early use of $eval before it existed in get_evaluation_html_by_post_id().
 * - Prefer structured answers (answers_array) and fall back to parsing saved HTML.
 * - Consistently reset postdata after queries.
 * - Consistent escaping on output; avoid undefined variables.
 * - Static/non-static calls aligned (self:: vs $this->).
 */

class HelperFunctions
{
    /**
     * Get store IDs by supervisor ID.
     * Accepts either _area_supervisor or _store_manager meta (union), since both are used elsewhere.
     */
    public static function get_store_ids_by_supervisor($supervisor_id)
    {
        $q = new WP_Query([
            'post_type'      => 'store',
            'posts_per_page' => -1,
            'meta_query'     => [
                'relation' => 'OR',
                [ 'key' => '_area_supervisor', 'value' => $supervisor_id, 'compare' => '=' ],
                [ 'key' => '_store_manager',  'value' => $supervisor_id, 'compare' => '=' ],
            ],
            'fields'         => 'ids',
        ]);

        $ids = [];
        if ($q->have_posts()) {
            foreach ($q->posts as $pid) { $ids[] = (int)$pid; }
        }
        wp_reset_postdata();
        return $ids;
    }

    /** Latest skills score for an employee */
    public static function get_score($id)
    {
        $score_query = new WP_Query([
            'post_type'      => 'evaluation',
            'posts_per_page' => 1,
            'meta_key' => 'evaluation_date',
            'orderby'  => 'meta_value',
            'order'          => 'DESC',
            'meta_query'     => [[ 'key' => 'associated_employee_id', 'value' => $id, 'compare' => '=' ]],
            'fields'         => 'ids',
        ]);

        $score = null;
        if ($score_query->have_posts()) {
            $pid   = (int)$score_query->posts[0];
            $score = get_post_meta($pid, 'skills_score', true);
        }
        wp_reset_postdata();
        return $score;
    }

    /** Most recent evaluation meta + snippet */
    public static function get_recent_evaluation($id)
    {
        $score_query = new WP_Query([
            'post_type'      => 'evaluation',
            'posts_per_page' => 1,
            'meta_key' => 'evaluation_date',
            'orderby'  => 'meta_value_num',            'order'          => 'DESC',
            'meta_query'     => [[ 'key' => 'associated_employee_id', 'value' => $id, 'compare' => '=' ]],
        ]);

        $evaluation_id = '';
        $evaluation_score = '';
        $evaluation_data  = '';

        if ($score_query->have_posts()) {
            while ($score_query->have_posts()) {
                $score_query->the_post();
                $evaluation_id   = get_the_ID();
                $evaluation_score= get_post_meta($evaluation_id, 'skills_score', true);
                $evaluation_data = has_excerpt() ? get_the_excerpt() : get_the_content();
            }
        }
        wp_reset_postdata();

        return [
            'score'         => $evaluation_score,
            'data'          => $evaluation_data,
            'evaluation_id' => $evaluation_id,
        ];
    }

    /* ------------------------- UTILITIES (DOM helpers) ------------------------- */

    private static function decode_html_fragment($raw)
    {
        $decoded = wp_kses_decode_entities((string)$raw);
        $decoded = wp_unslash($decoded);
        $decoded = urldecode($decoded);
        return $decoded;
    }

    private static function is_radio_checked(DOMElement $input)
    {
        if (strtolower($input->getAttribute('type')) !== 'radio') return false;
        if ($input->hasAttribute('checked')) return true;
        $checkedVal = strtolower(trim($input->getAttribute('checked')));
        return in_array($checkedVal, ['checked', 'true', '1', ''], true);
    }

    private static function closest_with_attr(DOMNode $node, $attr)
    {
        $cur = $node;
        while ($cur) {
            if ($cur instanceof DOMElement && $cur->hasAttribute($attr)) {
                return $cur;
            }
            $cur = $cur->parentNode;
        }
        return null;
    }

    private static function label_text_for_input(DOMDocument $dom, DOMElement $input)
    {
        $dataLabel = trim($input->getAttribute('data-label'));
        if ($dataLabel !== '') return $dataLabel;

        $val = trim($input->getAttribute('value'));
        if ($val !== '') return $val;

        $id = $input->getAttribute('id');
        if ($id !== '') {
            $labels = $dom->getElementsByTagName('label');
            foreach ($labels as $lab) {
                if ($lab->getAttribute('for') === $id) {
                    return trim($lab->textContent);
                }
            }
        }
        return trim($input->textContent) ?: '-';
    }

    private static function title_for_input(DOMElement $input)
    {
        $title = trim($input->getAttribute('data-title'));
        if ($title !== '') return $title;

        $ancestor = self::closest_with_attr($input, 'data-title');
        if ($ancestor) {
            $t = trim($ancestor->getAttribute('data-title'));
            if ($t !== '') return $t;
        }

        $name = trim($input->getAttribute('name'));
        return $name !== '' ? $name : 'Untitled';
    }
	
	private static function split_note_label(string $crit): array {
		// Returns [base_label, is_note]
		if (preg_match('/\s*(?:—|-)\s*Note$/u', $crit)) {
			$base = preg_replace('/\s*(?:—|-)\s*Note$/u', '', $crit);
			return [trim($base), true];
		}
		return [trim($crit), false];
	}

    /* --------------------- CORE RENDERERS (REAL & TEST-OUT) -------------------- */

    /**
     * Core table renderer for the current post (REAL evals & edited versions)
     */
    public function get_evaluation_html_by_post_id($post_id)
    {
        if (!$post_id) return ['data' => '<p>Invalid Post ID.</p>'];

        // Chain original + edits
        $original_post_id = get_post_meta($post_id, 'edited_evalution', true);
        $related_post_ids = [$post_id];
        if ($original_post_id) {
            $related_post_ids[]        = (int)$original_post_id;
            $publish_manager_date_user = get_post_meta($post_id,'evaluation_date',true);


        } else {
            $publish_manager_date_user = get_post_meta($post_id,'evaluation_date',true);            $edited_posts = get_posts([
                'post_type'  => 'evaluation',
                'meta_key'   => 'edited_evalution',
                'meta_value' => (int)$post_id,
                'fields'     => 'ids',
            ]);
            if (!empty($edited_posts)) $related_post_ids = array_merge($related_post_ids, $edited_posts);
        }

        $desired_level = get_post_meta((int)$related_post_ids[0], 'employee_level', true);
        if (!$desired_level) return ['data' => '<p>No evaluations found or level not set.</p>'];

        $q = new WP_Query([
            'meta_query' => [
    [
        'key'   => 'evaluation_status',
        'value' => 'progressing',
        'compare' => '='
    ]
],
    'post_type'      => 'evaluation',
    'posts_per_page' => -1,
    'meta_key'       => 'evaluation_date',
    'orderby'        => 'meta_value_num',
    'order'          => 'DESC',
    'post__in'       => array_map('intval', $related_post_ids),
]);


        $evaluations       = [];
        $has_manager_data  = false;
        $manager_hdr       = '';
        $manager_notes_hdr = '';

        if ($q->have_posts()) {
            while ($q->have_posts()) {
                $q->the_post();
                $pid            = get_the_ID();
                $stephtml_raw   = get_post_meta($pid, 'stepTwoHtml', true);
                $decoded_html   = self::decode_html_fragment($stephtml_raw);

                // $date           = get_the_date('Y-m-d', $pid);
                $date = get_post_meta($pid,'evaluation_date',true);
                $supervisor_id  = get_post_meta($pid, 'edited_by', true);
                $editor_id      = get_post_meta($pid, 'associated_employee_id', true);
                $level          = get_post_meta($pid, 'employee_level', true);
                $editor_name    = $editor_id ? get_the_author_meta('display_name', $editor_id) : null;
                $supervisor_name= $supervisor_id ? get_the_author_meta('display_name', $supervisor_id) : null;
                $overall        = get_post_meta($pid, 'overall', true);

                $evaluations[] = [
                    'post_id'         => (int)$pid,
                    'date'            => $date,
                    'step_html'       => $decoded_html,
                    'supervisor_id'   => $supervisor_id,
                    'supervisor_name' => $supervisor_name,
                    'editor_name'     => $editor_name,
                    'level'           => $level,
                    'overall'         => $overall,
                ];

                if ($supervisor_name) {
                    $has_manager_data   = true;
                    $manager_hdr        = esc_html($date) . ' (Edited By: ' . esc_html($supervisor_name) . ') (' . esc_html($level) . ')';
                    $manager_notes_hdr  = esc_html($date) . ' (Edited By: ' . esc_html($supervisor_name) . ') Manager Notes';
                }
            }
        }
        wp_reset_postdata();

        if (empty($evaluations)) return ['data' => '<p>No evaluations found.</p>'];
        $evaluations = array_slice($evaluations, 0, 6);

        // Badge for TEST OUT in header
        $is_testout_header = (string) get_post_meta($post_id, 'test_out', true) === '1';

$current_user = wp_get_current_user();
$roles = (array)$current_user->roles;

if ($is_testout_header && in_array('assistant_manager', $roles, true)) {
    return ['data' => '<p>Test Out already submitted. Awaiting leadership review.</p>'];
}
        $header_badge = '';
        if ($is_testout_header) {
            $agm = (string) get_post_meta($post_id, 'agmstatus', true);
            $result_text = ($agm === 'approve') ? 'Pass' : (($agm === 'reject') ? 'Fail' : 'Pending');
            $header_badge = ' <span class="chip chip--testout">TEST OUT — ' . esc_html($result_text) . '</span>';
        }

        $table_html = '<table border="1" cellpadding="5" cellspacing="0" style="width:100%; border-collapse: collapse;">'
            . '<thead><tr>'
            . '<th>Evaluation Criteria</th>'
            . '<th style="text-transform: uppercase;">' . esc_html($publish_manager_date_user) . ' ' . esc_html($evaluations[0]['editor_name']) . ' (' . esc_html($evaluations[0]['level']) . ')' . $header_badge . '</th>';
        if ($has_manager_data) {
            $table_html .= '<th style="text-transform: uppercase;">' . $manager_hdr . '</th><th>' . $manager_notes_hdr . '</th>';
        }
        $table_html .= '</tr></thead><tbody>';

        $rows = [];
        $overall_row = [ 'Overall Score', '-', '-', '-' ];

        foreach ($evaluations as $ev) {
            // Set overall for employee vs manager columns
            if (empty($ev['supervisor_name'])) $overall_row[1] = $ev['overall'];
            else                               $overall_row[2] = $ev['overall'];

            $used_structured = false;

            // 1) PREFER STRUCTURED ANSWERS
			$is_testout  = get_post_meta($ev['post_id'], 'test_out', true) === '1';
$agmstatus   = get_post_meta($ev['post_id'], 'agmstatus', true);

// ❗ If test-out is completed, DO NOT SHOW ANSWERS
if ($is_testout && in_array($agmstatus, ['approve','reject'], true)) {
    $answers = []; // force empty so table does not render answers
} else {
    $answers = get_post_meta($ev['post_id'], 'answers_array', true);
}

			if (is_array($answers) && !empty($answers)) {
				foreach ($answers as $ans) {
					$critRaw = isset($ans['name']) ? (string)$ans['name'] : '';
					$valRaw  = isset($ans['label']) ? (string)$ans['label'] : '';
					$critRaw = trim($critRaw);
					$valRaw  = trim($valRaw);
					if ($critRaw === '') continue;

					// Detect “… — Note” suffix and fold into the same row as the base criterion
					[$baseCrit, $isNote] = self::split_note_label($critRaw);
					$key = $baseCrit;

					if (!isset($rows[$key])) {
						$rows[$key] = [
							'criteria'      => esc_html($baseCrit),
							'user_entry'    => '-',
							'manager_entry' => '-',
							'manager_notes' => '-',
						];
					}

					// Employee vs Manager input
				// Detect if this row belongs to manager edit
$is_manager_edit = !empty($ev['supervisor_id']);

if (!$is_manager_edit) {
    // ✅ Employee answers
    if (!$isNote) {
        $rows[$key]['user_entry'] = ($valRaw === '' ? '-' : esc_html($valRaw));
    }
} else {
    // ✅ Manager edit answers
    if ($isNote) {
        $rows[$key]['manager_notes'] = ($valRaw === '' ? '-' : esc_html($valRaw));
    } else {
        $rows[$key]['manager_entry'] = ($valRaw === '' ? '-' : esc_html($valRaw));
    }
    $has_manager_data = true;
}

				}
				$used_structured = true;
			}

            // 2) FALLBACK: PARSE SAVED HTML
            if (!$used_structured) {
                $html = trim((string)$ev['step_html']);
                if ($html === '') continue;

                $dom = new DOMDocument();
                libxml_use_internal_errors(true);
                $dom->loadHTML($html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
                libxml_clear_errors();

                // checked radios
                foreach ($dom->getElementsByTagName('input') as $input) {
                    $type = strtolower($input->getAttribute('type'));
                    if ($type !== 'radio' || !self::is_radio_checked($input)) continue;

                    $key   = trim($input->getAttribute('name')) ?: 'untitled';
                    $title = self::title_for_input($input);
                    $label = self::label_text_for_input($dom, $input);

                    if (!isset($rows[$key])) {
                        $rows[$key] = ['criteria'=>esc_html($title),'user_entry'=>'-','manager_entry'=>'-','manager_notes'=>'-'];
                    }
                    if (empty($ev['supervisor_name'])) $rows[$key]['user_entry'] = esc_html($label);
                    else { $rows[$key]['manager_entry'] = esc_html($label); $has_manager_data = true; }
                }

                // open-ended textareas
                foreach ($dom->getElementsByTagName('textarea') as $ta) {
                    $dtype = strtolower(trim($ta->getAttribute('data-type')));
                    if ($dtype !== 'open-ended') continue;

                    $key   = trim($ta->getAttribute('name')) ?: ('oe_' . md5(self::title_for_input($ta)));
                    $title = trim($ta->getAttribute('data-title')) ?: (trim($ta->getAttribute('name')) ?: 'Open-ended');
                    $val   = trim($ta->textContent);

                    if (!isset($rows[$key])) {
                        $rows[$key] = ['criteria'=>esc_html($title),'user_entry'=>'-','manager_entry'=>'-','manager_notes'=>'-'];
                    }
                    if (empty($ev['supervisor_name'])) $rows[$key]['user_entry'] = ($val === '' ? '-' : esc_html($val));
                    else { $rows[$key]['manager_entry'] = ($val === '' ? '-' : esc_html($val)); $has_manager_data = true; }
                }

                // manager notes near a checked radio
                if (!empty($ev['supervisor_name'])) {
                    foreach ($dom->getElementsByTagName('input') as $in) {
                        if (strtolower($in->getAttribute('type')) !== 'text') continue;
                        $input_value = $in->hasAttribute('value') ? trim($in->getAttribute('value')) : '-';
                        $closest_key = null;

                        $parent = $in->parentNode;
                        while ($parent) {
                            foreach ($parent->getElementsByTagName('input') as $sib) {
                                if (strtolower($sib->getAttribute('type')) === 'radio' && self::is_radio_checked($sib)) {
                                    $closest_key = trim($sib->getAttribute('name')) ?: 'untitled';
                                    break 2;
                                }
                            }
                            $parent = $parent->parentNode;
                        }

                        if ($closest_key) {
                            if (!isset($rows[$closest_key])) {
                                $rows[$closest_key] = ['criteria'=>'','user_entry'=>'-','manager_entry'=>'-','manager_notes'=>'-'];
                            }
                            $rows[$closest_key]['manager_notes'] = ($input_value === '' ? '-' : esc_html($input_value));
                            $has_manager_data = true;
                        }
                    }
                }
            }
        }

        // If NOTHING produced, fall back to post_content snapshot
        if (empty($rows)) {
            $fallback = get_post_field('post_content', $post_id);
            if (!empty($fallback)) return ['data' => $fallback];
            return ['data' => '<p>No evaluation data found.</p>'];
        }

        foreach ($rows as $row) {
            $table_html .= '<tr><td>' . $row['criteria'] . '</td><td>' . $row['user_entry'] . '</td>';
            if ($has_manager_data) {
                $table_html .= '<td>' . ($row['manager_entry'] !== '-' ? $row['manager_entry'] : '') . '</td>'
                             .  '<td>' . ($row['manager_notes'] !== '-' ? $row['manager_notes'] : '') . '</td>';
            }
            $table_html .= '</tr>';
        }

        // If this post is a test-out, change the bottom row to "Result"
        $is_testout = (string) get_post_meta($post_id, 'test_out', true) === '1';
        if ($is_testout) {
            $agm = (string) get_post_meta($post_id, 'agmstatus', true);
            $result_text = ($agm === 'approve') ? 'Pass' : (($agm === 'reject') ? 'Fail' : 'Pending');
            $overall_row = ['Result', $result_text, $has_manager_data ? '' : $overall_row[2], ''];
        }

        $table_html .= '<tr>';
        foreach ($overall_row as $cell) $table_html .= '<td>' . esc_html($cell) . '</td>';
        $table_html .= '</tr></tbody></table>';

        return ['data' => $table_html];
    }

    /**
     * Test-out renderer (separate question set) — looks for 'testoutStepHtml', falls back to 'stepTwoHtml'.
     */
    public function get_testout_evaluation_html_by_post_id($post_id)
    {
        if (!$post_id) return ['data' => '<p>Invalid Post ID.</p>'];

        $original_post_id = get_post_meta($post_id, 'edited_evalution', true);
        $related_post_ids = [$post_id];
        if ($original_post_id) {
            $related_post_ids[]        = (int)$original_post_id;
            $publish_manager_date_user = get_post_meta($post_id,'evaluation_date',true);
        } else {
            $publish_manager_date_user = get_post_meta($post_id,'evaluation_date',true);            $edited_posts = get_posts([
                'post_type'  => 'evaluation',
                'meta_key'   => 'edited_evalution',
                'meta_value' => (int)$post_id,
                'fields'     => 'ids',
            ]);
            if (!empty($edited_posts)) $related_post_ids = array_merge($related_post_ids, $edited_posts);
        }

        $score_query = new WP_Query([
            'post_type'      => 'evaluation',
            'posts_per_page' => -1,
            'meta_key' => 'evaluation_date',
            'orderby'  => 'meta_value',
            'order'          => 'DESC',
            'post__in'       => array_map('intval', $related_post_ids),
            'meta_query'     => [
                'relation' => 'OR',
                [ 'key' => 'test_out',        'value' => '1',        'compare' => '=' ],
                [ 'key' => 'evaluation_type', 'value' => 'testout',  'compare' => '=' ],
                [ 'key' => 'evaluation',      'value' => 'test_out', 'compare' => '=' ],
            ],
        ]);

        $evaluations = [];
        $has_manager_data = false;
        $manager_entry_header = '';
        $manager_notes_header = '';

        if ($score_query->have_posts()) {
            while ($score_query->have_posts()) {
                $score_query->the_post();
                $pid = get_the_ID();

                $stephtml_raw = get_post_meta($pid, 'testoutStepHtml', true);
                if ($stephtml_raw === '' || $stephtml_raw === null) {
                    $stephtml_raw = get_post_meta($pid, 'stepTwoHtml', true);
                }
                $decoded_html = self::decode_html_fragment((string)$stephtml_raw);

                // $evaluation_date = get_the_date('Y-m-d', $pid);
                $evaluation_date = get_post_meta($pid,'evaluation_date',true);
                $supervisor_id   = get_post_meta($pid, 'edited_by', true);
                $editor_id       = get_post_meta($pid, 'associated_employee_id', true);
                $editor_level    = get_post_meta($pid, 'employee_level', true);
                $editor_name     = $editor_id ? get_the_author_meta('display_name', $editor_id) : null;
                $supervisor_name = $supervisor_id ? get_the_author_meta('display_name', $supervisor_id) : null;

                $evaluations[] = [
                    'post_id'         => (int)$pid,
                    'date'            => $evaluation_date,
                    'step_html'       => $decoded_html,
                    'supervisor_name' => $supervisor_name,
                    'editor_name'     => $editor_name,
                    'level'           => $editor_level,
                ];

                if ($supervisor_name) {
                    $has_manager_data    = true;
                    $manager_entry_header= esc_html($evaluation_date) . ' (Edited By: ' . esc_html($supervisor_name) . ') (' . esc_html($editor_level) . ')';
                    $manager_notes_header= esc_html($evaluation_date) . ' (Edited By: ' . esc_html($supervisor_name) . ') Manager Notes';
                }
            }
        }
        wp_reset_postdata();

        if (empty($evaluations)) return ['data' => '<p>No test-out evaluations found.</p>'];
        $evaluations = array_slice($evaluations, 0, 6);

        $agm = (string) get_post_meta($post_id, 'agmstatus', true);
        $result_text  = ($agm === 'approve') ? 'Pass' : (($agm === 'reject') ? 'Fail' : 'Pending');
        $header_badge = ' <span class="chip chip--testout">TEST OUT — ' . esc_html($result_text) . '</span>';

        $table_html  = '<h3>Test-Out Evaluation</h3>';
        $table_html .= '<table border="1" cellpadding="5" cellspacing="0" style="width:100%; border-collapse: collapse;">'
            . '<thead><tr>'
            . '<th>Test-Out Criteria</th>'
            . '<th style="text-transform: uppercase;">' . esc_html($publish_manager_date_user) . ' ' . esc_html($evaluations[0]['editor_name']) . ' (' . esc_html($evaluations[0]['level']) . ')' . $header_badge . '</th>';
        if ($has_manager_data) {
            $table_html .= '<th style="text-transform: uppercase;">' . $manager_entry_header . '</th><th>' . $manager_notes_header . '</th>';
        }
        $table_html .= '</tr></thead><tbody>';

        $rows = [];

        foreach ($evaluations as $eval) {
            $html = trim((string)$eval['step_html']);
            if ($html === '') continue;

            $dom = new DOMDocument();
            libxml_use_internal_errors(true);
            $dom->loadHTML($html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            libxml_clear_errors();

            // radios
            foreach ($dom->getElementsByTagName('input') as $input) {
                $type = strtolower($input->getAttribute('type'));
                if ($type === 'radio' && self::is_radio_checked($input)) {
                    $key   = trim($input->getAttribute('name')) ?: 'untitled';
                    $title = self::title_for_input($input);
                    $label = self::label_text_for_input($dom, $input);
                    if (!isset($rows[$key])) $rows[$key] = ['criteria'=>esc_html($title),'user_entry'=>'-','manager_entry'=>'-','manager_notes'=>'-'];
                    if (empty($eval['supervisor_name'])) $rows[$key]['user_entry'] = esc_html($label);
                    else { $rows[$key]['manager_entry'] = esc_html($label); $has_manager_data = true; }
                }
            }

            // checkboxes
            foreach ($dom->getElementsByTagName('input') as $input) {
                if (strtolower($input->getAttribute('type')) !== 'checkbox') continue;
                if (!$input->hasAttribute('checked')) continue;
                $key   = trim($input->getAttribute('name')) ?: 'untitled';
                $title = self::title_for_input($input);
                $label = self::label_text_for_input($dom, $input);
                if (!isset($rows[$key])) $rows[$key] = ['criteria'=>esc_html($title),'user_entry'=>'-','manager_entry'=>'-','manager_notes'=>'-'];
                if (empty($eval['supervisor_name'])) $rows[$key]['user_entry'] = esc_html($label);
                else { $rows[$key]['manager_entry'] = esc_html($label); $has_manager_data = true; }
            }

            // selects
            foreach ($dom->getElementsByTagName('select') as $select) {
                $key   = trim($select->getAttribute('name')) ?: 'untitled';
                $title = trim($select->getAttribute('data-title')) ?: $key;
                $selected = '';
                foreach ($select->getElementsByTagName('option') as $opt) {
                    if ($opt->hasAttribute('selected')) { $selected = trim($opt->textContent); break; }
                }
                if ($selected === '') continue;
                if (!isset($rows[$key])) $rows[$key] = ['criteria'=>esc_html($title),'user_entry'=>'-','manager_entry'=>'-','manager_notes'=>'-'];
                if (empty($eval['supervisor_name'])) $rows[$key]['user_entry'] = esc_html($selected);
                else { $rows[$key]['manager_entry'] = esc_html($selected); $has_manager_data = true; }
            }

            // manager notes
            if (!empty($eval['supervisor_name'])) {
                foreach ($dom->getElementsByTagName('input') as $in) {
                    if (strtolower($in->getAttribute('type')) !== 'text') continue;
                    $val = $in->hasAttribute('value') ? trim($in->getAttribute('value')) : '-';
                    $closest_key = null;

                    $parent = $in->parentNode;
                    while ($parent) {
                        foreach ($parent->getElementsByTagName('input') as $sib) {
                            $t = strtolower($sib->getAttribute('type'));
                            if (($t === 'radio' || $t === 'checkbox') && ($sib->hasAttribute('checked') || self::is_radio_checked($sib))) {
                                $closest_key = trim($sib->getAttribute('name')) ?: 'untitled';
                                break 2;
                            }
                        }
                        $parent = $parent->parentNode;
                    }

                    if ($closest_key) {
                        if (!isset($rows[$closest_key])) $rows[$closest_key] = ['criteria'=>'','user_entry'=>'-','manager_entry'=>'-','manager_notes'=>'-'];
                        $rows[$closest_key]['manager_notes'] = ($val === '' ? '-' : esc_html($val));
                        $has_manager_data = true;
                    }
                }
            }
        }

        if (empty($rows)) {
            return $this->get_evaluation_html_by_post_id($post_id);
        }

        foreach ($rows as $row) {
            $table_html .= '<tr><td>' . $row['criteria'] . '</td><td>' . $row['user_entry'] . '</td>';
            if ($has_manager_data) {
                $table_html .= '<td>' . ($row['manager_entry'] !== '-' ? $row['manager_entry'] : '') . '</td><td>' . ($row['manager_notes'] !== '-' ? $row['manager_notes'] : '') . '</td>';
            }
            $table_html .= '</tr>';
        }

        $table_html .= '<tr><td>Result</td><td>' . esc_html($result_text) . '</td>';
        if ($has_manager_data) $table_html .= '<td></td><td></td>';
        $table_html .= '</tr></tbody></table>';

        return ['data' => $table_html];
    }

    /** User data for cards */
    public function get_user_data($id)
    {
        $store_id      = get_user_meta($id, 'store', true);
        $supervisor_id = get_user_meta($id, 'supervisor', true);
        $user          = get_user_by('ID', $id);
        $supervisor    = $supervisor_id ? get_user_by('ID', $supervisor_id) : null;

        return [
            'user_image'            => get_avatar_url($id),
            'user_name'             => $user ? trim($user->first_name . ' ' . $user->last_name) : '',
            'user_username'         => $user ? $user->user_login : '',
            'user_edit_link'        => '/user-details?userId=' . (int)$id,
            'store_name'            => !empty($store_id) ? get_the_title($store_id) : 'No Store Assigned',
            'supervisor_name'       => $supervisor ? trim($supervisor->first_name . ' ' . $supervisor->last_name) : '',
            'supervisor_username'   => $supervisor ? $supervisor->user_login : '',
            'employee_level'        => get_user_meta($id, 'employee_level', true),
            'skill_score'           => self::get_score($id),
            'servSafe_certified'    => get_user_meta($id, 'servSafe_certified', true),
            'foodhandler_certified' => get_user_meta($id, 'foodhandler_certified', true),
            'salary'                => get_user_meta($id, 'salary', true),
            'start_date'            => get_user_meta($id, 'start_date', true),
            'driving_ability'       => get_user_meta($id, 'driving_ability', true),
        ];
    }

    /** Card data for evaluation posts */
    public function get_evaluations_data($id)
    {
        $supervisor_id = get_post_meta($id, 'supervisor_id', true);
        $user_id       = get_post_meta($id, 'associated_employee_id', true);

        $user        = $user_id ? get_user_by('ID', $user_id) : null;
        $supervisor  = $supervisor_id ? get_user_by('ID', $supervisor_id) : null;

        $user_roles = ($user && is_array($user->roles)) ? $user->roles : [];
        if (array_intersect(['manager', 'assistant_manager'], $user_roles)) {
            $store_id = get_user_meta($user_id, 'store', true);
        } else {
            $store_id = get_user_meta($supervisor_id, 'store', true);
        }

        if ($user) {
            return [
                'user_image'          => get_avatar_url($id),
                'user_name'           => trim($user->first_name . ' ' . $user->last_name),
                'user_username'       => $user->user_login,
                'score'               => get_post_meta($id, 'overall', true),
                'store_name'          => !empty($store_id) ? get_the_title($store_id) : 'No Store Assigned',
                'supervisor_name'     => $supervisor ? trim($supervisor->first_name . ' ' . $supervisor->last_name) : '',
                'supervisor_username' => $supervisor ? $supervisor->user_login : '',
                'employee_level'      => get_post_meta($id, 'employee_level', true),
                'permalink'           => get_permalink($id),
                'user_id'             => $user_id,
            ];
        }

        return [
            'user_image'          => '',
            'user_name'           => '',
            'user_username'       => '',
            'score'               => '',
            'store_name'          => '',
            'supervisor_name'     => '',
            'supervisor_username' => '',
            'employee_level'      => '',
            'permalink'           => '',
            'user_id'             => '',
        ];
    }

    /** Assistant manager approved score helper */
    public static function get_assisiant_manager_latest_evaluation($id)
    {
        $args = [
            'post_type'      => 'evaluation',
            'post_status'    => 'publish',
            'meta_query'     => [
                'relation' => 'AND',
                [ 'key' => 'associated_employee_id', 'value' => $id, 'compare' => '=' ],
                [ 'relation' => 'OR',
                    [ 'key' => 'edited_by',        'compare' => 'NOT EXISTS' ],
                    [ 'key' => 'edited_by',        'value'   => '', 'compare' => '=' ],
                ],
                [ 'relation' => 'OR',
                    [ 'key' => 'edited_evalution', 'compare' => 'NOT EXISTS' ],
                    [ 'key' => 'edited_evalution', 'value'   => '', 'compare' => '=' ],
                ],
            ],
            'meta_key' => 'evaluation_date',
            'orderby'  => 'meta_value_num',            'order'          => 'DESC',
            'posts_per_page' => 1,
        ];

        $recent_evaluation = null;
        $score = 'no score';

        $query = new WP_Query($args);
        if ($query->have_posts()) {
            $query->the_post();
            $recent_evaluation = get_the_ID();
            $score = get_post_meta($recent_evaluation, 'skills_score', true);
            wp_reset_postdata();
        } else {
            $recent_evaluation = null;
            $score = 'no score';
        }

        $role_name = '';
        $user = get_userdata($id);
        if ($user) {
            $user_roles = $user->roles;
            $role_name  = !empty($user_roles) ? implode(', ', $user_roles) : 'No role found';
        }
        $score_display = null;

        if ($role_name === 'assistant_manager') {
            $evaluation_id = $recent_evaluation;
            if (!empty($evaluation_id)) {
                $args = [
                    'post_type'      => 'evaluation',
                    'post_status'    => 'publish',
                    'meta_query'     => [[ 'key' => 'edited_evalution', 'value' => $evaluation_id, 'compare' => '=' ]],
                    'meta_key' => 'evaluation_date',
'orderby'  => 'meta_value',
                    'order'          => 'DESC',
                    'posts_per_page' => 1,
                ];

                $geteditedquery = new WP_Query($args);
                if ($geteditedquery->have_posts()) {
                    $geteditedquery->the_post();
                    $current_eval_id = get_the_ID();
                    $score = get_post_meta($current_eval_id, 'overall', true);
                    $score_display = $score;
                } else {
                    $score_display = 'Pending';
                }
                wp_reset_postdata();
            }
        }
        return $score_display;
    }

    /** Current user data blob */
    public function get_current_user_data($id)
    {
        $current_user  = get_user_by('ID', $id);
        if (!$current_user) return [];
        $supervisor_id = get_user_meta($current_user->ID, 'supervisor', true);
        $supervisor    = $supervisor_id ? get_user_by('ID', $supervisor_id) : null;
        $store_id      = get_user_meta($supervisor_id, 'store', true);
        $fullName      = trim(($current_user->first_name ?? '') . ' ' . ($current_user->last_name ?? ''));

        return [
            'user_name'          => $current_user->display_name,
            'user_username'      => !empty($fullName) ? $fullName : $current_user->user_login,
            'employee_level'     => get_user_meta($current_user->ID, 'employee_level', true),
            'user_image'         => get_avatar_url($current_user->ID),
            'score'              => get_user_meta($current_user->ID, 'skills_score', true),
            'store_names'        => !empty($store_id) ? get_the_title($store_id) : 'No Store Assigned',
            'supervisor_name'    => $supervisor ? trim(($supervisor->first_name ?? '') . ' ' . ($supervisor->last_name ?? '')) : '',
            'supervisor_username'=> $supervisor ? $supervisor->user_login : '',
            'recent_evaluation'  => self::get_recent_evaluation($current_user->ID),
            'servSafe_certified' => get_user_meta($id, 'servSafe_certified', true),
            'foodhandler_certified'=> get_user_meta($id, 'foodhandler_certified', true),
            'salary'             => get_user_meta($id, 'salary', true),
            'start_date'         => get_user_meta($id, 'start_date', true),
            'evalhtml'           => $this->get_evaluation_html($current_user->ID),
            'supervisor_id'      => $supervisor_id,
            'user_id'            => $current_user->ID,
            'approved_score'     => self::get_assisiant_manager_latest_evaluation($current_user->ID) ?? null,
            'noteshtml'          => $this->get_evaluation_notes_html($current_user->ID),
            'user_edit_link'     => '/user-details?userId=' . (int)$id,
        ];
    }

    /** Wrapper that returns the latest evaluation table for a user */
    public function get_evaluation_html($user_id)
    {
        $q = new WP_Query([
            'post_type'      => 'evaluation',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'meta_key' => 'evaluation_date',
            'orderby'  => 'meta_value_num',            'order'          => 'DESC',
            'meta_query'     => [[ 'key' => 'associated_employee_id', 'value' => $user_id, 'compare' => '=' ]],
        ]);

        if ($q->have_posts()) {
            $q->the_post();
            $post_id = get_the_ID();
            wp_reset_postdata();
            return $this->get_evaluation_html_by_post_id($post_id);
        }

        wp_reset_postdata();
        return ['data' => '<p>No evaluations found.</p>'];
    }

    /** Chart data (EXCLUDES test-out) */
    public function get_evaluation_data_for_chart($id)
    {
        if (!is_user_logged_in()) return [];

        $query = new WP_Query([
            'post_type'      => 'evaluation',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'meta_query'     => [
                'relation' => 'AND',
                [ 'key' => 'associated_employee_id', 'value' => $id, 'compare' => '=' ],
                [
    'relation' => 'OR',
    [ 'key' => 'test_out', 'compare' => 'NOT EXISTS' ],
    [ 'key' => 'test_out', 'value' => '0', 'compare' => '=' ],
],

            ],
            'meta_key' => 'evaluation_date',
            'orderby'  => 'meta_value_num',            'order'    => 'ASC',
        ]);

        $data = [];
       if ($query->have_posts()) {
    while ($query->have_posts()) {
        $query->the_post();
$evalDate = get_post_meta(get_the_ID(), 'evaluation_date', true);
if (empty($evalDate)) continue;

$formatted = date('Y-m-d', strtotime($evalDate));

$data[] = [
    'date'            => $formatted,
    'evaluation_date' => $formatted,


            'skills_score'     => get_post_meta(get_the_ID(), 'skills_score', true),
            'leadership_score' => get_post_meta(get_the_ID(), 'leadership_score', true),
            'overall'          => get_post_meta(get_the_ID(), 'overall', true),
        ];
    }
}

        wp_reset_postdata();
        return $data;
    }

    /** Notes table */
    public function get_evaluation_notes_html($id)
    {
        $latest_post_query = new WP_Query([
            'post_type'      => 'evaluation',
            'posts_per_page' => -1,
            'meta_key' => 'evaluation_date',
            'orderby'  => 'meta_value_num',            'order'          => 'DESC',
            'meta_query'     => [[ 'key' => 'associated_employee_id', 'value' => $id, 'compare' => '=' ]],
        ]);

        $desired_level = null;
        if ($latest_post_query->have_posts()) {
            $latest_post_query->the_post();
            $desired_level = get_post_meta(get_the_ID(), 'employee_level', true);
        }
        wp_reset_postdata();

        if (!$desired_level) return ['data' => '<p>No evaluations found or level not set.</p>'];

        $score_query = new WP_Query([
            'post_type'      => 'evaluation',
            'posts_per_page' => 4,
            'meta_key' => 'evaluation_date',
'orderby'  => 'meta_value',
            'order'          => 'DESC',
            'meta_query'     => [
                'relation' => 'AND',
                [ 'key' => 'associated_employee_id', 'value' => $id, 'compare' => '=' ],
                [ 'key' => 'employee_level',        'value' => $desired_level, 'compare' => '=' ],
            ],
        ]);

        $edited_evals = [];
        if ($score_query->have_posts()) {
            while ($score_query->have_posts()) {
                $score_query->the_post();
                $post_id = get_the_ID();
                $edited_eval_id = get_post_meta($post_id, 'edited_evalution', true);
                if ($edited_eval_id) {
                    $evaluation_date = get_post_meta($post_id,'evaluation_date',true);
                    $supervisor_id   = get_post_meta($post_id, 'edited_by', true);
                    $supervisor_name = $supervisor_id ? get_the_author_meta('display_name', $supervisor_id) : 'Unknown';
                    $manager_notes   = get_post_meta($post_id, 'manager_notes', true);

                    $edited_evals[] = [
                        'post_id'         => $post_id,
                        'date'            => $evaluation_date,
                        'supervisor_name' => $supervisor_name,
                        'manager_notes'   => $manager_notes,
                    ];
                }
            }
        }
        wp_reset_postdata();

        if (empty($edited_evals)) return ['data' => '<p>No manager notes found.</p>'];

        $table_html = '<table border="1" cellpadding="5" cellspacing="0" style="width:100%; border-collapse: collapse;">'
                    . '<thead><tr><th>Date</th><th>Edited By</th><th>Manager Notes</th></tr></thead><tbody>';

        foreach ($edited_evals as $eval) {
            $post_link = get_permalink($eval['post_id']);
            $date_html = '<a href="' . esc_url($post_link) . '" target="_blank" style="color:#000;text-decoration:underline;">' . esc_html($eval['date']) . '</a>';
            $table_html .= '<tr>'
                        .  '<td>' . $date_html . '</td>'
                        .  '<td>' . esc_html($eval['supervisor_name']) . '</td>'
                        .  '<td>' . nl2br(esc_html($eval['manager_notes'])) . '</td>'
                        .  '</tr>';
        }

        $table_html .= '</tbody></table>';
        return ['data' => $table_html];
    }

    /** Assistant manager evaluations list */
    public function get_assistant_manager_all_evaluations($user_id)
    {
        $supervisor_id = get_user_meta($user_id, 'supervisor', true);
        if (empty($supervisor_id)) return [];

        $query = new WP_Query([
            'post_type'      => 'evaluation',
            'post_status'    => 'publish',
            'meta_query'     => [
                'relation' => 'AND',
                [ 'key' => 'associated_employee_id', 'value' => $user_id, 'compare' => '=' ],
                [ 'key' => 'edited_by',             'value' => $supervisor_id, 'compare' => '=' ],
            ],
           'meta_key' => 'evaluation_date',
            'orderby'  => 'meta_value_num',            'order'          => 'DESC',
            'posts_per_page' => -1,
        ]);

        $evaluations = [];
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $evaluation_id = get_the_ID();
                $evaluations[] = [
                    'id'             => $evaluation_id,
                    'title'          => get_the_title(),
                    'permalink'      => get_permalink(),
                    'date' => get_post_meta($evaluation_id,'evaluation_date',true),
                    'score'          => get_post_meta($evaluation_id, 'skills_score', true),
                    'store_name'     => get_post_meta($evaluation_id, 'store_name', true),
                    'employee_level' => get_post_meta($evaluation_id, 'employee_level', true),
                    'edited_by'      => get_post_meta($evaluation_id, 'edited_by', true),
                ];
            }
            wp_reset_postdata();
        }

        return $evaluations;
    }
	
	public function get_pending_evaluations_for_manager($manager_id)
	{
		$args = [
			'post_type'      => 'evaluation',
			'post_status'    => 'publish',
			'meta_query'     => [
				'relation' => 'OR',
				[
					'key'     => 'edited_by',
					'value'   => $manager_id,
					'compare' => '='
				],
				[
					'key'     => 'supervisor_id',
					'value'   => $manager_id,
					'compare' => '='
				],
			],
			'meta_key' => 'evaluation_date',
            'orderby'  => 'meta_value_num',			'order'          => 'DESC',
		];

		$query = new WP_Query($args);
		$evaluations = [];

		if ($query->have_posts()) {
			while ($query->have_posts()) {
				$query->the_post();
				$evaluation_id = get_the_ID();
				$status        = get_post_meta($evaluation_id, 'evaluation_status', true);
				if ($status === 'pending' || empty($status)) {
					$evaluations[] = [
						'id'        => $evaluation_id,
						'title'     => get_the_title(),
						'employee'  => get_user_meta(get_post_meta($evaluation_id, 'associated_employee_id', true), 'first_name', true),
						'date' => get_post_meta($evaluation_id,'evaluation_date',true),
						'store'     => get_post_meta($evaluation_id, 'store_name', true),
						'score'     => get_post_meta($evaluation_id, 'skills_score', true),
						'permalink' => get_permalink($evaluation_id),
					];
				}
			}
		}

		wp_reset_postdata();
		return $evaluations;
	}

}

$helperFunctions = new HelperFunctions();
