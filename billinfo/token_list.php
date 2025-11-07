<?php
$pageTitle = "Token List";
include '../includes/header.php'; 
date_default_timezone_set('Asia/Kolkata');

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once dirname(__FILE__) . '/../config/db.php';
require_once dirname(__FILE__) . '/../includes/session.php';
require_once dirname(__FILE__) . '/../includes/function.php';

checkRole(array('1', '2'));

$database = new Database();
$pdo = $database->getConnection();
$message = "";
$tokens = array();

$userid = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : ''; 

$user_type = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : '';
$can_edit_delete = in_array($user_type, array('1', '2'));


$from_date = '';
$to_date   = date('Y-m-d');

// Handle date range search
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['search_tokens'])) {
    $from_date = isset($_POST['from_date']) ? trim($_POST['from_date']) : '';
    $to_date   = isset($_POST['to_date']) ? trim($_POST['to_date']) : date('Y-m-d');

} elseif (isset($_GET['from_date'])) {
    $from_date = trim($_GET['from_date']);
    $to_date   = isset($_GET['to_date']) ? trim($_GET['to_date']) : date('Y-m-d');
}
    if (!empty($from_date)) {
        $sql = "SELECT sr_no,token_id, token_year, token_no, bill_id, bill_year, date_of_voucher, ppo, voucher_no, date_of_payment, userid 
                FROM token_details 
                WHERE display='Y' 
                  AND date_of_voucher BETWEEN :from_date AND :to_date
                ORDER BY date_of_voucher DESC";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute(array(
                ':from_date' => $from_date,
                ':to_date'   => $to_date
            ));
            $tokens = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
        }
    }


    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete') {
        $token_id = intval($_POST['id']);
    
        $stmt = $pdo->prepare("UPDATE token_details SET display = 'N' WHERE token_id = ? AND display = 'Y'");
        if ($stmt->execute(array($token_id))) {
            $_SESSION['message'] = '<div class="success-message">Token deleted successfully.</div>';
        } else {
            $_SESSION['message'] = '<div class="error-message">Failed to delete Token.</div>';
        }
    
        $redirect_url = 'token_list.php';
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
    <?php include '../includes/sidebar.php' ?>

    <main class="main-content">
        <header>
            <h3>Token List</h3>
        </header>
        <?php echo $message; ?>



        <!-- Date Range Form -->
        <form method="POST" class="user-form">
            <div class="from-group">
                <label for="from_date">From Date <span style="color:red;">*</span></label>
                <input type="date" name="from_date" id="from_date" value="<?php echo htmlspecialchars($from_date); ?>"
                    required>
            </div>
            <br>
          
            <div class="from-group">
                <label for="to_date">To Date</label>
                <input type="date" name="to_date" id="to_date" value="<?php echo htmlspecialchars($to_date); ?>">

            </div> 
            <div class="from-group">
                <button type="submit" name="search_tokens" class="btn">Search</button>
            </div>
        </form>

        <?php if (!empty($tokens)) { ?>
        <div class="table-content">
            <div class="users-table">
                <table id="dataTable" class="display">
                    <thead>
                        <tr>
                            <th>Sr.no</th>
                            <th>Token No</th>
                            <th>Token Year</th>
                            <th>Bill ID</th>
                            <th>Bill Year</th>
                            <th>Date of Voucher</th>
                            <th>PPO</th>
                            <th>Voucher No</th>
                            <th>Date of Payment</th>
                            <?php if ($can_edit_delete) { ?><th class="no-export">Actions</th><?php } ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tokens as $t) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars($t['sr_no']); ?></td>
                            <td><?php echo htmlspecialchars($t['token_no']); ?></td>
                            <td><?php echo htmlspecialchars($t['token_year']); ?></td>
                            <td><?php echo htmlspecialchars($t['bill_id']); ?></td>
                            <td><?php echo htmlspecialchars($t['bill_year']); ?></td>
                            <td><?php echo date("d-m-Y", strtotime($t['date_of_voucher'])); ?></td>
                            <td><?php echo htmlspecialchars($t['ppo']); ?></td>
                            <td><?php echo htmlspecialchars($t['voucher_no']); ?></td>
                            <td><?php echo date("d-m-Y", strtotime($t['date_of_payment'])); ?></td>
                            <?php if ($can_edit_delete) { ?>
                            <td>
                                <!-- <a href="edit_token.php?id=<?php echo $t['token_id']; ?>">
                                    <button type="button" class="btn-small btn-success">Edit</button>
                                </a>


                                <form method="POST" style="display:inline;"
                                    onsubmit="return confirm('Are you sure you want to delete this token?');">
                                    <input type="hidden" name="delete_id" value="<?php echo $t['token_id']; ?>">
                                    <button type="submit" class="btn-small btn-warning">Delete</button>
                                </form> -->


                                <a href="edit_token.php?id=<?php echo $t['token_id']; ?>&from_date=<?php echo urlencode($from_date); ?>&to_date=<?php echo urlencode($to_date); ?>"
                                    class="btn-small btn-success">Edit</a>

                                <form method="POST" action="token_list.php" style="display:inline;"
                                    onsubmit="return confirm('Are you sure you want to delete this token?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $t['token_id']; ?>">
                                    <input type="hidden" name="from_date"
                                        value="<?php echo htmlspecialchars($from_date); ?>">
                                    <input type="hidden" name="to_date"
                                        value="<?php echo htmlspecialchars($to_date); ?>">
                                    <button type="submit" class="btn-small btn-warning">Delete</button>
                                </form>
                            </td>
                            <?php } ?>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php } elseif (isset($_POST['search_tokens'])) { ?>
            <div class="error-message">
            No records found for selected date range</div>
        <?php } ?>
    </main>
</div>

<?php include '../includes/footer.php'; ?>