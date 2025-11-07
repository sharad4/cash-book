<?php
// print_r($_SESSION);
if (!isset($_SESSION)) {
    session_start();
}

$user_type = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : null;
?>
<nav class="sidebar">
    <h3>
        <?php
        if ($user_type == 1) {
            echo "Super Admin Panel";
        } elseif ($user_type == 2) {
            echo "Admin Panel";
        } elseif ($user_type == 3) {
            echo "Entry User Panel";
        } elseif ($user_type == 4) {
            echo "Nazir Cash";
        } else {
            echo "Panel";
        }
        ?>
    </h3>

    <ul>
        <!-- <li><a
                href="<?php //echo base_url(); ?><?php //echo ($user_type == '1') ? 'superadmin' : (($user_type == '2') ? 'admin' : 'entryuser'); ?>/index.php">Dashboard</a>
        </li> -->

        <?php
            $dashboardPath = '';

            switch ($user_type) {
                case '1':
                    $dashboardPath = 'superadmin';
                    break;
                case '2':
                    $dashboardPath = 'admin';
                    break;
                case '4':
                    $dashboardPath = 'nazircash';
                    break;
                default:
                    $dashboardPath = 'entryuser';
            }
        ?>

        <li>
            <a href="<?php echo base_url() . $dashboardPath; ?>/index.php"> <i class="fas fa-th-large"></i> Dashboard </a>
        </li>


        <?php if ($user_type == '1'): ?>
        <li class="dropdown">
            <span class="dropdown-toggle"><i class="fa-solid fa-people-roof"></i> Manage Users </span>
            <ul class="submenu">
                <li><a href="<?php echo base_url(); ?>superadmin/create_admin.php">Create User</a></li>
                <li><a href="<?php echo base_url(); ?>superadmin/change_user_pass.php">Change user password</a></li>
            </ul>
        </li>




        <?php elseif ($user_type == '2'):?>
        <li class="dropdown">
            <span class="dropdown-toggle"><i class="fa-solid fa-people-roof"></i> Manage Users </span>
            <ul class="submenu">
                <li><a href="<?php echo base_url(); ?>admin/create_user.php">Create User</a></li>
                <li><a href="<?php echo base_url(); ?>admin/change_user_pass.php">Change user password</a></li>
            </ul>
        </li>
        <?php endif; ?>

        <?php if ($user_type == '1' || $user_type == '2'): ?>
        <ul>

            <li class="dropdown">
                <div class="dropdown-toggle"><i class="fa-solid fa-money-bills"></i> Bill </div>
                <ul class="submenu">
                    <li><a href="<?php echo base_url(); ?>billinfo/add_bill.php">Add Bill</a></li>
                    <li><a href="<?php echo base_url(); ?>billinfo/billlist.php">Bill List</a></li>
                </ul>
            </li>
            <li class="dropdown">
                <div class="dropdown-toggle"><i class="fa-solid fa-square-binary"></i> Token </div>
                <ul class="submenu">
                    <li><a href="<?php echo base_url(); ?>billinfo/billtoken_details.php">Token Details</a></li>
                    <li><a href="<?php echo base_url(); ?>billinfo/token_list.php">Token List</a></li>

                </ul>
            </li>
            <li class="dropdown">
                <div class="dropdown-toggle"><i class="fa-solid fa-money-check-dollar"></i> Cheque </div>
                <ul class="submenu">
                    <li><a href="<?php echo base_url(); ?>billinfo/cheque_details.php">Cheque Details</a></li>
                    <li><a href="<?php echo base_url(); ?>billinfo/chequelist.php">Cheque List</a></li>

                </ul>
            </li>
            <li class="dropdown">
                <div class="dropdown-toggle"><i class="fa-solid fa-money-bill-wave"></i>Payments</div>
                <ul class="submenu">
                    <li><a href="<?php echo base_url(); ?>billinfo/payment_details.php">Payment Details</a></li>
                    <li><a href="<?php echo base_url(); ?>billinfo/payment_list.php">Payment List</a></li>
                </ul>
            </li>
            <li class="dropdown">
                <div class="dropdown-toggle"><i class="fa-solid fa-flag-checkered"></i> Reports</div>
                <ul class="submenu">
                    <li><a href="<?php echo base_url(); ?>billinfo/token_report.php">Token Report</a></li>
                    <li><a href="<?php echo base_url(); ?>billinfo/cheque_report.php">Cheque Report</a></li>
                    <li><a href="<?php echo base_url(); ?>billinfo/cash_book.php">Cash Book</a></li>
                </ul>
            </li>
            <li class="dropdown">
                <div class="dropdown-toggle"><i class="fa-solid fa-vault"></i> Investment</div>
                <ul class="submenu">
                    <li><a href="<?php echo base_url(); ?>billinfo/investment_details.php">Investment Details</a></li>
                    <li><a href="<?php echo base_url(); ?>billinfo/investmentlist.php">Investment List</a></li>
                </ul>
            </li>
            <?php endif; ?>

            <!-- <?php //if ($user_type == '3' || $user_type == '4'): ?>
            <li><a href="<?php //echo base_url(); ?>billinfo/add_bill.php">Add Bill</a></li>
            <li><a href="<?php //echo base_url(); ?>billinfo/billtoken_details.php">Token Details</a></li>
            <?php //endif; ?> -->

            <?php if ($user_type == '3'):?>
                <li class="dropdown">
                    <div class="dropdown-toggle"><i class="fa-solid fa-money-bills"></i> Bill </div>
                    <ul class="submenu">
                        <li><a href="<?php echo base_url(); ?>billinfo/add_bill.php">Add Bill</a></li>
                        <li><a href="<?php echo base_url(); ?>billinfo/billlist.php">Bill List</a></li>
                    </ul>
                </li>
            <?php endif; ?>

            <?php if ($user_type == '4'):?>
                <li class="dropdown">
                <div class="dropdown-toggle"><i class="fa-solid fa-vault"></i> Investment</div>
                <ul class="submenu">
                    <li><a href="<?php echo base_url(); ?>billinfo/investment_details.php">Investment Details</a></li>
                    <li><a href="<?php echo base_url(); ?>billinfo/investmentlist.php">Investment List</a></li>
                </ul>
            </li>
            <?php endif; ?>

            <?php if ($user_type == '1' || $user_type == '2'): ?>
            <li class="dropdown">
                <div class="dropdown-toggle"><i class="fa-solid fa-gear"></i> Setting</div>
                <ul class="submenu">
                    <li><a href="<?php echo base_url(); ?>billinfo/billtype.php">Bill Type</a></li>
                    <li><a href="<?php echo base_url(); ?>billinfo/numofbill.php">No of Bill</a></li>
                    <li><a href="<?php echo base_url(); ?>billinfo/ddo.php">DDO</a></li>
                    <li><a href="<?php echo base_url() . $_SESSION['user_folder']; ?>/change_password.php">Change
                            Password</a>
                    </li>

                </ul>
            </li>
            <?php elseif ($user_type == '3' || $user_type == '4'):?>
            <li><a href="<?php echo base_url() . $_SESSION['user_folder']; ?>/change_password.php"><i class="fa-solid fa-key"></i>Change
                    Password</a>
            </li>
            <?php endif; ?>
            <li><a href="<?php echo base_url(); ?>logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
        </ul>
</nav>