<?php
$current_user = $loginUser;
$employee_levels = ['as', 'gm', 'l3', 'l2', 'l1', 'entry']; 
?>
<div class="dd-org-chat">
    <div class="dd-sec-head">
        <div class="dd-title titleuserlistindiv" style="">
            <h2><?php echo get_the_title(); ?></h2>
            <?php if(get_the_title() === "Org Chart"){
                ?>
                <div class="iconview">
                    <div class="gridview"><i class="fa-solid fa-grip"></i></div>
                    <div class="listview"><i class="fa-solid fa-list"></i></div>
                </div>
                <?php
            } ?>
        </div>
        <div class="dd-other"></div>
    </div>
    <div class="dd-sec-main">

        
            <?php


// $users = get_users($ARGS->user_args($current_user->ID, $current_user->roles));
// print_r($ARGS->user_args($current_user->ID, $current_user->roles));
            $args_users = $ARGS->user_args($current_user->ID, $current_user->roles);
            if(!empty($args_users)){
                $users = get_users($args_users);
                usort($users, function ($a, $b) use ($employee_levels) {
                    $level_a = get_user_meta($a->ID, 'employee_level', true);
                    $level_b = get_user_meta($b->ID, 'employee_level', true);
                
                    $index_a = array_search($level_a, $employee_levels);
                    $index_b = array_search($level_b, $employee_levels);
                
                    // If level is not found, push to the end by assigning a high index
                    $index_a = ($index_a === false) ? PHP_INT_MAX : $index_a;
                    $index_b = ($index_b === false) ? PHP_INT_MAX : $index_b;
                
                    return $index_a - $index_b;
                });
            }else{
                $users = [];
            }
            
            
            // Check if there are no users and use the else block to show "No users found" when count is 0
            if (count($users) > 0) {
                ?>
                <div class="dd-user-container" id="user-grid-view">
                <?php
            foreach ($users as $user) {
                // $data = $helperFunctions->get_user_data($user->ID);
                $data = $helperFunctions->get_current_user_data($user->ID);
                // print_r($data);
            ?>
                <div class="dd-user-box"  data-score="<?php echo esc_attr($data['skill_score']??''); ?>">
                    <a href="<?php echo esc_url($data['user_edit_link']); ?>" target="_blank">
                        <div class="dd-user-top">
                            <div class="dd-user-img">
                                <p class="name"><?php echo !empty($data['user_name']) ? esc_html($data['user_name']) : esc_html($data['user_username']); ?></p>
                                <?php
                                $date = esc_html($data['start_date']); ?>
                                <p class="start_date">Started: <?php echo $date; ?></p>
                                <p class="store-name"><?php echo esc_html($data['store_name']??''); ?></p>
                            </div>

                            <div class="dd-user-score">
                                <h3><?php
                                //  echo !empty($data['skill_score']) ? esc_html($data['skill_score']) . '%' : 'No Score'; 
                                
                                echo (!empty($data['approved_score']) || $data['approved_score'] == '0') 
                                ? (($data['approved_score'] == 'Pending') 
                                    ? 'Pending' 
                                    : esc_html($data['approved_score']) . '%') 
                                : 'No Score';
                                
                                 
                                 ?></h3>
                                <p class="supervisor-name"><?php echo !empty($data['supervisor_name']) ? esc_html($data['supervisor_name']) : esc_html($data['supervisor_username']); ?></p>
                            </div>
                        </div>

                        <div class="dd-user-bottom">
                            <div class="dd-user-certified">
                                <?php
                                $serv_safe_certified = esc_html($data['servSafe_certified']);

                                $icon_color = ($serv_safe_certified == 1) ? '#467c3a' : '#504f4f99';
                                ?>

                                <i class="fa-solid fa-certificate fa-2x" style="color: <?php echo $icon_color; ?>;"></i>
                            </div>
                            <div class="dd-food-handler">
                                <?php
                                $foodhandler_certified = esc_html($data['foodhandler_certified']);
                                $icon_color = ($foodhandler_certified == 1) ? '#467c3a' : '#504f4f99';
                                ?>
                                <i class="fa-solid fa-id-card-clip fa-2x" style="color: <?php echo $icon_color; ?>;"></i>
                            </div>
                            <div class="dd-driving">
                                <?php
                                $driving_ability = esc_html($data['driving_ability']??'');
                                $icon_color = ($driving_ability == 1) ? '#467c3a' : '#504f4f99';
                                ?>
                                <i class="fa-solid fa-car fa-2x" style="color: <?php echo $icon_color; ?>;"></i>
                            </div>

                            <div class="dd-salary">
                                <?php
                                $salary = esc_html($data['salary']);
                                $text = ($salary == 1) ? 'Hourly' : 'Salary';
                                ?>
                                <p><?php echo $text; ?></p>
                            </div>
                            <div class="dd-date">
                                <p class="level"><?php echo esc_html($data['employee_level']); ?></p>
                            </div>
                        </div>
                    </a>
                </div>
            
            <?php
            }
            ?>
            </div>

            <!-- list view -->
            <div class="dd-user-container-list" id="user-list-view" style="display:none;">
                <?php
            foreach ($users as $user) {
                $data = $helperFunctions->get_user_data($user->ID);
                // print_r($data);
            ?>
                <div class="dd-user-box" style="margin-bottom: 20px;">
                    <a href="<?php echo esc_url($data['user_edit_link']); ?>" target="_blank">
                        <div class="dd-user-top">
                            <div class="dd-user-img">
                                <p class="name"><?php echo !empty($data['user_name']) ? esc_html($data['user_name']) : esc_html($data['user_username']); ?></p>
                                <?php
                                $date = esc_html($data['start_date']); ?>
                                <p class="start_date">Started: <?php echo $date; ?></p>
                                <p class="store-name"><?php echo esc_html($data['store_name']); ?></p>
                            </div>

                            <div class="dd-user-score" style="text-align:right;">
                                <h3><?php echo !empty($data['skill_score']) ? esc_html($data['skill_score']) . '%' : 'No Score'; ?></h3>
                                <p class="supervisor-name"><?php echo !empty($data['supervisor_name']) ? esc_html($data['supervisor_name']) : esc_html($data['supervisor_username']); ?></p>
                            </div>
                        </div>

                        <div class="dd-user-bottom">
                            <div class="dd-user-certified">
                                <?php
                                $serv_safe_certified = esc_html($data['servSafe_certified']);

                                $icon_color = ($serv_safe_certified == 1) ? '#467c3a' : '#504f4f99';
                                ?>

                                <i class="fa-solid fa-certificate fa-2x" style="color: <?php echo $icon_color; ?>;"></i>
                            </div>
                            <div class="dd-food-handler">
                                <?php
                                $foodhandler_certified = esc_html($data['foodhandler_certified']);
                                $icon_color = ($foodhandler_certified == 1) ? '#467c3a' : '#504f4f99';
                                ?>
                                <i class="fa-solid fa-id-card-clip fa-2x" style="color: <?php echo $icon_color; ?>;"></i>
                            </div>
                            <div class="dd-driving">
                                <?php
                                $driving_ability = esc_html($data['driving_ability']);
                                $icon_color = ($driving_ability == 1) ? '#467c3a' : '#504f4f99';
                                ?>
                                <i class="fa-solid fa-car fa-2x" style="color: <?php echo $icon_color; ?>;"></i>
                            </div>

                            <div class="dd-salary">
                                <?php
                                $salary = esc_html($data['salary']);
                                $text = ($salary == 1) ? 'Hourly' : 'Salary';
                                ?>
                                <p><?php echo $text; ?></p>
                            </div>
                            <div class="dd-date">
                                <p class="level"><?php echo esc_html($data['employee_level']); ?></p>
                            </div>
                        </div>
                    </a>
                </div>
            
            <?php
            }
            ?>
            </div>

            <?php
            } else {
                echo 'No Employee Found.';
            }
            ?>
        
    </div>
    <div class="dd-sec-footer">
        <div class="btn-box">
            <a href="/org-chart/" class="btnn btnn-black">View All Team Members</a>
        </div>
    </div>
</div>