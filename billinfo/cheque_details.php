<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
$pageTitle = "Cheque details";
include '../includes/header.php';

$path = __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/ChequeManager.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/function.php';

checkRole(array('1', '2'));

if (!file_exists($path)) {
    die("Database file not found at: $path");
}
require_once $path;
date_default_timezone_set('Asia/Kolkata');

$database = new Database();
$pdo = $database->getConnection();
$message = "";
$bill = null;

$billId = '';
$billYear = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['bill_id'])) {
    $bill_id   = isset($_POST['bill_id']) ? trim($_POST['bill_id']) : '';
    $bill_year = isset($_POST['bill_year']) ? trim($_POST['bill_year']) : '';

    if (!empty($bill_id) && !empty($bill_year)) {
        $sql = "SELECT 
                    CONCAT(b.bill_id, '/', b.bill_year) AS bill_no,
                    b.bill_date,
                    b.bill_type,
                    b.particulars,
                    b.amt,
                    b.ddo,
                    b.date_lodge,
                    b.remark,
                    bt.bill_title,
                    d.ddoname
                FROM bill_details b
                LEFT JOIN billtype_master bt ON b.bill_type = bt.bill_code
                LEFT JOIN ddo_details d ON b.ddo = d.id
                WHERE b.bill_id = :bill_id
                  AND b.bill_year = :bill_year
                  AND b.display = 'Y'
                LIMIT 1";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute(array(
                ':bill_id'   => $bill_id,
                ':bill_year' => $bill_year
            ));

            $bill = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$bill) {
                $message = '<div class="error-message">Bill not found.</div>';
            }
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
        }
    } else {
        $message = '<div class="error-message">Please enter both Bill ID and Bill Year.</div>';
    }
}


$chequeManager = new ChequeManager();
$ddoList = $chequeManager->getActiveDDOs();
$userid = $_SESSION['user_id'];

$amt = $chequeManager->getbillAmount(1);


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $bill_id = sanitize_input($_POST['bill_id']);
    $bill_year = sanitize_input($_POST['bill_year']);
    
    $cheque_no = sanitize_input($_POST['cheque_no']);
    $cheque_date = sanitize_input($_POST['cheque_date']);
    $gross_amt = sanitize_input($_POST['gross_amt']);
    $net_amt = sanitize_input($_POST['net_amt']);
    $cheque_det_id = sanitize_input($_POST['cheque_det_id']);
    $ddo = sanitize_input($_POST['ddo_id']);

    if (empty($cheque_no) || empty($gross_amt) || empty($net_amt) || empty($ddo)) {
        $message = '<div class="error-message">Please fill in all required fields.</div>';

    } else {
        // Pass cheque_det_id as well
        $result = $chequeManager->addChequeDetail($bill_id, $bill_year, $cheque_no, $cheque_date, $gross_amt, $net_amt, $ddo, $userid, $cheque_det_id );
        if($result['success']){
            $_SESSION['flash_message']='<div class="success-message">' . $result['message'] . '</div>';
            header('Location:cheque_details.php');
            exit;
        }else{
            $message = "<div class='error-message'>" . $result['message'] . "</div>";
        }
    }

    
}
if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}
        
?>

<div class="dashboard">
    <?php include '../includes/sidebar.php'
        ; ?>
    <main class="main-content">

        <!-- <div class="container mt-4"> -->
        <header>
            <h3>Bill Details</h3>
        </header>
        <?php if (!empty($message)) { echo $message; } ?>
        <!-- Bill Search Form -->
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

        <!-- Bill Information -->
        <?php if (!empty($bill)) { ?>
        <header>
            <h3>Bill Information</h3>
        </header>


        <table class=" users-table">
            <?php //print_r($bill)?>
            <tr>
                <th>Bill Number</th>
                <td><?php echo htmlspecialchars($bill['bill_no']); ?></td>
            </tr>
            <tr>
                <th>Bill Date</th>
                <td><?php echo htmlspecialchars(date("d-m-Y", strtotime($bill['bill_date']))); ?></td>
            </tr>
            <tr>
                <th>Bill Type</th>
                <td><?php echo htmlspecialchars($bill['bill_title']); ?>
                </td>
            </tr>
            <tr>
                <th>Particulars</th>
                <td><?php echo htmlspecialchars($bill['particulars']); ?></td>
            </tr>
            <tr>
                <th>Amount</th>
                <td><?php echo htmlspecialchars($bill['amt']); ?></td>
            </tr>
            <tr>
                <th>DDO</th>
                <td><?php echo htmlspecialchars($bill['ddoname']); ?>
                </td>
            </tr>
            <tr>
                <th>Lodge Date </th>
                <td><?php echo htmlspecialchars(date("d-m-Y", strtotime($bill['date_lodge'])));?></td>
            </tr>
            <tr>
                <th>Remark</th>
                <td><?php echo htmlspecialchars($bill['remark']); ?></td>
            </tr>
        </table>

        <br>


        <header>
            <h3>Add Cheque Details</h3>
        </header>

        <?php if (!empty($message)) { echo $message; } ?>
        <form method="POST" class="user-form">
            <!-- Split bill_no into bill_id and bill_year for hidden inputs -->


            <input type="hidden" name="bill_id" value="<?php echo htmlspecialchars($_POST['bill_id']); ?>">
            <input type="hidden" name="bill_year" value="<?php echo htmlspecialchars($_POST['bill_year']); ?>">

            <div class="form-group">
                <label for="cheque_no">ECS/Cheque Number *:</label>
                <input type="text" id="cheque_no" name="cheque_no" class="form-control" maxlength="100"
                    placeholder="Enter Cheque Number" required>
            </div>
            <div class="form-group">
                <label for="cheque_no">Cheque Date*:</label>
                <input type="date" id="cheque_date" name="cheque_date" class="form-control"
                    placeholder="Enter Cheque Date" placeholder="Enter Cheque Date" required>
            </div>

            <div class="form-group">
                <label for="gross_amt">Gross Amount *:</label>
                <input type="number" id="gross_amt" name="gross_amt" class="form-control" step="0.01" required
                    value="<?php echo !empty($bill['amt']) ? htmlspecialchars($bill['amt']) : '';?>"
                    placeholder="Enter Gross Amount">
            </div>
            <div class="form-group">
                <label for="net_amt">Net Amount *:</label>
                <input type="number" id="net_amt" name="net_amt" class="form-control" step="0.01" required
                    value="<?php echo !empty($bill['amt']) ? htmlspecialchars($bill['amt']) : ''; ?>"
                    placeholder="Enter Net Amount">
            </div>
            <div class="form-group">
                <label for="j_number">J-01/2014/102/01 *:</label>
                <input type="text" id="cheque_det_id" name="cheque_det_id" class="form-control"
                    placeholder="Enter J-Number" required>
            </div>
            <div class="form-group">
                <label for="ddo_display">DDO Name *:</label>
                <input type="text" id="ddo_display" class="form-control"
                    value="<?php echo htmlspecialchars($bill['ddoname']); ?>" readonly>


                <input type="hidden" id="ddo_id" name="ddo_id" value="<?php echo htmlspecialchars($bill['ddo']); ?>"
                    required>
            </div>

            <button type="submit" class="btn" name="submit">Submit</button>

        </form>
        <?php } ?>
    </main>


</div>

<?php if (!empty($_SESSION['alert'])): ?>
<script>
alert("<?php echo addslashes($_SESSION['alert']['message']); ?>");
</script>
<?php unset($_SESSION['alert']); ?>
<?php endif; ?>
<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>
<?php include '../includes/footer.php'; ?>