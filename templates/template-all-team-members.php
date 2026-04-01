<?php
/**
 * Template Name: All Team Member
 * 
 * @package YourPlugin
 */

if (!defined('ABSPATH')) {
    exit;
}

// Ensure the user is a Director or Administrator
$current_user = wp_get_current_user();
$user_roles = (array) $current_user->roles; 
if (!array_intersect(['director', 'administrator','manager', 'area_supervisor'], $current_user->roles)) {
    wp_redirect(home_url());
    exit;
}
get_header(); 

function get_store_names_by_supervisor( $supervisor_id ) {
    $store_query = new WP_Query( array(
        'post_type'      => 'store',  
        'meta_query'     => array(
            array(
                'key'   => '_area_supervisor',  
                'value' => $supervisor_id,
                'compare' => '='
            )
        ),
        'posts_per_page' => -1  
    ) );

    $store_names = array();  

 
    if ( $store_query->have_posts() ) {
        while ( $store_query->have_posts() ) {
            $store_query->the_post();
            $store_names[] = get_the_title();  
        }
        wp_reset_postdata();  
    }

    return !empty( $store_names ) ? $store_names : array( 'No Store Found' );
}

?>

<section class="director-dashboard">
    <div class="dd-container">
        <div class="dd-row">
            <div class="dd-side">
                <div class="dd-sec-head">
                    <div class="dd-title">
                        <h2>Menu</h2>
                     </div>
                </div>
                <div class="btn-box">
                    <a href="" class="btnn btnn-black"> Dashboard (Home)</a>
                </div>
                <div class="btn-box">
                    <a href="" class="btnn btnn-black active"> Full Org Chart</a>
                </div>
                <div class="btn-box">
                    <a href="" class="btnn btnn-black"> Employee Action Form</a>
                </div>
                <div class="btn-box">
                    <a href="" class="btnn btnn-black"> Vacation Form</a>
                </div>
                <div class="btn-box">
                    <a href="" class="btnn btnn-black"> Resources</a>
                </div>
                <div class="btn-box">
                    <a href="" class="btnn btnn-black"> Training</a>
                </div>
            </div>
            <div class="dd-main">
                <div class="dd-filter">
                <form method="GET" action="">
                    <?php
                    if ( in_array( 'director', $user_roles ) || in_array( 'administrator', $user_roles ) ) {
                    ?>
                    <select name="filter-store" id="filter-store">
                        <option value="" <?php selected( isset($_GET['filter-store']) ? $_GET['filter-store'] : '', '' ); ?>>Filter By Area/Store</option>
                        <?php
                        // Fetch stores from the 'store' CPT
                        
                        $store_query = new WP_Query( array(
                            'post_type' => 'store',
                            'posts_per_page' => -1 // Get all stores
                        ) );

                        if ( $store_query->have_posts() ) :
                            while ( $store_query->have_posts() ) : $store_query->the_post();
                                $store_name = get_the_title();
                                $store_id = get_the_ID();
                                // Check if this store is selected and mark it as selected in the dropdown
                                $selected = ( isset( $_GET['filter-store'] ) && $_GET['filter-store'] == $store_id ) ? 'selected' : '';
                                echo '<option value="' . esc_attr( $store_id ) . '" ' . $selected . '>' . esc_html( $store_name ) . '</option>';
                            endwhile;
                            wp_reset_postdata();
                        endif;
                        ?>
                    </select>
                        <?php
                        }
                        ?>
                   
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

                    <select name="filter-sortby" id="filter-sortby">
                        <option value="" <?php selected( isset($_GET['filter-sortby']) ? $_GET['filter-sortby'] : '', '' ); ?>>Sort By</option>
                        <option value="ASC" <?php selected( isset($_GET['filter-sortby']) ? $_GET['filter-sortby'] : '', 'ASC' ); ?>>Low To High Score</option>
                        <option value="DESC" <?php selected( isset($_GET['filter-sortby']) ? $_GET['filter-sortby'] : '', 'DESC' ); ?>>High To Low Score</option>
                    </select>
                </form>


                    <script>
                        document.querySelectorAll('select').forEach(function(select) {
                            select.addEventListener('change', function() {
                                this.form.submit();
                            });
                        });
                    </script>
                </div>
                <div class="dd-org-chat">
                    <div class="dd-sec-head">
                        <div class="dd-title">
                            <h2>Org Chart</h2>
                        </div>
                        <div class="dd-other"></div>
                    </div>
                    <div class="dd-sec-main">
                        <div class="dd-user-container">
                            <?php 
                            // Capture filter values
                            if ( in_array( 'director', $user_roles ) || in_array( 'administrator', $user_roles ) ) {
                                $filter_store = isset( $_GET['filter-store'] ) ? intval( $_GET['filter-store'] ) : '';
                            }
                            $filter_position = isset( $_GET['filter-position'] ) ? sanitize_text_field( $_GET['filter-position'] ) : '';
                            $filter_sortby = isset( $_GET['filter-sortby'] ) && $_GET['filter-sortby'] != '' ? sanitize_text_field( $_GET['filter-sortby'] ) : 'ASC';

                            // Set query arguments for 'evaluation' CPT
                            $args = array(
                                'post_type' => 'evaluation',  
                                'posts_per_page' => -1,      
                                'meta_key' => 'skills_score', 
                                'orderby' => 'meta_value_num',
                                'order' => $filter_sortby, 
                            );
                            if ( in_array( 'manager', $user_roles ) || in_array( 'area_supervisor', $user_roles ) ) {
                                $args['meta_query'][] = array(
                                    'key' => 'supervisor_id',
                                    'value' => $current_user->ID,  
                                    'compare' => '='
                                );
                            }
                            
                            if ( $filter_store ) {
                                
                                $store_query = new WP_Query( array(
                                    'post_type' => 'store',
                                    'p' => $filter_store,  
                                    'posts_per_page' => 1
                                ) );

                                if ( $store_query->have_posts() ) {
                                    while ( $store_query->have_posts() ) {
                                        $store_query->the_post();
                                  
                                        $supervisor_ids = get_post_meta( get_the_ID(), '_area_supervisor', false );

                                  
                                        if ( !empty( $supervisor_ids ) ) {
                                            $args['meta_query'][] = array(
                                                'key' => 'supervisor_id',
                                                'value' => $supervisor_ids,
                                                'compare' => 'IN',
                                            );
                                        }
                                    }
                                }
                                wp_reset_postdata();  
                            }

                            if ( $filter_position ) {
                                $args['meta_query'][] = array(
                                    'key' => 'employee_level',
                                    'value' => $filter_position,
                                    'compare' => '='
                                );
                            }
                            
                            $evaluations = new WP_Query( $args );

                            if ( $evaluations->have_posts() ) :
                                while ( $evaluations->have_posts() ) : $evaluations->the_post();
                                    $current_postid = get_the_ID();
                                    $associated_employee_id = get_post_meta( get_the_ID(), 'associated_employee_id', true );
                                    $skills_score = get_post_meta( get_the_ID(), 'skills_score', true );
                                    $employee = get_user_by( 'ID', $associated_employee_id );

                                    if ( $employee ) {
                                        $employee_image = get_avatar_url( $employee->ID );
                                        $employee_name = trim($employee->first_name . ' ' . $employee->last_name);
                                        $employee_username = $employee->user_login;
                                        $employee_level = get_post_meta( get_the_ID(), 'employee_level', true );
                                    }
                                    if ( in_array( 'manager', $user_roles ) || in_array( 'area_supervisor', $user_roles ) ) {
                                        $supervisor_id = $current_user->ID;
                                    }else{
                                        $supervisor_id = get_post_meta( get_the_ID(), 'supervisor_id', true );
                                    }

                                    $supervisor_id = get_post_meta( get_the_ID(), 'supervisor_id', true );
                                    $supervisor = get_user_by( 'ID', $supervisor_id );
                                    if ( $supervisor ) {
                                        $supervisor_name = trim($supervisor->first_name . ' ' . $supervisor->last_name);
                                        $supervisor_username = $supervisor->user_login;
                                    }

                                    $store_names = get_store_names_by_supervisor( $supervisor_id );
                                    $evaluation_permalink = get_permalink($current_postid);
                                    
                            ?>
                                    <div class="dd-user-box">
                                        <a href="<?php echo $evaluation_permalink; ?>">
                                        <div class="dd-user-top">
                                            <div class="dd-user-img">
                                                <img src="<?php echo esc_url( $employee_image ); ?>" alt="Employee Image">
                                            </div>
                                            <div class="dd-user-score">
                                                <h3><?php echo esc_html( $skills_score ) . '%'; ?></h3>
                                                <div class="dd-user-store">
                                                    <p class="store">
                                                    <?php 
                                                        $first = true; 
                                                        foreach ( $store_names as $store_name ) {
                                                            if ( !$first ) {
                                                                echo ', '; 
                                                            }
                                                            echo esc_html( $store_name );
                                                            $first = false; 
                                                        }
                                                    ?>
                                                    </p>
                                                </div>
                                                <p class="supervisor-name">
                                                    <?php echo !empty($supervisor_name) ? esc_html($supervisor_name) : esc_html($supervisor_username); ?> 
                                                </p>
                                            </div>
                                        </div>
                                        <div class="dd-user-bottom">
                                            <div class="dd-user-name">
                                                <p class="name"><?php echo !empty($employee_name) ? esc_html($employee_name) : esc_html($employee_username); ?></p> <!-- Employee Name -->
                                            </div>
                                            <div class="dd-user-level">
                                                <p class="level"><?php echo esc_html( $employee_level ); ?></p> <!-- Employee Level -->
                                            </div>
                                        </div>
                                        </a>
                                    </div>
                            <?php
                                endwhile;
                                wp_reset_postdata(); 
                            endif;
                            ?>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php get_footer(); ?>