<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$pageTitle = "Super Admin";

include '../includes/header.php';

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/function.php';

checkRole(array('1'));
// print_r( $_SESSION);
// if ('user_type' === 3) {
//  redirect('../index.php');

// }
$current_user = getCurrentUser();

if (!$current_user) {
    exit('No current user found. Please login.');
}

?>
    <div class="dashboard">
      <?php include '../includes/sidebar.php'; ?>

        
        <main class="main-content">
            <header>
                <h1>Welcome, <?php echo htmlspecialchars($current_user['username']); ?>!</h1>
                <p>Super Admin Dashboard</p>
            </header>
            
            <div class="dashboard-cards">
                <div class="card">
                    <h3>Total Users</h3>
                    <?php
                    $userManager = new UserManager();
                    $users = $userManager->getAllUsers();
                    echo '<p class="count">' . count($users) . '</p>';
                    ?>
                </div>
                
                <div class="card">
                    <h3>Quick Actions</h3>
                    <div class="quick-actions">
                        <a href="create_admin.php" class="btn">Create User</a>
                        <a href="change_user_pass.php" class="btn">Change User Password</a>
                    </div>
                </div>
            </div>


            <!-- Card quick menu -->
            <div class="dashboard-cards menu-cards">
                <div class="card">
                    <h3><i class="fa-solid fa-people-roof"></i> Manage Users</h3>
                    <div class="quick-actions">
                        <?php if ($current_user['usertype'] == '1'): ?>
                            <a href="<?php echo base_url(); ?>superadmin/create_admin.php" class="btn">Create User</a>
                            <a href="<?php echo base_url(); ?>superadmin/change_user_pass.php" class="btn">Change Password</a>
                        <?php elseif ($current_user['usertype'] == '2'): ?>
                            <a href="<?php echo base_url(); ?>admin/create_user.php" class="btn">Create User</a>
                            <a href="<?php echo base_url(); ?>admin/change_user_pass.php" class="btn">Change Password</a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <h3><i class="fa-solid fa-money-bills"></i> Bill</h3>
                    <div class="quick-actions">
                        <a href="<?php echo base_url(); ?>billinfo/add_bill.php" class="btn">Add Bill</a>
                        <a href="<?php echo base_url(); ?>billinfo/billlist.php" class="btn">Bill List</a>
                    </div>
                </div>

                <div class="card">
                    <h3><i class="fa-solid fa-square-binary"></i> Token</h3>
                    <div class="quick-actions">
                        <a href="<?php echo base_url(); ?>billinfo/billtoken_details.php" class="btn">Token Details</a>
                        <a href="<?php echo base_url(); ?>billinfo/token_list.php" class="btn">Token List</a>
                    </div>
                </div>

                <div class="card">
                    <h3><i class="fa-solid fa-money-check-dollar"></i> Cheque</h3>
                    <div class="quick-actions">
                        <a href="<?php echo base_url(); ?>billinfo/cheque_details.php" class="btn">Cheque Details</a>
                        <a href="<?php echo base_url(); ?>billinfo/chequelist.php" class="btn">Cheque List</a>
                    </div>
                </div>

                <div class="card">
                    <h3><i class="fa-solid fa-money-bill-wave"></i> Payments</h3>
                    <div class="quick-actions">
                        <a href="<?php echo base_url(); ?>billinfo/payment_details.php" class="btn">Payment Details</a>
                        <a href="<?php echo base_url(); ?>billinfo/payment_list.php" class="btn">Payment List</a>
                    </div>
                </div>

                <div class="card">
                    <h3><i class="fa-solid fa-flag-checkered"></i> Reports</h3>
                    <div class="quick-actions">
                        <a href="<?php echo base_url(); ?>billinfo/token_report.php" class="btn">Token Report</a>
                        <a href="<?php echo base_url(); ?>billinfo/cheque_report.php" class="btn">Cheque Report</a>
                        <a href="<?php echo base_url(); ?>billinfo/cash_book.php" class="btn">Cash Book</a>
                    </div>
                </div>

                <div class="card">
                    <h3><i class="fa-solid fa-vault"></i> Investment</h3>
                    <div class="quick-actions">
                        <a href="<?php echo base_url(); ?>billinfo/investment_details.php" class="btn">Investment Details</a>
                        <a href="<?php echo base_url(); ?>billinfo/investmentlist.php" class="btn">Investment List</a>
                    </div>
                </div>

                <div class="card">
                    <h3><i class="fa-solid fa-gear"></i> Settings</h3>
                    <div class="quick-actions">
                        <a href="<?php echo base_url(); ?>billinfo/billtype.php" class="btn">Bill Type</a>
                        <a href="<?php echo base_url(); ?>billinfo/numofbill.php" class="btn">No of Bill</a>
                        <a href="<?php echo base_url(); ?>billinfo/ddo.php" class="btn">DDO</a>
                        <a href="<?php echo base_url() . $_SESSION['user_folder']; ?>/change_password.php" class="btn">Change Password</a>
                    </div>
                </div>
            </div>

        </main>
    </div>


    <?php include '../includes/footer.php' ?>