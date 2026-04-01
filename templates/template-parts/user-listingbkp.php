<?php
$current_user = wp_get_current_user();
?>
<div class="dd-org-chat">
    <div class="dd-sec-head">
        <div class="dd-title">
            <h2><?php echo get_the_title(); ?></h2>
        </div>
        <div class="dd-other"></div>
    </div>
    <div class="dd-sec-main">

        <div class="dd-user-container">
            <?php


$users = get_users($ARGS->user_args($current_user->ID, $current_user->roles));

            $users = get_users($ARGS->user_args($current_user->ID, $current_user->roles));
            foreach ($users as $user) {
                $data = $helperFunctions->get_user_data($user->ID);
                // print_r($data);
            ?>
                <div class="dd-user-box">
                    <a href="<?php echo esc_url($data['user_edit_link']); ?>" target="_blank">
                        <div class="dd-user-top">
                            <div class="dd-user-img">
                                <p class="name"><?php echo !empty($data['user_name']) ? esc_html($data['user_name']) : esc_html($data['user_username']); ?></p>
                                <?php
                                $date = esc_html($data['start_date']); ?>
                                <p class="start_date">Started: <?php echo $date; ?></p>
                                <p class="store-name"><?php echo esc_html($data['store_name']); ?></p>
                            </div>

                            <div class="dd-user-score">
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
    </div>
    <div class="dd-sec-footer">
        <div class="btn-box">
            <a href="/org-chart/" class="btnn btnn-black">View All Team Members</a>
        </div>
    </div>
</div>