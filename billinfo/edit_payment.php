<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$pageTitle = "Edit Payment";
include '../includes/header.php'; 
date_default_timezone_set('Asia/Kolkata');



require_once dirname(__FILE__) . '/../config/db.php';
require_once dirname(__FILE__) . '/../includes/session.php';
require_once dirname(__FILE__) . '/../includes/function.php';
require_once dirname(__FILE__) . '/../includes/BillManager.php';

$billManager = new BillManager();

checkRole(array('1', '2'));


$message = "";

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch record by id
if ($id > 0) {
   $paymentsById = $billManager->getPaymentById($id);

    if (empty($paymentsById)) {
        die("Not data found for this Payment ID.");
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_payment'])) {

   $data = array(
        'bill_id'            => sanitize_input($_POST['bill_id']),
        'bill_year'          => sanitize_input($_POST['bill_year']),
        'date_of_expenditure'=> sanitize_input($_POST['date_of_expenditure']),
        'particulars'        => sanitize_input($_POST['particulars']),
        'amt'                => sanitize_input($_POST['amt']),
        'remark'             => sanitize_input($_POST['remark']),
        'id'                 => intval($id),
   );

    $updated = $billManager->updatePayment($data);

    if ($updated) {
      $_SESSION['message'] =  '<div class="success-message">Payment updated successfully.</div>';
    } else {
      $_SESSION['message'] =  '<div class="success-message">Failed to update payment.</div>';
    }

      $from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
      $to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';

      $redirect_url = "payment_list.php?";
      if (!empty($from_date)) {
        $redirect_url .= "&from_date=" . urlencode($from_date);
      }                                                                                                                                                                                                               
      if (!empty($to_date)) {
        $redirect_url .= "&to_date=" . urlencode($to_date);
      }
    
    // Redirect to token list page
    header("Location: " . $redirect_url );
    exit;

}

?>

<div class="dashboard">
    <?php include '../includes/sidebar.php' ?>
    <main class="main-content">
        <header>
            <h3>Edit Payment</h3>
        </header>

        <?php if (!empty($message)) { echo '<p style="color:red;">'.htmlspecialchars($message).'</p>'; } ?>

            <form method="POST" class="user-form">
                <div class="form-group">
                    <label for="date_of_expenditure">Bill ID *:</label>
                    <input type="text" name="bill_id" value="<?php echo htmlspecialchars($paymentsById['bill_id']); ?>" readonly
                    required class="readonly-input">
                </div>
                <div class="form-group">
                    <label for="date_of_expenditure">Bill Year *:</label>
                    <input type="text" name="bill_year" value="<?php echo htmlspecialchars($paymentsById['bill_year']); ?>" readonly
                    required>
                </div>

                <div class="form-group">
                    <label for="date_of_expenditure">Date of Expenditure *:</label>
                    <input type="date" 
                        id="date_of_expenditure" 
                        name="date_of_expenditure" 
                        value="<?php echo htmlspecialchars($paymentsById['date_of_expenditure']); ?>" 
                        placeholder="Select expenditure date"
                        required>
                </div>

                <div class="form-group">
                    <label for="particulars">Particulars *:</label>
                    <input type="text" 
                        id="particulars" 
                        name="particulars" 
                        value="<?php echo htmlspecialchars($paymentsById['particulars']); ?>"
                        placeholder="Enter particulars" 
                        required>
                </div>

                <div class="form-group">
                    <label for="amt">Amount *:</label>
                    <input type="number" 
                        id="amt" 
                        name="amt" 
                        step="0.01" 
                        value="<?php echo htmlspecialchars($paymentsById['amt']); ?>"
                        placeholder="Enter amount" 
                        required>
                </div>

                <div class="form-group">
                    <label for="remark">Remark:</label>
                    <textarea id="remark" 
                        name="remark" 
                        rows="3" 
                        placeholder="Enter any additional remarks"><?php echo htmlspecialchars($paymentsById['remark']); ?></textarea>
                </div>

                <button type="submit" name="update_payment" class="btn">Update Payment</button>
            </form>
    </main>
</div>
<?php include '../includes/footer.php'; ?>