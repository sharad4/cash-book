<?php
$pageTitle = "Bill";
include '../includes/header.php';
require_once dirname(__FILE__) . '/../includes/BillManager.php';
require_once dirname(__FILE__ ). '/../includes/function.php';
require_once dirname(__FILE__) . '/../includes/session.php';

checkRole(array('1', '2'));

$billManager = new BillManager();
$bill_limits = $billManager->getAllBillLimits();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fromdate = sanitize_input($_POST['fromdate']);
    $todate   = sanitize_input($_POST['todate']);
    $numbill  = sanitize_input($_POST['numbill']);

    if (empty($todate)) {
        $message = '<div class="error-message">To Date is required.</div>';
    } elseif (empty($numbill) || !is_numeric($numbill)) {
        $message = '<div class="error-message">No. of bills must be a number.</script>';
    } else {
        if ($billManager->insertBillLimit($fromdate, $todate, $numbill)) {
            $message = '<div class="success-message">Record added successfully.</div>';
        } else {
            $message = '<div class="error-message">Error saving record.</div>';
        }
    }
    header("Location: numofbill.php");
    exit;
}


if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    if ($_GET['action'] == 'activate') {
        $succ = $billManager->updateBillLimitStatus($id, 'Y');
        if ($succ) {
            $_SESSION['flash_message'] = '<div class="success-message">Bill activated successfully.</div>';
        } else {
            $_SESSION['flash_message'] = '<div class="error-message">Failed to activate bill.</div>';
        }
    } elseif ($_GET['action'] == 'deactivate') {
        $succ = $billManager->updateBillLimitStatus($id, 'N');
        if ($succ) {
            $_SESSION['flash_message'] = '<div class="success-message">Bill deactivated successfully.</div>';
        } else {
            $_SESSION['flash_message'] = '<div class="error-message">Failed to deactivate bill.</div>';
        }
    }
    header("Location: numofbill.php");
    exit;
}

if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

?>

    <div class="dashboard">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <!-- <header>
                <h1>No. of bill</h1>
            </header>
            
            <?php echo $message; ?> -->
            
            <!-- <form method="POST" class="user-form">

                <div class="form-group">
                    <label for="fromdate">From Date *:</label>
                    <input type="date" id="fromdate" name="fromdate">
                </div>


                <div class="form-group">
                    <label for="todate">To Date *:</label>
                    <input type="date" id="todate" name="todate">
                </div>


                <div class="form-group">
                    <label for="numbill">No. of bills*:</label>
                    <input type="text" id="numbill" name="numbill" required>
                </div>
                
                <button type="submit" class="btn">Submit</button>
                <a href="index.php" class="btn btn-secondary">Back to Dashboard</a>
            </form> -->

            <!-- <form method="POST" class="user-form">

                <div class="form-group">
                    <label for="fromdate">From Date *:</label>
                    <input type="date" id="fromdate" name="fromdate" 
                        value="<?php echo isset($_POST['fromdate']) ? htmlspecialchars($_POST['fromdate']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="todate">To Date *:</label>
                    <input type="date" id="todate" name="todate" 
                        value="<?php echo isset($_POST['todate']) ? htmlspecialchars($_POST['todate']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="numbill">No. of bills*:</label>
                    <input type="text" id="numbill" name="numbill" required
                        value="<?php echo isset($_POST['numbill']) ? htmlspecialchars($_POST['numbill']) : ''; ?>">
                </div>
                
                <button type="submit" class="btn">Submit</button>
                <a href="index.php" class="btn btn-secondary">Back to Dashboard</a>
            </form> -->


            <?php if (!empty($bill_limits)): ?>
                <div class="table-content">
                    <header>
                        <h3>Bill Limit Records</h3>
                    </header>
                    <div class="users-table">
                        <table id="dataTable" class="display">
                            <thead>
                                <tr>
                                    <th>Sr No</th>
                                    <!-- <th>From Date</th> -->
                                    <!-- <th>To Date</th> -->
                                    <th>No. of Bills</th>
                                    <th>Display</th>
                                    <th class="no-export no-sort">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bill_limits as $index => $row): ?>
                                    <tr style="<?php echo ($row['display'] === 'N') ? 'filter:blur(1px);opacity:0.6;' : ''; ?>">
                                    <td><?php echo $index + 1; ?></td>
                                    <!-- <td>
                                        <?php //echo !empty($row['from_date']) ? date('d-m-Y', strtotime($row['from_date'])) : ''; ?>
                                    </td>
                                    <td>
                                        <?php //echo !empty($row['to_date']) ? date('d-m-Y', strtotime($row['to_date'])) : ''; ?>
                                    </td> -->
                                        <td><?php echo htmlspecialchars($row['no_of_bills']); ?></td>
                                        <td><?php echo $row['display']; ?></td>
                                        <td>
                                            <div class="actions">
                                                <ul class="actions-menu">
                                                    <?php if ($row['display'] == 'Y'): ?>
                                                        <li>
                                                            <a href="?action=deactivate&id=<?php echo $row['srno']; ?>" 
                                                            class="btn-small btn-warning">Disable</a>
                                                        </li>
                                                    <?php else: ?>
                                                        <li>
                                                            <a href="?action=activate&id=<?php echo $row['srno']; ?>" 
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
                <tr>
                    <td colspan="6" style="text-align:center;">No Bill Found</td>
                </tr>
            <?php endif; ?>
        </main>
    </div>

<?php include '../includes/footer.php'?>