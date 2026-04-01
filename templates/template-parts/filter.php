<?php
    if (!defined('ABSPATH')) {
        exit;
    }

?>
<div class="dd-filter">
    <form method="GET" action="">
        <!-- Filter by Area/Store -->

        <?php if (array_intersect(['director', 'administrator'], $loginUser->roles)) { ?>
        <!-- Filter by Area -->
        <select name="filter-area" id="filter-area">
            <option value="" <?php selected(isset($_GET['filter-area']) ? $_GET['filter-area'] : '', ''); ?>>
                Filter By Area
            </option>
            <?php
            // Check if a store is selected first, then show the associated area
            if (isset($_GET['filter-store']) && !empty($_GET['filter-store'])) {
                $selected_store_id = $_GET['filter-store'];
                $store_area_terms = wp_get_post_terms($selected_store_id, 'area');

                if (!empty($store_area_terms)) {
                    // Display only the area related to the selected store
                    foreach ($store_area_terms as $area_term) {
                        echo '<option value="' . esc_attr($area_term->term_id) . '" ' . selected(isset($_GET['filter-area']) ? $_GET['filter-area'] : '', $area_term->term_id, false) . '>' . esc_html($area_term->name) . '</option>';
                    }
                }
            } else {
                // If no store is selected, show all areas
                $area_terms = get_terms([
                    'taxonomy'   => 'area',
                    'hide_empty' => false,
                ]);

                if (!is_wp_error($area_terms) && !empty($area_terms)) {
                    foreach ($area_terms as $term) {
                        echo '<option value="' . esc_attr($term->term_id) . '" ' . selected(isset($_GET['filter-area']) ? $_GET['filter-area'] : '', $term->term_id, false) . '>' . esc_html($term->name) . '</option>';
                    }
                }
            }
            ?>
        </select>

        <!-- Filter by Store -->
        <select name="filter-store" id="filter-store">
            <option value="" <?php selected(isset($_GET['filter-store']) ? $_GET['filter-store'] : '', ''); ?>>
                Filter By Store
            </option>
            <?php
            // Check if an area is selected or show all stores by default
            if (isset($_GET['filter-area']) && !empty($_GET['filter-area'])) {
                $selected_area = $_GET['filter-area'];
                $store_query = new WP_Query([
                    'post_type'      => 'store',
                    'posts_per_page' => -1,
                    'tax_query'      => [
                        [
                            'taxonomy' => 'area',
                            'field'    => 'term_id',
                            'terms'    => $selected_area,
                        ],
                    ],
                ]);
            } else {
                // If no area is selected, show stores from all areas
                $store_query = new WP_Query([
                    'post_type'      => 'store',
                    'posts_per_page' => -1,
                ]);
            }

            if ($store_query->have_posts()) {
                while ($store_query->have_posts()) {
                    $store_query->the_post();
                    $store_name = get_the_title();
                    $store_id   = get_the_ID();
                    $selected   = (isset($_GET['filter-store']) && $_GET['filter-store'] == $store_id) ? 'selected' : '';
                    echo '<option value="' . esc_attr($store_id) . '" ' . $selected . '>' . esc_html($store_name) . '</option>';
                }
            } else {
                // If no stores are found, show a message
                echo '<option value="">No stores available</option>';
            }

            wp_reset_postdata();
            ?>
        </select>

         <?php } ?>
         
         
         <?php if (array_intersect(['area_supervisor'], $loginUser->roles)) { 
            $area_id = get_user_meta($loginUser->ID, 'area', true);    
        ?>
        <!-- Filter by Store -->
        <select name="filter-store" id="filter-store">
            <option value="" <?php selected(isset($_GET['filter-store']) ? $_GET['filter-store'] : '', ''); ?>>
                Filter By Store
            </option>
            <?php
            // Show all stores by Area
                $selected_area = $_GET['filter-area'];
                $store_query = new WP_Query([
                    'post_type'      => 'store',
                    'posts_per_page' => -1,
                    'tax_query'      => [
                        [
                            'taxonomy' => 'area',
                            'field'    => 'term_id',
                            'terms'    => $area_id,
                        ],
                    ],
                ]);


            if ($store_query->have_posts()) {
                while ($store_query->have_posts()) {
                    $store_query->the_post();
                    $store_name = get_the_title();
                    $store_id   = get_the_ID();
                    $selected   = (isset($_GET['filter-store']) && $_GET['filter-store'] == $store_id) ? 'selected' : '';
                    echo '<option value="' . esc_attr($store_id) . '" ' . $selected . '>' . esc_html($store_name) . '</option>';
                }
            } else {
                // If no stores are found, show a message
                echo '<option value="">No stores available</option>';
            }

            wp_reset_postdata();
            ?>
        </select>

         <?php } ?>  


        <!-- Filter by Position -->
        <select name="filter-position" id="filter-position">
            <option value="" <?php selected(isset($_GET['filter-position']) ? $_GET['filter-position'] : '', ''); ?>>
                Filter By Position
            </option>
            <?php


            if (in_array('area_supervisor', $loginUser->roles)) {
                $employee_levels = ['GM', 'l3', 'l2', 'l1', 'entry'];
            }
            if (in_array('manager', $loginUser->roles)) {
                $employee_levels = ['l3', 'l2', 'l1', 'entry'];
            }

            if (array_intersect(['administrator', 'director'], $loginUser->roles)) {
                $employee_levels = ['AS', 'GM', 'l3', 'l2', 'l1', 'entry'];
            }          
            foreach ($employee_levels as $level) {
                $display_level = ($level === 'entry') ? 'Entry Level' : ucwords($level);
                $selected = (isset($_GET['filter-position']) && $_GET['filter-position'] == $level) ? 'selected' : '';
                echo '<option value="' . esc_attr($level) . '" ' . $selected . '>' . esc_html($display_level) . '</option>';
            }
            ?>
        </select>

        <!-- Sort By -->
        <select name="filter-sortby" id="filter-sortby">
            <option value="" <?php selected(isset($_GET['filter-sortby']) ? $_GET['filter-sortby'] : '', ''); ?>>
                Sort By
            </option>
            <option value="ASC" <?php selected(isset($_GET['filter-sortby']) ? $_GET['filter-sortby'] : '', 'ASC'); ?>>
                Low To High Score
            </option>
            <option value="DESC" <?php selected(isset($_GET['filter-sortby']) ? $_GET['filter-sortby'] : '', 'DESC'); ?>>
                High To Low Score
            </option>
        </select>
    </form>

    <!-- <script>
        document.querySelectorAll('select').forEach(select => {
            select.addEventListener('change', () => {
                select.form.submit();
            });
        });
    </script> -->
        <script>
        document.addEventListener("DOMContentLoaded", function () {
            document.querySelectorAll('select').forEach(select => {
                select.addEventListener('change', function () {
                    if (this.id != "filter-sortby") {
                        this.form.submit(); 
                    }
                });
            });

            let container = document.getElementById("user-grid-view"); 
            let containerList = document.getElementById("user-list-view");

            if (!container || !containerList) {
                return;
            }

            function sortUsers(order) {
                let users = Array.from(container.querySelectorAll(".dd-user-box")); 
                let usersList = Array.from(containerList.querySelectorAll(".dd-user-box")); 

                if (users.length === 0) {
                    return;
                }

                users.sort((a, b) => {
                    let scoreA = parseFloat(a.getAttribute("data-score")) || 0;
                    let scoreB = parseFloat(b.getAttribute("data-score")) || 0;
                    return order === "ASC" ? scoreA - scoreB : scoreB - scoreA;
                });

                usersList.sort((a, b) => {
                    let scoreA = parseFloat(a.getAttribute("data-score")) || 0;
                    let scoreB = parseFloat(b.getAttribute("data-score")) || 0;
                    return order === "ASC" ? scoreA - scoreB : scoreB - scoreA;
                });

                container.innerHTML = "";
                containerList.innerHTML = "";
                users.forEach(user => container.appendChild(user));
                usersList.forEach(user => containerList.appendChild(user));
            }

            sortUsers("ASC");

            document.getElementById("filter-sortby").addEventListener("change", function (event) {
                event.preventDefault(); 
                let sortBy = this.value;
                if (sortBy == "") {
                    sortBy = "ASC"; 
                }
                sortUsers(sortBy);
            });
        });
        </script>



</div>
