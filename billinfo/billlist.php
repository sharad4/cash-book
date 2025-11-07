<?php 
$pageTitle = "Bill List";
include '../includes/header.php'; 


require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/function.php';

checkRole(array('1', '2','3'));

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


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search_bills'])) {
    $from_date = isset($_POST['from_date']) ? trim($_POST['from_date']) : '';
    $to_date   = isset($_POST['to_date']) ? trim($_POST['to_date']) : date('Y-m-d');


} elseif (isset($_GET['from_date'])) {
    $from_date = trim($_GET['from_date']);
    $to_date   = isset($_GET['to_date']) ? trim($_GET['to_date']) : date('Y-m-d');
}

// if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search_bills'])) {
//     $from_date = isset($_POST['from_date']) ? trim($_POST['from_date']) : '';
//     $to_date   = isset($_POST['to_date']) ? trim($_POST['to_date']) : date('Y-m-d');

   
//     $_SESSION['from_date'] = $from_date;
//     $_SESSION['to_date'] = $to_date;

// } elseif (isset($_SESSION['from_date'])) {
//     $from_date = $_SESSION['from_date'];
//     $to_date = isset($_SESSION['to_date']) ? $_SESSION['to_date'] : date('Y-m-d');
// }


if (!empty($from_date)) {
    // $query = "    
    // SELECT bd.*,bt.bill_title, d.ddoname FROM bill_details bd
    // LEFT JOIN billtype_master bt ON bd.bill_type = bt.bill_code
    // LEFT JOIN ddo_details d ON bd.ddo = d.id
    // WHERE bd.bill_date BETWEEN :from_date AND :to_date
    // AND bd.display = 'Y'
    // ORDER BY bd.sr_no ASC
    // ";
    $query ="
            SELECT bd.*, bt.bill_title, d.ddoname,
            CASE WHEN td.bill_id IS NOT NULL THEN 1 ELSE 0 END AS has_token
            FROM bill_details bd
            LEFT JOIN billtype_master bt ON bd.bill_type = bt.bill_code
            LEFT JOIN ddo_details d ON bd.ddo = d.id
            LEFT JOIN token_details td ON bd.bill_id = td.bill_id
            WHERE bd.bill_date BETWEEN :from_date AND :to_date
            AND bd.display = 'Y'
            ORDER BY bd.sr_no ASC";
    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute(array(
            ':from_date' => $from_date,
            ':to_date'   => $to_date
        ));
        $bills = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $message = "Database error: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete') {
    $sr_no = intval($_POST['id']);

    $stmt = $pdo->prepare("UPDATE bill_details SET display = 'N' WHERE sr_no = ? AND display = 'Y'");
    if ($stmt->execute(array($sr_no))) {
        $_SESSION['message'] = '<div class="success-message">Bill deleted successfully.</div>';
    } else {
        $_SESSION['message'] = '<div class="error-message">Failed to delete bill.</div>';
    }

    $redirect_url = 'billlist.php';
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
            <h3>Bill Details</h3>
        </header>

        <?php echo $message; ?>

        <form method="POST" class="user-form">


            <div class="from-group">
                <label for="from_date">From Bill Date <span style="color:red;">*</span></label>
                <input type="date" name="from_date" id="from_date" value="<?php echo htmlspecialchars($from_date); ?>"
                    required>
            </div>
            <br>
            <div class="from-group">
                <label for="to_date">To Date</label>
                <input type="date" name="to_date" id="to_date" value="<?php echo htmlspecialchars($to_date); ?>">
            </div>
            <div class="from-group">
                <button type="submit" name="search_bills" class="btn">Search</button>
            </div>
        </form>

        <?php if (!empty($bills)): ?>
        <div class="table-content">
            <header>
                <h3>Bill List</h3>
            </header>
            <div class="users-table">
                <table id="dataTable">
                    <thead>
                        <tr>
                            <th>Sr No.</th>
                            <th>Bill ID</th>
                            <th>Bill Year</th>
                            <th>Bill Date</th>
                            <th>Bill Type</th>
                            <th>Particulars</th>
                            <th>Amount</th>
                            <th>DDO</th>
                            <th>Lodge Date </th>
                            <th>Remark</th>
                            <th class="no-export">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bills as $index => $bill): ?>
                        <tr>

                            <td><?php echo $index + 1; ?></td>
                            <td><?php echo htmlspecialchars($bill['bill_id']); ?></td>
                            <td><?php echo htmlspecialchars($bill['bill_year']); ?></td>
                            <td><?php echo date('d-m-Y', strtotime($bill['bill_date'])); ?></td>
                            <td><?php echo htmlspecialchars($bill['bill_title']); ?></td>
                            <td><?php echo htmlspecialchars($bill['particulars']); ?></td>
                            <td><?php echo number_format($bill['amt'], 2); ?></td>
                            <td><?php echo htmlspecialchars($bill['ddoname']); ?></td>
                            <td><?php echo $bill['date_lodge'] ? date('d-m-Y', strtotime($bill['date_lodge'])) : '-'; ?>
                            </td>
                            <td><?php echo htmlspecialchars($bill['remark']); ?></td>
                            <td>
                                <?php if ($bill['has_token'] == 0): ?>
                                <a href="edit_bill.php?id=<?php echo $bill['sr_no']; ?>&from_date=<?php echo urlencode($from_date); ?>&to_date=<?php echo urlencode($to_date); ?>"
                                    class="btn-small btn-success">Edit</a>

                                <form method="POST" action="billlist.php" style="display:inline;"
                                    onsubmit="return confirm('Are you sure you want to delete this bill?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $bill['sr_no']; ?>">
                                    <input type="hidden" name="from_date"
                                        value="<?php echo htmlspecialchars($from_date); ?>">
                                    <input type="hidden" name="to_date"
                                        value="<?php echo htmlspecialchars($to_date); ?>">
                                    <button type="submit" class="btn-small btn-warning">Delete</button>
                                </form>
                                <?php else: ?>
                                <!-- <span style="color:gray;">Locked</span> -->
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php elseif ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search_bills'])): ?>
        <div class="error-message">
            No Bill Details Found
        </div>
        <?php endif; ?>
    </main>
</div>

<?php include '../includes/footer.php'; ?>