<?php


if (isset($_GET['userId']) && is_numeric($_GET['userId'])) { 
    $user_id = intval($_GET['userId']); // Ensure the user ID is a valid integer
    $current_user = get_user_by('ID', $user_id);
} else {
    $current_user = wp_get_current_user(); // Default to the logged-in user
}


?>
<style>
    .head-left{
        display: grid;
        gap: 20px;
        grid-template-columns: 80% 1fr;
    }
    .filemain-container{
        --g: 20px;
        gap: var(--g);
    }
    .dd-recent-file{
        flex: 0 1 calc((100% - var(--g)) / 2);
    }
</style>
<div class="dd-recent-evaluations">
    <div class="dd-sec-head head-left">
        <div class="dd-title" style="display: flex; justify-content: space-between; align-items: center;">
            <h2>Employee Files</h2>
            <div class="dropdown">
                <select id="choose_file" name="choose_file">
                    <option value="">All</option>
                    <option value="store-change">Store Change</option>
                    <option value="termination">Termination</option>
                    <option value="pip">PIP</option>
                    <option value="cdp">CDP</option>
                    <option value="uploaded">Uploaded files</option>
                </select>
            </div>
        </div>
        <div class="dd-other"> </div>
    </div>
    <div class="dd-sec-main">
        <div class="dd-evaluations-container filemain-container">
        <?php
            $files = new WP_Query($ARGS->file_args($current_user->ID));
            if ($files->have_posts()) :
                while ($files->have_posts()) : $files->the_post();
                    // Get the custom field value
                    $file_url = get_post_meta(get_the_ID(), '_file_document_url', true);
            ?>
                    <div class="dd-recent-file uploaded">
                        <a href="#" class="secure-file" data-id="<?php echo $file_id; ?>">Open File</a>
                            <div class="files-main">
                                <div class="fileicon"></div>
                                <div class="filetitle">
                                    <h3><?php the_title(); ?></h3>
                                </div>
                                <div class="filemeta">
                                    <p><?php echo get_the_date(); ?></p>
                                </div>
                            </div>
                        </a>
                    </div>
            <?php
                endwhile;
                wp_reset_postdata(); // Reset the post data
            endif;
        ?>
        <?php
        if (class_exists('GFAPI')) {
            $date_format = get_option( 'date_format' );
            $form_ids = [9, 11, 18];
            $all_entries = [];
            foreach ($form_ids as $form_id) {
                if($form_id == 11){
                    $search_criteria = [
                        'status' => 'active',
                        'field_filters' => [
                            [
                                'key'   => '33',
                                'value' => $current_user->ID,
                            ]
                        ]
                    ];
                    $entries = GFAPI::get_entries($form_id, $search_criteria);
                }else if($form_id==18){
                    $search_criteria = [
                        'status' => 'active',
                        'field_filters' => [
                            [
                                'key'   => '25',
                                'value' => $current_user->ID,
                            ]
                        ]
                    ];
                    $entries = GFAPI::get_entries($form_id, $search_criteria);
                }else{
                    $search_criteria = [
                        'status' => 'active',
                        'field_filters' => [
                            [
                                'key'   => '26',
                                'value' => $current_user->ID,
                            ]
                        ]
                    ];
                    $entries = GFAPI::get_entries($form_id, $search_criteria);
                }
                if (!is_wp_error($entries)) {
                    foreach ($entries as $entry) {
                        $entry['_form_id'] = $form_id;
                        $all_entries[] = $entry;
                    }
                }
            }
            usort($all_entries, function ($a, $b) {
                return strtotime($b['date_created']) - strtotime($a['date_created']);
            });
            foreach ($all_entries as $entry) {
                //var_dump($entry);
                $form_encoded = encode_id($entry['form_id']);
                $entry_encoded = encode_id($entry['id']);
                $url = home_url("/employee-forms/$form_encoded/$entry_encoded");
                $title = 'PIP';
                $class="pip";
                if($entry['form_id']=='11'){
                    if($entry['14']=='Yes'){
                        $title = 'Termination';
                        $class="termination";
                    }else{
                        $title = 'Store Change';
                        $class="store-change";
                    }
                }else if($entry['form_id']=='18'){
                    $title = 'CDP';
                    $class="cdp";
                }
                ?>
                <div class="dd-recent-file <?php echo $class;?>">
                        <a href="<?php echo esc_url($url); ?>" target="_blank">
                            <div class="files-main">
                                <div class="fileicon"></div>
                                <div class="filetitle">
                                    <h3><?php echo $title;?></h3>
                                </div>
                                <div class="filemeta">
                                    <p><?php if($entry['form_id']=='11'){ echo $entry['36'].' - '; }else{ echo get_user($entry['created_by'])->display_name.' - ';}echo get_date_from_gmt( $entry['date_created'], $date_format );?></p>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php
            }
        }
        ?>
        </div>
        <script>
            jQuery(function ($) {
              const $select = $('#choose_file');
              const $items  = $('.dd-evaluations-container .dd-recent-file');
            
              function applyFilter() {
                const v = ($select.val() || '').trim();
                $items.each(function () {
                  const $el = $(this);
                  const show = v === '' || $el.hasClass(v);
                  $el.toggle(show);
                });
              }
            
              $select.on('change', applyFilter);
              applyFilter();
            });
        </script>
        <div class="valuationside">
            <?php
          
            if (array_intersect(['director', 'administrator', 'area_supervisor', 'manager'], $loginUser->roles)) {
            ?>
            <div class="dd-title" style="white-space: nowrap;">
                <h2>Quick Actions</h2>
            </div>
            <div class="btn-box">
            <button id="open-file-upload-form" class="btnn btnn-black">Upload File</button>
            </div>
            <?php } ?>
        </div>
    </div>
    <div class="dd-sec-footer"></div>
</div>

<?php echo do_shortcode( "[file_upload_form]"); ?>


<div id="filePwdBox" style="display:none">
    <input type="password" id="filePwd">
    <button id="openFileBtn">Open</button>
</div>

<script>
jQuery(function($){
 let fid=0;
 $('.secure-file').click(function(){
   fid=$(this).data('id');
   $('#filePwdBox').show();
 });
 $('#openFileBtn').click(function(){
   $.post(ajaxurl,{
     action:'check_file_pwd',
     file_id:fid,
     pwd:$('#filePwd').val()
   },function(r){
     if(r.success){window.open(r.data);}
     else alert('Wrong password');
   });
 });
});
</script>
