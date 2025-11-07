<?php 
$pageTitle = "Investment Bank List";
include '../includes/header.php'; 

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/function.php';

checkRole(array('1', '2', '4'));

$path = __DIR__ . '/../config/db.php';
if (!file_exists($path)) {
    die("Database file not found at: $path");
}
require_once $path;

$database = new Database();
$pdo = $database->getConnection();
$message = "";

$from_date = '';
$to_date   = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search_investments'])) {
    $from_date = isset($_POST['from_date']) ? trim($_POST['from_date']) : '';
    $to_date   = isset($_POST['to_date']) ? trim($_POST['to_date']) : date('Y-m-d');
} elseif (isset($_GET['from_date'])) {
    $from_date = trim($_GET['from_date']);
    $to_date   = isset($_GET['to_date']) ? trim($_GET['to_date']) : date('Y-m-d');
}

if (!empty($from_date)) {
    // $query = "    
    // SELECT * FROM investment_bank
    // WHERE deposit_date BETWEEN :from_date AND :to_date
    // AND display = 'Y'
    // ORDER BY sr_no ASC
    // ";
    $query ="SELECT ib.*, bm.bankcode, bm.bankname
FROM investment_bank ib
JOIN bank_master bm ON ib.investment_bank = bm.bankcode
WHERE ib.deposit_date BETWEEN :from_date AND :to_date
  AND ib.display = 'Y'
ORDER BY ib.sr_no ASC";

    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute(array(
            ':from_date' => $from_date,
            ':to_date'   => $to_date
        ));
        $investments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $message = "Database error: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete') {
    $sr_no = intval($_POST['id']);

    $stmt = $pdo->prepare("UPDATE investment_bank SET display = 'N' WHERE sr_no = ? AND display = 'Y'");
    if ($stmt->execute(array($sr_no))) {
        $_SESSION['message'] = '<div class="success-message">Investment deleted successfully.</div>';
    } else {
        $_SESSION['message'] = '<div class="error-message">Failed to delete investment.</div>';
    }

    $redirect_url = 'investmentlist.php';
    $params = array();
    if (!empty($_POST['from_date'])) $params[] = 'from_date=' . urlencode($_POST['from_date']);
    if (!empty($_POST['to_date'])) $params[] = 'to_date=' . urlencode($_POST['to_date']);
    if (!empty($params)) $redirect_url .= '?' . implode('&', $params);

    header("Location: $redirect_url");
    exit;
}

if (isset($_GET['msg'])) {
    $msg = htmlspecialchars($_GET['msg']);
    $_SESSION['message'] = '<div class="success-message">' . $msg . '</div>';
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
            <h3>Investment Bank Details</h3>
        </header>

        <?php echo $message; ?>

        <form method="POST" class="user-form">
            <div class="from-group">
                <label for="from_date">From Deposit Date <span style="color:red;">*</span></label>
                <input type="date" name="from_date" id="from_date" value="<?php echo htmlspecialchars($from_date); ?>"
                    required>
            </div>
            <br>
            <div class="from-group">
                <label for="to_date">To Date</label>
                <input type="date" name="to_date" id="to_date" value="<?php echo htmlspecialchars($to_date); ?>">
            </div>
            <div class="from-group">
                <button type="submit" name="search_investments" class="btn">Search</button>
            </div>
        </form>

        <?php if (!empty($investments)): ?>
        <div class="table-content">
            <header>
                <h3>Investment Bank List</h3>
            </header>
            <div class="users-table">
                <table id="dataTable">
                    <thead>
                        <tr>
                            <th>Sr No.</th>
                            <th>Proceeding No</th>
                            <th>Ledger Page No</th>
                            <th>Advocate Name</th>
                            <th>Ledger Amount</th>
                            <th>Deposit Date</th>
                            <th>Investment Bank</th>
                            <th>Party Name</th>
                            <th>Disposed Date</th>
                            <th class="no-export">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($investments as $index => $inv): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><?php echo strtoupper(htmlspecialchars($inv['proceeding_no'])); ?></td>

                            <td><?php echo htmlspecialchars($inv['ledger_page_no']); ?></td>
                            <td><?php echo htmlspecialchars($inv['advocate_name']); ?></td>
                            <td><?php echo number_format($inv['ledger_amount'], 2); ?></td>
                            <td><?php echo $inv['deposit_date'] ? date('d-m-Y', strtotime($inv['deposit_date'])) :''; ?>
                            </td>
                            <td><?php echo htmlspecialchars($inv['bankname'] . ' (' . $inv['bankcode'] . ')'); ?></td>
                            <td><?php echo htmlspecialchars($inv['party_name']); ?></td>
                            <td><?php echo $inv['disposed_date'] ? date('d-m-Y', strtotime($inv['disposed_date'])) :''; ?>
                            </td>
                            <td>
                                <a href="edit_investment.php?id=<?php echo $inv['sr_no']; ?>&from_date=<?php echo urlencode($from_date); ?>&to_date=<?php echo urlencode($to_date); ?>"
                                    class="btn-small btn-success">Edit</a>

                                <form method="POST" action="investmentlist.php" style="display:inline;"
                                    onsubmit="return confirm('Are you sure you want to delete this record?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $inv['sr_no']; ?>">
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
        <?php elseif ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search_investments'])): ?>
        <div class="error-message">
            No Investment Bank Records Found
        </div>
        <?php endif; ?>
    </main>
</div>

<?php include '../includes/footer.php'; ?>