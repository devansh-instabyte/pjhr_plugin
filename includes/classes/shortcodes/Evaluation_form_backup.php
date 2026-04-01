<?php

class Evaluation_Form
{

    public function __construct()
    {
        // require_once EEP_FUNCTION_DIR . 'class-helper.php';
        // $this->helperFunctions = new HelperFunctions();
        add_shortcode('evaluation_form', [$this, 'render_form']);
        add_shortcode('editevaluation_form', [$this, 'edit_render_form']);
        add_action('wp_ajax_filter_posts_by_level', [$this, 'filter_posts_by_level']);
        add_action('wp_ajax_nopriv_filter_posts_by_level', [$this, 'filter_posts_by_level']);
        add_action('wp_ajax_save_evaluation_data', [$this, 'save_evaluation_data']);
        add_action('wp_ajax_nopriv_save_evaluation_data', [$this, 'save_evaluation_data']);
        add_action('wp_ajax_edit_evaluation_data', [$this, 'edit_evaluation_data']);
        add_action('wp_ajax_nopriv_edit_evaluation_data', [$this, 'edit_evaluation_data']);
        add_action('wp_ajax_new_evaluation_data', [$this, 'new_evaluation_data']);
        add_action('wp_ajax_nopriv_new_evaluation_data', [$this, 'new_evaluation_data']);
    }
    public static function get_store_ids_by_supervisor($supervisor_id)
    {
        $store_query = new WP_Query([
            'post_type'      => 'store',
            'meta_query'     => [
                [
                    'key'   => '_store_manager',
                    'value' => $supervisor_id,
                    'compare' => '='
                ]
            ],
            'posts_per_page' => -1
        ]);

        $store_ids = [];

        if ($store_query->have_posts()) {
            while ($store_query->have_posts()) {
                $store_query->the_post();
                $store_ids[] = get_the_ID(); // Collect store IDs
            }
            wp_reset_postdata();
        }

        return $store_ids;
    }
    public function render_form()
    {
        ob_start();

        $loginuser = wp_get_current_user();

        if (array_intersect(['manager', 'area_supervisor', 'director', 'administrator'], $loginuser->roles)) {
            $employees = get_users(array(
                'role__in' => array('Subscriber', 'Employee', 'area_supervisor', 'manager'),
                'orderby'  => 'display_name',
                'order'    => 'ASC',
            ));
        } else {
            $employees = get_users(array(
                'role__in' => array('Subscriber', 'Employee'),
                'orderby'  => 'display_name',
                'order'    => 'ASC',
            ));
        }
        $supervisors = get_users(array(
            'role__in' => array('director', 'area_supervisor'),
            'orderby' => 'display_name',
            'order' => 'ASC',
            'number' => -1,
        ));

        $managers = get_users(array(
            'role__in' => array('manager'),
            'orderby' => 'display_name',
            'order' => 'ASC',
            'number' => -1,
        ));

        $current_date = date('Y-m-d');

        $supervisor_id = get_user_meta($loginuser->ID, 'supervisor', true);
        $current_level = get_user_meta($loginuser->ID, 'employee_level', true);
        $start_date    = date('Y-m-d', strtotime(get_user_meta($loginuser->ID, 'start_date', true)));
        $current_date = date('Y-m-d');

        // Get the user data by ID
        $supervisor_data = get_userdata($supervisor_id);
        // Check if the user exists
        if ($supervisor_data) {
            // Get the display name of the user
            $display_name = $supervisor_data->display_name;
        } else {
            $display_name = "Add Display Name";
        }

?>

        <section class="form-custom">
            <div class="loadingdiv">
                <div class="loading"></div>
            </div>

            <div class="x-text-content-text">
                <h1 class="x-text-content-text-primary">Evaluation Form</h1>
            </div>

            <!-- Evaluation Form -->
            <form id="evaluation-form" method="POST">
                <div class="form-step1 steps">
                    <!-- <div class="emp_sign">
                        <label for="emp_sign">Employee Signature</label>
                        <canvas id="employee_signature" width="300" height="100" style="border: 1px solid #000;"></canvas>

                        <p class="sign_text">** I verify the feedback has been reviewed with me. I acknowledge by entering my name it reflects as my signature.</p>
                    </div> -->

                    <?php
                    /** 
                    $current_user = wp_get_current_user();
                    //$allowed_roles = array('manager', 'area_supervisor', 'administrator');
                    $allowed_roles = array('administrator', 'director', 'area_supervisor');
                    if (array_intersect($allowed_roles, $current_user->roles)) {
                    ?>
                        <div class="emp_dropdown">
                            <legend for="emp_dropdown">Select Employee:</legend>
                            <select name="associated_employee_id" id="employees_id">
                                <option value=""><?php esc_html_e('Select Employees', 'employee-evaluation-portal'); ?></option>
                                <?php
                                if (empty($employees)) :
                                    echo '<option value="">' . esc_html__('No employees found.', 'employee-evaluation-portal') . '</option>';
                                else :
                                    foreach ($employees as $employee) :
                                        $full_name = trim($employee->first_name . ' ' . $employee->last_name);
                                        $user_name = $employee->user_login;
                                ?>
                                        <option value="<?php echo esc_attr($employee->ID); ?>" <?php selected($employee->ID, $current_user->ID); ?>>
                                            <?php echo esc_html(!empty($full_name) ? $full_name : $user_name); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                    <?php
                    } else { ?>


                        <div>
                            <input type="hidden" name="associated_employee_id" id="associated_employee_id" value="<?php echo esc_attr(wp_get_current_user()->ID); ?>" />
                        </div>
                    <?php }  **/ ?>
                    <?php
                    if (array_intersect(['assistant_manager'], $loginuser->roles)) {
                    ?><input type="hidden" name="agm" id="agm" value="<?php echo esc_attr($loginuser->ID); ?>" /><?php
                                                                                                                    }
                                                                                                                        ?>
                    <div>
                        <input type="hidden" name="associated_employee_id" id="associated_employee_id" value="<?php echo esc_attr(wp_get_current_user()->ID); ?>" />
                    </div>
                    <div>
                        <legend for="supervisor_id">Supervisor:</legend>
                        <select name="supervisor_id" id="supervisor_id" required disabled>
                            <option value="<?php echo $supervisor_id; ?>"><?php echo $display_name; ?></option>
                        </select>
                        <p class="error-mesage">This field is Required !</p>
                    </div>


                    <div class="strt_date">
                        <legend for="date">Date of Evaluation</legend>
                        <input type="date" name="date" id="date" class="form-control" value="<?php echo $current_date; ?>" min="<?php echo $current_date; ?>" required disabled />
                        <p class="error-mesage">This field is Required !</p>
                    </div>
                    <legend for="training">Training Level:</legend>

                    <div id="taxonomy-radio-buttons">
                        <?php
                        // Get all terms in the 'level' taxonomy
                        $terms = get_terms(array(
                            'taxonomy'   => 'level',
                            'hide_empty' => false,
                        ));

                        // Fetch the current user's employee_level from meta
                        $current_employee_level = get_user_meta(get_current_user_id(), 'employee_level', true);

                        foreach ($terms as $term) {
                            $is_selected = ($term->slug === $current_employee_level); // Check if the term matches the saved employee_level
                            $radio_id = "choice_level_" . esc_attr($term->term_id);

                            echo "<div class='choicediv'>";
                            echo "<input 
        class='gfield-choice-input' 
        name='employee_level' 
        type='radio' 
        value='" . esc_attr($term->slug) . "' 
        id='" . esc_attr($radio_id) . "' 
        " . ($is_selected ? 'checked="checked"' : 'disabled="disabled"') . " />";
                            echo "<label for='" . esc_attr($radio_id) . "' style='" . (!$is_selected ? 'opacity:0.5; cursor:not-allowed;' : '') . "'>" . esc_html($term->name) . "</label>";
                            echo "</div>";
                        }
                        ?>
                    </div>



                    <div class="testing-opt radio-main">
                        <legend for="test_out">Are You Testing Out?</legend>
                        <div class="choicediv">
                            <input type="radio" class="form-control" name="test_out" id="test_out_yes" value="1" checked required />
                            <label for="test_out_yes">Yes</label>
                        </div>
                        <div class="choicediv">
                            <input type="radio" class="form-control" name="test_out" id="test_out_no" value="0" required />
                            <label for="test_out_no">No</label>
                        </div>
                        <p class="error-mesage">This field is Required !</p>
                    </div>
                </div>

                <div class="form-step2 steps" style="display:none">
                    <div class="entry-level">
                        <div id="entry-level"></div>
                    </div>
                    <div class="question-array">
                        <div class="Knowledge-Based">
                            <h3>Knowledge-Based Evaluation Criteria</h3>
                            <div id="questions-knowledge"></div>
                        </div>
                        <div class="Leadership-Based">
                            <h3>Leadership-Based Evaluation Criteria</h3>
                            <div id="questions-leadership"></div>
                        </div>
                        <div class="Next-Level">
                            <h3>Next Level Development</h3>
                            <div id="questions-next"></div>
                        </div>
                    </div>
                </div>
                <div class="form-step3 steps" style="display:none">
                    <div class="emp_notes">
                        <label for="emp_notes">Employee Notes</label>
                        <textarea col="5" name="emp_notes" value=""></textarea>
                    </div>
                    <div class="emp_sign">
                        <label for="emp_sign">Employee Signature</label>
                        <canvas id="employee_signature" width="300" height="100" style="border: 1px solid #000;"></canvas>

                        <p class="sign_text">** I verify the feedback has been reviewed with me. I acknowledge by entering my name it reflects as my signature.</p>
                    </div>
                    <!-- <div>
                        <label for="eval_sign">Evaluator Signature</label>
                        <canvas id="evaluator_signature" width="300" height="100" style="border: 1px solid #000;"></canvas>

                        <p class="sign_text">** I verify the feedback has been reviewed with me. I acknowledge by entering my name it reflects as my signature.</p>
                    </div> -->
                    <div>
                        <input type="hidden" name="employee_signature" />
                        <input type="hidden" name="evaluator_signature" />
                    </div>
                </div>


                <div class="formbtn">
                    <input type="button" id="prev_button" class="btnn btnn-black" value="Previous" style="display:none;">
                    <input type="button" id="next_button" class="btnn btnn-black" value="Next" style="display:none;">
                    <input type="submit" id="submit" class="btnn btnn-black" value="Submit" style="display:none;">
                </div>

                <div class="form-step4 steps" style="display:none">
                    <div class="thanks_content">
                        <h3>Evaluation Submission Successful!</h3>
                        <?php
                        if (array_intersect(['assistant_manager'], $loginuser->roles)) {
                        ?> <p>
                                Thanks for completing Your Evaluation. Score pending until GM review. Final score will be posted after GM sign off
                                <a href="<?php echo home_url(); ?>" style="color:rgb(255, 0, 0); text-decoration: underline;">dashboard</a>.
                            </p>
                        <?php
                        } else { ?>

                            <p>
                                Thanks for completing Your Evaluation. Your score will be reflected on your
                                <a href="<?php echo home_url(); ?>" style="color:rgb(255, 0, 0); text-decoration: underline;">dashboard</a>.
                            </p>
                        <?php } ?>
                    </div>
                </div>

            </form>
        </section>
        <?php
        return ob_get_clean();
    }


    public function edit_render_form()
    {
        ob_start();
        $loginuser = wp_get_current_user();
        if (!array_intersect(['manager', 'area_supervisor', 'director', 'administrator'], $loginuser->roles)) {
            wp_redirect(home_url('/'), 302);
            exit; // Stop further execution
        }

        $supervisors = get_users(array(
            'role__in' => array('administrator', 'director', 'area_supervisor'),
            'orderby'  => 'display_name',
            'order'    => 'ASC',
            'number'   => -1,
        ));
        $managers = get_users(array(
            'role__in' => array('manager'),
            'orderby' => 'display_name',
            'order' => 'ASC',
            'number' => -1,
        ));


        if (array_intersect(['manager', 'area_supervisor', 'director', 'administrator'], $loginuser->roles)) {
            $employees = get_users(array(
                'role__in' => array('Subscriber', 'Employee', 'area_supervisor', 'manager'),
                'orderby'  => 'display_name',
                'order'    => 'ASC',
            ));
        } else {
            $employees = get_users(array(
                'role__in' => array('Subscriber', 'Employee'),
                'orderby'  => 'display_name',
                'order'    => 'ASC',
            ));
        }


        $evalId = isset($_GET['evalId']) ? sanitize_text_field($_GET['evalId']) : null;
        $args = [
            'post_type' => 'evaluation',
            'p'         => $evalId,
        ];
        $query = new WP_Query($args);

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();

                $post_id       = get_the_ID();
                $associated_emp = get_post_meta($post_id, 'associated_employee_id', true);
                $test_out       = get_post_meta($post_id, 'test_out', true);
                $supervisor_id  = get_post_meta($post_id, 'supervisor_id', true);
                $date           = get_post_meta($post_id, 'evaluation_date', true);
                $evalautor_sign  = get_post_meta($post_id, 'evaluator_signature_image', true);
                $decodedHtml    = urldecode(get_post_meta($post_id, 'stepTwoHtml', true));
                $agm = get_post_meta($post_id, 'agmstatus', true) || '';
                // Get the user data by ID
                $supervisor_data = get_userdata($supervisor_id);

                // Check if the user exists
                if ($supervisor_data) {
                    // Get the display name of the user
                    $display_name = $supervisor_data->display_name;
                } else {
                    $display_name = "Add Display Name";
                }

        ?>

                <!-- HTML Form Section -->
                <section class="form-custom">
                    <div class="loadingdiv">
                        <div class="loading"></div>
                    </div>

                    <div class="x-text-content-text">
                        <h1 class="x-text-content-text-primary">Edit Evaluation Form</h1>
                    </div>

                    <!-- Edit Evaluation Form -->
                    <form id="updateevaluation-form" method="POST">
                        <input type="hidden" value="<?php echo $evalId; ?>" name="evaluation_id">
                        <div class="form-step1 editform-step1 stepsedit">
                            <?php /**
                            <div class="emp_dropdown">
                                <legend for="emp_dropdown">Select Employee:</legend>
                                <select name="associated_employee_id" id="employees_id">
                                    <option value=""><?php esc_html_e('Select Employees', 'employee-evaluation-portal'); ?></option>
                                    <?php
                                    if (empty($employees)) :
                                        echo '<option value="">' . esc_html__('No employees found.', 'employee-evaluation-portal') . '</option>';
                                    else :
                                        foreach ($employees as $employee) :
                                            $full_name = trim($employee->first_name . ' ' . $employee->last_name);
                                            $user_name = $employee->user_login;
                                    ?>
                                            <option value="<?php echo esc_attr($employee->ID); ?>" <?php selected($employee->ID, $associated_emp); ?>>
                                                <?php echo esc_html(!empty($full_name) ? $full_name : $user_name); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <?php **/ ?>
                            <div>
                                <input type="hidden" name="associated_employee_id" id="associated_employee_id" value="<?php echo $associated_emp; ?>" />
                                <input type="hidden" name="employee_level" id="employee_level" value="<?php echo esc_attr(get_post_meta($evalId, 'employee_level', true)); ?>" />

                            </div>
                            <div>

                                <?php
                                $user = get_user_by('id', $associated_emp);
                                // Check if the associated employee ID is valid
                                if ($associated_emp) {
                                    if ($user) {
                                        $user_roles = $user->roles;
                                        if (in_array('employee', $user_roles)) {
                                            echo '<legend for="supervisor_id">General Manager:</legend>';
                                        } elseif (in_array('manager', $user_roles)) {
                                            echo '<legend for="supervisor_id">Supervisor:</legend>';
                                        }
                                    }
                                }

                                ?>


                                <select name="supervisor_id" id="supervisor_id" required disabled>
                                    <option value="<?php echo $supervisor_id; ?>"><?php echo $display_name; ?></option>
                                </select>
                                <p class="error-mesage">This field is required !</p>
                            </div>

                            <div class="strt_date">
                                <legend for="date">Date of Evaluation:</legend>
                                <input type="date" name="date" id="date" class="form-control" value="<?php echo esc_attr($date); ?>" required disabled />
                                <p class="error-mesage">This field is required.</p>
                            </div>
                            <div class="testing-opt radio-main">
                                <legend for="test_out">Are You Testing Out?</legend>
                                <div class="choicediv">
                                    <input type="radio" class="form-control" name="test_out" id="test_out_yes" value="1" <?php checked($test_out, '1'); ?> required />
                                    <label for="test_out_yes">Yes</label>
                                </div>
                                <div class="choicediv">
                                    <input type="radio" class="form-control" name="test_out" id="test_out_no" value="0" <?php checked($test_out, '0'); ?> required />
                                    <label for="test_out_no">No</label>
                                </div>
                                <p class="error-mesage">This field is required.</p>
                            </div>
                        </div>


                        <div class="form-step2 editform-step2 stepsedit" style="display:none">
                            <?php $pattern = '/<div[^>]*>\s*(<label for="eval_sign"[^>]*>.*?<\/label>.*?)<\/div>/s';

                            $cleanedHtml = preg_replace($pattern, '', $decodedHtml);
                            echo $cleanedHtml;
                            ?>
                        </div>

                        <div class="form-step3 editform-step3 stepsedit" style="display:none">
                            <div class="emp_notes">
                                <label for="emp_notes">Employee Notes</label>
                                <textarea col="5" name="emp_notes" value=""><?php echo esc_attr(get_post_meta($evalId, 'emp_notes', true)); ?></textarea>
                            </div>
                            <?php

                            if ($loginuser) {
                                $user_roles = $loginuser->roles;
                                if (in_array('manager', $user_roles)) { ?>
                                    <div class="manager_notes">
                                        <label for="manager_notes">Manager Notes</label>
                                        <textarea col="5" name="manager_notes" value=""><?php echo esc_attr(get_post_meta($evalId, 'manager_notes', true)); ?></textarea>
                                    </div>

                                <?php   }
                            }

                            if (empty($evalautor_sign)) {
                                ?>
                                <div>
                                    <label for="eval_sign">Evaluator Signature</label>
                                    <canvas id="evaluator_signature" width="300" height="100" style="border: 1px solid #000;"></canvas>

                                    <p class="sign_text">** I verify the feedback has been reviewed with me. I acknowledge by entering my name it reflects as my signature.</p>
                                    <input type="hidden" name="evaluator_signature" id="evaluator_signature_input" required />
                                    <p class="error-mesage">This field is required.</p>
                                </div>
                            <?php } ?>

                        </div>

                        <div class="formbtn">
                            <input type="button" id="editprev_button" class="btnn btnn-black" value="Previous">
                            <input type="button" id="editnext_button" class="btnn btnn-black" value="Next">
                            <input type="submit" id="update" class="btnn btnn-black" value="Update" style="display:none">
                        </div>
                        <div class="form-step4 editform-step4 " style="display:none">
                            <div class="thanks_content">
                                <h3>Evaluation Updation Successful!</h3>
                                <p>
                                    Thank you for submitting your evaluation. The revised score has been saved and will be reflected on the
                                    <a href="<?php echo home_url(); ?>" style="color:rgb(255, 0, 0); text-decoration: underline;">dashboard</a>.
                                </p>
                            </div>
                        </div>
                    </form>
                </section>

<?php
            }
            wp_reset_postdata();
        }

        return ob_get_clean();
    }


    function save_evaluation_data()
    {
        $associated_emp = sanitize_text_field($_POST['associated_employee_id'] ?? '');
        $agm = sanitize_text_field($_POST['agm'] ?? '');
        $training_level = sanitize_text_field($_POST['employee_level'] ?? '');
        $test_out       = sanitize_text_field($_POST['test_out'] ?? '');
        $supervisor_id  = sanitize_text_field($_POST['supervisor_id'] ?? '');
        $date           = sanitize_text_field($_POST['date'] ?? '');
        $employee_sign  = sanitize_text_field($_POST['employee_signature'] ?? '');
        $evalautor_sign = sanitize_text_field($_POST['evaluator_signature'] ?? '');
        $skillscore =     sanitize_text_field($_POST['skillscore'] ?? '');
        $leaderscore =     sanitize_text_field($_POST['leadershipscore'] ?? '');
        $overall =     sanitize_text_field($_POST['overallscore'] ?? '');
        $encodedHtml = $_POST['stepTwoHtml'] ?? '';
        $options_array  = isset($_POST['optionsArray']) ? json_decode(stripslashes($_POST['optionsArray']), true) : [];
        $emp_notes = sanitize_text_field($_POST['emp_notes'] ?? '');
        $user_level = get_user_meta($associated_emp, 'employee_level', true); // Fetch user level
        $current_date = current_time('Y-m-d');
        $exp_eval_date = null;
        $next_evaluation_date = null;
        $args = array(
            'post_type'      => 'evaluation',
            'post_status'    => 'publish',
            'meta_query'     => array(
                array(
                    'key'     => 'associated_employee_id',
                    'value'   => $associated_emp,
                    'compare' => '='
                )
            ),
            'orderby'        => 'date', // Order by publish date
            'order'          => 'DESC', // Get the latest post first
            'posts_per_page' => 1 // Retrieve only the most recent post
        );

        $query = new WP_Query($args);
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $exp_eval_date = get_post_meta(get_the_ID(), 'exp_eval_date', true);
            }
        }

        wp_reset_postdata();

        if (!$exp_eval_date) {
            // If no previous evaluation, set date based on user level
            if ($user_level == 'entry') {
                $next_evaluation_date = date('Y-m-d', strtotime($current_date . ' +7 days'));
            } elseif (in_array($user_level, array('l1'))) {
                $next_evaluation_date = date('Y-m-d', strtotime($current_date . ' +14 days'));
            } elseif (in_array($user_level, array('l2', 'l3', 'gm', 'as'))) {
                $next_evaluation_date = date('Y-m-d', strtotime($current_date . ' +1 month'));
            }
        } else {
            // If a previous evaluation exists, calculate next based on the last evaluation date
            if ($user_level == 'entry') {
                $next_evaluation_date = date('Y-m-d', strtotime($exp_eval_date . ' +7 days'));
            } elseif (in_array($user_level, array('l1', 'l2', 'l3'))) {
                $next_evaluation_date = date('Y-m-d', strtotime($exp_eval_date . ' +1 month'));
            }
        }




        if (empty($supervisor_id) || empty($date) || empty($associated_emp)) {
            wp_send_json_error(['message' => 'Required fields are missing.']);
            return;
        }

        $user = get_userdata((int) $associated_emp);

        // $get_store = $this->get_store_ids_by_supervisor($supervisor_id);
        // $get_store = get_user_meta($supervisor_id, 'store', true);
        if (!empty($training_level)) {
            update_user_meta($associated_emp, 'employee_level', $training_level);
        }
        if (!empty($supervisor_id)) {
            update_user_meta($associated_emp, 'supervisor', $supervisor_id);
        }

        // if (!empty($get_store)) {
        //     update_user_meta($associated_emp, 'store', $get_store);
        // }
        // else {
        //     wp_send_json_error(['message' => 'No stores found for the supervisor.']);
        //     return;
        // }

        $post_id = wp_insert_post([
            'post_type'   => 'evaluation',
            'post_status' => 'publish',
            'post_title'  => $user->user_login,
        ]);

        if ($post_id) {
            update_post_meta($post_id, 'associated_employee_id', $associated_emp);
            update_post_meta($post_id, 'supervisor_id', $supervisor_id);
            update_post_meta($post_id, 'evaluation_date', $date);
            update_post_meta($post_id, 'employee_level', $training_level);
            update_post_meta($post_id, 'test_out', $test_out);
            update_post_meta($post_id, 'skills_score', $skillscore);
            update_post_meta($post_id, 'leadership_score', $leaderscore);
            update_post_meta($post_id, 'stepTwoHtml', $encodedHtml);
            update_post_meta($post_id, 'overall', $overall);
            update_post_meta($post_id, 'emp_notes', $emp_notes);
            update_post_meta($post_id, 'exp_eval_date', $next_evaluation_date);
            if (!empty($agm)) {
                update_post_meta($post_id, 'agmstatus', "pennding");
            }

            if (!empty($employee_sign)) {
                $employee_sign = str_replace(['data:image/png;base64,', ' '], ['', '+'], $employee_sign);
                $employee_data = base64_decode($employee_sign);

                if ($employee_data !== false) {
                    $upload_dir = wp_upload_dir();
                    $employee_file = $upload_dir['basedir'] . '/signatures/employee_signature_' . $post_id . '.png';
                    wp_mkdir_p(dirname($employee_file));
                    if (file_put_contents($employee_file, $employee_data)) {
                        update_post_meta($post_id, 'supervisor_signature_image', $upload_dir['baseurl'] . '/signatures/employee_signature_' . $post_id . '.png');
                    } else {
                        wp_send_json_error(['message' => 'Failed to save employee signature image.']);
                        return;
                    }
                } else {
                    wp_send_json_error(['message' => 'Invalid employee signature data.']);
                    return;
                }
            }
            if (!empty($evalautor_sign)) {
                $evalautor_sign = str_replace(['data:image/png;base64,', ' '], ['', '+'], $evalautor_sign);
                $evaluator_data = base64_decode($evalautor_sign);

                if ($evaluator_data !== false) {
                    $upload_dir = wp_upload_dir();
                    $evaluator_file = $upload_dir['basedir'] . '/signatures/evaluator_signature_' . $post_id . '.png';
                    wp_mkdir_p(dirname($evaluator_file));
                    if (file_put_contents($evaluator_file, $evaluator_data)) {
                        update_post_meta($post_id, 'evaluator_signature_image', $upload_dir['baseurl'] . '/signatures/evaluator_signature_' . $post_id . '.png');
                    } else {
                        wp_send_json_error(['message' => 'Failed to save evaluator signature image.']);
                        return;
                    }
                } else {
                    wp_send_json_error(['message' => 'Invalid evaluator signature data.']);
                    return;
                }
            }
            $current_date = date('Y-m-d');
            $table_html = '<table border="1" cellpadding="5" cellspacing="0" style="width:100%; border-collapse:collapse;">';
            $table_html .= '<thead><tr><th>Evaluation Criteria</th><th>' . $current_date . '</th></tr></thead><tbody>';

            foreach ($options_array as $option) {
                $name = sanitize_text_field($option['name']);
                $label = sanitize_text_field($option['label']);
                $table_html .= '<tr>';
                $table_html .= '<td><strong>' . esc_html($name) . '</strong></td>';
                $table_html .= '<td>' . esc_html($label) . '</td>';
                $table_html .= '</tr>';
            }

            $table_html .= '</tbody></table>';
            wp_update_post([
                'ID'           => $post_id,
                'post_content' => $table_html,
            ]);
            $user = get_userdata($associated_emp);
            if ($user && in_array('assistant_manager', (array) $user->roles)) {
                do_action('pjhr_eval_submitted', $associated_emp);
            }
            wp_send_json_success(['message' => 'Data saved successfully.']);
        } else {
            wp_send_json_error(['message' => 'Failed to save data.']);
        }
    }

    function edit_evaluation_data()
    {
        // Get and sanitize input data
        $post_id        = isset($_POST['evaluation_id']) ? intval($_POST['evaluation_id']) : null;
        $associated_emp = sanitize_text_field($_POST['associated_employee_id'] ?? '');
        $test_out       = sanitize_text_field($_POST['test_out'] ?? '');
        $supervisor_id  = sanitize_text_field($_POST['supervisor_id'] ?? '');
        $date           = sanitize_text_field($_POST['date'] ?? '');
        $skillscore     = sanitize_text_field($_POST['skillscore'] ?? '');
        $leaderscore =     sanitize_text_field($_POST['leadershipscore'] ?? '');
        $overall =     sanitize_text_field($_POST['overallscore'] ?? '');
        $encodedHtml    = $_POST['stepTwoHtml'] ?? '';
        $options_array  = isset($_POST['optionsArray']) ? json_decode(stripslashes($_POST['optionsArray']), true) : [];
        $evalautor_sign = sanitize_text_field($_POST['evaluator_signature'] ?? '');

        // Check for required fields
        if (empty($post_id) || empty($supervisor_id) || empty($date) || empty($associated_emp)) {
            wp_send_json_error(['message' => 'Required fields are missing.']);
            return;
        }

        // Check if the post exists
        $existing_post = get_post($post_id);
        if (!$existing_post || $existing_post->post_type !== 'evaluation') {
            wp_send_json_error(['message' => 'Evaluation not found.']);
            return;
        }

        $post_publish_date = date('Y-m-d', strtotime($existing_post->post_date));

        // Update post data
        wp_update_post([
            'ID'         => $post_id,
            'post_title' => $existing_post->post_title,
        ]);

        // Update post metadata
        update_post_meta($post_id, 'associated_employee_id', $associated_emp);
        update_post_meta($post_id, 'supervisor_id', $supervisor_id);
        update_post_meta($post_id, 'evaluation_date', $date);
        update_post_meta($post_id, 'test_out', $test_out);
        update_post_meta($post_id, 'skills_score', $skillscore);
        update_post_meta($post_id, 'leadership_score', $leaderscore);
        update_post_meta($post_id, 'stepTwoHtml', $encodedHtml);
        update_post_meta($post_id, 'overall', $overall);
        if (!empty($evalautor_sign)) {
            $evalautor_sign = str_replace(['data:image/png;base64,', ' '], ['', '+'], $evalautor_sign);
            $evaluator_data = base64_decode($evalautor_sign);

            if ($evaluator_data !== false) {
                $upload_dir = wp_upload_dir();
                $evaluator_file = $upload_dir['basedir'] . '/signatures/evaluator_signature_' . $post_id . '.png';
                wp_mkdir_p(dirname($evaluator_file));
                if (file_put_contents($evaluator_file, $evaluator_data)) {
                    update_post_meta($post_id, 'evaluator_signature_image', $upload_dir['baseurl'] . '/signatures/evaluator_signature_' . $post_id . '.png');
                    update_post_meta($post_id, 'agmstatus', "approve");
                } else {
                    wp_send_json_error(['message' => 'Failed to save evaluator signature image.']);
                    return;
                }
            } else {
                wp_send_json_error(['message' => 'Invalid evaluator signature data.']);
                return;
            }
        }


        // Generate table HTML from options array
        $table_html = '<table border="1" cellpadding="5" cellspacing="0" style="width:100%; border-collapse:collapse;">';
        $table_html .= '<thead><tr><th>Evaluation Criteria</th><th>' . $post_publish_date . '</th></tr></thead><tbody>';

        foreach ($options_array as $option) {
            $name = sanitize_text_field($option['name']);
            $label = sanitize_text_field($option['label']);
            $table_html .= '<tr>';
            $table_html .= '<td><strong>' . esc_html($name) . '</strong></td>';
            $table_html .= '<td>' . esc_html($label) . '</td>';
            $table_html .= '</tr>';
        }

        $table_html .= '</tbody></table>';

        // Update post content with the table
        wp_update_post([
            'ID'           => $post_id,
            'post_content' => $table_html,
        ]);

        // Send success response
        wp_send_json_success(['message' => 'Evaluation updated successfully.']);
    }


    function filter_posts_by_level()
    {
        $level = isset($_POST['level']) ? sanitize_text_field($_POST['level']) : '';
        $test_out_flag = isset($_POST['test_out']) ? sanitize_text_field($_POST['test_out']) : '0';
        if (!$level) {
            wp_send_json_error('Invalid level selected.');
        }
        $criteria_slugs = array(
            'knowledge' => 'knowledge-based-evaluation',
            'leadership' => 'leadership-based-evaluation',
            'next' => 'next-level-development',
        );
        $output = array();
        foreach ($criteria_slugs as $key => $slug) {
            $args = array(
                'post_type'      => 'questions',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'tax_query'      => array(
                    'relation' => 'AND',
                    array(
                        'taxonomy' => 'level',
                        'field'    => 'slug',
                        'terms'    => $level,
                    ),
                    array(
                        'taxonomy' => 'criteria',
                        'field'    => 'slug',
                        'terms'    => $slug,
                    ),
                ),
            );

            //  Add meta query if test_out is enabled
            if ($test_out_flag === '1') {
                $args['meta_query'] = [
                    [
                        'key'     => '_test_out_checkbox',
                        'value'   => '1',
                        'compare' => '=',
                    ]
                ];
            }

            $posts = get_posts($args);
            $output[$key] = '';

            if ($slug === 'knowledge-based-evaluation') {
                $option_slug = "knowledge";
            } elseif ($slug === 'leadership-based-evaluation') {
                $option_slug = "leadership";
            } else {
                $option_slug = "next";
            }
            if ($posts) {
                foreach ($posts as $post) {
                    $output[$key] .= "<div class='question-item radio-main'>";
                    $output[$key] .= "<legend>" . esc_html($post->post_title) . "</legend>";
                    if (have_rows('value', $post->ID)) {
                        $output[$key] .= "<div class='radio-options'>";
                        while (have_rows('value', $post->ID)) {
                            the_row();
                            $label = get_sub_field('label');
                            $value = get_sub_field('value');
                            $output[$key] .= "<div class='choicediv'>";
                            $output[$key] .= "<input type='radio' name='{$option_slug}_{$post->ID}' value='" . esc_attr($value) . "' id='option_{$post->ID}_{$value}' data-title='" . esc_attr($post->post_title) . "' data-label='" . esc_attr($label) . "' required/>";
                            $output[$key] .= "<label for='{$option_slug}_{$post->ID}_{$value}'>" . esc_html($label) . "</label>";;
                            $output[$key] .= "</div>";
                        }
                        $output[$key] .= "<div class='merchent_notes'>";
                        $output[$key] .= "<label for='{$option_slug}_notes_{$post->ID}'>Note</label>";
                        $output[$key] .= "<input type='text' name='{$option_slug}_notes_{$post->ID}' id='notes_{$post->ID}_{$value}' value=' '>";
                        $output[$key] .= "</div>";
                        $output[$key] .= "</div>";
                    } else {
                        $output[$key] .= "<p>No options available for this question.</p>";
                    }
                    $output[$key] .= "<p>" . esc_html($post->post_content) . "</p>";
                    $output[$key] .= "<p class='error-mesage'>This field is Required !</p></div>";
                }
            } else {
                $output[$key] = "<p>No posts found for " . esc_html($slug) . ".</p>";
            }
        }
        wp_send_json_success(json_encode($output));
    }


    // custom  function for new entry if top level role edit this
    function new_evaluation_data()
    {


        if (!empty($_POST['evaluation_id'])) {
            $post_id        = intval($_POST['evaluation_id']);

            $existing_post  = get_post($post_id);
            if (!$existing_post || $existing_post->post_type !== 'evaluation') {
                wp_send_json_error(['message' => 'Invalid evaluation ID.']);
                return;
            }

            // Extract data from the form
            $associated_emp = sanitize_text_field($_POST['associated_employee_id'] ?? '');
            $test_out       = sanitize_text_field($_POST['test_out'] ?? '');
            $supervisor_id  = sanitize_text_field($_POST['supervisor_id'] ?? '');
            $date           = sanitize_text_field($_POST['date'] ?? '');
            $skillscore     = sanitize_text_field($_POST['skillscore'] ?? '');
            $leaderscore    = sanitize_text_field($_POST['leadershipscore'] ?? '');
            $overall        = sanitize_text_field($_POST['overallscore'] ?? '');
            $encodedHtml    = $_POST['stepTwoHtml'] ?? '';
            $options_array  = isset($_POST['optionsArray']) ? json_decode(stripslashes($_POST['optionsArray']), true) : [];
            $evalautor_sign = sanitize_text_field($_POST['evaluator_signature'] ?? '');
            $training_level = sanitize_text_field($_POST['employee_level'] ?? '');
            $agm            = sanitize_text_field($_POST['agm'] ?? '');
            $emp_notes = sanitize_text_field($_POST['emp_notes'] ?? '');
            $manager_notes = sanitize_text_field($_POST['manager_notes'] ?? '');


            if (!empty($evalautor_sign)) {
                $new_post_id = wp_insert_post([
                    'post_type'   => 'evaluation',
                    'post_status' => 'publish',
                    'post_title'  => $existing_post->post_title,
                ]);
            } else {
                $new_post_id = $post_id;
            }

            if (!$new_post_id) {
                wp_send_json_error(['message' => 'Failed to create a new evaluation entry.']);
                return;
            }

            // Copy all meta data from the original post
            $original_meta = get_post_meta($post_id);
            foreach ($original_meta as $key => $values) {
                update_post_meta($new_post_id, $key, maybe_unserialize($values[0]));
            }

            // Update new values
            // update old valuation status
            if (!empty($evalautor_sign)) {
                update_post_meta($post_id, 'agmstatus', "approve");
                add_post_meta($new_post_id, 'edited_by', $supervisor_id, true);
                add_post_meta($new_post_id, 'edited_evalution', $post_id, true);
                $exp_eval_date = get_post_meta($post_id, 'exp_eval_date', true);
                add_post_meta($new_post_id, 'exp_eval_date', $exp_eval_date, true);
            }
            update_post_meta($new_post_id, 'associated_employee_id', $associated_emp);
            update_post_meta($new_post_id, 'supervisor_id', $supervisor_id);
            update_post_meta($new_post_id, 'evaluation_date', $date);
            update_post_meta($new_post_id, 'employee_level', $training_level);
            update_post_meta($new_post_id, 'test_out', $test_out);
            update_post_meta($new_post_id, 'skills_score', $skillscore);
            update_post_meta($new_post_id, 'leadership_score', $leaderscore);
            update_post_meta($new_post_id, 'stepTwoHtml', $encodedHtml);
            update_post_meta($new_post_id, 'overall', $overall);
            update_post_meta($new_post_id, 'emp_notes', $emp_notes);
            update_post_meta($new_post_id, 'manager_notes', $manager_notes);

            if (!empty($agm)) {
                update_post_meta($new_post_id, 'agmstatus', "pending");
            }



            if (empty($new_post_id) || empty($supervisor_id) || empty($post_id)) {
            }



            // Save Evaluator Signature
            if (!empty($evalautor_sign)) {
                $evalautor_sign = str_replace(['data:image/png;base64,', ' '], ['', '+'], $evalautor_sign);
                $evaluator_data = base64_decode($evalautor_sign);

                if ($evaluator_data !== false) {
                    $upload_dir = wp_upload_dir();
                    $evaluator_file = $upload_dir['basedir'] . '/signatures/evaluator_signature_' . $new_post_id . '.png';
                    wp_mkdir_p(dirname($evaluator_file));
                    if (file_put_contents($evaluator_file, $evaluator_data)) {
                        // UPDATE OLD POST SIGN
                        update_post_meta($post_id, 'evaluator_signature_image', $upload_dir['baseurl'] . '/signatures/evaluator_signature_' . $new_post_id . '.png');
                        // UPDATE NEW POST SIGN
                        update_post_meta($new_post_id, 'evaluator_signature_image', $upload_dir['baseurl'] . '/signatures/evaluator_signature_' . $new_post_id . '.png');
                        update_post_meta($new_post_id, 'agmstatus', "approve");
                    } else {
                        error_log("Failed to save evaluator signature image.");
                    }
                } else {
                    error_log("Invalid evaluator signature data.");
                }
            }

            // Save Evaluation Data as Table
            $current_date = date('Y-m-d');
            $table_html = '<table border="1" cellpadding="5" cellspacing="0" style="width:100%; border-collapse:collapse;">';
            $table_html .= '<thead><tr><th>Evaluation Criteria</th><th>' . $current_date . '</th></tr></thead><tbody>';

            foreach ($options_array as $option) {
                $name  = sanitize_text_field($option['name']);
                $label = sanitize_text_field($option['label']);
                $table_html .= '<tr>';
                $table_html .= '<td><strong>' . esc_html($name) . '</strong></td>';
                $table_html .= '<td>' . esc_html($label) . '</td>';
                $table_html .= '</tr>';
            }

            $table_html .= '</tbody></table>';
            wp_update_post([
                'ID'           => $new_post_id,
                'post_content' => $table_html,
            ]);


            wp_send_json_success(['message' => 'Evaluation updated successfully.']);
        } else {

            wp_send_json_error(['message' => 'Evaluation ID is missing.']);
        }
    }
}
if (class_exists('Evaluation_Form')) {
    new Evaluation_Form();
}
?>