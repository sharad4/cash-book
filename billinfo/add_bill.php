<?php
// session_start();
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

$pageTitle = "Add bill";

require_once __DIR__ . '/../includes/BillManager.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/function.php';

checkRole(array('1', '2', '3'));
 
$billManager = new BillManager();
$billTypes = $billManager->getActiveBillTypes();
$ddoList = $billManager->getActiveDDOs();
$userid = $_SESSION['user_id'];
$message = '';

// function sanitize_input($data) {
//     return htmlspecialchars(trim($data));
// }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $bill_date   = sanitize_input($_POST['bill_date']);
    $bill_type   = sanitize_input($_POST['bill_type']);
    $particulars = sanitize_input($_POST['particulars']);
    $amount      = sanitize_input($_POST['amount']);
    $ddo         = sanitize_input($_POST['ddo_id']);
    $date_lodge  = sanitize_input($_POST['date_lodge']);
    $remark      = sanitize_input($_POST['remark']);

    if (empty($bill_date) || empty($bill_type) || empty($amount) || empty($ddo) || empty($date_lodge)) {
        $message = '<div class="error-message">Please fill in all required fields.</div>';
        // $_SESSION['alert'] = array(
        //     'success' => false,
        //     'message' => 'Please fill in all required fields.'
        // );
    } else {
        $result = $billManager->addBill($bill_date, $bill_type, $particulars, $amount, $ddo, $date_lodge, $remark, $userid);
        if ($result['success']) {
            $billNumber = $result['bill_id'] . '/' . $result['bill_year'];
            $msg = 'Bill added successfully! Bill No: ';
            $_SESSION['flash_message'] =  "<div class='success-message'>" .$msg . $billNumber . "</div>";
            header('Location: add_bill.php');
            exit;
        // $_SESSION['alert'] = $result;
        } else {
            $_SESSION['flash_message']  = "<div class='error-message'>" . $result['message'] . "</div>";
            header('Location: add_bill.php');
            exit;
        }
    }
   
}

if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

?>

<?php include '../includes/header.php'; ?>

<div class="dashboard">
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <header>
            <h3>Add New Bill</h3>
        </header>
        <?php if (!empty($message)) { echo $message; } ?>

        <form method="POST" class="user-form">
            <div class="form-group">
                <label for="bill_date">Bill Date *:</label>
                <input type="date" id="bill_date" name="bill_date" placeholder="Enter Bill Date" required>
            </div>
            <div class="form-group">
                <label for="bill_type">Bill Type *:</label>
                <select id="bill_type" name="bill_type" required>
                    <option value="">-- Select Type --</option>
                    <?php foreach ($billTypes as $type): ?>
                    <option value="<?php echo (int)$type['bill_code']; ?>">
                        <?php echo htmlspecialchars($type['bill_title']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="particulars">Particulars:</label>
                <textarea id="particulars" name="particulars" rows="6" maxlength="1500"
                    placeholder="Enter particulars"></textarea>
            </div>
            <div class="form-group">
                <label for="amount">Amount *:</label>
                <input type="number" id="amount" name="amount" step="0.01" placeholder="Enter Amount" required>
            </div>
            <div class="form-group">
                <label for="ddo_id">DDO Name *:</label>
                <select id="ddo_id" name="ddo_id" required>
                    <option value="">-- Select DDO --</option>
                    <?php foreach ($ddoList as $ddo): ?>
                    <option value="<?php echo htmlspecialchars($ddo['id']); ?>">
                        <?php echo htmlspecialchars($ddo['ddoname']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="date_lodge">Lodge Date *:</label>
                <input type="date" id="date_lodge" name="date_lodge" placeholder="Enter Lodge Date" required>
            </div>
            <div class="form-group">
                <label for="remark">Remark:</label>
                <textarea id="remark" name="remark" rows="6" maxlength="1500" placeholder="Enter remarks"></textarea>
            </div>
            <button type="submit" class="btn" name="submit">Submit</button>

        </form>
    </main>
</div>

<?php if (!empty($_SESSION['alert'])): ?>
<script>
alert("<?php echo addslashes($_SESSION['alert']['message']); ?>");
</script>
<?php unset($_SESSION['alert']); ?>
<?php endif; ?> -->
<?php include '../includes/footer.php'; ?>