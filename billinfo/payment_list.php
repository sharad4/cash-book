<?php 
$pageTitle = "Payment List";
include '../includes/header.php'; 

require_once dirname(__FILE__) . '/../includes/session.php';
require_once dirname(__FILE__) . '/../includes/function.php';
require_once dirname(__FILE__) . '/../includes/BillManager.php';

checkRole(array('1', '2'));

$billManager = new BillManager();


$message = '';
$from_date = '';
$to_date   = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search_payment'])) {
    $from_date = isset($_POST['from_date']) ? trim($_POST['from_date']) : '';
    $to_date   = isset($_POST['to_date']) ? trim($_POST['to_date']) : date('Y-m-d');

} elseif (isset($_GET['from_date'])) {
    $from_date = trim($_GET['from_date']);
    $to_date   = isset($_GET['to_date']) ? trim($_GET['to_date']) : date('Y-m-d');
}

if (!empty($from_date)) {
    $paymentDetails = $billManager->paymentDetailsFromDate($from_date, $to_date);
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_id'])) {
    $id = intval($_POST['delete_id']);
    // $stmt = $pdo->prepare("UPDATE token_details SET display='N' WHERE token_id = :id");
    // $stmt->execute(array(':id' => $id));
    $result = $billManager->updatePaymentStatus($id);

    if ($result['success']) {
        $_SESSION['message'] = '<div class="success-message">' . $result['message']. ' </div>';
        header('Location: payment_list.php');
        exit;
    } else {
        $_SESSION['message'] = '<div class="error-message">' . $result['message']. ' </div>';
        header('Location: payment_list.php');
        exit;
    }

    $redirect_url = 'payment_list.php';
    $params = array();
    if (!empty($_POST['from_date'])) $params[] = 'from_date=' . urlencode($_POST['from_date']);
    if (!empty($_POST['to_date'])) $params[] = 'to_date=' . urlencode($_POST['to_date']);
    if (!empty($params)) $redirect_url .= '?' . implode('&', $params);

    header("Location: $redirect_url");
    exit;
    
}

if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

?>

<div class="dashboard">
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <header>
            <h3>Payment Details</h3>
        </header>
        <?php echo $message; ?>

        <form method="POST" class="user-form">
            <div class="from-group">
                <label for="from_date">From Payment Date <span style="color:red;">*</span></label>
                <input type="date" name="from_date" id="from_date" value="<?php echo htmlspecialchars($from_date); ?>"
                    required>
            </div>
            <br>
            <div class="from-group">
                <label for="to_date">To Date</label>
                <input type="date" name="to_date" id="to_date" value="<?php echo htmlspecialchars($to_date); ?>">
            </div>
            <div class="from-group">
                <button type="submit" name="search_payment" class="btn">Search</button>
            </div>
        </form>

        <?php if (!empty($paymentDetails)): ?>
        <div class="table-content">
            <header>
                <h3>Payment List</h3>
            </header>
            <div class="users-table">
                <table id="dataTable">
                    <thead>
                        <tr>
                            <th>Sr No.</th>
                            <th>Bill ID</th>
                            <th>Bill Year</th>
                            <th>Date of Expenditure</th>
                            <th>Particular</th>
                            <th>Amount</th>
                            <th>Remark</th>
                            <th class="no-export">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($paymentDetails as $index => $payment): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>

                            <td><?php echo htmlspecialchars($payment['bill_id']); ?></td>
                            <td><?php echo htmlspecialchars($payment['bill_year']); ?></td>
                            <td><?php echo $payment['date_of_expenditure'] ? date('d-m-Y', strtotime($payment['date_of_expenditure'])) : '-'; ?>
                            </td>
                            <td><?php echo htmlspecialchars($payment['particulars']); ?></td>
                            <td><?php echo number_format($payment['amt'], 2); ?></td>
                            <td><?php echo htmlspecialchars($payment['remark']); ?></td>
                            <td>

                                <a href="edit_payment.php?id=<?php echo $payment['id']; ?>&from_date=<?php echo urlencode($from_date); ?>&to_date=<?php echo urlencode($to_date); ?>"
                                    class="btn-small btn-success">Edit</a>

                                <form method="POST" action="payment_list.php" style="display:inline;"
                                    onsubmit="return confirm('Are you sure you want to delete this payment details?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="delete_id" value="<?php echo $payment['id']; ?>">
                                    <input type="hidden" name="from_date"
                                        value="<?php echo htmlspecialchars($from_date); ?>">
                                    <input type="hidden" name="to_date"
                                        value="<?php echo htmlspecialchars($to_date); ?>">
                                    <button type="submit" class="btn-small btn-warning">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php elseif ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search_payment'])): ?>
        <div class="error-message">             
            No Payment Record Found.
        </div>
        <?php endif; ?>
    </main>
</div>

<?php include '../includes/footer.php'; ?>
