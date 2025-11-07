<?php
$pageTitle = "Bill Token";
include '../includes/header.php'; 
date_default_timezone_set('Asia/Kolkata');


$path = __DIR__ . '/../config/db.php';
if (!file_exists($path)) {
    die("Database file not found at: $path");
}
require_once $path;

// include token manager
require_once dirname(__FILE__) . '/../includes/TokenManager.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/function.php';

checkRole(array('1', '2'));

$database = new Database();
$pdo = $database->getConnection();
$message = "";
$bill = null;
$userid = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : '';



// Handle token form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_token'])) {
    $tokenManager = new TokenManager();
   // print_r($_POST);

    $result = $tokenManager->addToken(
        $_POST['bill_id'],
        $_POST['bill_year'],
        $_POST['voucher_date'],
        $_POST['ppo'],
        $_POST['voucher_no'],
        $_POST['payment_date'],
        $userid,
        $_POST['token_no']
    );

    if ($result['success']) {
        $_SESSION['flash_message'] = '<div class="success-message">' . $result['message'] . '</div>';
        header('Location: billtoken_details.php');
        exit;
    } else {
        $message = '<div class="error-message">' . $result['message'] . '</div>';
    }
    
    /*if ($result['success']) {
        $_SESSION['flash_message'] = '<div class="success-message">Token details saved successfully.</div>';
        header('Location: billtoken_details.php');
        exit;
    } else {
        $message = '<div class="error-message"> Failed to save token details.</div>';
    }*/
}

// Handle bill search
if ($_SERVER["REQUEST_METHOD"] == "POST" && !isset($_POST['save_token'])) {
    $bill_id   = isset($_POST['bill_id']) ? trim($_POST['bill_id']) : '';
    $bill_year = isset($_POST['bill_year']) ? trim($_POST['bill_year']) : '';

    if (!empty($bill_id) && !empty($bill_year)) {
        $sql = "SELECT 
                    CONCAT(b.bill_id, '/', b.bill_year) AS bill_no,
                    b.bill_date,
                    b.bill_type,
                    b.particulars,
                    b.amt,
                    b.ddo,
                    b.date_lodge,
                    b.remark,
                    bt.bill_title,
                    d.ddoname
                FROM bill_details b
                LEFT JOIN billtype_master bt ON b.bill_type = bt.bill_code
                LEFT JOIN ddo_details d ON b.ddo = d.id
                WHERE b.bill_id = :bill_id
                  AND b.bill_year = :bill_year
                  AND b.display = 'Y'
                LIMIT 1";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute(array(
                ':bill_id'   => $bill_id,
                ':bill_year' => $bill_year
            ));

            $bill = $stmt->fetch(PDO::FETCH_ASSOC);
            // print_r($bill);
            // exit;

            if (!$bill) {
                $message = '<div class="error-message">Bill not found.</div>';
            }
            
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
        }
    } else {
        $message = "Please enter both Bill ID and Bill Year.";
    }
}


if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}
?>


<div class="dashboard">
    <?php include '../includes/sidebar.php'?>

    <main class="main-content">
        <header>
            <h3>Bill & Token Details</h3>
        </header>
        <?php if (!empty($message)) { echo $message; } ?>

        <!-- Bill Search Form -->
        <form method="POST" class="user-form">
            <div class="from-group">
                <label for="bill_id">Bill ID</label>
                <input type="text" name="bill_id" id="bill_id" placeholder="Enter Bill ID"
                    value="<?php echo isset($_POST['bill_id']) ? htmlspecialchars($_POST['bill_id']) : ''; ?>" required>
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


        <!-- Bill Information -->
        <?php if (!empty($bill)) { ?>
        <header>
            <h3>Bill Information</h3>
        </header>
        <table class=" users-table">
            <tr>
                <th>Bill No</th>
                <td><?php echo htmlspecialchars($bill['bill_no']); ?></td>
            </tr>
            <tr>
                <th>Bill Date</th>
                <td><?php echo htmlspecialchars(date("d-m-Y", strtotime($bill['bill_date']))); ?></td>
            </tr>
            <tr>
                <th>Bill Type</th>
                <td><?php echo htmlspecialchars($bill['bill_title']); ?></td>
            </tr>
            <tr>
                <th>Particulars</th>
                <td><?php echo htmlspecialchars($bill['particulars']); ?></td>
            </tr>
            <tr>
                <th>Amount</th>
                <td><?php echo htmlspecialchars($bill['amt']); ?></td>
            </tr>
            <tr>
                <th>DDO</th>
                <td><?php echo htmlspecialchars($bill['ddoname']); ?></td>
            </tr>
            <tr>
                <th>Date Lodge</th>
                <td><?php echo htmlspecialchars(date("d-m-Y", strtotime($bill['date_lodge'])));?></td>
            </tr>
            <tr>
                <th>Remark</th>
                <td><?php echo htmlspecialchars($bill['remark']); ?></td>
            </tr>
        </table>
        <br>
        <!-- Token Details Form -->
        <header>
            <h3>Enter Token Details</h3>
        </header>
        <form method="POST" class="user-form" onsubmit="return validateTokenNo();">
            <div>
                <label class="form-label">Token No.</label>
                <input type="text" name="token_no" id="token_no" class="form-control"
                    placeholder="Enter Token Number" required>
                <!-- <small style="color:gray;">Must contain at least 1 uppercase, 1 lowercase, 1 digit, and 1 special
                    character (@$!%*?& etc.)</small> -->
            </div>
            <br>
            <div>
                <label class="form-label">Date of Voucher <span class="text-danger">*</span></label>
                <input type="date" name="voucher_date" class="form-control" required>
            </div>
            <br>
            <div>
                <label class="form-label">PPO (Optional)</label>
                <input type="text" name="ppo" class="form-control" placeholder="Enter PPO Number">
            </div>
            <br>
            <div>
                <label class="form-label">Voucher No.</label>
                <input type="text" name="voucher_no" class="form-control" placeholder="Enter Voucher Number">
            </div>
            <br>
            <div>
                <label class="form-label">Date of Payment <span class="text-danger">*</span></label>
                <input type="date" name="payment_date" class="form-control" required>
            </div>
            <br>

            <!-- Pass Bill ID/Year along -->
            <input type="hidden" name="bill_id" value="<?php echo htmlspecialchars($_POST['bill_id']); ?>">
            <input type="hidden" name="bill_year" value="<?php echo htmlspecialchars($_POST['bill_year']); ?>">

            <div class="from-group">
                <button type="submit" name="save_token" class="btn">Submit</button>
            </div>
        </form>

        <!-- <script>
        function validateTokenNo() {
    let token = document.getElementById("token_no").value;
    // No minimum length check
    let pattern = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&#^_\-+])[A-Za-z\d@$!%*?&#^_\-+]+$/;

    if (!pattern.test(token)) {
        alert(
            "Invalid Token Number! It must contain:\n- 1 uppercase letter\n- 1 lowercase letter\n- 1 digit\n- 1 special character (@$!%*?& etc.)"
        );
        return false;
    }
    return true;
}

        </script> -->

        <?php } ?>

    </main>
</div>
<?php include '../includes/footer.php'; ?>