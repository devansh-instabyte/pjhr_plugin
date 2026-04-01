<?php

/**
 * Template Name: Dummy Form Template
 * 
 * @package YourPlugin
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

function get_store_names_by_supervisor($supervisor_id)
{
    $store_query = new WP_Query(array(
        'post_type'      => 'store',
        'meta_query'     => array(
            array(
                'key'   => '_area_supervisor',
                'value' => $supervisor_id,
                'compare' => '='
            )
        ),
        'posts_per_page' => -1
    ));

    $store_names = array();


    if ($store_query->have_posts()) {
        while ($store_query->have_posts()) {
            $store_query->the_post();
            $store_names[] = get_the_title();
        }
        wp_reset_postdata();
    }

    return !empty($store_names) ? $store_names : array('No Store Found');
}

?>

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
            <div class="dd-main"><?php the_content(); ?></div>

        </div>
    </div>
</section>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const userSelect_33 = document.getElementById(`input_11_33`);
    if (userSelect_33){
        jQuery(`#input_11_33`).on('change', function () {
            const formId = '11';
            const storeSelect_30 = document.getElementById(`input_${formId}_30`);
            const userId = this.value;
            if (!userId) return;
    
            fetch(`/wp-admin/admin-ajax.php?action=get_user_info&user_id=${userId}`)
            .then(res => res.json())
            .then(data => {
                if (!data.success) return;
                const { store } = data.data;
    
                // Set Store Number
                if (storeSelect_30) {
                    for (let option of storeSelect_30.options) {
                        if (option.value === store) {
                            option.selected = true;
                            break;
                        }
                    }
                    storeSelect_30.dispatchEvent(new Event('change'));
                }
                
            });
        });
    }
    const userSelect_26 = document.getElementById(`input_9_26`);
    if (userSelect_26){
        jQuery(`#input_9_26`).on('change', function () {
            const formId = '9';
            const storeSelect_25 = document.getElementById(`input_${formId}_25`);
            const jobTitleInput_7 = document.getElementById(`input_${formId}_7`);
            const userId = this.value;
            if (!userId) return;
    
            fetch(`/wp-admin/admin-ajax.php?action=get_user_info&user_id=${userId}`)
            .then(res => res.json())
            .then(data => {
                if (!data.success) return;
                const { store, job_title } = data.data;
    
                // Set Store Number
                if (storeSelect_25) {
                    for (let option of storeSelect_25.options) {
                        if (option.value === store) {
                            option.selected = true;
                            break;
                        }
                    }
                    storeSelect_25.dispatchEvent(new Event('change'));
                }
                // Set Job Title
                if (jobTitleInput_7) {
                    jobTitleInput_7.value = job_title;
                }
            });
        });
    }
});
</script>

<?php get_footer(); ?>