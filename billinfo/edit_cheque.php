<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$pageTitle = "Edit Cheque";
include '../includes/header.php'; 
date_default_timezone_set('Asia/Kolkata');



require_once dirname(__FILE__) . '/../config/db.php';
require_once dirname(__FILE__) . '/../includes/session.php';
require_once dirname(__FILE__) . '/../includes/function.php';
checkRole(array('1', '2'));

// // Role check → only superadmin (1) or admin (2)
// $user_type = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : '';
// if (!in_array($user_type, array('1','2'))) {
//     die("Access Denied");
// }

$database = new Database();
$pdo = $database->getConnection();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$message = "";
$cheque = null;

// Fetch record by sr_no instead of cheque_det_id
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM cheque_details WHERE sr_no = :id AND display = 'Y'");
    $stmt->execute(array(':id' => $id));
    $cheque = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cheque) {
        die("Invalid cheque ID.");
    }
}

// Handle update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_cheque'])) {
    $bill_id     = trim($_POST['bill_id']);
    $bill_year   = trim($_POST['bill_year']);
    $cheque_no   = trim($_POST['cheque_no']);
    $cheque_date = trim($_POST['cheque_date']);
    $gross_amt   = trim($_POST['gross_amt']);
    $net_amt     = trim($_POST['net_amt']);
    $cheque_det_id   = trim($_POST['cheque_det_id']);

    try {
        $sql = "UPDATE cheque_details 
                SET bill_id = :bill_id, bill_year = :bill_year, cheque_no = :cheque_no, 
                    cheque_date = :cheque_date, gross_amt = :gross_amt, net_amt = :net_amt,cheque_det_id = :cheque_det_id
                WHERE sr_no = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array(
            ':bill_id' => $bill_id,
            ':bill_year' => $bill_year,
            ':cheque_no' => $cheque_no,
            ':cheque_date' => $cheque_date,
            ':gross_amt' => $gross_amt,
            ':net_amt' => $net_amt,
            ':cheque_det_id' => $cheque_det_id,
            ':id' => $id
        ));

        $message = "Cheque Details updated successfully!";
     
        // if ($stmt) {
        //     $redirectUrl = isset($_GET['return_url']) ? urldecode($_GET['return_url']) : 'chequelist.php';
        //     $redirectUrl .= (strpos($redirectUrl, '?') === false ? '?' : '&') . 'msg=' . urlencode("Cheque Details updated successfully!");
        //     header("Location: " . $redirectUrl);
        //     exit;
        // }
        $from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
        $to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';
        $redirect_url = "chequelist.php?msg=Cheque+Details+Update+Successfully";
        if (!empty($from_date)) {
            $redirect_url .= "&from_date=" . urlencode($from_date);
        }
        if (!empty($to_date)) {
            $redirect_url .= "&to_date=" . urlencode($to_date);
        }

        header("Location: " . $redirect_url);
        exit();

        } catch (PDOException $e) {
            $message = "Error updating cheque: " . $e->getMessage();
        }
}
?>

<div class="dashboard">
    <?php include '../includes/sidebar.php' ?>
    <main class="main-content">
        <header>
            <h3>Edit Cheque</h3>
        </header>

        <?php if (!empty($message)) { echo '<p style="color:red;">'.htmlspecialchars($message).'</p>'; } ?>

        <?php if ($cheque) { ?>
        <form method="POST" class="user-form">
            <label>Bill ID</label>
            <input type="text" name="bill_id" value="<?php echo htmlspecialchars($cheque['bill_id']); ?>" readonly
                required class="readonly-input">

            <label>Bill Year</label>
            <input type="text" name="bill_year" value="<?php echo htmlspecialchars($cheque['bill_year']); ?>" readonly
                required>

            <label>Cheque Number</label>
            <input type="text" name="cheque_no" value="<?php echo htmlspecialchars($cheque['cheque_no']); ?>" required>

            <label>Cheque Date</label>
            <input type="date" name="cheque_date" value="<?php echo htmlspecialchars($cheque['cheque_date']); ?>"
                required>

            <label>Gross Amount</label>
            <input type="number" step="0.01" name="gross_amt"
                value="<?php echo htmlspecialchars($cheque['gross_amt']); ?>" required>

            <label>Net Amount</label>
            <input type="number" step="0.01" name="net_amt" value="<?php echo htmlspecialchars($cheque['net_amt']); ?>"
                required>
            <label>J-01/2014/102/01</label>
            <input type="text" name="cheque_det_id" value="<?php echo htmlspecialchars($cheque['cheque_det_id']); ?>"
                required>
            <button type="submit" class="btn" name="update_cheque">Update</button>
        </form>
        <?php } ?>
    </main>
</div>

<?php include '../includes/footer.php'; ?>