<?php
$pageTitle = "Super Admin";
include '../includes/header.php';
require_once dirname(__FILE__) . '/../includes/session.php';
require_once dirname(__FILE__) . '/../includes/function.php';

checkRole(array('1'));

$current_user = getCurrentUser();
$userManager = new UserManager();

$lastUser = $userManager->getLastUser();
$nextUsercode = isset($lastUser['usercode']) ? ((int)$lastUser['usercode'] + 1) : 1;
$defaultPassword = 'test123';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize_input($_POST['username']);
    $password = sanitize_input($_POST['password']);
    $usercode = sanitize_input($_POST['usercode']);
    $usertype = sanitize_input($_POST['usertype']);
    
    if (empty($username) || empty($password) || empty($usercode)) {
        $message = '<div class="error-message">Please fill in all required fields</div>';
    } else {
       
        $result = $userManager->createUser($username, $password, $usercode, $usertype);
        
        if ($result['success']) {
            $message = '<div class="success-message">' . $result['message'] . '</div>';
        } else {
            $message = '<div class="error-message">' . $result['message'] . '</div>';
        }
    }
}

// Handle actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action   = $_GET['action'];
    $user_id  = intval($_GET['id']);

    switch ($action) {
        case 'activate':
            if ($userManager->updateUserStatus($user_id, 'Y')) {
                $_SESSION['message'] = '<div class="success-message">User activated successfully</div>';
            }
            break;

        case 'deactivate':
            if ($userManager->updateUserStatus($user_id, 'N')) {
                $_SESSION['message'] = '<div class="success-message">User deactivated successfully</div>';
            }
            break;
    }

    header("Location: create_admin.php");
    exit;
}

if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

$users = $userManager->getAllUsers();
?>

    <div class="dashboard">
      <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <header>
                <h1>Create New User</h1>
            </header>
            
            <?php echo $message; ?>
            
            <form method="POST" class="user-form">

                <div class="form-group">
                    <label for="usercode">Usercode *:</label>
                    <input type="text" value="<?php echo htmlspecialchars($nextUsercode); ?>" id="usercode" name="usercode" required readonly>
                </div>

                <div class="form-group">
                    <label for="usertype">User Type *:</label>
                    <select id="usertype" name="usertype" required>
                        <option value="">-- Select User Type --</option>
                        <option value="2">Admin</option>
                        <option value="3">Entry User</option>
                        <option value="4">Nazir Cash</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="username">Username *:</label>
                    <input type="text" id="username" name="username" required>
                </div>
                
                <!-- <div class="form-group">
                    <label for="password">Password *:</label>
                    <input type="password" value="<?php //echo htmlspecialchars($defaultPassword); ?>" id="password" name="password" required>
                </div> -->

                <div class="form-group">
                    <label for="password">
                        Password *:
                        <span style="color:red; font-size:12px; margin-left:8px;">
                            (Default Password: <?php echo htmlspecialchars($defaultPassword); ?>)
                        </span>
                    </label>
                    <input type="password" value="<?php echo htmlspecialchars($defaultPassword); ?>" id="password" name="password" required>
                </div>

                
                <button type="submit" class="btn">Create user</button>
                <a href="index.php" class="btn btn-secondary">Back to Dashboard</a>
            </form>

            <!-- Display table -->
            <div class="table-content">
                <header>
                    <h3>Available Admin</h3>
                </header>
                <div class="users-table">
                
                    <table id="dataTable" class="display">
                        <thead>
                            <tr>
                                <th>Usercode</th>
                                <th>Username</th>
                                <th>User Type</th>
                                <!-- <th>Display</th> -->
                                <th>Last Login</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <?php if (in_array($user['usertype'], array('2', '3', '4'))):?>
                                    <tr style="<?php echo ($user['display'] === 'N') ? 'filter:blur(1px);opacity:0.6;' : ''; ?>">

                                        <td><?php echo htmlspecialchars($user['usercode']); ?></td>
                                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                                        <td>
                                            <span class="user-type-<?php echo $user['usertype']; ?>">
                                                <?php echo str_replace('_', ' ', $user['userside']); ?>
                                            </span>
                                        </td>
                                        <!-- <td><?php echo htmlspecialchars($user['userside'] ? $user['userside'] : '-'); ?></td> -->
                                        <!-- <td>
                                            <span class="status-<?php //echo $user['display']; ?>">
                                                <?php //echo strtoupper($user['display']); ?>
                                            </span>
                                        </td> -->
                                        <td><?php echo $user['last_login'] ? date('d-m-Y H:i', strtotime($user['last_login'])) : 'Never'; ?></td>
                                        <td>
                                            <?php if ($user['usertype'] != '1'): ?>
                                                <div class="actions">
                                                    <!-- <span class="dropdown-toggle btn-small">Actions</span> -->
                                                    <ul class="actions-menu">
                                                        <?php if ($user['display'] == 'Y'): ?>
                                                            <li><a href="?action=deactivate&id=<?php echo $user['usercode']; ?>" class="btn-small btn-warning">Disable</a></li>
                                                             
                                                        <?php else: ?>
                                                            <li><a href="?action=activate&id=<?php echo $user['usercode']; ?>" class="btn-small btn-success">Enable</a></li>
                                                                
                                                        <?php endif; ?>
                                                        <!-- <li><a href="?action=delete&id=<?php echo $user['usercode']; ?>" class="btn-small btn-danger" onclick="return confirm('Are you sure you want to delete this user?')">Delete</a></li> -->
                                                    </ul>
                                                </div>
                                            <?php else: ?>
                                                <span class="btn-small" style="background: #bdc3c7;">Protected</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <?php include '../includes/footer.php'?>