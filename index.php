<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/function.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('dashboard_redirect.php');
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $usercode = sanitize_input($_POST['usercode']);
    $password = sanitize_input($_POST['password']);
    
    
    if (empty($usercode) || empty($password)) {
        $error_message = 'Please fill in all fields';
    } else {
        $userManager = new UserManager();
        $user = $userManager->login($usercode, $password);
        
        if ($user) {
            $_SESSION['user_id'] = $user['usercode'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_type'] = $user['usertype'];
            
            redirect('dashboard_redirect.php');
        } else {
            $error_message = 'Invalid usercode or password';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OtherPayBill - Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div class="login-container">
        <div class="login-form">
            <h2>OtherPayBill Login</h2>

            <?php if ($error_message): ?>
            <div class="error-message"><?php echo $error_message; ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="usercode">Usercode:</label>
                    <input type="text" id="usercode" name="usercode" required>
                </div>

                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <button type="submit" class="login-btn">Login</button>
            </form>
        </div>
    </div>
</body>

</html>