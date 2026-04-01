<?php
$loginUser = wp_get_current_user();

if (isset($_GET['userId'])) {
    $user_id = intval($_GET['userId']);
    $current_user = get_user_by('ID', $user_id);
} else {
    $current_user = wp_get_current_user();
    $user_id = $current_user->ID;
}

$data = $helperFunctions->get_current_user_data($user_id);

$evaledit = true;

if (array_intersect(['subscriber','employee','assistant_manager'], $loginUser->roles)) {
    $evaledit = false;
    $evaluation_data = $helperFunctions->get_evaluation_data_for_chart($loginUser->ID);
} else {
    $evaluation_data = $helperFunctions->get_evaluation_data_for_chart($user_id);
    if (empty($evaluation_data)) {
        $evaledit = false;
    }
}
?>




<script>
google.charts.load("current", { packages: ["corechart"] });
google.charts.setOnLoadCallback(drawChart);

function drawChart() {
    const rawData = <?php echo json_encode($evaluation_data); ?>;

    const chartData = [
        [{ type: 'date', label: 'Date' }, "Skill Score", "Leadership Score", "Overall Score"]
    ];

    rawData.sort((a, b) => new Date(a.evaluation_date) - new Date(b.evaluation_date));

    rawData.forEach((item) => {

        // ✅ SAFEST DATE PARSE (works on all browsers)
        const parts = item.evaluation_date.split("-");
        const dateObj = new Date(parts[0], parts[1] - 1, parts[2]);

        chartData.push([
            dateObj,
            parseInt(item.skills_score) || 0,
            parseInt(item.leadership_score) || 0,
            parseInt(item.overall) || 0
        ]);
    });

    const googleData = google.visualization.arrayToDataTable(chartData);

    const options = {
        title: "Scores by Evaluation Date",
        curveType: "function",
        legend: { position: "bottom" },
        hAxis: {
            title: "Evaluation Date",
            format: "dd MMM yyyy"
        },
        vAxis: {
            title: "Score"
        }
    };

    const chart = new google.visualization.LineChart(document.getElementById("curve_chart"));
    chart.draw(googleData, options);
}
</script>



<section class="sectionxyz">
    <!-- Singleuserbox  -->
    <div class="dd-user-box singleuserbox" style="width: 30%; margin-bottom:20px;">
        <div class="dd-user-bottom top-botom single">
            <div class="dd-user-name">
                <p class="name"><?php echo !empty($data['user_username']) ? esc_html($data['user_username']) : esc_html($data['user_username']); ?></p>
                <?php
                $date = esc_html($data['start_date']);
                ?>
                <p class="hired">Hired: <?php echo $date; ?></p>
                <p class="store hire">
                    <?php echo esc_html($data['store_names']); ?>
                </p>
                <p class="supervisor-name">
                    <?php echo !empty($data['supervisor_name']) ? esc_html($data['supervisor_name']) : esc_html($data['supervisor_username']); ?>
                </p>
            </div>
            <div class="dd-user-level">
                <h3>
                        <?php                   
                            echo (!empty($data['approved_score']) || $data['approved_score'] == '0') 
                                ? (($data['approved_score'] == 'Pending') 
                                    ? 'Pending' 
                                    : esc_html($data['approved_score']) . '%') 
                                : 'No Score';
                            ?>
                </h3>
            </div>
        </div>

        <div class="dd-user-new-bottom single">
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
            <div class="dd-salary single">
                <?php
                $salary = esc_html($data['salary']);
                $text = ($salary == 1) ? 'Hourly' : 'Salary';
                ?>
                <p><?php echo $text; ?></p>
            </div>
            <?php
            if ($evaledit && !empty($data['recent_evaluation']['evaluation_id'])) {

            ?>
                <div class="action"><a href="/edit-evaluation/?evalId=<?php echo $data['recent_evaluation']['evaluation_id']; ?>" style="color:#da261b; font-size:16px;" target="_blank">Edit</a></div>
            <?php } ?>
        </div>
    </div>
    <!-- Chart -->
    <div class="chart" style="width: 70%; margin-bottom:20px;">
		<?php if(!empty($evaluation_data)){ ?>
        <div id="curve_chart" style="width: 100%; height: 500px;"></div>
		<?php } ?>
    </div>
</section>

<?php
if(!empty($data['evalhtml']['data'])){
?>
<div class="dd-user-table" style="overflow-x:scroll">
    <p class="excerpt">
        <?php echo !empty($data['evalhtml']['data']) ? $data['evalhtml']['data'] : ''; ?>
    </p>

</div>
<?php } ?>

<?php
if(!empty($data['noteshtml']['data'])){
?>
    <div class="dd-title" style="margin-top:12px">
            <h2>Manager Notes</h2>
    </div>
    <div class="dd-user-table" style="margin-top:12px">
        <p class="excerpt">
            <?php echo !empty($data['noteshtml']['data']) ? $data['noteshtml']['data'] : ''; ?>
        </p>

    </div>
<?php } ?>