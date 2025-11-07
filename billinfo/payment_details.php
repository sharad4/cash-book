<?php
$pageTitle = "Pay details";
include '../includes/header.php';

require_once dirname(__FILE__) . '/../includes/session.php';
require_once dirname(__FILE__) . '/../includes/function.php';
require_once dirname(__FILE__) . '/../includes/BillManager.php';

checkRole(array('1', '2'));

$billManager = new BillManager();


$paymentDetailLists = $billManager->getAllPaymentDetails();


$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bill_id'], $_POST['bill_year'])) {
    $billId = (int) $_POST['bill_id'];
    $billYear = (int) $_POST['bill_year'];
   
    $payment = $billManager->getPaymentByBill($billId, $billYear);
    if (!$payment) {
        $_SESSION['message'] = '<div class="error-message">' ."No record found for Bill {$billId}/{$billYear}." . '</div>';
        header("Location: payment_details.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_payment'])) {

        $data = array(
            'bill_id' => sanitize_input($_POST['bill_id']),
            'bill_year' => sanitize_input($_POST['bill_year']),
            'particulars' => sanitize_input($_POST['particulars']),
            'amt' => sanitize_input($_POST['amt']),
            'remark' => sanitize_input($_POST['remark']),
            'date_of_expenditure' => sanitize_input($_POST['date_of_expenditure'])
        );

    if (empty($data)) {
         $_SESSION['message'] = '<div class="error-message">All fields are required.</div>';
    } else {
        $result = $billManager->insertPaymentDetails($data);

        if ($result['success']) {
            $_SESSION['message'] = '<div class="success-message">' . $result['message'] . '</div>';
            header("Location: payment_details.php");
            exit;
            
        } else {
             $_SESSION['message'] = '<div class="error-message">' . $result['message'] . '</div>';
             header("Location: payment_details.php");
             exit;
        }
    }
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

    <?php if (!empty($message)) echo $message; ?>


    <form method="POST" class="user-form">
        <div class="from-group">
            <label for="bill_id">Bill ID :</label>
            <input type="text" name="bill_id" class="form-control" placeholder="Enter Bill ID"
                value="<?php echo isset($_POST['bill_id']) ? htmlspecialchars($_POST['bill_id']) : ''; ?>" required>
        </div>
        <br>
        <div class="from-group">
            <label for="bill_year">Bill Year :</label>
            <input type="text" name="bill_year" class="form-control" placeholder="Enter Bill Year"
                value="<?php echo isset($_POST['bill_year']) ? htmlspecialchars($_POST['bill_year']) : ''; ?>"
                required>
        </div>
        <br>
        <div class="from-group">
            <button type="submit" class="btn btn-primary">Search</button>
        </div>
    </form>

    <?php if (!empty($payment)): ?>
        <header>
            <h3>Payment Information</h3>
        </header>


        <table class="users-table">
            <tr>
                <th>Bill Number</th>
                <td><?php echo htmlspecialchars($payment['bill_no']); ?></td>
            </tr>
            <tr>
                <th>Bill Date</th>
                <td><?php echo htmlspecialchars(date("d-m-Y", strtotime($payment['bill_date']))); ?></td>
            </tr>
            <tr>
                <th>Bill Type</th>
                <td><?php echo htmlspecialchars($payment['bill_title']); ?>
                </td>
            </tr>
            <tr>
                <th>Particulars</th>
                <td><?php echo htmlspecialchars($payment['particulars']); ?></td>
            </tr>
            <tr>
                <th>Amount</th>
                <td><?php echo htmlspecialchars($payment['amt']); ?></td>
            </tr>
            <tr>
                <th>DDO</th>
                <td><?php echo htmlspecialchars($payment['ddoname']); ?>
                </td>
            </tr>
            <tr>
                <th>Lodge Date </th>
                <td><?php echo htmlspecialchars(date("d-m-Y", strtotime($payment['date_lodge'])));?></td>
            </tr>
            <tr>
                <th>Remark</th>
                <td><?php echo htmlspecialchars($payment['remark']); ?></td>
            </tr>
        </table>
    <?php endif; ?>
        <br>

    <?php if (!empty($payment)): ?>
        <header>
            <h3>Add Payment Details</h3>
        </header>

        <form method="POST" class="user-form">
            <input type="hidden" name="bill_id" value="<?php echo htmlspecialchars($_POST['bill_id']); ?>">
            <input type="hidden" name="bill_year" value="<?php echo htmlspecialchars($_POST['bill_year']); ?>">

            <div class="form-group">
                <label for="date_of_expenditure">Date of Expenditure *:</label>
                <input type="date" 
                    id="date_of_expenditure" 
                    name="date_of_expenditure" 
                    value="<?php echo htmlspecialchars($_POST['date_of_expenditure']); ?>" 
                    placeholder="Select expenditure date"
                    required>
            </div>

            <div class="form-group">
                <label for="particulars">Particulars *:</label>
                <input type="text" 
                    id="particulars" 
                    name="particulars" 
                    value="<?php echo htmlspecialchars($payment['particulars']); ?>"
                    placeholder="Enter particulars" 
                    required>
            </div>

            <div class="form-group">
                <label for="amt">Amount *:</label>
                <input type="number" 
                    id="amt" 
                    name="amt" 
                    step="0.01" 
                    value="<?php echo htmlspecialchars($payment['amt']); ?>"
                    placeholder="Enter amount" 
                    required>
            </div>

            <div class="form-group">
                <label for="remark">Remark:</label>
                <textarea id="remark" 
                    name="remark" 
                    rows="3" 
                    placeholder="Enter any additional remarks"><?php echo htmlspecialchars($payment['remark']); ?></textarea>
            </div>

            <button type="submit" name="save_payment" class="btn">Save Payment</button>
        </form>
    <?php endif; ?>
  </main>
</div>


<?php include '../includes/footer.php' ?>