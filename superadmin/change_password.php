<?php
$pageTitle = "Change password";
include '../includes/header.php'; 
require_once dirname(__FILE__) . '/../includes/session.php';
require_once dirname(__FILE__)  . '/../includes/function.php';

checkRole(array('1')); 

$current_user = getCurrentUser();
if (!$current_user) {
    exit('No current user found. Please login.');
}
$message = '';

$userManager = new UserManager();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    //$old_password = trim($_POST['old_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    if ($new_password !== $confirm_password) {
        $message = '<div class="error-message">New password and confirm password does not match.</div>';
    } else {
        $result = $userManager->changePassword($current_user['usercode'], $new_password);
        $message = '<div class="' . ($result['success'] ? 'success-message' : 'error-message') . '">' . $result['message'] . '</div>';
    }
}
?>


    <div class="dashboard">
    <?php include '../includes/sidebar.php'; ?>

        <main class="main-content">
            <header>
                <h3>Change Password</h3>
            </header>

            <?php if ($message) echo $message; ?>

            <form method="post" class="user-form">
                <!-- <div class="form-group">
                    <label for="old_password">Old Password</label>
                    <input type="password" name="old_password" id="old_password" required>
                </div> -->
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" name="new_password" id="new_password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" required>
                </div>
                <button type="submit" class="btn">Change Password</button>
            </form>
        </main>
    </div>
<?php include '../includes/footer.php'; ?>
