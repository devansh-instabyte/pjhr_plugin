<?php

if (!defined('ABSPATH')) {
    exit;
}

get_header();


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
            <style>
                .x-tabs-list {
                    display: flex;
                    flex-flow: row nowrap;
                    justify-content: space-between;
                    align-items: stretch;
                    position: relative;
                    z-index: 2;
                    overflow-x: auto;
                    overflow-y: hidden;
                    -webkit-overflow-scrolling: touch;
                    -ms-overflow-style: none;
                }
                .x-tabs-list {
                    margin-top: 0px;
                    margin-right: 0px;
                    margin-bottom: -1px;
                    margin-left: 0px;
                    border-top-width: 0;
                    border-right-width: 0;
                    border-bottom-width: 0;
                    border-left-width: 0;
                    background-color: #385b30;
                }
                .x-tabs-list ul {
                    display: flex;
                    flex-flow: inherit;
                    justify-content: flex-start;
                    align-items: stretch;
                    flex: 1 0 0%;
                    margin: 0;
                    padding: 0;
                    list-style: none;
                }
                .x-tabs-list ul {
                    justify-content: flex-start;
                }
                .x-tabs-list li {
                    display: flex;
                    justify-content: flex-start;
                    align-items: stretch;
                }
                .x-tabs-list a, .x-tabs-list button {
                    flex: 1 0 0%;
                    display: block;
                    border: 0;
                    border-radius: 0;
                    background-color: transparent;
                    white-space: nowrap;
                }
                .x-tabs-list button {
                    border-top-width: 0px;
                    border-right-width: 0px;
                    border-bottom-width: 1px;
                    border-left-width: 0px;
                    border-top-style: solid;
                    border-right-style: solid;
                    border-bottom-style: solid;
                    border-left-style: solid;
                    border-top-color: transparent;
                    border-right-color: transparent;
                    border-bottom-color: transparent;
                    border-left-color: transparent;
                    padding-top: 0.75rem;
                    padding-right: 1.5rem;
                    padding-bottom: 0.75rem;
                    padding-left: 1.5rem;
                    font-family: inherit;
                    font-size: 0.75em;
                    font-style: normal;
                    font-weight: bold;
                    line-height: 1;
                    letter-spacing: 0.15em;
                    text-transform: uppercase;
                    color: #fff;
                    background-color: transparent;
                }
                .x-tabs-list button[class*="active"] {
                    color: #ffffffa3;
                    border-top-color: transparent;
                    border-right-color: transparent;
                    border-left-color: transparent;
                }
                .x-tabs-panels {
                    display: flex;
                    flex-flow: row nowrap;
                    align-items: stretch;
                    position: relative;
                    z-index: 1;
                }
                .x-tabs-panel {
                    width: 100%;
                    flex: 1 1 0%;
                }
                .x-tabs-panels > .x-tabs-panel {
                    border-top-width: 1px;
                    border-right-width: 1px;
                    border-bottom-width: 1px;
                    border-left-width: 1px;
                    border-top-style: solid;
                    border-right-style: solid;
                    border-bottom-style: solid;
                    border-left-style: solid;
                    border-top-color: rgba(0, 0, 0, 0.15);
                    border-right-color: rgba(0, 0, 0, 0.15);
                    border-bottom-color: rgba(0, 0, 0, 0.15);
                    border-left-color: rgba(0, 0, 0, 0.15);
                    padding-top: 1.5rem;
                    padding-right: 1.5rem;
                    padding-bottom: 1.5rem;
                    padding-left: 1.5rem;
                    font-family: inherit;
                    font-size: 1em;
                    font-style: normal;
                    font-weight: inherit;
                    line-height: 1.4;
                    color: rgba(0, 0, 0, 1);
                    background-color: rgba(255, 255, 255, 1);
                    box-shadow: 0em 0.25em 2em 0em rgba(0, 0, 0, 0.15);
                }
                .gf-entry-table {
                    width: 100%;
                    border-collapse: collapse;
                    font-family: sans-serif;
                    margin-top: 20px;
                    table-layout: auto;
                }
                .gf-entry-table th, .gf-entry-table td {
                    padding: 10px;
                    border-bottom: 1px solid #e0e0e0;
                    vertical-align: top;
                }
                .gf-entry-table th {
                    text-align: left;
                    width: 30%;
                    font-weight: 600;
                    color: #333;
                }
                .gf-entry-empty { display: none; }
                .gf-toggle-label {
                    float: right;
                    font-size: 0.9em;
                }
                .x-row-inner {
                    display: flex;
                    flex-wrap: wrap;
                    flex-grow: 1;
                    flex-shrink: 1;
                    flex-basis: auto;
                    min-width: 0;
                    min-height: 0;
                    width: 100% !important;
                    max-width: 100% !important;
                    flex: 1 1 auto;
                }
                .x-row-inner {
                    flex-direction: row;
                    justify-content: flex-start;
                    align-items: stretch;
                    align-content: stretch;
                    margin-top: calc(((20px / 2) + 1px) * -1);
                    margin-right: calc(((20px / 2) + 1px) * -1);
                    margin-bottom: calc(((20px / 2) + 1px) * -1);
                    margin-left: calc(((20px / 2) + 1px) * -1);
                }
                .x-row-inner > *:nth-child(1n - 0) {
                    flex-basis: 100%;
                }
            </style>
            <div class="dd-main">
                <div id="cs-content" class="cs-content">
                    <div class="x-section e164-e1 m4k-0">
                        <div class="x-row x-container max width e164-e2 m4k-1 m4k-2">
                            <div class="x-row-inner">
                                <div class="x-col e164-e3 m4k-3">
                                    <div class="x-tabs e164-e4 m4k-4" >
                                        <?php 
                                            $form_code = get_query_var('form_code');
                                            $entry_code = get_query_var('entry_code');
                                            $form_id = decode_id($form_code);
                                            $entry_id = decode_id($entry_code);
                                            if (!class_exists('GFAPI')) {
                                                wp_die('Gravity Forms API not available.');
                                            }
                                            $form  = GFAPI::get_form($form_id);
                                            $entry = GFAPI::get_entry($entry_id);
                                            if (is_wp_error($entry) || $entry['form_id'] != $form_id) {
                                                wp_die('No matching submission found.');
                                            }
                                            $label = 'Status Change/Termination';
                                            if($form_id==9){
                                                $label="Employee Action/PIP";
                                            }else if($form_id==18){
                                                $label = 'Continued Development Plan';
                                            }
                                        ?>
                                        <div class="x-tabs-list">
                                            <ul role="tablist">
                                                <li role="presentation">
                                                    <button class="e164-e5 x-active" role="tab" aria-selected="true"><span><?php echo $label;?></span></button>
                                                </li>
                                            </ul>
                                        </div>
                                        <div class="x-tabs-panels">
                                            <div class="x-tabs-panel e164-e5 x-active" >
                                                <div class="gf_browser_chrome gform_wrapper gform-theme gform-theme--foundation gform-theme--framework gform-theme--orbital">
                                                    <div class="gform_heading">
                                                        <h2 class="gform_title"><?php echo $form['title'];?></h2>
                                                    </div>
                                                    <table class="gf-entry-table">
                                                        <?php
                                                        foreach ($form['fields'] as $field) {
                                                            if (!is_object($field)) continue;
                                                            $field_id = (string) $field->id;
                                                            $label = $field->label;
                                                            $value = rgar($entry, $field_id);
                                                            if(($field_id==25 && $form_id==18) || ($field_id==33 && $form_id==11) || ($field_id==26 && $form_id==9)){
                                                                $current_user = get_user_by('ID', $value);
                                                                $value = $current_user->display_name;
                                                            }
                                                            if ($field->type === 'date' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                                                                $value = date('m/d/Y', strtotime($value));
                                                            }
                                                            if(($form_id==18 && $field_id==26) ||($form_id==11 && ($field_id==30 || $field_id==32)) || ($form_id==9 && ($field_id==25))){
                                                                $value = get_the_title( $value );
                                                            }
                                                            $is_empty = trim($value) === '';
                                                            $row_class = $is_empty ? 'gf-entry-empty' : '';
                                                
                                                            echo '<tr class="' . esc_attr($row_class) . '">';
                                                            echo '<th>' . esc_html($label) . '</th>';
                                                            if (preg_match('/\.(jpe?g|png|gif)$/i', $value)) {
                                                                $upload_dir = wp_upload_dir();
                                                                $base_url = $upload_dir['baseurl'];
                                                                $image_url = $base_url . '/gravity_forms/signatures/' . $value;
                                                                echo '<td>' .'<img src="' . esc_url($image_url) . '" alt="Uploaded image" style="max-width: 300px; height: auto;">' . '</td>';
                                                            } else {
                                                                echo '<td>' . esc_html($value) . '</td>';
                                                            }
                                                            
                                                            echo '</tr>';
                                                        }
                                                        ?>
                                                    </table>
                                                    
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
            </div>

        </div>
    </div>
</section>

<?php get_footer(); ?>