<?php

$pageTitle = "Entry User";
include '../includes/header.php';
require_once dirname(__FILE__) .'/../includes/session.php';
require_once dirname(__FILE__) .'/../includes/function.php';

checkRole(array('3'));
$current_user = getCurrentUser();

?>


<div class="dashboard">
    <?php include '../includes/sidebar.php'?>
    
    <main class="main-content">
        <header>
            <h1>Welcome, <?php echo htmlspecialchars($current_user['username']); ?>!</h1>
            <p>Entry User Dashboard</p>
        </header>
        
        <div class="dashboard-cards">
            <div class="card">
                <h3>Your Profile</h3>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($current_user['username']); ?></p>
                <p><strong>Role:</strong> Entry User</p>
            </div>
            
            <div class="card">
                <h3>System Information</h3>
                <p>You have entry-level access to the system.</p>
                <p>Contact your administrator for additional permissions.</p>
            </div>
        </div>

         <!-- Card quick menu -->
        <div class="dashboard-cards menu-cards">
            <div class="card">
                <?php if ($current_user['usertype'] == '3'): ?>
                <h3><i class="fa-solid fa-money-bills"></i> Bill</h3>
                <div class="quick-actions">
                    <a href="<?php echo base_url(); ?>billinfo/add_bill.php" class="btn">Add Bill</a>
                    <a href="<?php echo base_url(); ?>billinfo/billlist.php" class="btn">Bill List</a>
                </div>
                <?php elseif ($current_user['usertype'] == '4'): ?>
                    <h3><i class="fa-solid fa-vault"></i> Investment</h3>
                    <div class="quick-actions">
                        <a href="<?php echo base_url(); ?>billinfo/investment_details.php" class="btn">Investment Details</a>
                        <a href="<?php echo base_url(); ?>billinfo/investmentlist.php" class="btn">Investment List</a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h3><i class="fa-solid fa-key"></i> Change Password</h3>
                <div class="quick-actions">
                    <?php if ($current_user['usertype'] == '3' || $current_user['usertype'] == '4'):?>
                        <a href="<?php echo base_url() . $_SESSION['user_folder']; ?>/change_password.php" class="btn">Change
                        Password</a>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </main>
</div>

<?php include '../includes/footer.php'?>