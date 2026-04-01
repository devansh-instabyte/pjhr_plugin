<?php
$current_user = wp_get_current_user();
$user_roles = $current_user->roles;
$current_url = $_SERVER['REQUEST_URI'];
// $homeurl = home_url();
?>
<div class="dd-side">
    <div class="dd-sec-head">
        <div class="dd-title">
            <h2>Menu</h2>
        </div>
    </div>


    <div class="btn-box">
        <a href="/" class="btnn btnn-black <?php echo ($current_url === '/') ? 'active' : ''; ?>">Dashboard</a>
    </div>
    <?php
        if (  in_array('area_supervisor', $current_user->roles)) {
        ?>
    <div class="btn-box">
            <a href="/profile/" class="btnn btnn-black <?php echo ($current_url === '/profile/') ? 'active' : ''; ?>">Profile</a>   
    </div>
   
    <?php
        }
        ?>
    <?php
        if (in_array('manager', $current_user->roles) ) {
        ?>
    <div class="btn-box">
            <a href="/profile/" class="btnn btnn-black <?php echo ($current_url === '/profile/') ? 'active' : ''; ?>">Profile</a>   
    </div>
    <div class="btn-box">
            <a href="/pending-evaluation/" class="btnn btnn-black <?php echo ($current_url === '/pending-evaluation/') ? 'active' : ''; ?>">Pending Evaluation</a>
    </div>
    <?php
        }
      

    if (in_array('administrator', $current_user->roles) ) {
        ?>
    <div class="btn-box">
            <a href="/pending-evaluation/" class="btnn btnn-black <?php echo ($current_url === '/pending-evaluation/') ? 'active' : ''; ?>">Pending Evaluation</a>
    </div>
    <?php
        }
        ?>

    <div class="btn-box">
        <!-- hide only from subscriber and employee roles -->

        <?php

        if (!in_array('subscriber', $current_user->roles) && !in_array('employee', $current_user->roles) && !in_array('assistant_manager', $current_user->roles)) {
        ?>
            <a href="/org-chart/" class="btnn btnn-black <?php echo ($current_url === '/org-chart/') ? 'active' : ''; ?>">Full Org Chart</a>
        <?php
        }
        ?>
    </div>
    <div class="btn-box">
        <!-- hide only from subscriber and employee roles -->

        <?php

        if (!in_array('subscriber', $current_user->roles) && !in_array('employee', $current_user->roles)) {
        ?>
            <a href="/all-evalutions/" class="btnn btnn-black <?php echo ($current_url === '/all-evalutions/') ? 'active' : ''; ?>">All Evaluations</a>
        <?php
        }
        ?>
    </div>
   <?php
    if (!in_array('administrator', $current_user->roles)) {
        ?>
        <div class="btn-box">
            <a href="/add-evaluation/" class="btnn btnn-black <?php echo ($current_url === '/add-evaluation/') ? 'active' : ''; ?>">Complete Evaluation</a>
        </div>
    <?php } ?>

        <?php
        if (in_array('area_supervisor', $current_user->roles) || in_array('administrator', $current_user->roles) || in_array('manager', $current_user->roles)) {
        ?>
			<div class="btn-box">
				<a href="/employee-action-form/" class="btnn btnn-black <?php echo ($current_url === '/employee-action-form/') ? 'active' : ''; ?>">Employee Action/PIP Form</a>
			</div>	
		<?php
			}
            
		?>
    <div class="btn-box">
        <a href="/vacation-form/" class="btnn btnn-black <?php echo ($current_url === '/vacation-form/') ? 'active' : ''; ?>">Vacation Form</a>
    </div>

    <div class="btn-box">
        <?php
        //if (in_array('manager', $current_user->roles) || in_array('area_supervisor', $current_user->roles)) {
        ?>
        <a href="/vacation-calendar/" class="btnn btnn-black <?php echo ($current_url === '/vacation-calendar/') ? 'active' : ''; ?>">Vacation Calendar</a>
        <?php
        //}
        ?>
    </div>
    <div class="btn-box ">
        <a href="/resources/" class="btnn btnn-black <?php echo ($current_url === '/resources/') ? 'active' : ''; ?>">Resources</a>
    </div>
    <div class="btn-box training">
        <a href="#" class="btnn btnn-black <?php echo ($current_url === '/training/') ? 'active' : ''; ?>">Training</a>
    </div>
    <div class="btn-box">
        <a href="/my-account/" class="btnn btnn-black <?php echo ($current_url === '/my-account/') ? 'active' : ''; ?>">My Account</a>
    </div>
</div>