<?php
/**
 * Evaluation Form (full)
 */
class Evaluation_Form {
    protected $emily_email;
    protected $cindy_email;
    protected $sierra_email;

    public function __construct(){

    add_action('init', function () {
    if (!session_id()) {
        session_start();
    }
});
        // Shortcodes
        add_shortcode('evaluation_form',          [$this, 'render_form']);
        add_shortcode('editevaluation_form',      [$this, 'edit_render_form']);
        add_shortcode('approval_evaluation_form', [$this, 'approval_render_form']);

        // AJAX: questions
        add_action('wp_ajax_filter_posts_by_level',        [$this, 'filter_posts_by_level']);
        add_action('wp_ajax_nopriv_filter_posts_by_level', [$this, 'filter_posts_by_level']);

        // AJAX: create / edit / clone-for-approval / approve
        add_action('wp_ajax_save_evaluation_data',         [$this, 'save_evaluation_data']);
        add_action('wp_ajax_nopriv_save_evaluation_data',  [$this, 'save_evaluation_data']);

        add_action('wp_ajax_edit_evaluation_data',         [$this, 'edit_evaluation_data']);
        add_action('wp_ajax_nopriv_edit_evaluation_data',  [$this, 'edit_evaluation_data']);

        add_action('wp_ajax_new_evaluation_data',          [$this, 'new_evaluation_data']);
        add_action('wp_ajax_nopriv_new_evaluation_data',   [$this, 'new_evaluation_data']);

        add_action('wp_ajax_approval_evaluation_data',        [$this, 'approval_evaluation_data']);
        add_action('wp_ajax_nopriv_approval_evaluation_data', [$this, 'approval_evaluation_data']);

        // Test-out password verify
        add_action('wp_ajax_eep_validate_test_out_pwd',        [$this, 'eep_validate_test_out_pwd']);
        add_action('wp_ajax_nopriv_eep_validate_test_out_pwd', [$this, 'eep_validate_test_out_pwd']);

        add_action('init', [$this, 'set_approved_email']);
    }

    public function set_approved_email() {
        $this->emily_email  = ($u = get_userdata(3))  ? $u->user_email : '';
        $this->cindy_email  = ($u = get_userdata(88)) ? $u->user_email : '';
        $this->sierra_email = ($u = get_userdata(91)) ? $u->user_email : '';
    }

    // public function eep_validate_test_out_pwd(){
    //     $pwd = isset($_POST['password']) ? (string) $_POST['password'] : '';
    //     // If constant isn't defined, deny by default
    //     if (!defined('EEP_TEST_OUT_PASSWORD')) {
    //         wp_send_json_error(['message'=>'Password not configured'], 500);
    //     }
    //     $ok = function_exists('hash_equals') ? hash_equals(EEP_TEST_OUT_PASSWORD, $pwd) : (EEP_TEST_OUT_PASSWORD === $pwd);
    //     if ($ok) wp_send_json_success(['message'=>'OK']);
    //     wp_send_json_error(['message'=>'Incorrect password'], 403);
    // }

//     public function eep_validate_test_out_pwd(){
//     $pwd = isset($_POST['password']) ? (string) $_POST['password'] : '';

//     $opts = get_option('evaluation_notifications_settings', []);
//     $saved_pwd = $opts['test_out_password'] ?? '';

//     if (empty($saved_pwd)) {
//         wp_send_json_error(['message'=>'Test-Out password not set by admin'], 500);
//     }

//     if (function_exists('hash_equals')) {
//         $ok = hash_equals($saved_pwd, $pwd);
//     } else {
//         $ok = ($saved_pwd === $pwd);
//     }

//     if ($ok) {
//         $_SESSION['eep_view_pwd_ok'] = true;
//         wp_send_json_success(['message'=>'OK']);
//     }

//     wp_send_json_error(['message'=>'Incorrect password'], 403);
// }


public function eep_validate_test_out_pwd(){

    if (!isset($_POST['password'])) {
        wp_send_json_error(['message'=>'No password'], 400);
    }

    $pwd = sanitize_text_field($_POST['password']);

    $opts = get_option('evaluation_notifications_settings', []);
    $saved_pwd = $opts['test_out_password'] ?? '';

    if (!$saved_pwd) {
        wp_send_json_error(['message'=>'Password not set'], 500);
    }

    if ($pwd === $saved_pwd) {
        $_SESSION['eep_view_pwd_ok'] = true;
        wp_send_json_success(['message'=>'OK']);
    }

    wp_send_json_error(['message'=>'Wrong password'], 403);
}



    public static function get_store_ids_by_supervisor($supervisor_id){
        $q = new WP_Query([
            'post_type'      => 'store',
            'posts_per_page' => -1,
            'meta_query'     => [[ 'key'=>'_store_manager', 'value'=>$supervisor_id, 'compare'=>'=' ]]
        ]);
        $ids = [];
        if ($q->have_posts()) {
            while ($q->have_posts()) { $q->the_post(); $ids[] = get_the_ID(); }
            wp_reset_postdata();
        }
        return $ids;
    }

    public function content_type_html(){ return 'text/html; charset=UTF-8'; }

    /* ===== Helpers: approvers & level advance ===== */
    private function approver_ids() : array {
        return [
            'final'  => 3,          // Emily
            'first'  => [88, 91],   // Cindy, Sierra
            'all'    => [3, 88, 91]
        ];
    }
    private function is_final_approver(int $uid) : bool {
        return $uid === $this->approver_ids()['final'];
    }
    private function is_first_layer_approver(int $uid) : bool {
        return in_array($uid, $this->approver_ids()['first'], true);
    }
    // private function is_any_approver(int $uid) : bool {
    //     return in_array($uid, $this->approver_ids()['all'], true);
    // }

    private function is_any_approver(int $uid) : bool {
    if (user_can($uid, 'administrator')) {
        return true;
    }
    return in_array($uid, $this->approver_ids()['all'], true);
}


    private function advance_employee_level(int $user_id) : string {
        $current = (string) get_user_meta($user_id, 'employee_level', true);
        $new = 'l1';
        if ($current === 'l1')      $new = 'l2';
        elseif ($current === 'l2')  $new = 'l3';
        elseif ($current === 'l3')  $new = 'l3'; // cap at l3
        update_user_meta($user_id, 'employee_level', $new);
        return $new;
    }

    /* ============================
     *        RENDER FORMS
     * ============================ */
    public function render_form(){
        ob_start();
        $loginuser  = wp_get_current_user();
        $current_id = (int) $loginuser->ID;

        // Preload supervisor/date/level
        $current_date   = date('Y-m-d');
        $supervisor_id  = (int) get_user_meta($current_id, 'supervisor', true);
        $current_level  = (string) get_user_meta($current_id, 'employee_level', true);
        $supervisor     = $supervisor_id ? get_userdata($supervisor_id) : null;
        $display_name   = $supervisor ? $supervisor->display_name : 'Add Display Name';
        ?>
        <section class="form-custom">
            <div class="loadingdiv"><div class="loading"></div></div>
            <div class="x-text-content-text"><h1 class="x-text-content-text-primary">Evaluation Form</h1></div>

            <form id="evaluation-form" method="POST">
                <div class="form-step1 steps">
                    <?php if (in_array('assistant_manager', (array)$loginuser->roles, true)) : ?>
                        <input type="hidden" name="agm" id="agm" value="<?php echo esc_attr($current_id); ?>" />
                    <?php endif; ?>

                    <input type="hidden" name="associated_employee_id" id="associated_employee_id" value="<?php echo esc_attr($current_id); ?>" />

                    <div>
                        <legend for="supervisor_id">Supervisor:</legend>
                        <select name="supervisor_id" id="supervisor_id" required disabled>
                            <option value="<?php echo esc_attr($supervisor_id); ?>"><?php echo esc_html($display_name); ?></option>
                        </select>
                        <p class="error-mesage">This field is Required !</p>
                    </div>

                    <div class="strt_date">
                        <legend for="date">Date of Evaluation</legend>
                        <input type="date" name="date" id="date" class="form-control" value="<?php echo esc_attr($current_date); ?>" min="<?php echo esc_attr($current_date); ?>" required disabled />
                        <p class="error-mesage">This field is Required !</p>
                    </div>

                    <legend for="training">Training Level:</legend>
                    <div id="taxonomy-radio-buttons">
                        <?php
                        $terms = get_terms(['taxonomy'=>'level','hide_empty'=>false]);
                        $saved_level = $current_level;
                        if (!is_wp_error($terms)) {
                            foreach ($terms as $term) {
                                $checked = ($term->slug === $saved_level);
                                $id      = 'choice_level_' . (int) $term->term_id;
                                echo "<div class='choicediv'>";
                                echo "<input class='gfield-choice-input' name='employee_level' type='radio' value='".esc_attr($term->slug)."' id='".esc_attr($id)."' ".($checked?'checked="checked"':'disabled="disabled"')." />";
                                echo "<label for='".esc_attr($id)."' style='".(!$checked?'opacity:.5;cursor:not-allowed;':'')."'>".esc_html($term->name)."</label>";
                                echo "</div>";
                            }
                        }
                        ?>
                    </div>

                    <div class="testing-opt radio-main">
                        <legend for="test_out">Are You Testing Out?</legend>
                       <div class="choicediv">
                            <input type="radio" name="test_out" id="test_out_no" value="0" required checked />
<label for="test_out_no">No</label>
                        </div>
                        <div class="choicediv">
                            <input type="radio" name="test_out" id="test_out_yes" value="1" required />
<label for="test_out_yes">Yes</label>
                        </div>

                        <p class="error-mesage">This field is Required !</p>
                    </div>
                </div>

               <div class="form-step2 steps" style="display:none">
    <div class="entry-level">
        <div id="entry-level"></div>
    </div>

    <!-- <div class="question-array">

        <div class="Knowledge-Based" id="kb-section">
            <h3>Knowledge-Based Evaluation Criteria</h3>
            <div id="questions-knowledge"></div>
        </div>

        <div class="Leadership-Based" id="lb-section">
            <h3>Leadership-Based Evaluation Criteria</h3>
            <div id="questions-leadership"></div>
        </div>

  
        <div class="Next-Level" id="next-section">
            <h3>Next Level Development</h3>
            <div id="questions-next"></div>
        </div>

    </div> -->

    <?php
$test_out = isset($_POST['test_out']) ? $_POST['test_out'] : '';
?>

<div class="question-array">

    <?php if ($test_out != '1') : ?>

        <div class="Knowledge-Based" id="kb-section">
            <h3>Knowledge-Based Evaluation Criteria</h3>
            <div id="questions-knowledge"></div>
        </div>

        <div class="Leadership-Based" id="lb-section">
            <h3>Leadership-Based Evaluation Criteria</h3>
            <div id="questions-leadership"></div>
        </div>

        <div class="Next-Level" id="next-section">
            <h3>Next Level Development</h3>
            <div id="questions-next"></div>
        </div>

    <?php else : ?>

        <!-- ✅ ONLY TEST OUT -->
        <div class="Next-Level" id="next-section">
            <h3>Test Out Assessment</h3>
            <div id="questions-next"></div>
        </div>

    <?php endif; ?>

</div>

</div>

<script>
// document.addEventListener("change", function(e){
//     if(e.target.name === "test_out"){
//         if(e.target.value === "1"){
//             document.getElementById('kb-section').style.display='none';
//             document.getElementById('lb-section').style.display='none';
//         }else{
//             document.getElementById('kb-section').style.display='block';
//             document.getElementById('lb-section').style.display='block';
//         }
//     }
// });


document.addEventListener("change", function(e){
    if(e.target.name === "test_out"){

        if(e.target.value === "1"){
            document.getElementById('kb-section').style.display='none';
            document.getElementById('lb-section').style.display='none';

            const heading = document.querySelector('#next-section h3');
            if(heading) heading.innerText = "Test Out Assessment";

        }else{
            document.getElementById('kb-section').style.display='block';
            document.getElementById('lb-section').style.display='block';

            const heading = document.querySelector('#next-section h3');
            if(heading) heading.innerText = "Next Level Development";
        }
    }
});
</script>



                <div class="form-step3 steps" style="display:none">
                    <div class="emp_notes">
                        <label for="emp_notes">Employee Notes</label>
                        <textarea cols="5" name="emp_notes"></textarea>
                    </div>
                    <div class="emp_sign">
                        <label for="emp_sign">Employee Signature</label>
                        <canvas id="employee_signature" width="300" height="100" style="border:1px solid #000;"></canvas>
                        <p class="sign_text">** I verify the feedback has been reviewed with me. I acknowledge by entering my name it reflects as my signature.</p>
                    </div>
                    <input type="hidden" name="employee_signature" />
                    <input type="hidden" name="evaluator_signature" />
                </div>

                <div class="formbtn">
                    <input type="button" id="prev_button"  class="btnn btnn-black" value="Previous" style="display:none;">
                    <input type="button" id="next_button"  class="btnn btnn-black" value="Next"     style="display:none;">
                    <input type="submit" id="submit"       class="btnn btnn-black" value="Submit"   style="display:none;">
                </div>

               <div class="form-step4 steps" style="display:none">
    <div class="thanks_content">
        <h3>Evaluation Submission Successful!</h3>

        <?php if (in_array('assistant_manager', (array)$loginuser->roles, true)) : ?>
            <p>
                Thanks for completing your test. A leadership member will grade and communicate your score.
                <a href="<?php echo esc_url(home_url()); ?>" style="color:#f00;text-decoration:underline;">
                    Return to dashboard
                </a>.
            </p>
        <?php else : ?>
            <p>
                Thanks for completing your evaluation. Your score will be reflected on your
                <a href="<?php echo esc_url(home_url()); ?>" style="color:#f00;text-decoration:underline;">
                    dashboard
                </a>.
            </p>
        <?php endif; ?>

    </div>
</div>


                <input type="hidden" name="test_out_verified" id="test_out_verified" value="0" />
                <!-- Password Modal -->
                <div id="testOutModal" class="eep-modal" aria-hidden="true" style="display:none">
                    <div class="eep-modal__backdrop" data-dismiss="eep"></div>
                    <div class="eep-modal__wrapper">
                        <div class="eep-modal__dialog">
                            <h3 id="eepModalTitle">Enter Password to Continue</h3>
                            <p>You selected <strong>Testing Out = Yes</strong>. Please enter the password to proceed to Step 2.</p>
                            <input type="password" id="test_out_password" class="form-control" placeholder="Password" />
                            <p id="test_out_error" class="eep-error" style="display:none;"></p>
                            <div class="eep-actions">
                                <button type="button" id="verifyTestOutBtn" class="btnn">Verify & Continue</button>
                                <button type="button" id="cancelTestOutBtn" class="btnn">Cancel</button>
                            </div>
                        </div>
                    </div>
                </div>
                <style>
                    .eep-modal{position:fixed;inset:0;z-index:2147483647}
                    .eep-modal__wrapper{position:fixed;inset:0;display:flex;align-items:center;justify-content:center;pointer-events:none}
                    .eep-modal__dialog{pointer-events:auto;max-width:520px;width:calc(100% - 32px);background:#fff;border-radius:10px;padding:24px 20px;box-shadow:0 20px 60px rgba(0,0,0,.35)}
                    .eep-modal__backdrop{position:absolute;inset:0;background:rgba(0,0,0,.5)}
                    body.eep-modal-open{overflow:hidden!important}
                    .eep-actions{margin-top:20px;display:flex;gap:12px;justify-content:center}
                    #verifyTestOutBtn{background:#006400;color:#fff;border:0;padding:8px 18px;border-radius:6px}
                    #verifyTestOutBtn:hover{background:#008000}
                    #cancelTestOutBtn{background:#f0f0f0;color:#333;border:1px solid #ccc;padding:8px 18px;border-radius:6px}
                    #cancelTestOutBtn:hover{background:#e0e0e0}
                </style>
            </form>
        </section>
        <?php
        return ob_get_clean();
    }

    public function edit_render_form(){
        ob_start();
        $loginuser = wp_get_current_user();
        if (!array_intersect(['manager','area_supervisor','director','administrator'], (array)$loginuser->roles)) {
            wp_redirect(home_url('/'), 302); exit;
        }

        $evalId = isset($_GET['evalId']) ? (int) $_GET['evalId'] : 0;
        $testout = get_post_meta($evalId, 'test_out', true);


$testout = get_post_meta($evalId, 'test_out', true);
$current_user = wp_get_current_user();

// if ($testout == '1') {

//     // ✅ allow admin + approvers
//     if (
//         !in_array('administrator', (array)$current_user->roles, true) &&
//         !in_array($current_user->ID, [3, 88, 91], true)
//     ) {
//         wp_redirect(home_url('/'), 302);
//         exit;
//     }
// }

$assigned_supervisor = (int) get_post_meta($evalId, 'supervisor_id', true);

if ($testout == '1') {

    if (
        !current_user_can('administrator') &&
        !in_array($current_user->ID, [3, 88, 91], true) &&
        $current_user->ID !== $assigned_supervisor
    ) {
        wp_redirect(home_url('/'), 302);
        exit;
    }
}

        if ($evalId <= 0) { return '<p>Invalid evaluation.</p>'; }

        $q = new WP_Query(['post_type'=>'evaluation','p'=>$evalId]);

        if ($q->have_posts()) {
            while ($q->have_posts()) {
                $q->the_post();
                $post_id        = get_the_ID();
                $associated_emp = get_post_meta($post_id, 'associated_employee_id', true);
                $test_out       = get_post_meta($post_id, 'test_out', true);
                $supervisor_id  = get_post_meta($post_id, 'supervisor_id', true);
                $date           = get_post_meta($post_id, 'evaluation_date', true);
                $evalautor_sign = get_post_meta($post_id, 'evaluator_signature_image', true);
                $decodedHtml = urldecode((string) get_post_meta($post_id, 'stepTwoHtml', true));

// session_start();
// if ($test_out == '1' && empty($_SESSION['eep_view_pwd_ok'])) {
if (
    $test_out == '1' &&
    empty($_SESSION['eep_view_pwd_ok']) &&
    !current_user_can('administrator')
) {
    echo '<div style="text-align:center;margin:40px;">
            <h3>Enter Password to View Test Answers</h3>
            <input type="password" id="view_pwd" placeholder="Password">
            <button onclick="checkPwd()">Submit</button>
            <p id="err" style="color:red;"></p>
          </div>

<script>
function checkPwd(){
    fetch(ajaxurl,{
        method:"POST",
        headers:{"Content-Type":"application/x-www-form-urlencoded"},
        body:"action=eep_validate_test_out_pwd&password="+document.getElementById("view_pwd").value
    }).then(r=>r.json()).then(res=>{
        if(res.success){
            location.reload();
        }else{
            document.getElementById("err").innerText="Wrong Password";
        }
    });
}
</script>';
    return;
}

                $agm            = (string) get_post_meta($post_id, 'agmstatus', true);
                $supervisor     = $supervisor_id ? get_userdata((int)$supervisor_id) : null;
                $display_name   = $supervisor ? $supervisor->display_name : 'Add Display Name';
                ?>
                <section class="form-custom">
                    <div class="loadingdiv"><div class="loading"></div></div>
                    <div class="x-text-content-text"><h1 class="x-text-content-text-primary">Edit Evaluation Form</h1></div>

                    <form id="updateevaluation-form" method="POST">
                        <input type="hidden" value="<?php echo esc_attr($evalId); ?>" name="evaluation_id">
                        <div class="form-step1 editform-step1 stepsedit">
                            <input type="hidden" name="associated_employee_id" id="associated_employee_id" value="<?php echo esc_attr($associated_emp); ?>" />
                            <input type="hidden" name="employee_level" id="employee_level" value="<?php echo esc_attr(get_post_meta($evalId, 'employee_level', true)); ?>" />

                            <div>
                                <?php
                                $user = get_user_by('id', (int)$associated_emp);
                                if ($associated_emp && $user) {
                                    if (in_array('employee', (array)$user->roles, true)) echo '<legend for="supervisor_id">General Manager:</legend>';
                                    elseif (in_array('manager', (array)$user->roles, true)) echo '<legend for="supervisor_id">Supervisor:</legend>';
                                }
                                ?>
                                <select name="supervisor_id" id="supervisor_id" required disabled>
                                    <option value="<?php echo esc_attr($supervisor_id); ?>"><?php echo esc_html($display_name); ?></option>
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
                                    <input type="radio" name="test_out" id="test_out_yes" value="1" <?php checked($test_out,'1'); ?> />
                                    <label>Yes</label>
                                </div>
                                <div class="choicediv">
                                   <input type="radio" name="test_out" id="test_out_no" value="0" <?php checked($test_out,'0'); ?> />
                                   <label>No</label>
                                </div>
                                <p class="error-mesage">This field is required.</p>
                            </div>
                        </div>

                        <div class="form-step2 editform-step2 stepsedit" style="display:none">
<?php
$pattern = '/<div[^>]*>\s*(<label for="eval_sign"[^>]*>.*?<\/label>.*?)<\/div>/s';
$cleanedHtml = preg_replace($pattern, '', $decodedHtml);


//$cleanedHtml = preg_replace('/<div[^>]*(Next-Level|next-section)[^>]*>.*?<\/div>/is', '', $cleanedHtml);
if ($test_out == '1') {
    // TestOut → show ONLY next section
    $cleanedHtml = preg_replace('/<div[^>]*(Knowledge-Based|kb-section)[^>]*>.*?<\/div>/is', '', $cleanedHtml);
    $cleanedHtml = preg_replace('/<div[^>]*(Leadership-Based|lb-section)[^>]*>.*?<\/div>/is', '', $cleanedHtml);
    
} else {
    // Normal → hide next section
    $cleanedHtml = preg_replace('/<div[^>]*(Next-Level|next-section)[^>]*>.*?<\/div>/is', '', $cleanedHtml);
}

echo $cleanedHtml;
?>
</div>


                        <div class="form-step3 editform-step3 stepsedit" style="display:none">
                            <div class="emp_notes">
                                <label for="emp_notes">Employee Notes</label>
                                <textarea cols="5" name="emp_notes"><?php echo esc_textarea(get_post_meta($evalId, 'emp_notes', true)); ?></textarea>
                            </div>

                            <?php if ($loginuser && in_array('manager', (array)$loginuser->roles, true)) : ?>
                                <div class="manager_notes">
                                    <label for="manager_notes">Manager Notes</label>
                                    <textarea cols="5" name="manager_notes"><?php echo esc_textarea(get_post_meta($evalId, 'manager_notes', true)); ?></textarea>
                                </div>
                            <?php endif; ?>

                            <?php if (empty($evalautor_sign)) : ?>
                                <div>
                                    <label for="eval_sign">Evaluator Signature</label>
                                    <canvas id="evaluator_signature" width="300" height="100" style="border: 1px solid #000;"></canvas>
                                    <p class="sign_text">** I verify the feedback has been reviewed with me. I acknowledge by entering my name it reflects as my signature.</p>
                                    <input type="hidden" name="evaluator_signature" id="evaluator_signature_input" required />
                                    <p class="error-mesage">This field is required.</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="formbtn">
                            <input type="button" id="editprev_button" class="btnn btnn-black" value="Previous">
                            <input type="button" id="editnext_button" class="btnn btnn-black" value="Next">
                            <input type="submit" id="update" class="btnn btnn-black" value="Update" style="display:none">
                        </div>

                        <div class="form-step4 editform-step4" style="display:none">
                            <div class="thanks_content">
                                <h3>Evaluation Updation Successful!</h3>
                                <p>Thank you for submitting your evaluation. The revised score has been saved and will be reflected on the
                                    <a href="<?php echo esc_url(home_url()); ?>" style="color:#f00;text-decoration: underline;">dashboard</a>.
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

    public function approval_render_form(){
        ob_start();
        // $loginuser = wp_get_current_user();
        // $loginID   = (int) $loginuser->ID;

        // Only approvers (IDs) AND privileged roles
        // if(!in_array($loginID,[3,88,91], true)) { wp_redirect(home_url('/'), 302); exit; }


//         if(
//     !in_array($loginID,[3,88,91], true) &&
//     !in_array('administrator', (array)$loginuser->roles)
// ){
//     wp_redirect(home_url('/'), 302);
//     exit;
// }


$loginID   = get_current_user_id();
$loginuser = wp_get_current_user();

$evalId = isset($_GET['evalId']) ? (int) $_GET['evalId'] : 0;

// ✅ correct supervisor (DB se)
$assigned_supervisor = (int) get_post_meta($evalId, 'supervisor_id', true);

if (
    !current_user_can('administrator') && 
    $loginID !== $assigned_supervisor
) {
    wp_redirect(home_url('/'), 302);
    exit;
}







        if (!array_intersect(['manager','area_supervisor','director','administrator'], (array)$loginuser->roles)) {
            wp_redirect(home_url('/'), 302); exit;
        }

        

        $evalId = isset($_GET['evalId']) ? (int) $_GET['evalId'] : 0;
        if ($evalId <= 0) { return '<p>Invalid evaluation.</p>'; }

    
$agmstatus = get_post_meta($evalId, 'agmstatus', true);

// if ($testout == '1' && $agmstatus == 'pending') {
//     wp_redirect(home_url('/'), 302);
//     exit;
// }

// 🚫 AGM / GM should NEVER view testout after submit
$testout = get_post_meta($evalId, 'test_out', true);
$loginuser = wp_get_current_user();

// if ($testout == '1') {

//     // ❌ Block AGM
//     if (in_array('assistant_manager', (array)$loginuser->roles, true)) {
//         wp_redirect(home_url('/'), 302);
//         exit;
//     }

//     // ❌ Block GM
//     if (in_array('manager', (array)$loginuser->roles, true)) {
//         wp_redirect(home_url('/'), 302);
//         exit;
//     }

//     // ❌ Block everyone except approvers + admin
//     if (
//         !in_array($loginuser->ID, [3, 88, 91], true) &&
//         !in_array('administrator', (array)$loginuser->roles, true)
//     ) {
//         wp_redirect(home_url('/'), 302);
//         exit;
//     }
// }

if ($testout == '1') {

    $assigned_supervisor = (int) get_post_meta($evalId, 'supervisor_id', true);

    // ❌ Assistant Manager block
    if (in_array('assistant_manager', (array)$loginuser->roles, true)) {
        wp_redirect(home_url('/'), 302);
        exit;
    }

    // ✅ Allow ONLY:
    // - Admin
    // - Assigned Supervisor

    if (
        !current_user_can('administrator') &&
        get_current_user_id() !== $assigned_supervisor
    ) {
        wp_redirect(home_url('/'), 302);
        exit;
    }
}


        $q = new WP_Query(['post_type'=>'evaluation','p'=>$evalId]);

        if ($q->have_posts()) {
            while ($q->have_posts()) {
                $q->the_post();

                $post_id            = get_the_ID();
                $associated_emp     = get_post_meta($post_id, 'associated_employee_id', true);
                $test_out           = get_post_meta($post_id, 'test_out', true);
                $supervisor_id      = get_post_meta($post_id, 'supervisor_id', true);
                $date               = get_post_meta($post_id, 'evaluation_date', true);
                $eval_signature_key = ($loginID==3)?'director_signature_image':'manager_signature_image';
                $evaluator_signature= get_post_meta($post_id, $eval_signature_key, true);
                $decodedHtml        = urldecode((string) get_post_meta($post_id, 'stepTwoHtml', true));
                $agm                = (string) get_post_meta($post_id, 'agmstatus', true);
                $approvestep        = (int) get_post_meta($post_id, 'approvestep', true);

                $supervisor         = $supervisor_id ? get_userdata((int)$supervisor_id) : null;
                $display_name       = $supervisor ? $supervisor->display_name : 'Add Display Name';

                // Hide form when not eligible to act
                $display = 'block';
                if (in_array('manager', (array)$loginuser->roles, true) || in_array('administrator', (array)$loginuser->roles, true)) {
                    // if ($test_out == '1') {
                    //     if (in_array($loginID,[3,88,91], true)) {
                    //         if ($agm === 'reject') {
                    //             $display = 'none';
                    //         } else {
                    //             if (in_array($loginID,[88,91], true) && in_array($approvestep,[1,2], true)) {
                    //                 $display = 'none';
                    //             } elseif ($loginID === 3 && $approvestep === 2) {
                    //                 $display = 'none';
                    //             }
                    //         }
                    //     } else {
                    //         $display = 'none';
                    //     }
                    // }

//                     if ($test_out == '1') {
//     if (!current_user_can('administrator') && !in_array($loginID,[3,88,91], true)) {
//         $display = 'none';
//     }
// }

$assigned_supervisor = (int) get_post_meta($evalId, 'supervisor_id', true);

if ($test_out == '1') {

    if (
        !current_user_can('administrator') &&
        $loginID !== $assigned_supervisor
    ) {
        $display = 'none';
    }
}
                }
                ?>
                <section class="form-custom">
                    <div class="loadingdiv"><div class="loading"></div></div>
                    <div class="x-text-content-text"><h1 class="x-text-content-text-primary">Test Out Evaluation</h1></div>

                    <form id="approval-evaluation-form" method="POST" style="display: <?php echo esc_attr($display);?>">
                        <input type="hidden" value="<?php echo esc_attr($evalId); ?>" name="evaluation_id">

                        <div class="form-step1 editform-step1 stepsedit">
                            <input type="hidden" name="associated_employee_id" id="associated_employee_id" value="<?php echo esc_attr($associated_emp); ?>" />
                            <input type="hidden" name="employee_level" id="employee_level" value="<?php echo esc_attr(get_post_meta($evalId, 'employee_level', true)); ?>" />

                            <div>
                                <?php
                                $user = get_user_by('id', (int)$associated_emp);
                                if ($associated_emp && $user) {
                                    if (in_array('employee', (array)$user->roles, true)) echo '<legend for="supervisor_id">General Manager:</legend>';
                                    elseif (in_array('manager', (array)$user->roles, true)) echo '<legend for="supervisor_id">Supervisor:</legend>';
                                }
                                ?>
                                <select name="supervisor_id" id="supervisor_id" required disabled>
                                    <option value="<?php echo esc_attr($supervisor_id); ?>"><?php echo esc_html($display_name); ?></option>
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
<?php
$pattern = '/<div[^>]*>\s*(<label for="eval_sign"[^>]*>.*?<\/label>.*?)<\/div>/s';
$cleanedHtml = preg_replace($pattern, '', $decodedHtml);

/* 🔥 REMOVE NEXT LEVEL SECTION COMPLETELY (bullet proof) */
$cleanedHtml = preg_replace('/<div[^>]*(Next-Level|next-section)[^>]*>.*?<\/div>/is', '', $cleanedHtml);

echo $cleanedHtml;
?>
</div>


                        <div class="form-step3 editform-step3 stepsedit" style="display:none">
                            <div class="emp_notes">
                                <label for="emp_notes">Employee Notes</label>
                                <textarea cols="5" name="emp_notes" readonly><?php echo esc_textarea(get_post_meta($evalId, 'emp_notes', true)); ?></textarea>
                            </div>

                            <?php if (in_array($loginID, [88,91], true)) : ?>
                                <div class="manager_notes">
                                    <label for="manager_notes">General Manager Notes</label>
                                    <textarea cols="5" name="manager_notes"><?php echo esc_textarea(get_post_meta($evalId, 'manager_notes', true)); ?></textarea>
                                </div>
                            <?php endif; ?>

                            <?php if ($loginID === 3) : ?>
                                <div class="manager_notes">
                                    <label for="manager_notes">General Manager Notes</label>
                                    <textarea cols="5" name="manager_notes" readonly><?php echo esc_textarea(get_post_meta($evalId, 'manager_notes', true)); ?></textarea>
                                </div>
                                <div class="director_notes">
                                    <label for="director_notes">HR Director/Area Supervisor Notes</label>
                                    <textarea cols="5" name="director_notes"><?php echo esc_textarea(get_post_meta($evalId, 'director_notes', true)); ?></textarea>
                                </div>
                            <?php endif; ?>

                            <?php if (empty($evaluator_signature)) : ?>
                                <div>
                                    <label for="eval_sign">Evaluator Signature</label>
                                    <canvas id="evaluator_signature" width="300" height="100" style="border: 1px solid #000;"></canvas>
                                    <p class="sign_text">** I verify the feedback has been reviewed with me. I acknowledge by entering my name it reflects as my signature.</p>
                                    <input type="hidden" name="evaluator_signature" id="evaluator_signature_input" required />
                                    <p class="error-mesage">This field is required.</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="formbtn">
                            <input type="button" id="editprev_button" class="btnn btnn-black" value="Previous">
                            <input type="button" id="editnext_button" class="btnn btnn-black" value="Next">
                            <input type="button" id="fail" name="fail" class="btnn btnn-black button_approve" value="Fail" style="display:none">
                            <input type="button" id="pass" name="pass" class="btnn btnn-black button_approve" value="Pass" style="display:none">
                        </div>

                        <div class="form-step4 editform-step4" style="display:none">
                            <div class="thanks_content">
                                <h3></h3>
                                <p></p>
                            </div>
                        </div>
                    </form>

                    <?php
                    if($display==='none'){
                        echo '<p>'.esc_html(get_post_meta($post_id, 'who_reject', true)).'</p>';
                        echo '<p>'.esc_html(get_post_meta($post_id, 'approval_level_1', true)).'</p>';
                        echo '<p>'.esc_html(get_post_meta($post_id, 'approval_level_2', true)).'</p>';
                    }
                    ?>
                </section>
                <?php
            }
            wp_reset_postdata();
        }
        return ob_get_clean();
    }

    /* ============================
     *        AJAX: SAVE
     * ============================ */
    public function save_evaluation_data(){
        $associated_emp = isset($_POST['associated_employee_id']) ? (int) $_POST['associated_employee_id'] : 0;
        $agm            = isset($_POST['agm']) ? trim((string)$_POST['agm']) : '';
        $training_level = isset($_POST['employee_level']) ? trim((string)$_POST['employee_level']) : '';
        // $test_out       = isset($_POST['test_out']) ? (($_POST['test_out']=='1')?'1':'0') : '0';
        if (!isset($_POST['test_out'])) {
            wp_send_json_error(['message' => 'Please select Testing Out option (Yes or No).']);
            return;
        }
        $test_out = ($_POST['test_out'] == '1') ? '1' : '0';

        $supervisor_id  = isset($_POST['supervisor_id']) ? (int) $_POST['supervisor_id'] : 0;
        $date           = isset($_POST['date']) ? trim((string)$_POST['date']) : '';
        $employee_sign  = isset($_POST['employee_signature']) ? (string)$_POST['employee_signature'] : '';
        $evalautor_sign = isset($_POST['evaluator_signature']) ? (string)$_POST['evaluator_signature'] : '';
        $skillscore     = isset($_POST['skillscore']) ? (int)$_POST['skillscore'] : 0;
        $leaderscore    = isset($_POST['leadershipscore']) ? (int)$_POST['leadershipscore'] : 0;
        $overall        = isset($_POST['overallscore']) ? (int)$_POST['overallscore'] : 0;
        $encodedHtml    = isset($_POST['stepTwoHtml']) ? (string)$_POST['stepTwoHtml'] : '';
        $emp_notes      = isset($_POST['emp_notes']) ? (string)$_POST['emp_notes'] : '';
        $options_array  = isset($_POST['optionsArray']) ? json_decode(wp_unslash((string)$_POST['optionsArray']), true) : [];

        if (!$associated_emp) { wp_send_json_error(['message'=>'Required fields are missing (employee).']); return; }

        if (!$supervisor_id) {
            $meta_supervisor = (int) get_user_meta($associated_emp, 'supervisor', true);
            if ($meta_supervisor) $supervisor_id = $meta_supervisor;
        }
        if (!$supervisor_id) { wp_send_json_error(['message'=>'Required fields are missing (supervisor).']); return; }
        if (empty($date)) { $date = current_time('Y-m-d'); }
        if (empty($training_level)) { $training_level = (string) get_user_meta($associated_emp, 'employee_level', true); }

        $user_level   = get_user_meta($associated_emp, 'employee_level', true);
        if (empty($user_level)) $user_level = $training_level;

        $current_date = current_time('Y-m-d');
        $exp_eval_date = '';
        $q = new WP_Query([
            'post_type'=>'evaluation','post_status'=>'publish',
            'meta_query'=>[['key'=>'associated_employee_id','value'=>$associated_emp,'compare'=>'=']],
            'meta_key' => 'evaluation_date',
'orderby'  => 'meta_value',
'order'=>'DESC','posts_per_page'=>1
        ]);
        if ($q->have_posts()){
            while($q->have_posts()){ $q->the_post(); $exp_eval_date = get_post_meta(get_the_ID(),'exp_eval_date',true); }
            wp_reset_postdata();
        }

        // Always set a safe default next evaluation date
        $next_evaluation_date = date('Y-m-d', strtotime($current_date.' +14 days'));
        if (!$exp_eval_date) {
            if ($user_level === 'entry')          { $next_evaluation_date = date('Y-m-d', strtotime($current_date.' +7 days')); }
            elseif ($user_level === 'l1')         { $next_evaluation_date = date('Y-m-d', strtotime($current_date.' +14 days')); }
            elseif (in_array($user_level, ['l2','l3','gm','as'], true)) { $next_evaluation_date = date('Y-m-d', strtotime($current_date.' +1 month')); }
        } else {
            if ($user_level === 'entry')          { $next_evaluation_date = date('Y-m-d', strtotime($exp_eval_date.' +7 days')); }
            else                                  { $next_evaluation_date = date('Y-m-d', strtotime($exp_eval_date.' +1 month')); }
        }

        if ($training_level) update_user_meta($associated_emp, 'employee_level', $training_level);
        update_user_meta($associated_emp, 'supervisor', $supervisor_id);

        $user = get_userdata($associated_emp);
        // Close old progressing evals
            $old = get_posts([
                'post_type'  => 'evaluation',
                'meta_query' => [
                    [
                        'key'   => 'associated_employee_id',
                        'value' => $associated_emp
                    ],
                    [
                        'key'   => 'evaluation_status',
                        'value' => 'progressing'
                    ]
                ]
            ]);

            foreach ($old as $o) {
                update_post_meta($o->ID, 'evaluation_status', 'completed');
            }

        $post_id = wp_insert_post([
            'post_type'=>'evaluation','post_status'=>'publish',
            'post_title'=> $user ? $user->user_login : ('user-'.$associated_emp),
        ]);

        update_post_meta($post_id, 'evaluation_status', 'progressing');

        if (!$post_id) { wp_send_json_error(['message'=>'Failed to save data.']); return; }

        update_post_meta($post_id,'associated_employee_id',$associated_emp);
        update_post_meta($post_id,'supervisor_id',$supervisor_id);
        update_post_meta($post_id,'evaluation_date', date('Y-m-d', strtotime($date)));
        update_post_meta($post_id,'employee_level',$training_level);
        update_post_meta($post_id,'test_out',$test_out);
        update_post_meta($post_id,'skills_score',$skillscore);
        update_post_meta($post_id,'leadership_score',$leaderscore);
        update_post_meta($post_id,'stepTwoHtml',$encodedHtml);
        update_post_meta($post_id,'overall',$overall);
        update_post_meta($post_id,'emp_notes', wp_kses_post($emp_notes));
        update_post_meta($post_id,'exp_eval_date',$next_evaluation_date);
        if (!empty($agm)) update_post_meta($post_id, 'agmstatus', 'pending');

        // NEW: persist structured answers for dashboard rendering
        update_post_meta($post_id, 'answers_array', is_array($options_array) ? $options_array : []);

        // Save signatures (if supplied)
        if (!empty($employee_sign)) {
            $employee_sign = str_replace(['data:image/png;base64,',' '],['','+'],$employee_sign);
            $data = base64_decode($employee_sign);
            if ($data===false){ wp_send_json_error(['message'=>'Invalid employee signature data.']); return; }
            $up = wp_upload_dir();
            $file = trailingslashit($up['basedir']).'signatures/employee_signature_'.$post_id.'.png';
            wp_mkdir_p(dirname($file));
            if (!file_put_contents($file, $data)) { wp_send_json_error(['message'=>'Failed to save employee signature image.']); return; }
            update_post_meta($post_id,'employee_signature_image', trailingslashit($up['baseurl']).'signatures/employee_signature_'.$post_id.'.png');
        }
        if (!empty($evalautor_sign)) {
            $evalautor_sign = str_replace(['data:image/png;base64,',' '],['','+'],$evalautor_sign);
            $data = base64_decode($evalautor_sign);
            if ($data===false){ wp_send_json_error(['message'=>'Invalid evaluator signature data.']); return; }
            $up = wp_upload_dir();
            $file = trailingslashit($up['basedir']).'signatures/evaluator_signature_'.$post_id.'.png';
            wp_mkdir_p(dirname($file));
            if (!file_put_contents($file, $data)) { wp_send_json_error(['message'=>'Failed to save evaluator signature image.']); return; }
            update_post_meta($post_id,'evaluator_signature_image', trailingslashit($up['baseurl']).'signatures/evaluator_signature_'.$post_id.'.png');
        }

        // Build a compact snapshot table into post_content
        $today = $date;
        $table = '<table border="1" cellpadding="5" cellspacing="0" style="width:100%;border-collapse:collapse;">';
        $table .= '<thead><tr><th>Evaluation Criteria</th><th>'.esc_html($today).'</th></tr></thead><tbody>';
        if (is_array($options_array)) {
            foreach ($options_array as $opt) {
                $name  = isset($opt['name'])  ? sanitize_text_field($opt['name'])  : '';
                $label = isset($opt['label']) ? sanitize_text_field($opt['label']) : '';
                if ($name==='' && $label==='') continue;
                $table .= '<tr><td><strong>'.esc_html($name).'</strong></td><td>'.esc_html($label).'</td></tr>';
            }
        }
        $table .= '</tbody></table>';
        wp_update_post(['ID'=>$post_id,'post_content'=>$table]);

        // Notifications
        $u = get_userdata($associated_emp);
        if ($u && in_array('assistant_manager',(array)$u->roles,true)) {
            do_action('pjhr_eval_submitted',$associated_emp);
        }
        if ($test_out==='1') {
            $emp_name = $u ? ($u->display_name ?: $u->user_login) : ('#'.$associated_emp);
            $link     = add_query_arg(['evalId'=>$post_id], home_url('/approval-evaluation/'));
            $subject  = 'New Test Out Evaluation Submitted';
            $body     = sprintf(
                "Hi there,<br><br>%s has submitted test out evaluation, you can review it here - <a href=\"%s\">%s</a>.<br><br>Thanks,<br>PJ PPP",
                esc_html($emp_name), esc_url($link), esc_html($link)
            );
            $from     = sprintf('%s <%s>', get_bloginfo('name'), get_option('admin_email'));
            $headers  = ['From: '.$from];
            add_filter('wp_mail_content_type', [$this,'content_type_html']);
            foreach ([$this->emily_email,$this->cindy_email,$this->sierra_email] as $to) {
                if ($to) wp_mail($to, $subject, $body, $headers);
            }
            remove_filter('wp_mail_content_type', [$this,'content_type_html']);
        }
        
        do_action('check_evaluation_notifications');
        wp_send_json_success(['message'=>'Data saved successfully.']);
    }

    public function edit_evaluation_data(){
        $post_id = isset($_POST['evaluation_id']) ? (int)$_POST['evaluation_id'] : 0;
        if (!$post_id) { wp_send_json_error(['message'=>'Required fields are missing (evaluation_id).']); return; }

        // Gate: test-out edits only by approvers
        $test_out_flag = (string) get_post_meta($post_id, 'test_out', true);
        if ($test_out_flag === '1') {
            $uid = get_current_user_id();
            if (!$this->is_any_approver($uid)) {
                wp_send_json_error([
                    'message'   => 'You are not authorized to edit or approve test-out submissions.',
                    'sub_title' => ''
                ], 403);
                return;
            }
        }

        $existing_post = get_post($post_id);
        if (!$existing_post || $existing_post->post_type !== 'evaluation') {
            wp_send_json_error(['message' => 'Evaluation not found.']); return;
        }

        $associated_emp = isset($_POST['associated_employee_id']) ? (int)$_POST['associated_employee_id'] : (int)get_post_meta($post_id, 'associated_employee_id', true);
        $supervisor_id  = isset($_POST['supervisor_id']) ? (int)$_POST['supervisor_id'] : (int)get_post_meta($post_id, 'supervisor_id', true);
        $date           = isset($_POST['date']) ? trim((string)$_POST['date']) : (string)get_post_meta($post_id, 'evaluation_date', true);

        if (!$associated_emp) { wp_send_json_error(['message'=>'Required fields are missing (employee).']); return; }
        if (!$supervisor_id)  { wp_send_json_error(['message'=>'Required fields are missing (supervisor).']); return; }
        if (empty($date))     { $date = current_time('Y-m-d'); }

        // $test_out       = isset($_POST['test_out']) ? (($_POST['test_out']=='1')?'1':'0') : (string)get_post_meta($post_id, 'test_out', true);
        if (!isset($_POST['test_out'])) {
            wp_send_json_error(['message' => 'Please select Testing Out option (Yes or No).']);
            return;
        }
        $test_out = ($_POST['test_out'] == '1') ? '1' : '0';

        $skillscore     = isset($_POST['skillscore']) ? (int)$_POST['skillscore'] : (int)get_post_meta($post_id, 'skills_score', true);
        $leaderscore    = isset($_POST['leadershipscore']) ? (int)$_POST['leadershipscore'] : (int)get_post_meta($post_id, 'leadership_score', true);
        $overall        = isset($_POST['overallscore']) ? (int)$_POST['overallscore'] : (int)get_post_meta($post_id, 'overall', true);
        $encodedHtml    = isset($_POST['stepTwoHtml']) ? (string)$_POST['stepTwoHtml'] : (string)get_post_meta($post_id, 'stepTwoHtml', true);
        $options_array  = isset($_POST['optionsArray']) ? json_decode(wp_unslash((string)$_POST['optionsArray']), true) : [];
        $evalautor_sign = isset($_POST['evaluator_signature']) ? (string)$_POST['evaluator_signature'] : '';
        $emp_notes      = isset($_POST['emp_notes']) ? (string)$_POST['emp_notes'] : (string)get_post_meta($post_id,'emp_notes',true);
        $manager_notes  = isset($_POST['manager_notes']) ? (string)$_POST['manager_notes'] : (string)get_post_meta($post_id,'manager_notes',true);

        wp_update_post(['ID' => $post_id, 'post_title' => $existing_post->post_title]);
        update_post_meta($post_id, 'associated_employee_id', $associated_emp);
        update_post_meta($post_id, 'supervisor_id', $supervisor_id);
        update_post_meta($post_id, 'evaluation_date', $date);
        update_post_meta($post_id, 'test_out', $test_out);
        update_post_meta($post_id, 'skills_score', $skillscore);
        update_post_meta($post_id, 'leadership_score', $leaderscore);
        update_post_meta($post_id, 'stepTwoHtml', $encodedHtml);
        update_post_meta($post_id, 'overall', $overall);
        update_post_meta($post_id, 'emp_notes', wp_kses_post($emp_notes));
        update_post_meta($post_id, 'manager_notes', wp_kses_post($manager_notes));

        // NEW: persist structured answers
        update_post_meta($post_id, 'answers_array', is_array($options_array) ? $options_array : []);

        if (!empty($evalautor_sign)) {
            $evalautor_sign = str_replace(['data:image/png;base64,', ' '], ['', '+'], $evalautor_sign);
            $evaluator_data = base64_decode($evalautor_sign);
            if ($evaluator_data === false) { wp_send_json_error(['message'=>'Invalid evaluator signature data.']); return; }
            $upload_dir = wp_upload_dir();
            $file = trailingslashit($upload_dir['basedir']) . 'signatures/evaluator_signature_' . $post_id . '.png';
            wp_mkdir_p(dirname($file));
            if (!file_put_contents($file, $evaluator_data)) { wp_send_json_error(['message'=>'Failed to save evaluator signature image.']); return; }
            update_post_meta($post_id, 'evaluator_signature_image', trailingslashit($upload_dir['baseurl']) . 'signatures/evaluator_signature_' . $post_id . '.png');
            update_post_meta($post_id, 'agmstatus', "approve");
        }

        // Snapshot table (using original publish date)
        $post_publish_date = get_post_meta($post_id, 'evaluation_date', true);
        $table  = '<table border="1" cellpadding="5" cellspacing="0" style="width:100%; border-collapse:collapse;">';
        $table .= '<thead><tr><th>Evaluation Criteria</th><th>' . esc_html($post_publish_date) . '</th></tr></thead><tbody>';
        if (is_array($options_array)) {
            foreach ($options_array as $option) {
                $name  = isset($option['name'])  ? sanitize_text_field($option['name'])  : '';
                $label = isset($option['label']) ? sanitize_text_field($option['label']) : '';
                if ($name === '' && $label === '') continue;
                $table .= '<tr><td><strong>' . esc_html($name) . '</strong></td><td>' . esc_html($label) . '</td></tr>';
            }
        }
        $table .= '</tbody></table>';
        wp_update_post(['ID' => $post_id, 'post_content' => $table]);

        wp_send_json_success(['message' => 'Evaluation updated successfully.']);
    }

    public function new_evaluation_data(){
        if (empty($_POST['evaluation_id'])) { wp_send_json_error(['message' => 'Evaluation ID is missing.']); return; }
        $post_id = (int)$_POST['evaluation_id'];

        // Gate: test-out edits only by approvers
        $test_out_flag = (string) get_post_meta($post_id, 'test_out', true);
        if ($test_out_flag === '1') {
            $uid = get_current_user_id();
            if (!$this->is_any_approver($uid)) {
                wp_send_json_error([
                    'message'   => 'You are not authorized to edit or approve test-out submissions.',
                    'sub_title' => ''
                ], 403);
                return;
            }
        }

        $existing_post = get_post($post_id);
        if (!$existing_post || $existing_post->post_type !== 'evaluation') { wp_send_json_error(['message'=>'Invalid evaluation ID.']); return; }

        $associated_emp = isset($_POST['associated_employee_id']) ? (int)$_POST['associated_employee_id'] : (int)get_post_meta($post_id,'associated_employee_id',true);
        // $test_out       = isset($_POST['test_out']) ? (($_POST['test_out']=='1')?'1':'0') : (string)get_post_meta($post_id,'test_out',true);
        if (!isset($_POST['test_out'])) {
            wp_send_json_error(['message' => 'Please select Testing Out option (Yes or No).']);
            return;
        }
        $test_out = ($_POST['test_out'] == '1') ? '1' : '0';

        
        $supervisor_id  = isset($_POST['supervisor_id']) ? (int)$_POST['supervisor_id'] : (int)get_post_meta($post_id,'supervisor_id',true);
        $date           = isset($_POST['date']) ? trim((string)$_POST['date']) : (string)get_post_meta($post_id,'evaluation_date',true);
        $skillscore     = isset($_POST['skillscore']) ? (int)$_POST['skillscore'] : (int)get_post_meta($post_id,'skills_score',true);
        $leaderscore    = isset($_POST['leadershipscore']) ? (int)$_POST['leadershipscore'] : (int)get_post_meta($post_id,'leadership_score',true);
        $overall        = isset($_POST['overallscore']) ? (int)$_POST['overallscore'] : (int)get_post_meta($post_id,'overall',true);
        $encodedHtml    = isset($_POST['stepTwoHtml']) ? (string)$_POST['stepTwoHtml'] : (string)get_post_meta($post_id,'stepTwoHtml',true);
        $options_array  = isset($_POST['optionsArray']) ? json_decode(wp_unslash((string)$_POST['optionsArray']), true) : [];
        $evalautor_sign = isset($_POST['evaluator_signature']) ? (string)$_POST['evaluator_signature'] : '';
        $training_level = isset($_POST['employee_level']) ? (string)$_POST['employee_level'] : (string)get_post_meta($post_id,'employee_level',true);
        $agm            = isset($_POST['agm']) ? trim((string)$_POST['agm']) : '';
        $emp_notes      = isset($_POST['emp_notes']) ? (string)$_POST['emp_notes'] : (string)get_post_meta($post_id,'emp_notes',true);
        $manager_notes  = isset($_POST['manager_notes']) ? (string)$_POST['manager_notes'] : (string)get_post_meta($post_id,'manager_notes',true);

        if (!$associated_emp) { wp_send_json_error(['message'=>'Required fields are missing (employee).']); return; }
        if (!$supervisor_id) {
            $meta_super = (int) get_user_meta($associated_emp, 'supervisor', true);
            if ($meta_super) $supervisor_id = $meta_super;
        }
        if (!$supervisor_id) { wp_send_json_error(['message'=>'Required fields are missing (supervisor).']); return; }
        if (empty($date)) $date = current_time('Y-m-d');

        // If evaluator signs now, create a new post linked to original; otherwise update in-place
        $new_post_id = !empty($evalautor_sign) ? wp_insert_post([
            'post_type'   => 'evaluation',
            'post_status' => 'publish',
            'post_title'  => $existing_post->post_title,
        ]) : $post_id;

        if (!$new_post_id) { wp_send_json_error(['message' => 'Failed to create a new evaluation entry.']); return; }

        if ($new_post_id !== $post_id) {
            $original_meta = get_post_meta($post_id);
            foreach ($original_meta as $key => $values) {
                update_post_meta($new_post_id, $key, maybe_unserialize($values[0]));
            }
            update_post_meta($post_id, 'agmstatus', "approve"); // original sealed
            add_post_meta($new_post_id, 'edited_by', $supervisor_id, true);
            add_post_meta($new_post_id, 'edited_evalution', $post_id, true);
            $exp_eval_date = get_post_meta($post_id, 'exp_eval_date', true);
            if ($exp_eval_date) add_post_meta($new_post_id, 'exp_eval_date', $exp_eval_date, true);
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
        update_post_meta($new_post_id, 'emp_notes', wp_kses_post($emp_notes));
        update_post_meta($new_post_id, 'manager_notes', wp_kses_post($manager_notes));
        if (!empty($agm)) update_post_meta($new_post_id, 'agmstatus', "pending");

        // NEW: persist structured answers
        update_post_meta($new_post_id, 'answers_array', is_array($options_array) ? $options_array : []);

        if (!empty($evalautor_sign)) {
            $evalautor_sign = str_replace(['data:image/png;base64,', ' '], ['', '+'], $evalautor_sign);
            $evaluator_data = base64_decode($evalautor_sign);
            if ($evaluator_data !== false) {
                $upload_dir = wp_upload_dir();
                $file = trailingslashit($upload_dir['basedir']) . 'signatures/evaluator_signature_' . $new_post_id . '.png';
                wp_mkdir_p(dirname($file));
                if (file_put_contents($file, $evaluator_data)) {
                    $url = trailingslashit($upload_dir['baseurl']) . 'signatures/evaluator_signature_' . $new_post_id . '.png';
                    update_post_meta($post_id,    'evaluator_signature_image', $url);
                    update_post_meta($new_post_id,'evaluator_signature_image', $url);
                    update_post_meta($new_post_id,'agmstatus', "approve");
                }
            }
        }

        // Snapshot
       $today = get_post_meta($new_post_id, 'evaluation_date', true);


        $table  = '<table border="1" cellpadding="5" cellspacing="0" style="width:100%; border-collapse:collapse;">';
        $table .= '<thead><tr><th>Evaluation Criteria</th><th>' . esc_html($today) . '</th></tr></thead><tbody>';
        if (is_array($options_array)) {
            foreach ($options_array as $option) {
                $name  = isset($option['name'])  ? sanitize_text_field($option['name'])  : '';
                $label = isset($option['label']) ? sanitize_text_field($option['label']) : '';
                if ($name === '' && $label === '') continue;
                $table .= '<tr><td><strong>' . esc_html($name) . '</strong></td><td>' . esc_html($label) . '</td></tr>';
            }
        }
        $table .= '</tbody></table>';
        wp_update_post(['ID' => $new_post_id, 'post_content' => $table]);

        wp_send_json_success(['message' => 'Evaluation updated successfully.']);
    }

    public function approval_evaluation_data(){
        $current_id = get_current_user_id();
        $loginuser  = wp_get_current_user();

        $post_id = isset($_POST['evaluation_id']) ? (int)$_POST['evaluation_id'] : 0;
        if (!$post_id) { wp_send_json_error(['message'=>'Evaluation ID is missing.','sub_title'=>'']); return; }

        $existing_post = get_post($post_id);
        if (!$existing_post || $existing_post->post_type !== 'evaluation') {
            wp_send_json_error(['message' => 'Invalid evaluation ID.','sub_title'=>'']); return;
        }

        $associated_emp = isset($_POST['associated_employee_id']) ? (int)$_POST['associated_employee_id'] : (int)get_post_meta($post_id,'associated_employee_id',true);
        // $test_out       = isset($_POST['test_out']) ? (($_POST['test_out']=='1')?'1':'0') : (string)get_post_meta($post_id,'test_out',true);
        if (!isset($_POST['test_out'])) {
            wp_send_json_error(['message' => 'Please select Testing Out option (Yes or No).']);
            return;
        }
        $test_out = ($_POST['test_out'] == '1') ? '1' : '0';

        
        $supervisor_id  = isset($_POST['supervisor_id']) ? (int)$_POST['supervisor_id'] : (int)get_post_meta($post_id,'supervisor_id',true);
        if (!$supervisor_id && $associated_emp) {
            $meta_super = (int) get_user_meta($associated_emp, 'supervisor', true);
            if ($meta_super) $supervisor_id = $meta_super;
        }
        $date           = isset($_POST['date']) ? trim((string)$_POST['date']) : (string)get_post_meta($post_id,'evaluation_date',true);
        if (empty($date)) $date = current_time('Y-m-d');

        $skillscore     = isset($_POST['skillscore']) ? (int)$_POST['skillscore'] : (int)get_post_meta($post_id,'skills_score',true);
        $leaderscore    = isset($_POST['leadershipscore']) ? (int)$_POST['leadershipscore'] : (int)get_post_meta($post_id,'leadership_score',true);
        $overall        = isset($_POST['overallscore']) ? (int)$_POST['overallscore'] : (int)get_post_meta($post_id,'overall',true);
        $encodedHtml    = isset($_POST['stepTwoHtml']) ? (string)$_POST['stepTwoHtml'] : (string)get_post_meta($post_id,'stepTwoHtml',true);
        $options_array  = isset($_POST['optionsArray']) ? json_decode(wp_unslash((string)$_POST['optionsArray']), true) : [];
        if (!is_array($options_array)) $options_array = [];

        $evalautor_sign = isset($_POST['evaluator_signature']) ? (string)$_POST['evaluator_signature'] : '';
        $training_level = isset($_POST['employee_level']) ? (string)$_POST['employee_level'] : (string)get_post_meta($post_id,'employee_level',true);
        $submited       = isset($_POST['submited']) ? trim((string)$_POST['submited']) : '';
        $manager_notes  = isset($_POST['manager_notes']) ? (string)$_POST['manager_notes'] : (string)get_post_meta($post_id,'manager_notes',true);
        $director_notes = isset($_POST['director_notes']) ? (string)$_POST['director_notes'] : (string)get_post_meta($post_id,'director_notes',true);

        if (!$associated_emp) { wp_send_json_error(['message'=>'Required fields are missing (employee).','sub_title'=>'']); return; }
        if (!$supervisor_id)  { wp_send_json_error(['message'=>'Required fields are missing (supervisor).','sub_title'=>'']); return; }

        // Update common fields
        update_post_meta($post_id, 'associated_employee_id', $associated_emp);
        update_post_meta($post_id, 'supervisor_id', $supervisor_id);
        update_post_meta($post_id, 'evaluation_date', $date);
        update_post_meta($post_id, 'employee_level', $training_level);
        update_post_meta($post_id, 'test_out', $test_out);
        update_post_meta($post_id, 'skills_score', $skillscore);
        update_post_meta($post_id, 'leadership_score', $leaderscore);
        update_post_meta($post_id, 'stepTwoHtml', $encodedHtml);
        update_post_meta($post_id, 'overall', $overall);
        update_post_meta($post_id, 'manager_notes', wp_kses_post($manager_notes));
        update_post_meta($post_id, 'director_notes', wp_kses_post($director_notes));

        // NEW: persist structured answers
        update_post_meta($post_id, 'answers_array', $options_array);

        // Save approver signature
        if (!empty($evalautor_sign)) {
            $evalautor_sign = str_replace(['data:image/png;base64,', ' '], ['', '+'], $evalautor_sign);
            $evaluator_data = base64_decode($evalautor_sign);
            if ($evaluator_data === false) { wp_send_json_error(['message'=>'Invalid evaluator signature data.','sub_title'=>'']); return; }
            $upload_dir = wp_upload_dir();
            $file = trailingslashit($upload_dir['basedir']) . 'signatures/evaluator_signature_' . $post_id . '_' . $current_id . '.png';
            wp_mkdir_p(dirname($file));
            if (!file_put_contents($file, $evaluator_data)) { wp_send_json_error(['message'=>'Failed to save evaluator signature image.','sub_title'=>'']); return; }
            $key = ($current_id == 3) ? 'director_signature_image' : 'manager_signature_image';
            update_post_meta($post_id, $key, trailingslashit($upload_dir['baseurl']) . 'signatures/evaluator_signature_' . $post_id . '_' . $current_id . '.png');
        }

        // Snapshot content
        $today = get_post_meta($post_id, 'evaluation_date', true);

        $table  = '<table border="1" cellpadding="5" cellspacing="0" style="width:100%; border-collapse:collapse;">';
        $table .= '<thead><tr><th>Evaluation Criteria</th><th>' . esc_html($today) . '</th></tr></thead><tbody>';
        foreach ($options_array as $option) {
            $name  = isset($option['name'])  ? sanitize_text_field($option['name'])  : '';
            $label = isset($option['label']) ? sanitize_text_field($option['label']) : '';
            if ($name === '' && $label === '') continue;
            $table .= '<tr><td><strong>' . esc_html($name) . '</strong></td><td>' . esc_html($label) . '</td></tr>';
        }
        $table .= '</tbody></table>';
        wp_update_post(['ID' => $post_id, 'post_content' => $table]);
        // ✅ Ensure test-out evaluation stays progressing until decision
if ($test_out === '1' && empty($submited)) {
    update_post_meta($post_id, 'evaluation_status', 'progressing');
}


        // Approval flow (only if test-out and a decision was submitted)
//         if (!empty($submited) && $test_out === '1') {
//             $uid      = $current_id;
//             $employee = get_userdata($associated_emp);
//             $emp_name = $employee ? ($employee->display_name ?: $employee->user_login) : ('#' . $associated_emp);

//             if (!$this->is_any_approver($uid)) {
//                 wp_send_json_error(['message' => 'Not authorized to approve test-out.', 'sub_title' => ''], 403);
//                 return;
//             }

//             // FAIL – any approver can fail
//           if (strcasecmp($submited, 'Fail') === 0) {
//                 update_post_meta($post_id, 'agmstatus', 'reject');

//                 // ✅ MARK COMPLETED
//                 update_post_meta($post_id, 'evaluation_status', 'completed');

//                 update_post_meta(
//                     $post_id,
//                     'who_reject',
//                     'Rejected by ' . $loginuser->display_name . ' on ' . date('m/d/Y') . '.'
//                 );

//                 wp_send_json_success([
//                     'message'   => 'Rejection',
//                     'sub_title' => 'Thank you for reviewing the evaluation.'
//                 ]);
//                 return;
//             }


//             // PASS – final approver (Emily)
//             if ($this->is_final_approver($uid)) {
//                 $old_step = (int) get_post_meta($post_id, 'approvestep', true);
//                 update_post_meta($post_id, 'approvestep', 2);
//                 $msg = ($old_step === 1)
//                     ? 'Second Level Approved by ' . $loginuser->display_name . ' on ' . date('m/d/Y') . '.'
//                     : 'Approved by ' . $loginuser->display_name . ' on ' . date('m/d/Y') . '.';
//                 update_post_meta($post_id, 'approval_level_2', $msg);

//                 $new_level = $this->advance_employee_level($associated_emp);
//                update_post_meta($post_id, 'agmstatus', 'approve');

// // ✅ MARK COMPLETED
// update_post_meta($post_id, 'evaluation_status', 'completed');

// $sub_title = sprintf(
//     'Final approval recorded. %s has been advanced to %s.',
//     esc_html($emp_name),
//     esc_html(strtoupper($new_level))
// );

// wp_send_json_success([
//     'message'   => 'Approval',
//     'sub_title' => $sub_title
// ]);
// return;

//             }

//             // PASS – first-layer approver (Cindy/Sierra)
//             if ($this->is_first_layer_approver($uid)) {
//                 if ($uid === 88) {
//                     update_post_meta($post_id, 'approval_level_1_cindy', 'Approved by Cindy Dillon on ' . date('m/d/Y') . '.');
//                 } elseif ($uid === 91) {
//                     update_post_meta($post_id, 'approval_level_1_sierra', 'Approved by Sierra Lampman on ' . date('m/d/Y') . '.');
//                 }

//                 update_post_meta($post_id, 'approvestep', 1);
//                 update_post_meta($post_id, 'approval_level_1', 'First Level Approved by ' . $loginuser->display_name . ' on ' . date('m/d/Y') . '.');

//                 // Email Emily for final approval
//                 $link    = add_query_arg(['evalId' => (int)$post_id], home_url('/approval-evaluation/'));
//                 $subject = $emp_name . "'s Test Out Evaluation approved (First Level)";
//                 $body    = sprintf(
//                     "Hi Emily,<br><br>%s's test out evaluation has received first-level approval. Please review for final approval: <a href=\"%s\">%s</a>.<br><br>Thanks,<br>PJ PPP",
//                     esc_html($emp_name), esc_url($link), esc_html($link)
//                 );
//                 $from    = sprintf('%s <%s>', get_bloginfo('name'), get_option('admin_email'));
//                 if (!empty($this->emily_email)) {
//                     $headers = ['From: ' . $from];
//                     add_filter('wp_mail_content_type', [$this,'content_type_html']);
//                     wp_mail($this->emily_email, $subject, $body, $headers);
//                     remove_filter('wp_mail_content_type', [$this,'content_type_html']);
//                 }

//                 // Mark status approved-at-this-step (final still pending)
//                 update_post_meta($post_id, 'agmstatus', 'approve');

//                 $sub_title = 'First-level approval recorded. Emily has been notified for final approval.';
//                 wp_send_json_success(['message' => 'Approval', 'sub_title' => $sub_title]);
//                 return;
//             }

//             wp_send_json_error(['message' => 'Unhandled approval state.', 'sub_title' => ''], 400);
//             return;
//         }




// ------------------------new ------------------------------

if (!empty($submited) && $test_out === '1') {

    $uid      = $current_id;
    $employee = get_userdata($associated_emp);
    $emp_name = $employee ? ($employee->display_name ?: $employee->user_login) : ('#' . $associated_emp);

    // ✅ ADMIN BYPASS (IMPORTANT)
    // if (!current_user_can('administrator') && !$this->is_any_approver($uid)) {
    //     wp_send_json_error([
    //         'message'   => 'Not authorized to approve test-out.',
    //         'sub_title' => ''
    //     ], 403);
    //     return;
    // }

    $assigned_supervisor = (int) get_post_meta($post_id, 'supervisor_id', true);

if (
    !current_user_can('administrator') &&
    !$this->is_any_approver($uid) &&
    $uid !== $assigned_supervisor
) {
    wp_send_json_error([
        'message'   => 'Not authorized to approve test-out.',
        'sub_title' => ''
    ], 403);
    return;
}

    // =========================
    // ❌ FAIL CASE
    // =========================
    if (strcasecmp($submited, 'Fail') === 0) {

        update_post_meta($post_id, 'agmstatus', 'reject');
        update_post_meta($post_id, 'evaluation_status', 'completed');

        update_post_meta(
            $post_id,
            'who_reject',
            'Rejected by ' . $loginuser->display_name . ' on ' . date('m/d/Y') . '.'
        );

        wp_send_json_success([
            'message'   => 'Rejected',
            'sub_title' => 'Evaluation has been rejected successfully.'
        ]);
        return;
    }

    // =========================
    // ✅ PASS CASE
    // =========================
    if (strcasecmp($submited, 'Pass') === 0) {

        // 🔥 ADMIN → DIRECT FINAL APPROVAL
        if (current_user_can('administrator')) {

            $new_level = $this->advance_employee_level($associated_emp);

            update_post_meta($post_id, 'approvestep', 2);
            update_post_meta($post_id, 'agmstatus', 'approve');
            update_post_meta($post_id, 'evaluation_status', 'completed');

            update_post_meta(
                $post_id,
                'approval_level_2',
                'Approved by Admin (' . $loginuser->display_name . ') on ' . date('m/d/Y') . '.'
            );

            wp_send_json_success([
                'message'   => 'Approved',
                'sub_title' => sprintf(
                    'Admin approval done. %s advanced to %s.',
                    esc_html($emp_name),
                    esc_html(strtoupper($new_level))
                )
            ]);
            return;
        }

        // =========================
        // FINAL APPROVER (Emily)
        // =========================
        if ($this->is_final_approver($uid)) {

            $old_step = (int) get_post_meta($post_id, 'approvestep', true);

            update_post_meta($post_id, 'approvestep', 2);

            $msg = ($old_step === 1)
                ? 'Second Level Approved by ' . $loginuser->display_name . ' on ' . date('m/d/Y') . '.'
                : 'Approved by ' . $loginuser->display_name . ' on ' . date('m/d/Y') . '.';

            update_post_meta($post_id, 'approval_level_2', $msg);

            $new_level = $this->advance_employee_level($associated_emp);

            update_post_meta($post_id, 'agmstatus', 'approve');
            update_post_meta($post_id, 'evaluation_status', 'completed');

            wp_send_json_success([
                'message'   => 'Approved',
                'sub_title' => sprintf(
                    'Final approval recorded. %s advanced to %s.',
                    esc_html($emp_name),
                    esc_html(strtoupper($new_level))
                )
            ]);
            return;
        }


        // =========================
// ✅ SUPERVISOR APPROVER (NEW)
// =========================
$assigned_supervisor = (int) get_post_meta($post_id, 'supervisor_id', true);

if ($uid === $assigned_supervisor) {

    update_post_meta($post_id, 'approvestep', 1);

    update_post_meta(
        $post_id,
        'approval_level_1',
        'Approved by Supervisor (' . $loginuser->display_name . ') on ' . date('m/d/Y') . '.'
    );

    update_post_meta($post_id, 'agmstatus', 'approve');

    wp_send_json_success([
        'message'   => 'Approved',
        'sub_title' => 'Supervisor approval recorded.'
    ]);
    return;
}




        // =========================
        // FIRST LEVEL APPROVER
        // =========================
        if ($this->is_first_layer_approver($uid)) {

            if ($uid === 88) {
                update_post_meta($post_id, 'approval_level_1_cindy', 'Approved by Cindy Dillon on ' . date('m/d/Y') . '.');
            } elseif ($uid === 91) {
                update_post_meta($post_id, 'approval_level_1_sierra', 'Approved by Sierra Lampman on ' . date('m/d/Y') . '.');
            }

            update_post_meta($post_id, 'approvestep', 1);

            update_post_meta(
                $post_id,
                'approval_level_1',
                'First Level Approved by ' . $loginuser->display_name . ' on ' . date('m/d/Y') . '.'
            );

            update_post_meta($post_id, 'agmstatus', 'approve');

            // 📧 EMAIL TO FINAL APPROVER
            $link    = add_query_arg(['evalId' => (int)$post_id], home_url('/approval-evaluation/'));
            $subject = $emp_name . "'s Test Out Evaluation approved (First Level)";
            $body    = sprintf(
                "Hi Emily,<br><br>%s's test out evaluation has received first-level approval.<br><br>Please review here: <a href=\"%s\">%s</a><br><br>Thanks,<br>PJ PPP",
                esc_html($emp_name),
                esc_url($link),
                esc_html($link)
            );

            if (!empty($this->emily_email)) {
                add_filter('wp_mail_content_type', [$this,'content_type_html']);
                wp_mail($this->emily_email, $subject, $body);
                remove_filter('wp_mail_content_type', [$this,'content_type_html']);
            }

            wp_send_json_success([
                'message'   => 'Approved',
                'sub_title' => 'First-level approval recorded. Final approver notified.'
            ]);
            return;
        }

        // ❌ ROLE NOT MATCH
        wp_send_json_error([
            'message' => 'User role not allowed for approval.'
        ], 403);
        return;
    }

    // ❌ UNKNOWN VALUE
    wp_send_json_error([
        'message' => 'Invalid approval action.'
    ], 400);
    return;
}

// --------------------------------end-----------------------------------------
        // Non test-out / no decision
        wp_send_json_success([
            'message'   => 'Evaluation updated successfully.',
            'sub_title' => 'Thank you for submitting your evaluation. The revised score has been saved and will be reflected on the <a href="/" style="color:#f00; text-decoration: underline;">dashboard</a>.'
        ]);
    }

    /* ============================
     *     Questions AJAX (ACF)
     * ============================ */
//     public function filter_posts_by_level(){
//         $level    = isset($_POST['level']) ? sanitize_text_field($_POST['level']) : '';
//         $test_out = isset($_POST['test_out']) ? (string) $_POST['test_out'] : '0';
//         if (!$level) wp_send_json_error('Invalid level selected.');

//        $criteria_slugs = [
//     'knowledge'  => 'knowledge-based-evaluation',
//     'leadership' => 'leadership-based-evaluation',
// ];

// if ($test_out !== '1') {
//     $criteria_slugs['next'] = 'next-level-development';
// }


//         $out = [];

//         foreach ($criteria_slugs as $key => $slug) {
//             $args = [
//                 'post_type'      => 'questions',
//                 'posts_per_page' => -1,
//                 'post_status'    => 'publish',
//                 'tax_query'      => [
//                     'relation' => 'AND',
//                     ['taxonomy'=>'level',   'field'=>'slug','terms'=>$level],
//                     ['taxonomy'=>'criteria','field'=>'slug','terms'=>$slug],
//                 ],
//             ];

//             $test_out_on = ($test_out === '1');
//             if ($test_out_on) {
//                 // Only show questions explicitly marked as Test Out
//               $args['meta_query'] = [
//     'relation' => 'OR',
//     [ 'key' => '_test_out_checkbox', 'value' => '1', 'compare' => '=' ],
//     [ 'key' => '_test_out_checkbox', 'compare' => 'NOT EXISTS' ], // ← this fixes level 3
// ];

//             } else {
//                 // NOT testing out → exclude Test Out questions
//                 // Keep questions that (a) don't have the flag at all, (b) have it empty, or (c) have it set to "0"
//                 $args['meta_query'] = [
//                     'relation' => 'OR',
//                     [ 'key' => '_test_out_checkbox', 'compare' => 'NOT EXISTS' ],
//                     [ 'key' => '_test_out_checkbox', 'value' => '',  'compare' => '=' ],
//                     [ 'key' => '_test_out_checkbox', 'value' => '0', 'compare' => '=' ],
//                 ];
//             }

//             $posts = get_posts($args);
//             $out[$key] = '';

//             $prefix = ($slug==='knowledge-based-evaluation') ? 'knowledge'
//                    : (($slug==='leadership-based-evaluation') ? 'leadership' : 'next');

//             if ($posts) {
//                 foreach ($posts as $p) {
//                     $out[$key] .= "<div class='question-item radio-main'>";
//                     $out[$key] .= "<legend>".esc_html($p->post_title)."</legend>";

//                     $is_oe = (get_post_meta($p->ID, '_open_ended_checkbox', true) === '1');
//                     if ($is_oe) {
//                         $tid   = $prefix."_oe_".$p->ID."_text";
//                         $tname = $prefix."_".$p->ID;
//                         $out[$key] .= "<div class='open-ended-wrap'>";
//                         $out[$key] .= "  <label for='".esc_attr($tid)."'>".esc_html__('Your Answer','employee-evaluation-portal')."</label>";
//                         $out[$key] .= "  <textarea class='open-ended-answer' name='".esc_attr($tname)."' id='".esc_attr($tid)."' rows='3' data-title='".esc_attr($p->post_title)."' data-type='open-ended' required></textarea>";
//                         $out[$key] .= "</div>";
//                     } else {
//                         if (have_rows('value', $p->ID)) {
//                             $out[$key] .= "<div class='radio-options'>";
//                             while (have_rows('value', $p->ID)) {
//                                 the_row();
//                                 $label = get_sub_field('label');
//                                 $value = get_sub_field('value');
//                                 $input_id = $prefix."_".$p->ID."_".sanitize_title((string)$value);
//                                 $name     = $prefix."_".$p->ID;

//                                 $out[$key] .= "<div class='choicediv'><label for='".esc_attr($input_id)."'>";
//                                 $out[$key] .= "<input type='radio' name='".esc_attr($name)."' value='".esc_attr($value)."' id='".esc_attr($input_id)."' data-title='".esc_attr($p->post_title)."' data-label='".esc_attr($label)."' required />";
//                                 $out[$key] .= esc_html($label)."</label></div>";
//                             }
//                             $out[$key] .= "</div>";
//                         } else {
//                             $out[$key] .= "<p>".esc_html__('No options available for this question.','employee-evaluation-portal')."</p>";
//                         }
//                     }

//                     $out[$key] .= "<div class='merchent_notes'>";
//                     $out[$key] .= "  <label for='".esc_attr($prefix."_notes_".$p->ID)."'>".esc_html__('Note','employee-evaluation-portal')."</label>";
//                     $out[$key] .= "  <input type='text' name='".esc_attr($prefix."_notes_".$p->ID)."' id='".esc_attr("notes_".$p->ID)."' value='' />";
//                     $out[$key] .= "</div>";

//                     $out[$key] .= "<p>".wp_kses_post($p->post_content)."</p>";
//                     $out[$key] .= "<p class='error-mesage'>".esc_html__('This field is Required !','employee-evaluation-portal')."</p>";
//                     $out[$key] .= "</div>";
//                 }
//             } else {
//                 $out[$key] = "<p>".sprintf(esc_html__('No posts found for %s.','employee-evaluation-portal'), esc_html($slug))."</p>";
//             }
       

//         }

//         wp_send_json_success($out);
//     }


public function filter_posts_by_level(){

    $level    = isset($_POST['level']) ? sanitize_text_field($_POST['level']) : '';
    $test_out = isset($_POST['test_out']) ? (string) $_POST['test_out'] : '0';

    // fallback (edit case)
    if (!$level) {
        $eval_id = isset($_POST['evaluation_id']) ? (int) $_POST['evaluation_id'] : 0;
        if ($eval_id) {
            $level = get_post_meta($eval_id, 'employee_level', true);
        }
    }

    if (!$level) {
        wp_send_json_error('Invalid level selected.');
    }

    // normalize level
    $level = strtolower(trim($level));

    $map = [
        'entry'   => 'l1',
        'level 1' => 'l1',
        'level 2' => 'l2',
        'level 3' => 'l3',
        'l1'      => 'l1',
        'l2'      => 'l2',
        'l3'      => 'l3',
        'agm'     => 'l3',
        'gm'      => 'l3',
        'as'      => 'l3',
    ];

    if (isset($map[$level])) {
        $level = $map[$level];
    }

    $out = [
        'knowledge'  => '',
        'leadership' => '',
        'next'       => ''
    ];

    /* =====================================================
       ✅ TEST OUT FLOW (ONLY checked questions)
    ===================================================== */
    if ($test_out === '1') {

        $args = [
            'post_type'      => 'questions',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'tax_query'      => [
                [
                    'taxonomy' => 'level',
                    'field'    => 'slug',
                    'terms'    => $level
                ]
            ],
            'meta_query' => [
                [
                    'key'     => '_test_out_checkbox',
                    'value'   => '1',
                    'compare' => '='
                ]
            ]
        ];

        $posts = get_posts($args);

        if ($posts) {
            foreach ($posts as $p) {

                $out['next'] .= "<div class='question-item radio-main'>";
                $out['next'] .= "<legend>".esc_html($p->post_title)."</legend>";

                if (have_rows('value', $p->ID)) {

                    $out['next'] .= "<div class='radio-options'>";

                    while (have_rows('value', $p->ID)) {
                        the_row();

                        $label = get_sub_field('label');
                        $value = get_sub_field('value');

                        $input_id = "testout_".$p->ID."_".sanitize_title($value);
                        $name     = "testout_".$p->ID;

                        $out['next'] .= "<div class='choicediv'>
                            <label>
                                <input type='radio'
                                    name='".esc_attr($name)."'
                                    value='".esc_attr($value)."' />
                                ".esc_html($label)."
                            </label>
                        </div>";
                    }

                    $out['next'] .= "</div>";
                }

                $out['next'] .= "</div>";
            }
        }

        wp_send_json_success($out);
        return; // 🔥 VERY IMPORTANT (stops loop)
    }

    /* =====================================================
       ✅ NORMAL FLOW (existing logic)
    ===================================================== */

    $criteria_slugs = [
        'knowledge'  => 'knowledge-based-evaluation',
        'leadership' => 'leadership-based-evaluation',
        'next'       => 'next-level-development',
    ];

    foreach ($criteria_slugs as $key => $slug) {

        $args = [
            'post_type'      => 'questions',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'tax_query'      => [
                'relation' => 'AND',
                [
                    'taxonomy' => 'level',
                    'field'    => 'slug',
                    'terms'    => $level
                ],
                [
                    'taxonomy' => 'criteria',
                    'field'    => 'slug',
                    'terms'    => $slug
                ],
            ],
        ];

        $posts = get_posts($args);

        if ($posts) {
            foreach ($posts as $p) {

                $out[$key] .= "<div class='question-item radio-main'>";
                $out[$key] .= "<legend>".esc_html($p->post_title)."</legend>";

                if (have_rows('value', $p->ID)) {

                    $out[$key] .= "<div class='radio-options'>";

                    while (have_rows('value', $p->ID)) {
                        the_row();

                        $label = get_sub_field('label');
                        $value = get_sub_field('value');

                        $input_id = $key."_".$p->ID."_".sanitize_title($value);
                        $name     = $key."_".$p->ID;

                        $out[$key] .= "<div class='choicediv'>
                            <label>
                                <input type='radio'
                                    name='".esc_attr($name)."'
                                    value='".esc_attr($value)."' />
                                ".esc_html($label)."
                            </label>
                        </div>";
                    }

                    $out[$key] .= "</div>";
                }

                $out[$key] .= "</div>";
            }
        }
    }

    wp_send_json_success($out);
}



}

/* Boot */
if (class_exists('Evaluation_Form')) {
    new Evaluation_Form();
}
