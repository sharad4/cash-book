<?php
$pageTitle = "Bill Type";
include '../includes/header.php'; 
require_once __DIR__ . '/../includes/BillManager.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/function.php';


checkRole(array('1', '2'));

$billManager = new BillManager();

$billTypes = $billManager->getAllBillTypes();

$message = '';

if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);

    if ($id >= 1 && $id <= 5) {
        $_SESSION['flash_message'] = '<div class="error-message">This bill type is locked and cannot be modified.</div>';
        header("Location: billtype.php");
        exit;
    }


    if ($_GET['action'] == 'activate') {
        $succ = $billManager->updateBillStatus($id, 'Y');
        if ($succ) {
        $_SESSION['flash_message'] = '<div class="success-message">Bill type activated successfully</div>';
        } else {
            $_SESSION['flash_message'] = '<div class="error-message">Failed to activate bill type.</div>';
        }
    } elseif ($_GET['action'] == 'deactivate') {
        $succ = $billManager->updateBillStatus($id, 'N');
        if ($succ) {
        $_SESSION['flash_message'] = '<div class="success-message">Bill type deactivated successfully</div>';
        } else {
            $_SESSION['flash_message'] = '<div class="error-message">Failed to deactivate bill type.</div>';
        }
    }
    header("Location: billtype.php");
    exit;
}

if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $billtype = sanitize_input($_POST['billtype']);
    // $display = sanitize_input($_POST['display']);
    
    if (empty($billtype)) {
        $message = '<div class="error-message">Bill title is required</div>';
    } else {
       
        $result = $billManager->insertBill($billtype);

        if ($result) {
            $message = '<div class="success-message">Bill type inserted successfully</div>';
        } else {
            $message = '<div class="error-message">Failed to insert bill type</div>';
        }
    }
}

if (isset($_GET['msg']) && $_GET['msg'] == 'updated') {
    $message = '<div class="success-message">Bill type updated successfully</div>';
    header("Location: billtype.php");
    exit;
}

?>

    <div class="dashboard">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <header>
                <h3>Add Bill type</h3>
            </header>
            
            <?php echo $message; ?>
            
            <form method="POST" class="user-form">

                <div class="form-group">
                    <label for="billtype">Bill Type *:</label>
                    <input type="text" id="billtype" name="billtype">
                </div>

                <!-- <div class="form-group">
                    <label for="display">Display *:</label>
                    <input type="text" id="display" name="display">
                </div> -->
                
                <button type="submit" class="btn">Submit</button>
            </form>

            <?php if (!empty($billTypes)): ?>

                <div class="table-content">
                    <header>
                        <h3>Existing Bill Types</h3>
                    </header>
                    <div class="users-table">
                        <table id="dataTable" class="display">
                            <thead>
                                <tr>
                                    <th>Sr No.</th>
                                    <th>Bill Type</th>
                                    <th>Display</th>
                                    <th>Created / Modified Date</th>
                                    <th class="no-export">Actions</th>
                                </tr>
                            </thead>
                            <tbody>

                                <?php foreach ($billTypes as $index => $bill): ?>
                                    <tr style="<?php echo ($bill['display'] === 'N') ? 'filter:blur(1px);opacity:0.6;' : ''; ?>">
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo htmlspecialchars($bill['bill_title']); ?></td>
                                        <td>
                                            <span class="status-<?php echo $bill['display'] == 'Y' ? 'active' : 'inactive'; ?>">
                                                <?php echo $bill['display'] == 'Y' ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo $bill['create_modify'] 
                                                ? date('d-m-Y H:i', strtotime($bill['create_modify'])) 
                                                : ''; ?>
                                        </td>
                                        <td>
                                            <div class="actions">
                                                <ul class="actions-menu">
                                                    <?php if ($index >= 5): ?>
                                                        <?php if ($bill['display'] == 'Y'): ?>
                                                            <li>
                                                                <a href="?action=deactivate&id=<?php echo $bill['bill_code']; ?>" 
                                                                class="btn-small btn-warning">Disable</a>
                                                            </li>
                                                            <?php if ($_SESSION['user_type'] == '1'): ?>
                                                                <li>
                                                                    <a href="edit_billtype.php?id=<?php echo $bill['bill_code']; ?>" 
                                                                    class="btn-small btn-secondary">Edit</a>
                                                                </li>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                        <li>
                                                            <a href="?action=activate&id=<?php echo $bill['bill_code']; ?>" 
                                                            class="btn-small btn-success">Enable</a>
                                                        </li>
                                                        <?php endif; ?>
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
                <tr>
                    <td colspan="5" style="text-align:center;">No Bill Types Found</td>
                </tr>
            <?php endif; ?>

        </main>
    </div>


<?php include '../includes/footer.php'; ?>

