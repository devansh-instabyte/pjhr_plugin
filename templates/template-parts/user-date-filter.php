<div class="dd-filter">
    <form method="GET" class="evaluation-filter" action="<?php echo get_permalink(); ?>">
        <?php if (!in_array('assistant_manager', $loginUser->roles)) { ?>
            <?php
            $current_user_id = $loginUser->ID;

            $user_args = [
                'orderby'     => 'display_name',
                'order'       => 'ASC',
                'fields'      => ['ID', 'display_name'],
                'meta_query'  => [],
            ];

            if (in_array('manager', $loginUser->roles)) {
                $user_args['meta_query'][] = [
                    'key'     => 'supervisor',
                    'value'   => $current_user_id,
                    'compare' => '='
                ];
            } elseif (in_array('area_supervisor', $loginUser->roles)) {
                $manager_ids = get_users([
                    'role'       => 'manager',
                    'meta_key'   => 'supervisor',
                    'meta_value' => $current_user_id,
                    'fields'     => ['ID']
                ]);

                $manager_ids = wp_list_pluck($manager_ids, 'ID');

                $user_args['meta_query'][] = [
                    'relation' => 'OR',
                    [
                        'key'     => 'supervisor',
                        'value'   => $current_user_id,
                        'compare' => '='
                    ],
                    [
                        'key'     => 'supervisor',
                        'value'   => $manager_ids,
                        'compare' => 'IN'
                    ]
                ];
            }

            $users = get_users($user_args);
            ?>
           

        <select name="filter-user" id="filter-user">
            <option value="">Filter By User</option>
            <?php foreach ($users as $user): 
                $selected = (isset($_GET['filter-user']) && $_GET['filter-user'] == $user->ID) ? 'selected' : '';
            ?>
                <option value="<?php echo esc_attr($user->ID); ?>" <?php echo $selected; ?>>
                    <?php echo esc_html($user->display_name); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <?php } ?>

        <select name="filter-position" id="filter-position">
            <option value="" <?php selected( isset($_GET['filter-position']) ? $_GET['filter-position'] : '', '' ); ?>>Filter By Position</option>
            <?php
            $employee_levels = array( 'entry', 'l1', 'l2', 'l3' ); 
            foreach ( $employee_levels as $level ) {
                // Check if the level is selected and mark it as selected
                $display_level = ($level === 'entry') ? 'Entry Level' : ucwords($level);
                $selected = ( isset( $_GET['filter-position'] ) && $_GET['filter-position'] == $level ) ? 'selected' : '';
                echo '<option value="' . esc_attr( $level ) . '" ' . $selected . '>' . esc_html( $display_level ) . '</option>';
            }
            ?>
        </select>


        <input 
            type="text" 
            id="filter-date-range" 
            name="filter-date-range" 
            placeholder="Select Date Range"
            value="<?php echo esc_attr($_GET['filter-date-range'] ?? ''); ?>" 
            readonly
        />

        <button type="button" id="reset-filters" class="btnn btnn-black">Reset Filters</button>
    </form>
</div>