<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

$pageTitle = "Edit Bill";
include '../includes/header.php'; 

date_default_timezone_set('Asia/Kolkata');

require_once dirname(__FILE__) . '/../config/db.php';
require_once dirname(__FILE__) . '/../includes/session.php';
require_once dirname(__FILE__) . '/../includes/function.php';

checkRole(array('1', '2','3'));

$database = new Database();
$pdo = $database->getConnection();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$message = "";
$bill = null;

// Fetch bill record by sr_no (since your list uses sr_no for edit link)
if (!empty($id)) {
    $stmt = $pdo->prepare("SELECT * FROM bill_details WHERE sr_no = :id AND display = 'Y'");
    $stmt->execute(array(':id' => $id));
    $bill = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$bill) {
        die("Invalid bill ID.");
    }
}
// Fetch all active bill types
$stmtBillTypes = $pdo->prepare("SELECT bill_code, bill_title FROM billtype_master WHERE display = 'Y' ORDER BY bill_title ASC");
$stmtBillTypes->execute();
$billTypes = $stmtBillTypes->fetchAll(PDO::FETCH_ASSOC);

// Fetch all active DDOs
$stmtDDOs = $pdo->prepare("SELECT id, ddoname FROM ddo_details WHERE display = 'Y' ORDER BY ddoname ASC");
$stmtDDOs->execute();
$ddoList = $stmtDDOs->fetchAll(PDO::FETCH_ASSOC);


// Handle update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_bill'])) {
    // Get and trim form values (adjust fields to your needs)
    $bill_id      = intval(trim($_POST['bill_id']));
    $bill_year    = trim($_POST['bill_year']);
    $bill_date    = trim($_POST['bill_date']);
    $bill_type    = trim($_POST['bill_type']);
    $particulars  = trim($_POST['particulars']);
    $amt          = trim($_POST['amt']);
    $ddo          = trim($_POST['ddo']);
    $date_lodge   = trim($_POST['date_lodge']);
    $remark       = trim($_POST['remark']);
    $fy_start = DateTime::createFromFormat('Y-m-d', ($bill_year) . '-04-01');
    // Financial year 
    
    $fy_end = DateTime::createFromFormat('Y-m-d', ($bill_year + 1) . '-03-31');
    $billDateObj = DateTime::createFromFormat('Y-m-d', $bill_date);

    if (!$billDateObj || $billDateObj < $fy_start || $billDateObj > $fy_end) {
        $message = "Error: Bill Date must be within the Bill year " . $bill_year . "-" . ($bill_year + 1);
    } else {
    try {
        $sql = "UPDATE bill_details SET
                    bill_id = :bill_id,
                    bill_year = :bill_year,
                    bill_date = :bill_date,
                    bill_type = :bill_type,
                    particulars = :particulars,
                    amt = :amt,
                    ddo = :ddo,
                    date_lodge = :date_lodge,
                    remark = :remark
                WHERE sr_no = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array(
            ':bill_id' => $bill_id,
            ':bill_year' => $bill_year,
            ':bill_date' => $bill_date,
            ':bill_type' => $bill_type,
            ':particulars' => $particulars,
            ':amt' => $amt,
            ':ddo' => $ddo,
            ':date_lodge' => $date_lodge,
            ':remark' => $remark,
            ':id' => $id
        ));
        $message = "Bill updated successfully!";
        
        // $stmt = $pdo->prepare("SELECT * FROM bill_details WHERE sr_no = :id AND display = 'Y'");
        // $stmt->execute(array(':id' => $id));
        // $bill = $stmt->fetch(PDO::FETCH_ASSOC);


        // if ($stmt) {
        //     $redirectUrl = isset($_GET['return_url']) ? urldecode($_GET['return_url']) : 'billlist.php';
        //     $redirectUrl .= (strpos($redirectUrl, '?') === false ? '?' : '&') . 'msg=' . urlencode("Bill updated successfully!");
        //     header("Location: " . $redirectUrl);
        //     exit;
        // }
             // After successful update
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';


$redirect_url = "billlist.php?msg=Bill+Update+Successfully";
if (!empty($from_date)) {
    $redirect_url .= "&from_date=" . urlencode($from_date);
}
if (!empty($to_date)) {
    $redirect_url .= "&to_date=" . urlencode($to_date);
}

header("Location: " . $redirect_url);
exit();

    } catch (PDOException $e) {
        $message = "Error updating bill: " . $e->getMessage();
    }
}
}
?>

<div class="dashboard">
    <?php include '../includes/sidebar.php'; ?>
    <main class="main-content">
        <header>
            <h3>Edit Bill</h3>
        </header>

        <?php if (!empty($message)) { echo '<p style="color:green;">'. $message .'</p>'; } ?>

        <?php if ($bill): ?>
        <form method="POST" class="user-form">
            <label>Bill ID</label>
            <input type="text" name="bill_id" value="<?php echo htmlspecialchars($bill['bill_id']); ?>" readonly
                required>

            <label>Bill Year</label>
            <input type="text" name="bill_year" value="<?php echo htmlspecialchars($bill['bill_year']); ?>" readonly
                required>

            <label>Bill Date</label>
            <input type="date" name="bill_date" value="<?php echo htmlspecialchars($bill['bill_date']); ?>" required>

            <label>Bill Type</label>
            <select name="bill_type" required>
                <?php 
    $currentTitle = "No bill title found";
    $found = false;
    foreach ($billTypes as $type) {
        if ($type['bill_code'] == $bill['bill_type']) {
            $currentTitle = $type['bill_title'];
            $found = true;
            break;
        }
    }
    ?>
                <option value="<?php echo htmlspecialchars($bill['bill_type']); ?>" selected>
                    <?php echo htmlspecialchars($currentTitle); ?>
                </option>

                <?php foreach ($billTypes as $type): ?>
                <?php if ($type['bill_code'] != $bill['bill_type']): ?>
                <option value="<?php echo htmlspecialchars($type['bill_code']); ?>">
                    <?php echo htmlspecialchars($type['bill_title']); ?>
                </option>
                <?php endif; ?>
                <?php endforeach; ?>
            </select>


            <label>Particulars</label>
            <input type="text" name="particulars" value="<?php echo htmlspecialchars($bill['particulars']); ?>">

            <label>Amount</label>
            <input type="number" step="0.01" name="amt" value="<?php echo htmlspecialchars($bill['amt']); ?>" required>
            <label>DDO</label>
            <select name="ddo" required>
                <?php
    $currentDdoName = "No DDO found";
    foreach ($ddoList as $ddo) {
        if ($ddo['id'] == $bill['ddo']) {
            $currentDdoName = $ddo['ddoname'];
            break;
        }
    }
    ?>
                <option value="<?php echo htmlspecialchars($bill['ddo']); ?>" selected>
                    <?php echo htmlspecialchars($currentDdoName); ?>
                </option>

                <?php foreach ($ddoList as $ddo): ?>
                <?php if ($ddo['id'] != $bill['ddo']): ?>
                <option value="<?php echo htmlspecialchars($ddo['id']); ?>">
                    <?php echo htmlspecialchars($ddo['ddoname']); ?>
                </option>
                <?php endif; ?>
                <?php endforeach; ?>
            </select>


            <label>Date Lodge</label>
            <input type="date" name="date_lodge" value="<?php echo htmlspecialchars($bill['date_lodge']); ?>" required>

            <label>Remark</label>
            <textarea name="remark"><?php echo htmlspecialchars($bill['remark']); ?></textarea>

            <button type="submit" class="btn" name="update_bill">Update</button>
        </form>
        <?php endif; ?>
    </main>
</div>

<?php include '../includes/footer.php'; ?>