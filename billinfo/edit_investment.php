
<?php
$pageTitle = "Edit Investment Record";
include '../includes/header.php'; 
date_default_timezone_set('Asia/Kolkata');

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once dirname(__FILE__) . '/../config/db.php';
require_once dirname(__FILE__) . '/../includes/session.php';
require_once dirname(__FILE__) . '/../includes/function.php';

// Only superadmin (1) or admin (2) can access
$user_type = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : '';
if (!in_array($user_type, array('1','2', '4'))) {
    die("Access Denied");
}

checkRole(array('1','2', '4'));

$database = new Database();
$pdo = $database->getConnection();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$to_date   = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');
$message = "";
$record = null;

// Fetch record
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM investment_bank WHERE sr_no = :id AND display = 'Y'");
    $stmt->execute(array(':id' => $id));
    $record = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$record) {
        die("Invalid Investment Record ID.");
    }
}
$stmt = $pdo->query("SELECT bankcode, bankname FROM bank_master WHERE dispflag='Y' ORDER BY bankname ASC");
$banks = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Handle update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_investment'])) {
    $proceeding_no  = strtoupper(trim($_POST['proceeding_no']));
    $ledger_page_no = trim($_POST['ledger_page_no']);
    $advocate_name  = trim($_POST['advocate_name']);
    $ledger_amount  = trim($_POST['ledger_amount']);
    $deposit_date   = trim($_POST['deposit_date']);
    $investment_bank= trim($_POST['investment_bank']);
    $party_name     = trim($_POST['party_name']);
    $disposed_date  = trim($_POST['disposed_date']);

    if ($proceeding_no === '') {
        $message = '<div style="color:red;">Proceeding No is required.</div>';
    } elseif ($ledger_amount !== '' && !is_numeric($ledger_amount)) {
        $message = '<div style="color:red;">Ledger Amount must be numeric.</div>';
    } else {
        try {
            $sql = "UPDATE investment_bank 
                    SET proceeding_no   = :proceeding_no,
                        ledger_page_no  = :ledger_page_no,
                        advocate_name   = :advocate_name,
                        ledger_amount   = :ledger_amount,
                        deposit_date    = :deposit_date,
                        investment_bank = :investment_bank,
                        party_name      = :party_name,
                        disposed_date   = :disposed_date,
                        userid          = :userid,
                        create_modify   = NOW()
                    WHERE sr_no = :id";

            $stmt = $pdo->prepare($sql);
            $stmt->execute(array(
                ':proceeding_no'   => $proceeding_no,
                ':ledger_page_no'  => $ledger_page_no,
                ':advocate_name'   => $advocate_name,
                ':ledger_amount'   => ($ledger_amount !== '') ? $ledger_amount : null,
                ':deposit_date'    => ($deposit_date != '') ? $deposit_date : null,
                ':investment_bank' => ($investment_bank !='') ? $investment_bank : null,
                ':party_name'      => $party_name,
                ':disposed_date'   => ($disposed_date != '') ? $disposed_date : null,
                ':userid'          => $_SESSION['user_id'],
                ':id'              => $id
            ));

            $_SESSION['message'] = '<div class="success-message">Investment record updated successfully!</div>';

            // Redirect back to investment list with date filters
            $redirect_url = 'investmentlist.php';
            $params = array();
            if (!empty($_POST['from_date'])) $params[] = 'from_date=' . urlencode($_POST['from_date']);
            if (!empty($_POST['to_date'])) $params[] = 'to_date=' . urlencode($_POST['to_date']);
            if (!empty($params)) $redirect_url .= '?' . implode('&', $params);

            header("Location: $redirect_url");
            exit;

        } catch (PDOException $e) {
            $message = "Error updating record: " . $e->getMessage();
        }
    }
}
?>

<div class="dashboard">
    <?php include '../includes/sidebar.php' ?>
    <main class="main-content">
        <header>
            <h3>Edit Investment Record</h3>
        </header>
        <?php if (!empty($message)) { echo $message; } ?>

        <?php if ($record) { ?>
        <form method="POST" class="user-form">
            
            <label>Proceeding No</label>
        <input type="text" name="proceeding_no"
       style="text-transform: uppercase;"
       value="<?php echo strtoupper(htmlspecialchars($record['proceeding_no'])); ?>" 
       required>



            <label>Ledger Page No</label>
            <input type="text" name="ledger_page_no" value="<?php echo htmlspecialchars($record['ledger_page_no']); ?>">

            <label>Advocate Name</label>
            <input type="text" name="advocate_name" value="<?php echo htmlspecialchars($record['advocate_name']); ?>">

            <label>Ledger Amount</label>
            <input type="number" step="0.01" name="ledger_amount"
                value="<?php echo htmlspecialchars($record['ledger_amount']); ?>">

            <label>Deposit Date</label>
            <input type="date" name="deposit_date" value="<?php echo htmlspecialchars($record['deposit_date']); ?>" required>

            <label>Investment Bank <span class="text-danger">*</span></label>
            <select name="investment_bank" class="form-control" required>
                <option value="">Select Bank</option>
                <?php
        foreach ($banks as $bank) {
            // Check if current bank is selected
            $selected = ($record['investment_bank'] == $bank['bankcode']) ? 'selected' : '';
            echo '<option value="' . htmlspecialchars($bank['bankcode']) . '" ' . $selected . '>'
                . htmlspecialchars($bank['bankname']) . ' (' . htmlspecialchars($bank['bankcode']) . ')</option>';
        }
        ?>
            </select>


            <label>Party Name</label>
            <input type="text" name="party_name" value="<?php echo htmlspecialchars($record['party_name']); ?>">

            <label>Disposed Date</label>
            <input type="date" name="disposed_date" value="<?php echo htmlspecialchars($record['disposed_date']); ?>" required>

            <!-- Preserve date filters for redirect -->
            <input type="hidden" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>">
            <input type="hidden" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>">

            <button type="submit" class="btn" name="update_investment">Update</button>
        </form>
        <?php } ?>
    </main>
</div>

<?php include '../includes/footer.php'; ?>