<?php
$evaledit = true;
if (array_intersect(['subscriber','employee','assistant_manager'], $loginUser->roles)) {
    $evaledit = false;
}

if (isset($_GET['userId'])) {
    $user_detail_id        = (int) $_GET['userId'];
    $get_user_by_detail_id = get_userdata($user_detail_id);
}

// Small helper for test-out result text
function pjc_testout_result_text($post_id) {
    $agm = (string) get_post_meta($post_id, 'agmstatus', true);
    if ($agm === 'approve') return 'Pass';
    if ($agm === 'reject')  return 'Fail';
    return 'Pending';
}
?>

<style>
  /* nice little pill for TEST OUT label */
  .chip--testout{
    display:inline-block;padding:2px 8px;border-radius:999px;background:#da261b;color:#fff;
    font-size:12px;margin-left:6px;vertical-align:middle;line-height:1.6
  }
  .pjc-valuation-list .edited-by{font-size:12px;color:#777;margin-left:6px}
</style>

<div class="dd-recent-evaluations">
  <div class="dd-sec-head head-left">
    <div class="dd-title" style="display:flex;justify-content:space-between;align-items:center;">
      <h2>Recent Evaluations</h2>
      <div class="dropdown">
        <select id="choose_testout" name="choose_testout">
          <option value="">All Evaluation</option>
          <option value="test_out">Test Out Evaluation</option>
        </select>
      </div>
    </div>
    <div class="dd-other"></div>
  </div>

  <div class="dd-sec-main">
    <div class="dd-evaluations-container">
      <div class="pjc-hr-scroll-container" data-simplebar data-simplebar-auto-hide="false">
        <?php
        // ------------------ BUILD THE QUERY ------------------
        if ($evaledit && is_page_template('template-profile.php')) {

            if (array_intersect(['manager'], $loginUser->roles)) {
                $evaluations = new WP_Query([
                    'post_type'      => 'evaluation',
                    'posts_per_page' => -1,
                    'post_status'    => 'publish',
                    'meta_query'     => [
                        'relation' => 'AND',
                        ['key' => 'edited_by', 'compare' => 'NOT EXISTS'],
                        ['key' => 'associated_employee_id','value' => $loginUser->ID,'compare' => '='],
                    ],
                ]);
            } else {
                $evaluations = new WP_Query([
                    'post_type'      => 'evaluation',
                    'posts_per_page' => -1,
                    'post_status'    => 'publish',
                    'meta_query'     => [
                        'relation' => 'AND',
                        ['key' => 'edited_by', 'compare' => 'NOT EXISTS'],
                        ['key' => 'associated_employee_id','value' => $loginUser->ID,'compare' => '='],
                    ],
                ]);
            }

        } elseif (isset($_GET['userId']) && array_intersect(['subscriber','employee','assistant_manager'], (array) $get_user_by_detail_id->roles)) {

            $evaluations = new WP_Query($ARGS->ev_args($get_user_by_detail_id->ID, $get_user_by_detail_id->roles));

        } elseif (isset($_GET['userId']) && array_intersect(['manager'], (array) $get_user_by_detail_id->roles)) {

            $evaluations = new WP_Query($ARGS->ev_args($get_user_by_detail_id->ID, $get_user_by_detail_id->roles, "manager"));

        } elseif (array_intersect(['manager'], $loginUser->roles) && is_page_template('template-pending-evaluation.php')) {

			// CASE 1: Test-Out Managers (IDs 88 & 91) → Show only Test-Out Evaluations awaiting approval
			if (in_array($loginUser->ID, [88,91], true)) {
				$evaluations = new WP_Query([
					'post_type'      => 'evaluation',
					'posts_per_page' => -1,
					'post_status'    => 'publish',
					'meta_query'     => [
						'relation' => 'AND',
						[
							'key'     => 'test_out',
							'value'   => '1',
							'compare' => '=',
						],
						[
							'key'     => 'agmstatus',
							'value'   => 'pending',
							'compare' => '=',
						],
					],
					'orderby'        => 'date',
					'order'          => 'DESC',
				]);
			}

			// CASE 2: Regular Managers → Show evaluations waiting for their edit/approval
			else {
				$evaluations = new WP_Query([
					'post_type'      => 'evaluation',
					'posts_per_page' => -1,
					'post_status'    => 'publish',
					'meta_query'     => [
						'relation' => 'AND',
						[
							'key'     => 'supervisor_id',
							'value'   => $loginUser->ID,
							'compare' => '=',
						],
						[
							'relation' => 'OR',
							[ 'key' => 'edited_by', 'compare' => 'NOT EXISTS' ],
							[ 'key' => 'edited_by', 'value' => '',  'compare' => '=' ],
						],
						// Optional: uncomment if you want to exclude completed test-outs from this list
						[
						  'relation' => 'OR',
						  [ 'key' => 'test_out', 'compare' => 'NOT EXISTS' ],
						  [ 'key' => 'test_out', 'value' => '1', 'compare' => '!=' ],
						  [ 'key' => 'test_out', 'value' => '',  'compare' => '=' ], // optional
						]
					],
					'orderby'        => 'date',
					'order'          => 'DESC',
				]);
			}


        } elseif (array_intersect(['manager'], $loginUser->roles)) {

            $evaluations = new WP_Query([
                'post_type'      => 'evaluation',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'meta_query'     => [
                    ['key' => 'edited_by','value' => $loginUser->ID,'compare' => '='],
                ],
            ]);

        } elseif (array_intersect(['area_supervisor'], $loginUser->roles)) {

            $evaluations = $ARGS->get_manager_post_under_supervisor_evaluations($loginUser->ID);

        } elseif (array_intersect(['administrator'], $loginUser->roles) && is_page_template('template-pending-evaluation.php')) {

            $evaluations = new WP_Query([
                'post_type'      => 'evaluation',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'meta_query'     => [
                    ['key' => 'edited_by','compare' => 'NOT EXISTS'],
                ],
            ]);

        } else {

            $evaluations = new WP_Query($ARGS->ev_args($loginUser->ID, $loginUser->roles));

        }

        // ------------------ RENDER THE LIST ------------------
        if ($evaluations->have_posts()):
            while ($evaluations->have_posts()): $evaluations->the_post();
                $evId         = get_the_ID();
                $edited_by_id = get_post_meta($evId, 'edited_by', true);
                $is_testout   = (string) get_post_meta($evId, 'test_out', true) === '1';

                $editedbyname = '';
                if ($edited_by_id) {
                    $user = get_userdata($edited_by_id);
                    $editedbyname = $user ? $user->display_name : '';
                }

                $ev_data = $helperFunctions->get_evaluations_data($evId);

                // Badge + score/result
                $testout_badge  = '';
                $score_or_label = esc_html($ev_data['score']) . '%';
                if ($is_testout) {
                    $result_text    = pjc_testout_result_text($evId);
                    $testout_badge  = '<span class="chip--testout">TEST OUT — ' . esc_html($result_text) . '</span>';
                    $score_or_label = esc_html($result_text); // replace percent with Result
                }
                ?>
                <div class="dd-evaluation-box <?php echo $is_testout ? 'test_out' : ''; ?>">
                  <div class="valuation-list pjc-valuation-list">
                    <div class="meta">
                      <div class="uname">
                        <a href="<?php echo esc_url($ev_data['permalink']); ?>">
                          <p class="name recenteval">
                            <?php echo !empty($ev_data['user_name']) ? esc_html($ev_data['user_name']) : esc_html($ev_data['user_username']); ?>
                            <?php echo $testout_badge; ?>
                            <?php if ($editedbyname) echo "<span class='edited-by'>( Edited by : " . esc_html($editedbyname) . " )</span>"; ?>
                          </p>
                        </a>
                      </div>

                      <div class="eval-date"><p class="date"><?php echo esc_html(get_the_date('Y-m-d', $evId)); ?></p></div>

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
                          <p class="evscore"><?php echo $score_or_label; ?></p>
                        </a>
                      </div>

                      <?php if ($evaledit): ?>
                        <div class="action">
                          <a href="/edit-evaluation/?evalId=<?php echo (int) $evId; ?>" title="Edit Evaluation">
                            <i class="fa-regular fa-pen-to-square"></i>
                          </a>
                          &nbsp;
                          <a href="/approval-evaluation/?evalId=<?php echo (int) $evId; ?>" title="Approval Evaluation">
                            <i class="fa-solid fa-user-check"></i>
                          </a>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
                <?php
            endwhile;
            wp_reset_postdata();
        endif;
        ?>
      </div><!-- .pjc-hr-scroll-container -->
    </div><!-- .dd-evaluations-container -->

    <?php if (in_array('administrator', $loginUser->roles, true)): ?>
      <div class="valuationside">
        <div class="dd-title"></div>
        <div class="btn-box">
          <a href="<?php echo esc_url(admin_url('user-edit.php?user_id=' . $loginUser->ID)); ?>" class="btnn btnn-black update">Update Level</a>
        </div>
      </div>
    <?php endif; ?>

  </div>
  <div class="dd-sec-footer"></div>

  <script>
    jQuery(function($){
      const $select = $('#choose_testout');
      const $items  = $('.dd-evaluations-container .dd-evaluation-box');

      function applyFilter_eval() {
        const v = ($select.val() || '').trim();
        $items.each(function(){
          const $el = $(this);
          const show = v === '' || $el.hasClass(v);
          $el.toggle(show);
        });
      }

      $select.on('change', applyFilter_eval);
      applyFilter_eval();
    });
  </script>
</div>
