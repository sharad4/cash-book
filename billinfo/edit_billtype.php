<?php
$pageTitle = "Edit Bill type";
include '../includes/header.php'; 
require_once __DIR__ .'/../includes/BillManager.php';
require_once __DIR__ . '/../includes/function.php';
require_once __DIR__ . '/../includes/session.php';

checkRole(array('1', '2'));

$billManager = new BillManager();
$message = "";

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Invalid Bill ID");
}
$id = intval($_GET['id']);

$bill = $billManager->getBillById($id);
if (!$bill) {
    die("Bill not found");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $bill_title = sanitize_input($_POST['bill_title']);

    if (empty($bill_title)) {
        $message = '<div class="error-message">Bill title is required</div>';
    } else {
        $result = $billManager->updateBill($id, array('bill_title' => $bill_title));

        if ($result) {
            // success, redirect back to billtype.php with message
            header("Location: billtype.php?msg=updated");
            exit;
        } else {
            $message = '<div class="error-message">Failed to update bill type</div>';
        }
    }
}
?>


<div class="dashboard">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-content">
        <header>
            <h3>Edit Bill Type</h3>
        </header>

        <?php if (!empty($message)) echo $message; ?>

        <form method="POST" class="user-form">
            <div class="form-group">
                <label for="bill_title">Bill Title:</label>
                <input type="text" id="bill_title" name="bill_title"
                       value="<?php echo htmlspecialchars($bill['bill_title']); ?>" required>
            </div>

            <!-- <div class="form-group">
                <label for="display">Display *:</label>
                <input type="text" id="display" name="display">
            </div> -->

            <button type="submit" class="btn">Update Bill</button>
            <a href="billtype.php" class="btn btn-secondary">Back</a>
        </form>
    </div>
</div>


<?php include '../includes/footer.php'; ?>
