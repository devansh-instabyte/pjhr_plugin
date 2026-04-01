<?php
if (!defined('ABSPATH')) exit;

require_once EEP_PLUGIN_DIR . 'includes/classes/helper/class-helper.php';

$current_user = wp_get_current_user();
if (isset($_GET['userId']) && intval($_GET['userId']) > 0) {
    $user_id = intval($_GET['userId']);
    $current_user = get_user_by('ID', $user_id);
}

$evaledit = true;
if (array_intersect(['subscriber','employee'], (array)$current_user->roles)) {
    $evaledit = false;
}

/**
 * REAL evaluations only for the chart (exclude test-out using meta key `test_out`)
 */
function get_evaluation_data_for_chart($employee_id) {
    if (!is_user_logged_in() || empty($employee_id)) return [];

    $q = new WP_Query([
        'post_type'      => 'evaluation',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'date',
        'order'          => 'ASC',
        'meta_query'     => [
            'relation' => 'AND',
            [
                'key'     => 'associated_employee_id',
                'value'   => $employee_id,
                'compare' => '='
            ],
            // exclude test-outs from chart
            [
                'relation' => 'OR',
                [
                    'key'     => 'test_out',
                    'value'   => '1',
                    'compare' => '!='
                ],
                [
                    'key'     => 'test_out',
                    'compare' => 'NOT EXISTS'
                ]
            ],
        ],
    ]);

    $data = [];
    while ($q->have_posts()) {
        $q->the_post();
        $data[] = [
            'date'             => get_post_meta(get_the_ID(), 'evaluation_date', true) ?: get_the_date('Y-m-d'),
            'skills_score'     => get_post_meta(get_the_ID(), 'skills_score', true),
            'leadership_score' => get_post_meta(get_the_ID(), 'leadership_score', true),
            'overall'          => get_post_meta(get_the_ID(), 'overall', true),
        ];
    }
    wp_reset_postdata();
    return $data;
}

/** Helper: store names by supervisor */
function get_store_names_by_supervisor($supervisor_id) {
    $store_query = new WP_Query([
        'post_type'      => 'store',
        'posts_per_page' => -1,
        'meta_query'     => [
            [
                'key'     => '_area_supervisor',
                'value'   => $supervisor_id,
                'compare' => '='
            ]
        ],
    ]);

    $store_names = [];
    if ($store_query->have_posts()) {
        while ($store_query->have_posts()) {
            $store_query->the_post();
            $store_names[] = get_the_title();
        }
        wp_reset_postdata();
    }
    return !empty($store_names) ? $store_names : ['No Store Found'];
}

get_header();

// ===== Prepare chart data (REAL evals only) =====
$employee_for_chart = get_post_meta(get_the_ID(), 'associated_employee_id', true);
$evaluation_data = get_evaluation_data_for_chart($employee_for_chart);
?>
<script>
  google.charts.load("current", { packages: ["corechart"] });
  google.charts.setOnLoadCallback(drawChart);

  function drawChart() {
    const data = <?php echo wp_json_encode($evaluation_data); ?>;
    const chartData = [["Date","Skill Score","Leadership Score","Overall Score"]];
    data.sort((a,b) => new Date(a.date) - new Date(b.date));
    data.forEach((item)=>{
      const d = new Date(item.date);
      const label = String(d.getMonth()+1).padStart(2,'0') + '/' +
                    String(d.getDate()).padStart(2,'0') + '/' +
                    String(d.getFullYear()).slice(-2);
      chartData.push([
        label,
        parseInt(item.skills_score)||0,
        parseInt(item.leadership_score)||0,
        parseInt(item.overall)||0
      ]);
    });
    const googleData = google.visualization.arrayToDataTable(chartData);
    const options = {
      title: "Scores by Date",
      curveType: "function",
      legend: { position: "bottom" },
      hAxis: { title: "Date", slantedText: true, slantedTextAngle: 45 },
      vAxis: { title: "Score" }
    };
    const chart = new google.visualization.LineChart(document.getElementById("curve_chart"));
    chart.draw(googleData, options);
  }
</script>

<section class="director-dashboard">
  <div class="dd-container">
    <div class="dd-row">
      <?php
      if (file_exists(EEP_TEMPLATE_PART_DIR . 'dashboard-sidebar.php')) {
          include EEP_TEMPLATE_PART_DIR . 'dashboard-sidebar.php';
      } else {
          echo '<p>Sidebar content not available.</p>';
      }
      ?>
      <div class="dd-main">
        <div class="dd-org-chat">
          <div class="dd-sec-main">
            <div class="dd-user-container">
              <section class="sectionxyz" style="width:100%">
                <?php
                  $associated_employee_id = get_post_meta(get_the_ID(), 'associated_employee_id', true);
                  $overall_score          = get_post_meta(get_the_ID(), 'overall', true);
                  $evalId                 = get_the_ID();
                  $employee               = get_user_by('ID', $associated_employee_id);

                  if ($employee) {
                      $employee_image   = get_avatar_url($employee->ID);
                      $employee_name    = trim($employee->first_name . ' ' . $employee->last_name);
                      $employee_username= $employee->user_login;
                      $employee_level   = get_post_meta(get_the_ID(), 'employee_level', true);
                      $date             = $employee->start_date;
                      $serv_safe_certified = $employee->servSafe_certified;
                      $icon_color       = ($serv_safe_certified == 1) ? '#467c3a' : '#504f4f99';
                      $foodhandler_certified = $employee->foodhandler_certified;
                      $ficon_color      = ($foodhandler_certified == 1) ? '#467c3a' : '#504f4f99';
                      $driving_ability  = $employee->driving_ability;
                      $dicon_color      = ($driving_ability == 1) ? '#467c3a' : '#504f4f99';
                      $salary           = $employee->salary;
                      $text             = ($salary == 1) ? 'Hourly' : 'Salary';
                  }

                  $supervisor_id = get_post_meta(get_the_ID(), 'supervisor_id', true);
                  $supervisor    = get_user_by('ID', $supervisor_id);
                  if ($supervisor) {
                      $supervisor_name     = trim($supervisor->first_name . ' ' . $supervisor->last_name);
                      $supervisor_username = $supervisor->user_login;
                  }

                  $store_names = get_store_names_by_supervisor($supervisor_id);
                ?>

                <!-- user box -->
                <div class="dd-user-box" style="width:30%;margin-bottom:20px;height:fit-content;">
                  <div class="dd-user-bottom top-botom single">
                    <div class="dd-user-name">
                      <p class="name"><?php echo !empty($employee_name) ? esc_html($employee_name) : esc_html($employee_username); ?></p>
                      <p class="hired">Hired: <?php echo esc_html($date); ?></p>
                      <p class="store hire"><?php echo esc_html($store_names[0]); ?></p>
                      <p class="supervisor-name"><?php echo !empty($supervisor_name) ? esc_html($supervisor_name) : esc_html($supervisor_username); ?></p>
                    </div>
                    <div class="dd-user-level">
                      <h3><?php echo isset($overall_score) && $overall_score !== '' ? esc_html($overall_score) . '%' : 'No Score'; ?></h3>
                    </div>
                  </div>

                  <div class="dd-user-new-bottom single">
                    <div class="dd-user-certified"><i class="fa-solid fa-certificate fa-2x" style="color: <?php echo esc_attr($icon_color); ?>;"></i></div>
                    <div class="dd-food-handler"><i class="fa-solid fa-id-card-clip fa-2x" style="color: <?php echo esc_attr($ficon_color); ?>;"></i></div>
                    <div class="dd-driving"><i class="fa-solid fa-car fa-2x" style="color: <?php echo esc_attr($dicon_color); ?>;"></i></div>
                    <div class="dd-salary single"><p><?php echo esc_html($text); ?></p></div>
                    <?php if ($evaledit): ?>
                      <div class="action"><a href="/edit-evaluation/?evalId=<?php echo esc_attr($evalId); ?>" style="color:#da261b;font-size:16px;" target="_blank">Edit</a></div>
                    <?php endif; ?>
                  </div>
                </div>
                <!-- user box end -->

                <div class="chart" style="width:70%;margin-bottom:20px;">
                  <div id="curve_chart" style="width:100%;height:500px;"></div>
                </div>
              </section>

              <!-- BIG TABLE (renders correctly for real or test-out) -->
              <div class="dd-user-bottom singleval">
                <div class="excerpt"><!-- wrapper changed to div -->
                  <?php
                    $post_id    = get_the_ID();
                    $is_testout = (string) get_post_meta($post_id, 'test_out', true) === '1'
                              || (string) get_post_meta($post_id, 'evaluation_type', true) === 'testout'
                              || (string) get_post_meta($post_id, 'evaluation', true) === 'test_out';

                    $evaluation_data_html = $is_testout
                      ? $helperFunctions->get_testout_evaluation_html_by_post_id($post_id)
                      : $helperFunctions->get_evaluation_html_by_post_id($post_id);

                    echo isset($evaluation_data_html['data']) ? $evaluation_data_html['data'] : '';
                  ?>
                </div>
              </div>

              <!-- Manager Notes -->
              <div class="mangernotes" style="width:100%;">
                <div class="dd-title" style="margin-top:12px"><h2>Manager Notes</h2></div>
                <div class="dd-user-table" style="margin-top:12px">
                  <?php
                    $evaluation_date = get_the_date('Y-m-d', $evalId);
                    $associatesupervisor_id = get_post_meta($evalId, 'edited_by', true) ?: get_post_meta($evalId,'supervisor_id', true);
                    $supervisor_name_display = $associatesupervisor_id ? get_the_author_meta('display_name', $associatesupervisor_id) : 'Unknown';
                    $manager_notes = get_post_meta($evalId, 'manager_notes', true);

                    if (empty($manager_notes)) {
                        $manager_notes_args = [
                            'post_type'      => 'evaluation',
                            'posts_per_page' => -1,
                            'meta_query'     => [
                                [
                                    'key'     => 'edited_evalution',
                                    'value'   => $evalId,
                                    'compare' => '=',
                                ],
                            ],
                        ];
                        $manger_notes_query = new WP_Query($manager_notes_args);
                        if ($manger_notes_query->have_posts()) {
                            $manger_notes_query->the_post();
                            $found_eval_id   = get_the_ID();
                            $manager_notes   = get_post_meta($found_eval_id, 'manager_notes', true);
                            $evaluation_date = get_the_date('Y-m-d', $found_eval_id);
                            wp_reset_postdata();
                        }
                    }
                  ?>
                  <table border="1" cellpadding="5" cellspacing="0" style="width:100%;border-collapse:collapse;">
                    <thead><tr><th>Date</th><th>Edited By</th><th>Manager Notes</th></tr></thead>
                    <tbody>
                      <tr>
                        <td><?php echo esc_html($evaluation_date); ?></td>
                        <td><?php echo esc_html($supervisor_name_display); ?></td>
                        <td><?php echo wp_kses_post($manager_notes); ?></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
              <!-- /Manager Notes -->
            </div>
          </div>
        </div>

        <!-- Recent Evaluations (label test-out using `test_out`) -->
        <div class="dd-recent-evaluations">
          <div class="dd-sec-head">
            <div class="dd-title"><h2>Recent Evaluations</h2></div>
            <div class="dd-other"></div>
          </div>

          <div class="dd-sec-main">
            <div class="dd-evaluations-container">
              <?php
                $current_employee_id = get_post_meta(get_the_ID(),'associated_employee_id',true);

                $args = [
                    'post_type'      => 'evaluation',
                    'posts_per_page' => 6,
                    'orderby'        => 'date',
                    'order'          => 'DESC',
                    'meta_query'     => [
                        [
                            'key'     => 'associated_employee_id',
                            'value'   => $current_employee_id,
                            'compare' => '='
                        ],
                    ],
                ];
                $evaluations = new WP_Query($args);

                if ($evaluations->have_posts()):
                  while ($evaluations->have_posts()): $evaluations->the_post();
                    $evId                   = get_the_ID();
                    $permalink              = get_permalink($evId);
                    $associated_employee_id = get_post_meta($evId, 'associated_employee_id', true);
                    $overall_score          = get_post_meta($evId, 'overall', true);
                    $employee               = get_user_by('ID', $associated_employee_id);

                    if ($employee) {
                        $employee_name     = trim($employee->first_name . ' ' . $employee->last_name);
                        $employee_username = $employee->user_login;
                        $employee_level    = get_post_meta($evId, 'employee_level', true);
                    }

                    $supervisor_id = get_post_meta($evId, 'supervisor_id', true);
                    $store_names   = get_user_meta($supervisor_id,'store',true);

                    $edited_by_id = get_post_meta($evId, 'edited_by', true);
                    $editedbyname = $edited_by_id ? (get_userdata($edited_by_id)->display_name ?? '') : '';

                    $is_test  = get_post_meta($evId, 'test_out', true) == '1';
                    $badge = $is_test ? ' <span style="font-size:12px;color:#da261b;">(Test Out)</span>' : '';
              ?>
                <div class="dd-evaluation-box">
                  <div class="valuation-list">
                    <div class="uname">
                      <a href="<?php echo esc_url($permalink); ?>">
                        <p class="name recenteval">
                          <?php echo !empty($employee_name) ? esc_html($employee_name) : esc_html($employee_username); ?>
                          <?php echo $badge; ?>
                          <?php if($editedbyname) echo "<br/>( Edited by : " . esc_html($editedbyname) . " )"; ?>
                        </p>
                      </a>
                    </div>
                    <div class="eval-date"><p class="date"><?php echo esc_html(get_the_date('Y-m-d', $evId)); ?></p></div>
                    <div class="ulevel"><a href="<?php echo esc_url($permalink); ?>"><p class="level"><?php echo esc_html($employee_level); ?></p></a></div>
                    <div class="evstore">
                      <a href="<?php echo esc_url($permalink); ?>">
                        <p class="store"><?php echo !empty($store_names) ? esc_html(get_the_title($store_names)) : 'No Store Assigned'; ?></p>
                      </a>
                    </div>
              


<div class="evuscore">
  <a href="<?php echo esc_url($permalink); ?>">
    <p class="evscore">
      <?php 
        if ($is_test) {

            $result = get_post_meta($evId, 'test_result', true);
            $status = get_post_meta($evId, 'evaluation_status', true);
            $agm    = get_post_meta($evId, 'agmstatus', true);

            // ✅ fallback (IMPORTANT)
            if ($status === 'completed' && empty($result)) {
                if ($agm === 'approve') {
                    $result = 'pass';
                } elseif ($agm === 'reject') {
                    $result = 'fail';
                }
            }

            echo esc_html( ucfirst($result ?: 'Pending') );

        } else {
            echo esc_html($overall_score) . '%';
        }
      ?>
    </p>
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
              <?php
                  endwhile; wp_reset_postdata();
                endif;
              ?>
            </div>

            <?php if (in_array('administrator', (array)$current_user->roles) || in_array('area_supervisor', (array)$current_user->roles)): ?>
              <div class="valuationside">
                <div class="dd-title"></div>
                <div class="btn-box">
                  <?php
                    $post_id = get_the_ID();
                    $associated_employee_id = get_post_meta($post_id, 'associated_employee_id', true);
                    if ($associated_employee_id):
                  ?>
                    <a href="<?php echo esc_url(admin_url('user-edit.php?user_id=' . $associated_employee_id)); ?>" class="btnn btnn-black update">Update Level</a>
                  <?php endif; ?>
                </div>
              </div>
            <?php endif; ?>
          </div>

          <div class="dd-sec-footer"></div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php get_footer(); ?>
