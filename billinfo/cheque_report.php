<?php 
$pageTitle = "Cheque Report";
include '../includes/header.php'; 

require_once dirname(__FILE__) .'/../includes/BillManager.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/function.php';

$path = __DIR__ . '/../config/db.php';
if (!file_exists($path)) {
    die("Database file not found at: $path");
}
require_once $path;

checkRole(array('1', '2'));

$database = new Database();
$pdo = $database->getConnection();
$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search_cheques'])) {
    // $billdate = $_POST['billdate'];
    $from_date = isset($_POST['from_date']) ? trim($_POST['from_date']) : '';
    $to_date   = isset($_POST['to_date']) ? trim($_POST['to_date']) : date('Y-m-d');
   

if (!empty($from_date)) {
    $query = "
        SELECT 
            bd.bill_id AS bd_bill_id,
            bd.bill_year AS bd_bill_year,
            bd.bill_date,
            bd.bill_type,
            bt.bill_title,
            bd.particulars,
            bd.amt,
            bd.ddo,
            d.ddoname,
            bd.date_lodge,
            bd.remark,
            bd.sr_no,
            
            cd.cheque_no,
            cd.cheque_date,
            cd.gross_amt,
            cd.net_amt,
            cd.cheque_det_id
        FROM bill_details bd
        LEFT JOIN cheque_details cd 
            ON bd.bill_id = cd.bill_id AND bd.bill_year = cd.bill_year
        LEFT JOIN billtype_master bt 
            ON bd.bill_type = bt.bill_code
        LEFT JOIN ddo_details d 
            ON bd.ddo = d.id
        WHERE bd.bill_date BETWEEN :from_date AND :to_date
          AND bd.display = 'Y'
        ORDER BY bd.sr_no ASC
    ";
    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute(array(
            ':from_date' => $from_date,
            ':to_date'   => $to_date
        ));
        $cheques = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $message = "Database error: " . $e->getMessage();
    }
}

}


?>

<div class="dashboard">
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">


        <header>
            <h3>Cheque Report</h3>
        </header>

        <form method="POST" class="user-form">
            <div class="from-group">
                <label for="from_date">From Date <span style="color:red;">*</span></label>
                <input type="date" name="from_date" id="from_date"
                    value="<?php echo isset($_POST['from_date']) ? $_POST['from_date'] : ''; ?>" required>
            </div>
            <br>
            <div class="from-group">
                <label for="to_date">To Date</label>
                <input type="date" name="to_date" id="to_date"
                    value="<?php echo isset($_POST['to_date']) ? $_POST['to_date'] : date('Y-m-d'); ?>">
            </div>
            <div class="from-group">
                <button type="submit" name="search_cheques" class="btn">Search</button>
            </div>
        </form>

        <?php if (!empty($cheques)): ?>
        <div class="table-content">
            <header>
                <h3>Cheque Details</h3>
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
                            <th>Date Lodge</th>
                            <th>Remarks</th>
                            <th>Cheque Number</th>
                            <th>Cheque Date</th>
                            <th>Gross Amount</th>
                            <th>Net Amount</th>
                            <th>J-01/2014/102/01</th>

                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cheques as $index => $bill): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><?php echo htmlspecialchars($bill['bd_bill_id']); ?></td>
                            <td><?php echo htmlspecialchars($bill['bd_bill_year']); ?></td>
                            <td><?php echo date('d-m-Y', strtotime($bill['bill_date'])); ?></td>
                            <td><?php echo htmlspecialchars($bill['bill_title']); ?></td>
                            <td><?php echo htmlspecialchars($bill['particulars']); ?></td>
                            <td><?php echo number_format($bill['amt'], 2); ?></td>
                            <td><?php echo htmlspecialchars($bill['ddoname']); ?></td>
                            <td><?php echo $bill['date_lodge'] ? date('d-m-Y', strtotime($bill['date_lodge'])) : '-'; ?>
                            </td>
                            <td><?php echo htmlspecialchars($bill['remark']); ?></td>
                            <td><?php echo htmlspecialchars($bill['cheque_no']); ?></td>
                            <td><?php echo !empty($bill['cheque_date']) ? date('d-m-Y', strtotime($bill['cheque_date'])) : '-'; ?>
                            </td>
                            <td><?php echo number_format($bill['gross_amt'], 2); ?></td>
                            <td><?php echo number_format($bill['net_amt'], 2); ?></td>
                            <td><?php echo htmlspecialchars($bill['cheque_det_id']); ?></td>

                        </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>
            </div>
        </div>
        <?php elseif ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search_cheques'])): ?>
        <div class="error-message">No Cheque Details Found
        </div>
        <?php endif; ?>
    </main>
</div>
<?php include '../includes/footer.php'; ?>