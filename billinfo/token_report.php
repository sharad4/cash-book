<?php
$pageTitle = "Token Report";
include '../includes/header.php'; 
date_default_timezone_set('Asia/Kolkata');

error_reporting(E_ALL);
ini_set('display_errors', 1);

$path = __DIR__ . '/../config/db.php';
if (!file_exists($path)) {
    die("Database file not found at: $path");
}
require_once $path;

require_once dirname(__FILE__) . '/../includes/session.php';
require_once dirname(__FILE__) . '/../includes/function.php';

checkRole(array('1', '2'));

$database = new Database();
$pdo = $database->getConnection();
$message = "";
$tokens = array();

$userid = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 1;
$user_type = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : '';
$can_edit_delete = in_array($user_type, array('1', '2')); // only superadmin(1) & admin(2)

$from_date = '';
$to_date   = date('Y-m-d');
// Handle date range search
if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['search_tokens'])) {
    $from_date = isset($_GET['from_date']) ? trim($_GET['from_date']) : '';
    $to_date   = isset($_GET['to_date']) && !empty($_GET['to_date']) ? trim($_GET['to_date']) : date('d-m-Y');

    if (!empty($from_date)) {
        // Convert d-m-Y → Y-m-d for SQL
        $from_date_sql = date("Y-m-d", strtotime(str_replace('/', '-', $from_date)));
        $to_date_sql   = date("Y-m-d", strtotime(str_replace('/', '-', $to_date)));

        $sql = "SELECT 
                    b.bill_id AS bill_no,
                    b.particulars AS particulars_of_bill,
                    b.amt AS net_amount_of_bill,
                    b.ddo AS signature_of_ddo,
                    t.sr_no,
                    t.token_no,
                    t.ppo AS sign_of_pao,
                    t.token_year AS ecs_date,
                    t.voucher_no,
                    t.date_of_voucher AS voucher_date
                FROM token_details t
                INNER JOIN bill_details b ON t.bill_id = b.bill_id
                WHERE t.display='Y'
                  AND t.date_of_voucher BETWEEN :from_date AND :to_date
                ORDER BY t.date_of_voucher DESC";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute(array(
                ':from_date' => $from_date_sql,
                ':to_date'   => $to_date_sql
            ));
            $tokens = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
        }
    } else {
        $message = "From Date is required.";
    }
}
?>

<div class="dashboard">
    <?php include '../includes/sidebar.php' ?>

    <main class="main-content">
        <header>
            <h3>Token Report</h3>
        </header>

        <?php if (!empty($message)) { echo '<p style="color:red;">'.$message.'</p>'; } ?>

        <!-- Date Range Form -->
        <form method="GET" class="user-form">
            <div class="from-group">
                <label for="from_date">From Date <span style="color:red;">*</span></label>
                <input type="date" name="from_date" id="from_date" placeholder="dd-mm-yyyy"
                    value="<?php echo isset($_GET['from_date']) ? $_GET['from_date'] : ''; ?>" required>
            </div>
            <br>
            <div class="from-group">
                <label for="to_date">To Date</label>
                <input type="date" name="to_date" id="to_date" value="<?php echo htmlspecialchars($to_date); ?>">

            </div> 
            <!-- <div class="from-group">
                <label for="to_date">To Date</label>
                <input type="date" name="to_date" id="to_date" placeholder="dd-mm-yyyy"
                    value="<?php echo isset($_GET['to_date']) ? $_GET['to_date'] : date('d-m-Y'); ?>">
            </div> -->
            <div class="from-group">
                <button type="submit" name="search_tokens" class="btn">Search</button>
            </div>
        </form>

        <?php if (!empty($tokens)) { ?>
            <header>
            <h3>Token Report</h3>
        </header>
        <div class="table-content">
            <div class="users-table">
                <table id="dataTable" class="display">
                    <thead>
                        <tr>
                            <th>Sr No</th>
                            <th>Bill No</th>
                            <th>Particulars of Bill</th>
                            <th>Net Amount of Bill</th>
                            <th>Signature of DDO</th>
                            <th>Token No</th>
                            <th>Sign of PAO</th>
                            <th>ECS Date</th>
                            <th>Voucher No</th>
                            <th>Voucher Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tokens as $t) { ?>
                        <tr>
                           <td><?php echo htmlspecialchars($t['sr_no']); ?></td>
                            <td><?php echo htmlspecialchars($t['bill_no']); ?></td>
                            <td><?php echo htmlspecialchars($t['particulars_of_bill']); ?></td>
                            <td><?php echo htmlspecialchars($t['net_amount_of_bill']); ?></td>
                            <td><?php echo htmlspecialchars($t['signature_of_ddo']); ?></td>
                            <td><?php echo htmlspecialchars($t['token_no']); ?></td>
                            <td><?php echo htmlspecialchars($t['sign_of_pao']); ?></td>
                            <td><?php echo !empty($t['ecs_date']) ? htmlspecialchars($t['ecs_date']) : ''; ?></td>
                            <td><?php echo htmlspecialchars($t['voucher_no']); ?></td>
                            <td><?php echo !empty($t['voucher_date']) ? date("d-m-Y", strtotime($t['voucher_date'])) : ''; ?></td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php } else if (isset($_GET['search_tokens'])) { ?>
            <div class="error-message">
            No records found for selected date range</div>
        <?php } ?>
    </main>
</div>

<?php include '../includes/footer.php'; ?>
