<?php
$pageTitle = "Edit Token";
include '../includes/header.php'; 
date_default_timezone_set('Asia/Kolkata');

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once dirname(__FILE__) . '/../config/db.php';
require_once dirname(__FILE__) . '/../includes/session.php';
require_once dirname(__FILE__) . '/../includes/function.php';
require_once dirname(__FILE__) . '/../includes/TokenManager.php';

// Role check → only superadmin (1) or admin (2)
// $user_type = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : '';
// if (!in_array($user_type, array('1','2'))) {
//     die("Access Denied");
// }

checkRole(array('1', '2'));
$database = new Database();
$pdo = $database->getConnection();

$userid = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : '';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$message = "";
$token = null;

// Fetch record
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM token_details WHERE token_id = :id AND display = 'Y'");
    $stmt->execute(array(':id' => $id));
    $token = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$token) {
        die("Invalid token ID.");
    }
}

// Handle update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_token'])) {
    $token_no        = trim($_POST['token_no']);
    $bill_id         = trim($_POST['bill_id']);
    $bill_year       = trim($_POST['bill_year']);
    $date_of_voucher = trim($_POST['date_of_voucher']);
    $ppo             = trim($_POST['ppo']);
    $voucher_no      = trim($_POST['voucher_no']);
    $date_of_payment = trim($_POST['date_of_payment']);
    //$userid          = $userid;

    // 1. Check empty
    if ($token_no === '') {
        $message = '<div style="color:red;">Token number is required.</div>';
    }
    
    else {
        // 3. Duplicate check (ignore current record id)
        $dupQuery = "SELECT COUNT(*) as cnt 
                     FROM token_details 
                     WHERE token_no = :token_no 
                       AND display = 'Y' 
                       AND token_id != :id";
        $dupStmt = $pdo->prepare($dupQuery);
        $dupStmt->execute(array(':token_no' => $token_no, ':id' => $id));
        $dupRow = $dupStmt->fetch(PDO::FETCH_ASSOC);

        if ($dupRow['cnt'] > 0) {
            $message = '<div style="color:red;">Token number already exists. Please enter a unique token number.</div>';
        } else {
            // Update when validations passed
            try {
                $sql = "UPDATE token_details 
                        SET token_no = :token_no, 
                            bill_id = :bill_id, 
                            bill_year = :bill_year, 
                            date_of_voucher = :date_of_voucher, 
                            ppo = :ppo, 
                            voucher_no = :voucher_no, 
                            date_of_payment = :date_of_payment
                    
                        WHERE token_id = :id";

                $stmt = $pdo->prepare($sql);
                $stmt->execute(array(
                    ':id'             => $id,
                    ':token_no'       => $token_no,
                    ':bill_id'        => $bill_id,
                    ':bill_year'      => $bill_year,
                    ':date_of_voucher'=> $date_of_voucher,
                    ':ppo'            => $ppo,
                    ':voucher_no'     => $voucher_no,
                    ':date_of_payment'=> $date_of_payment
                    //':userid'         => $userid
                ));

                // Set session message
             
                $message = "Token updated successfully!";
                $_SESSION['message'] = '<div class="success-message">' . $message . '</div>';

                $from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
                $to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';

                $redirect_url = "token_list.php?";
                if (!empty($from_date)) {
                    $redirect_url .= "&from_date=" . urlencode($from_date);
                }                                                                                                                                                                                                               
                if (!empty($to_date)) {
                    $redirect_url .= "&to_date=" . urlencode($to_date);
                }
                
                // Redirect to token list page
                header("Location: " . $redirect_url );
                exit;

            } catch (PDOException $e) {
                $message = "Error updating token: " . $e->getMessage();
            }
        }
    }
}
?>

<div class="dashboard">
    <?php include '../includes/sidebar.php' ?>
    <main class="main-content">
        <header>
            <h3>Edit Token</h3>
        </header>
        <?php if (!empty($message)) { echo $message; } ?>

        <?php if ($token) { ?>
        <form method="POST" class="user-form">
            <label>Token NO</label>
            <input type="text" name="token_no" value="<?php echo htmlspecialchars($token['token_no']); ?>" required>

            <label>Bill ID</label>
            <input type="text" name="bill_id" value="<?php echo htmlspecialchars($token['bill_id']); ?>" readonly>

            <label>Bill Year</label>
            <input type="text" name="bill_year" value="<?php echo htmlspecialchars($token['bill_year']); ?>" readonly>

            <label>Date of Voucher</label>
            <input type="date" name="date_of_voucher" value="<?php echo htmlspecialchars($token['date_of_voucher']); ?>"
                required>

            <label>PPO</label>
            <input type="text" name="ppo" value="<?php echo htmlspecialchars($token['ppo']); ?>">

            <label>Voucher No</label>
            <input type="text" name="voucher_no" value="<?php echo htmlspecialchars($token['voucher_no']); ?>">

            <label>Date of Payment</label>
            <input type="date" name="date_of_payment"
                value="<?php echo htmlspecialchars($token['date_of_payment']); ?>">

            <button type="submit" class="btn" name="update_token">Update</button>
        </form>
        <?php } ?>
    </main>
</div>

<?php include '../includes/footer.php'; ?>