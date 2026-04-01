<style>
  .chip--testout{
    display:inline-block;padding:2px 8px;border-radius:999px;
    background:#da261b;color:#fff;font-size:12px;margin-left:6px;line-height:1.6
  }
</style>
<div class="dd-recent-evaluations"> 
    <div class="dd-sec-head">
        <div class="dd-title">
            <h2>All Evaluations</h2>
        </div>
        <div class="dd-other"></div>
    </div>

    <div class="dd-sec-main">
        <div class="dd-evaluations-container" id="dd-evaluations-container">
            <?php
            // ---- helpers ----
            if (!function_exists('pjc_testout_result_text')) {
                function pjc_testout_result_text($post_id){
                    $agm = (string) get_post_meta($post_id, 'agmstatus', true);
                    if ($agm === 'approve') return 'Pass';
                    if ($agm === 'reject')  return 'Fail';
                    return 'Pending';
                }
            }
            if (!function_exists('pjc_is_testout')) {
                function pjc_is_testout($post_id){
                    return (string)get_post_meta($post_id, 'test_out', true) === '1'
                        || (string)get_post_meta($post_id, 'evaluation_type', true) === 'testout';
                }
            }

            // ---- pagination ----
            $paged = 1;
            if (get_query_var('paged')) {
                $paged = get_query_var('paged');
            } elseif (get_query_var('page')) {
                $paged = get_query_var('page');
            } elseif (isset($_GET['paged'])) {
                $paged = max(1, (int) $_GET['paged']);
            }

            // ---- filters (UI) ----
            $filter_user     = isset($_GET['filter-user']) ? sanitize_text_field($_GET['filter-user']) : '';
            $filter_position = isset($_GET['filter-position']) ? sanitize_text_field($_GET['filter-position']) : '';
            $date_range      = isset($_GET['filter-date-range']) ? sanitize_text_field($_GET['filter-date-range']) : '';

            $meta_query = ['relation' => 'AND'];
            $date_query = [];

            if (!empty($filter_user)) {
                $meta_query[] = [
                    'key'     => 'associated_employee_id',
                    'value'   => $filter_user,
                    'compare' => '='
                ];
            }

            if (!empty($filter_position)) {
                $meta_query[] = [
                    'key'     => 'employee_level',
                    'value'   => $filter_position,
                    'compare' => '=',
                ];
            }

                if (!empty($date_range)) {
            $dates = explode(' to ', $date_range);
            if (count($dates) === 2) {
                $meta_query[] = [
                    'key'     => 'evaluation_date',
                    'value'   => [$dates[0], $dates[1]],
                    'compare' => 'BETWEEN',
                    'type'    => 'DATE'
                ];
            }
        }


            // ---- base args ----
           $args = [
    'post_type'      => 'evaluation',
    'posts_per_page' => 10,
    'paged'          => $paged,
    'post_status'    => 'publish',
    'meta_query'     => $meta_query,
    'meta_key'       => 'evaluation_date',
    'orderby'        => 'meta_value',
    'order'          => 'DESC',
];

// 🔴 HIDE TEST OUT FOR GM / AGM (QUERY LEVEL FIX)
if (!array_intersect(['administrator', 'area_supervisor'], $loginUser->roles)) {

    $meta_query[] = [
        'key'     => 'test_out',
        'value'   => '1',
        'compare' => '!=',
    ];

    $args['meta_query'] = $meta_query;
}


            // ---- role-based broadening (fix over-filtering) ----
            if (array_intersect(['assistant_manager'], $loginUser->roles)) {
                $supervisor_id = (int) get_user_meta($loginUser->ID, 'supervisor', true);

                // Must be this user’s evaluation
                $meta_query[] = [
                    'key'     => 'associated_employee_id',
                    'value'   => (int) $loginUser->ID,
                    'compare' => '='
                ];
                // Either not yet edited OR edited by their supervisor
                $meta_query[] = [
                    'relation' => 'OR',
                    [ 'key' => 'edited_by', 'compare' => 'NOT EXISTS' ],
                    [ 'key' => 'edited_by', 'value' => '', 'compare' => '=' ],
                    [ 'key' => 'edited_by', 'value' => $supervisor_id, 'compare' => '=' ],
                ];

                $args['meta_query'] = $meta_query;
                $evaluations = new WP_Query($args);

            } elseif (array_intersect(['manager'], $loginUser->roles)) {
                // Show evals the manager edited OR where they are the supervisor on the eval
                $meta_query[] = [
                    'relation' => 'OR',
                    [ 'key' => 'edited_by',    'value' => (int) $loginUser->ID, 'compare' => '=' ],
                    [ 'key' => 'supervisor_id','value' => (int) $loginUser->ID, 'compare' => '=' ],
                ];
                $args['meta_query'] = $meta_query;
                $evaluations = new WP_Query($args);

            } 
            elseif (array_intersect(['area_supervisor'], $loginUser->roles)) {

                $evaluations = $ARGS->get_all_manager_post_under_supervisor_evaluations($loginUser->ID, $date_query, $filter_user);

            } 
            else {
                $args['meta_query'] = $meta_query;
                $evaluations = new WP_Query($args);
            }

            // ---- edit permission ----
            $evaledit = true;
            if (array_intersect(['subscriber', 'employee'], $loginUser->roles)) {
                $evaledit = false;
            }

            // ---- output ----
            if ($evaluations && $evaluations->have_posts()) :

while ($evaluations->have_posts()) : $evaluations->the_post();
// $evId = get_the_ID();

// // detect test out
// $is_testout = (string)get_post_meta($evId, 'test_out', true) === '1'
//     || (string)get_post_meta($evId, 'evaluation_type', true) === 'testout';

// // 🔴 HIDE TEST OUT FOR AGM / GM
// if ($is_testout && !array_intersect(['administrator', 'area_supervisor'], $loginUser->roles)) {
//     continue; // skip this item
// }
    $evId         = get_the_ID();
    $edited_by_id = get_post_meta($evId, 'edited_by', true);
    $editedbyname = $edited_by_id ? (get_userdata($edited_by_id)->display_name ?? '') : '';

    $ev_data = $helperFunctions->get_evaluations_data($evId);

    // show Result instead of % for test-outs (optional—already working in your screenshot)
    $is_testout   = (string)get_post_meta($evId, 'test_out', true) === '1'
                    || (string)get_post_meta($evId, 'evaluation_type', true) === 'testout';
    $score_display = esc_html($ev_data['score']) . '%';
    if ($is_testout) {
        $agm = (string) get_post_meta($evId, 'agmstatus', true);
        $score_display = ($agm === 'approve') ? 'Pass' : (($agm === 'reject') ? 'Fail' : 'Pending');
    }
    $badge = $is_testout ? '<span class="chip--testout">TEST OUT</span>' : '';
?>
  <div class="dd-evaluation-box<?php echo $is_testout ? ' test_out' : ''; ?>"
       data-user-id="<?php echo esc_attr(get_post_meta($evId, 'associated_employee_id', true)); ?>"
       data-date="<?php echo esc_attr(get_post_meta($evId, 'evaluation_date', true)); ?>">

    <div class="valuation-list pjc-valuation-list">
      <div class="meta">
        <div class="uname">
          <a href="<?php echo esc_url($ev_data['permalink']); ?>">
            <p class="name recenteval">
              <?php
                echo !empty($ev_data['user_name'])
                  ? esc_html($ev_data['user_name'])
                  : esc_html($ev_data['user_username']);
                echo ' ' . $badge; // <-- add the TEST OUT badge
              ?>
            </p>
          </a>
          <?php if ($editedbyname) echo "<span class='edited-by'>( Edited by : " . esc_html($editedbyname) . " )</span>"; ?>
        </div>

        <div class="eval-date"><p class="date"><?php echo esc_html(get_post_meta($evId, 'evaluation_date', true)
); ?></p></div>

        <div class="ulevel">
          <a href="<?php echo esc_url($ev_data['permalink']); ?>">
            <p class="level"><?php echo esc_html($ev_data['employee_level']); ?></p>
          </a>
        </div>

        <div class="evstore">
          <a href="<?php echo esc_url($ev_data['permalink']); ?>">
            <p class="store"><?php echo esc_html($ev_data['store_name']); ?></p>
          </a>
        </div>

        <div class="evuscore">
          <a href="<?php echo esc_url($ev_data['permalink']); ?>">
            <p class="evscore"><?php echo $score_display; ?></p>
          </a>
        </div>

        <?php if ($evaledit) : ?>
          <div class="action">
            <a href="/edit-evaluation/?evalId=<?php echo (int) $evId; ?>">
              <i class="fa-regular fa-pen-to-square"></i>
            </a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endwhile; 
                wp_reset_postdata();

                // Pagination
                echo '<div class="dd-pagination">';
                echo paginate_links([
                    'total'     => max(1, (int) $evaluations->max_num_pages),
                    'current'   => max(1, (int) $paged),
                    'prev_text' => __('« Prev'),
                    'next_text' => __('Next »'),
                    'add_args'  => [
                        'filter-user'       => $filter_user,
                        'filter-position'   => $filter_position,
                        'filter-date-range' => $date_range,
                    ],
                ]);
                echo '</div>';
            else :
            ?>
                <div id="no-evaluations-message" style="text-align:center; margin-top:20px;">
                    <h3>No Evaluations Found</h3>
                </div>
            <?php endif; ?>
        </div>

        <?php if (in_array('administrator', $loginUser->roles, true)) : ?>
            <div class="valuationside">
                <div class="dd-title"></div>
                <div class="btn-box">
                    <a href="<?php echo esc_url(admin_url('user-edit.php?user_id=' . $loginUser->ID)); ?>" class="btnn btnn-black update">Update Level</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <div class="dd-sec-footer"></div>
</div>
