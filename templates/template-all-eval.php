<?php

/**
 * Template Name: All Evalutions By Filter
 * 
 * @package YourPlugin
 */

if (!defined('ABSPATH')) {
    exit;
}
require_once EEP_FUNCTION_DIR . 'class-helper.php';
require_once EEP_FUNCTION_DIR . 'class-args.php';
get_header();

if (is_user_logged_in()) {    
    $loginUser = wp_get_current_user();
}


?>

<div id="page-loader" style="display:none;">
  <div class="loader-overlay">
    <div class="spinner"></div>
  </div>
</div>

<section class="director-dashboard">
    <div class="dd-container">
        <!-- Sidebar Component -->
        <div class="dd-row">
            <?php
            if (file_exists(EEP_TEMPLATE_PART_DIR . 'dashboard-sidebar.php')) {
                include EEP_TEMPLATE_PART_DIR . 'dashboard-sidebar.php';
            } else {
                echo '<p>Sidebar content not available.</p>';
            }
            ?>
      
            <!-- Filter Component -->
            <div class="dd-main">
       
                <?php
                if (array_intersect(['director', 'administrator', 'area_supervisor', 'manager' , 'assistant_manager'], $loginUser->roles)) {
                    if (file_exists(EEP_TEMPLATE_PART_DIR . 'filter.php')) {
                        include EEP_TEMPLATE_PART_DIR . 'user-date-filter.php';
                    }
                }
                ?>

                <!-- User listing Cards Component-->
                <?php
                if (array_intersect(['director', 'administrator', 'area_supervisor', 'manager' , 'assistant_manager'], $loginUser->roles)) {
                    if (file_exists(EEP_TEMPLATE_PART_DIR . 'user-listing.php')) {
                        include EEP_TEMPLATE_PART_DIR . 'eval-user-listing.php';
                    }
                }
                ?>


          

            </div>
        </div>
    </div>
</section>




<?php get_footer(); ?>


<style>
  .dd-filter input#filter-date-range {
    font-size: 16px;
    padding: 10px 38px;
    background: transparent;
    border-radius: 23px;
    height: 52px;
    color: #da261b;
    border: 1px solid #da261b;
    margin-right: 20px;
    text-align: center;
    background-color: #fff;
    background: #fff url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 10 5'><polygon points='0,0 10,0 5,5' fill='%23f38178'/></svg>") no-repeat right center;
    background-size: 37px 5px;
}

.btnn.btnn-black {
    background: #385b30;
    color: #fff;
    padding: 10px 20px;
    text-align: center;
    font-size: 15px;
    border-radius: 4.224em;
    border: 2px solid;
    width: auto;
    font-weight: 700;
}
#page-loader .loader-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(255,255,255,0.8);
    z-index: 9999;
    display: flex;
    justify-content: center;
    align-items: center;
}

#page-loader .spinner {
    border: 6px solid #f3f3f3;
    border-top: 6px solid #da261b;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    animation: spin 0.8s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}


</style>
<!-- JS for Flatpickr + Filtering -->
<!-- <script>
let dateRangePicker; // Global Flatpickr instance

document.addEventListener("DOMContentLoaded", function () {
    const userFilter = document.getElementById('filter-user');
    const dateRangeInput = document.getElementById('filter-date-range');
    const resetButton = document.getElementById('reset-filters');
    const boxes = document.querySelectorAll('.dd-evaluation-box');
    const noMessage = document.getElementById('no-evaluations-message');
    const evalCont = document.getElementById('dd-evaluations-container');

    // ✅ Initialize Flatpickr only once
    dateRangePicker = flatpickr("#filter-date-range", {
        mode: "range",
        dateFormat: "Y-m-d",
        allowInput: false,
        onClose: function (selectedDates) {
            filterEvaluations(selectedDates);
        }
    });

    // ✅ User filter (dropdown)
    if (userFilter) {
        userFilter.addEventListener('change', () => {
            console.log('User selected:', userFilter.value);
            filterEvaluations(); // uses current date from flatpickr
        });
    }

    // ✅ Reset button
    if (resetButton) {
        resetButton.addEventListener('click', function () {
            // Clear user filter
            if (userFilter) userFilter.value = '';

            // Clear Flatpickr date range safely
            if (dateRangePicker) {
                dateRangePicker.clear();
            }

            // Show all boxes
            boxes.forEach(box => {
                box.style.display = 'block';
            });

            // Hide "no evaluations" message
            if (noMessage) {
                noMessage.style.display = 'none';
                evalCont.style.display = 'none';
            }

            console.log("Filters reset");
            evalCont.style.display = 'block';

        });
    }

    // ✅ Main filtering function
    function filterEvaluations(selectedDates = null) {
        const selectedUser = userFilter?.value || '';
        let start = null, end = null;

        // Always fetch from Flatpickr if not passed
        if (!selectedDates && dateRangePicker) {
            selectedDates = dateRangePicker.selectedDates;
        }

        // Handle range or single date
        if (selectedDates && selectedDates.length === 2) {
            start = new Date(selectedDates[0]);
            end = new Date(selectedDates[1]);
            end.setHours(23, 59, 59, 999);
        } else if (selectedDates && selectedDates.length === 1) {
            start = new Date(selectedDates[0]);
            start.setHours(0, 0, 0, 0);
            end = new Date(); // today
            end.setHours(23, 59, 59, 999);
        }

        let visibleCount = 0;

        boxes.forEach(box => {
            const boxUserId = box.getAttribute('data-user-id');
            const boxDateStr = box.getAttribute('data-date');
            const boxDate = new Date(boxDateStr + 'T00:00:00');

            let show = true;

            // Filter by user
            if (selectedUser && boxUserId !== selectedUser) {
                show = false;
            }

            // Filter by date
            if (start && end && (boxDate < start || boxDate > end)) {
                show = false;
            }

            box.style.display = show ? 'block' : 'none';
            if (show) visibleCount++;
        });

        // Show/hide "No Evaluations" message
        if (noMessage) {
            noMessage.style.display = (visibleCount === 0) ? 'block' : 'none';
        }
        if (evalCont) {
            evalCont.style.display = (visibleCount === 0) ? 'none' : 'block';
        }
    }
});
</script> -->


<!-- JS for Flatpickr + Filtering -->
<!-- <script>
document.addEventListener("DOMContentLoaded", function () {
    const userFilter = document.getElementById('filter-user');
    const dateRangeInput = document.getElementById('filter-date-range');
    const filterForm = dateRangeInput?.form;
    const pageLoader = document.getElementById('page-loader');


    function showLoader() 
    {  console.log("b");
        if (pageLoader) pageLoader.style.display = 'block';
    }

    // Init Flatpickr on the date input
    flatpickr("#filter-date-range", {
        mode: "range",
        dateFormat: "Y-m-d",
        allowInput: false,
        onClose: function () {
            if (filterForm) {
                showLoader();
                filterForm.submit(); // Auto-submit on date select
            }
        }
    });

    // Auto-submit form on user filter change
    if (userFilter) {
        userFilter.addEventListener('change', function () {
            if (filterForm) {
                showLoader();
                filterForm.submit();
            }
        });
    }

    // Optional: Reset button
    const resetBtn = document.getElementById('reset-filters');
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            console.log("a");
            showLoader();
            window.location.href = window.location.origin + window.location.pathname;

        });
    }
 
});
</script> -->



