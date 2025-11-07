<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Hello World!";


$path = dirname(__FILE__ ). '/../config/db.php';
if (!file_exists($path)) {
    die("Database file not found at: $path");
}
require_once $path;


$database = new Database();
$pdo = $database->getConnection();

date_default_timezone_set('Asia/Kolkata');

$message = "";
$results = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // $bill_id = trim($_POST['bill_id'] ?? '');
    // $bill_year = trim($_POST['bill_year'] ?? '');

    //$bill_id   = isset($_POST['bill_id']) ? trim($_POST['bill_id']) : '';
    //$bill_year = isset($_POST['bill_year']) ? trim($_POST['bill_year']) : '';

    if ($bill_id !== '' && $bill_year !== '') {
        // try {
            $sql = "
                SELECT 
                    b.sr_no,
                    b.bill_id,
                    b.bill_year,
                    b.bill_date,
                    b.particulars,
                    b.amt AS bill_amount,
                    b.ddo AS bill_ddo,
                    b.display AS bill_display,
                    c.cheque_no,
                    c.cheque_date,
                    c.gross_amt,
                    c.net_amt,
                    c.cheque_det_id,
                    c.display AS cheque_display
                FROM bill_details b
                LEFT JOIN cheque_details c ON b.bill_id = c.bill_id AND b.bill_year = c.bill_year
                WHERE b.bill_id = :bill_id 
                  AND b.bill_year = :bill_year
                  AND b.display = 'Y'
                  AND (c.display = 'Y' OR c.display IS NULL)
                ORDER BY b.bill_id ASC, c.cheque_date ASC
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(array(':bill_id' => $bill_id, ':bill_year' => $bill_year));
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            print_r($results);exit;

            if (empty($results)) {
                $message = "No records found for Bill ID $bill_id and Bill Year $bill_year.";
            }
        // } catch (PDOException $e) {
            //$message = "Database error: " . $e->getMessage();
        // }
    } else {
        $message = "Please enter both Bill ID and Bill Year.";
    }
}
 ?>
 <?php if (!empty($message)): ?>
 <div class="alert"><?php echo htmlspecialchars($message); ?></div>
 <?php endif; ?>





<!DOCTYPE html>
<html ang="en">

<head>
    <meta charset="UTF-8">
    <title>Bill & Token Details</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>
    <div class="dashboard">
        <nav class="sidebar">
            <h3>Bill Panel</h3>
            <ul>
                <li><a href="index.php">Dashboard</a></li>
                <li class="dropdown">
                    <span class="dropdown-toggle">Bill Info </span>
                    <ul class="submenu">
                        <li>
                            <a href="add_bill.php">Add Bills</a>
                        </li>
                        <li><a href="cheque_details.php">Cheque Details</a></li>
                        <li><a href="billtoken_details.php">Bill Token </a></li>
                    </ul>
                </li>
                <li><a href="../logout.php">Logout</a></li>
            </ul>
        </nav>
        <main class="main-content">
            <header>
                <h3>Bill & Token Details</h3>
                <?php if (!empty($message)) { echo $message; } ?>
            </header>

            <form method="POST" class="user-form">
                <div class="from-group">
                    <label for="bill_id">Bill ID</label>
                    <input type="text" name="bill_id" id="bill_id" placeholder="Enter Bill ID"
                        value="<?php echo isset($_POST['bill_id']) ? htmlspecialchars($_POST['bill_id']) : ''; ?>"
                        required>
                </div>

                <br>

                <div class="from-group">
                    <label for="bill_year">Bill Year</label>
                    <input type="text" name="bill_year" id="bill_year" placeholder="Enter Bill Year"
                        value="<?php echo isset($_POST['bill_year']) ? htmlspecialchars($_POST['bill_year']) : ''; ?>"
                        required>
                </div>

                <div class="from-group">
                    <button type="submit" class="btn">Search</button>
                </div>
            </form>

            <?php if (!empty($results)): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Bill ID</th>
                        <th>Bill Year</th>
                        <th>Bill Date</th>
                        <th>Bill Amount</th>
                        <th>Particulars</th>
                        <th>Bill Display</th>
                        <th>Cheque No</th>
                        <th>Cheque Date</th>
                        <th>Gross Amount</th>
                        <th>Net Amount</th>
                        <th>Cheque Display</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $row): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['bill_id']); ?></td>
                        <td><?php echo htmlspecialchars($row['bill_year']); ?></td>
                        <td><?php echo htmlspecialchars($row['bill_date']); ?></td>
                        <td><?php echo htmlspecialchars($row['bill_amount']); ?></td>
                        <td><?php echo htmlspecialchars($row['particulars']); ?></td>
                        <td><span class="status-<?php echo htmlspecialchars($row['bill_display']); ?>">
                                <?php echo strtoupper(htmlspecialchars($row['bill_display'])); ?>
                            </span></td>
                        <td><?php echo htmlspecialchars($row['cheque_no'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($row['cheque_date'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($row['gross_amt'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($row['net_amt'] ?? '-'); ?></td>
                        <td><span class="status-<?php echo htmlspecialchars($row['cheque_display'] ?? '-'); ?>">
                                <?php echo strtoupper(htmlspecialchars($row['cheque_display'] ?? '-')); ?>
                            </span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </main>
    </div>

</body>

</html>