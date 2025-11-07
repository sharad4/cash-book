<?php
$pageTitle = "DDO";
include '../includes/header.php';

require_once dirname(__FILE__) . '/../includes/session.php';
require_once dirname(__FILE__) . '/../includes/function.php';
require_once dirname(__FILE__) . '/../includes/BillManager.php';

checkRole(array('1', '2'));

$billManager = new BillManager();

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ddoname   = sanitize_input($_POST['ddoname']);
    $entrydate = sanitize_input($_POST['entrydate']);

    if (empty($ddoname) || empty($entrydate)) {
        $message = '<div class="error-message">DDO name and entry date are required.</div>';
    } else {
        $result = $billManager->insertddo($ddoname, $entrydate);

        if ($result['success']) {
            $message = '<div class="success-message">' . $result['message'] . '</div>';
        } else {
            $message = '<div class="error-message">' . $result['message'] . '</div>';
        }
    }
}


if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    if ($_GET['action'] == 'activate') {
        $succ = $billManager->updateDisplayStatus($id, 'Y');
        if ($succ) {
        $_SESSION['flash_message'] = '<div class="success-message">DDO activated successfully</div>';
        } else {
            $_SESSION['flash_message'] = '<div class="error-message">Failed to activate.</div>';
        }
    } elseif ($_GET['action'] == 'deactivate') {
        $succ = $billManager->updateDisplayStatus($id, 'N');
        if ($succ) {
        $_SESSION['flash_message'] = '<div class="success-message">DDO deactivated successfully</div>';
        } else {
            $_SESSION['flash_message'] = '<div class="error-message">Failed to deactivate.</div>';
        }
    }
    header("Location: ddo.php");
    exit;
}

if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];   
    unset($_SESSION['flash_message']);
}

$ddolists = $billManager->getAllDDO();
?>

<div class="dashboard">
  <?php include '../includes/sidebar.php'?>
    <main class="main-content">
        <header>
            <h3>DDO</h3>
        </header>
        
        <?php echo $message; ?>
        
        <form method="POST" class="user-form">

            <div class="form-group">
                <label for="ddoname">DDO Name*:</label>
                <input type="text" value="" id="ddoname" name="ddoname" required>
            </div>

            <div class="form-group">
                <label for="entrydate">Entry Date *:</label>
                <input type="date" id="entrydate" name="entrydate" required>
            </div>
            
            <!-- <div class="form-group">
                <label for="display">Display *:</label>
                <input type="display" value="" id="display" name="display" required>
            </div> -->
            
            <button type="submit" class="btn btn-text">Add DDO</button>
        </form>

            <?php if (!empty($ddolists)): ?>

                <div class="table-content"> 
                    <header>
                        <h3>Existing DDO's</h3>
                    </header>
                    <div class="users-table">
                        <table id="dataTable" class="display">
                            <thead>
                                <tr>
                                    <th>Sr No.</th>
                                    <th>DDO Name</th>
                                    <th>Entry Date</th>
                                    <th>Display</th>
                                    <th class="no-export">Actions</th>
                                </tr>
                            </thead>
                            <tbody>

                                <?php foreach ($ddolists as $index => $list): ?>
                                    <tr style="<?php echo ($list['display'] === 'N') ? 'filter:blur(1px);opacity:0.6;' : ''; ?>">
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo htmlspecialchars($list['ddoname']); ?></td>
                                        <td>
                                            <span class="status-<?php echo $list['display'] == 'Y' ? 'active' : 'inactive'; ?>">
                                                <?php echo $list['display'] == 'Y' ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo $list['entrydate'] 
                                                ? date('d-m-Y H:i', strtotime($list['entrydate'])) 
                                                : ''; ?>
                                        </td>
                                        <td>
                                            <div class="actions">
                                                <ul class="actions-menu">
                                                    <?php if ($list['display'] == 'Y'): ?>
                                                        <li>
                                                            <a href="?action=deactivate&id=<?php echo $list['id']; ?>" 
                                                            class="btn-small btn-warning">Disable</a>
                                                        </li>
                                                    <?php else: ?>
                                                        <li>
                                                            <a href="?action=activate&id=<?php echo $list['id']; ?>" 
                                                            class="btn-small btn-success">Enable</a>
                                                        </li>
                                                    <?php endif; ?>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php else: ?>
                <!-- <tr>
                    <td colspan="5" style="text-align:center;">No Bill Types Found</td>
                </tr> -->

                <div class="table-content">
                    <header>
                        <h3>Existing DDO's</h3>
                    </header>
                    <div class="users-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Sr No.</th>
                                    <th>DDO Name</th>
                                    <th>Entry Date</th>
                                    <th>Display</th>
                                    <th class="no-export">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="5" style="text-align:center;">No DDO's Found</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
    </main>
</div>
<?php include '../includes/footer.php' ?>