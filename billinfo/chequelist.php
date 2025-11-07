<?php 
$pageTitle = "Cheque List";
include '../includes/header.php'; 

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/function.php';


checkRole(array('1', '2'));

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

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search_cheques'])) {
    $from_date = isset($_POST['from_date']) ? trim($_POST['from_date']) : '';
    $to_date   = isset($_POST['to_date']) ? trim($_POST['to_date']) : date('Y-m-d');


} elseif (isset($_GET['from_date'])) {
    $from_date = trim($_GET['from_date']);
    $to_date   = isset($_GET['to_date']) ? trim($_GET['to_date']) : date('Y-m-d');
}
if (!empty($from_date)) {
        $query = "    
       SELECT 
        cd.*, 
        dd.ddoname, 
        dd.id 
    FROM cheque_details cd
    INNER JOIN ddo_details dd ON cd.ddo = dd.id
    WHERE cd.cheque_date BETWEEN :from_date AND :to_date
      AND cd.display = 'Y'
    ORDER BY cd.cheque_det_id ASC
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

    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete') {
        $sr_no = intval($_POST['id']);
    
        $stmt = $pdo->prepare("UPDATE cheque_details SET display = 'N' WHERE sr_no = ? AND display = 'Y'");
        if ($stmt->execute(array($sr_no))) {
            $_SESSION['message'] = '<div class="success-message">Cheque Details deleted successfully.</div>';
        } else {
            $_SESSION['message'] = '<div class="error-message">Failed to delete Cheque Details.</div>';
        }
    
        $redirect_url = 'chequelist.php';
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
            <h3>Cheque Details</h3>
        </header>
        <?php echo $message; ?>

        <form method="POST" class="user-form">
            <div class="from-group">
                <label for="from_date">From Cheque Date <span style="color:red;">*</span></label>
                <input type="date" name="from_date" id="from_date" value="<?php echo htmlspecialchars($from_date); ?>"
                    required>
            </div>
            <br>
            <div class="from-group">
                <label for="to_date">To Date</label>
                <input type="date" name="to_date" id="to_date" value="<?php echo htmlspecialchars($to_date); ?>">
            </div>
            <div class="from-group">
                <button type="submit" name="search_cheques" class="btn">Search</button>
            </div>
        </form>

        <?php if (!empty($cheques)): ?>
        <div class="table-content">
            <header>
                <h3>Cheque List</h3>
            </header>
            <div class="users-table">
                <table id="dataTable">
                    <thead>
                        <tr>
                            <th>Sr No.</th>
                            <th>Bill ID</th>
                            <th>Bill Year</th>
                            <th>Cheque Number</th>
                            <th>Cheque Date</th>
                            <th>Gross Amount</th>
                            <th>Net Amount</th>
                            <th>J-01/2014/102/01</th>
                            <th>DDO Name</th>
                            <th class="no-export">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cheques as $index => $cheque): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>

                            <td><?php echo htmlspecialchars($cheque['bill_id']); ?></td>
                            <td><?php echo htmlspecialchars($cheque['bill_year']); ?></td>
                            <td><?php echo htmlspecialchars($cheque['cheque_no']); ?></td>
                            <td><?php echo $cheque['cheque_date'] ? date('d-m-Y', strtotime($cheque['cheque_date'])) : '-'; ?>
                            </td>
                            <td><?php echo number_format($cheque['gross_amt'], 2); ?></td>
                            <td><?php echo number_format($cheque['net_amt'], 2); ?></td>
                            <td><?php echo htmlspecialchars($cheque['cheque_det_id']); ?></td>
                            <td><?php echo htmlspecialchars($cheque['ddoname']); ?></td>
                            <td>

                                <a href="edit_cheque.php?id=<?php echo $cheque['sr_no']; ?>&from_date=<?php echo urlencode($from_date); ?>&to_date=<?php echo urlencode($to_date); ?>"
                                    class="btn-small btn-success">Edit</a>

                                <form method="POST" action="chequelist.php" style="display:inline;"
                                    onsubmit="return confirm('Are you sure you want to delete this cheque details?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $cheque['sr_no']; ?>">
                                    <input type="hidden" name="from_date"
                                        value="<?php echo htmlspecialchars($from_date); ?>">
                                    <input type="hidden" name="to_date"
                                        value="<?php echo htmlspecialchars($to_date); ?>">
                                    <button type="submit" class="btn-small btn-warning">Delete</button>
                                </form>
                                <!-- <a href="delete_cheque.php?id=<?php //echo $cheque['sr_no']; ?>"
                                    class="btn-small btn-warning"
                                    onclick="return confirm('Are you sure you want to delete this cheque?');">Delete</a> -->
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php elseif ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search_cheques'])): ?>
        <div class="error-message">
            No Cheque Details Found
        </div>
        <?php endif; ?>
    </main>
</div>

<?php include '../includes/footer.php'; ?>