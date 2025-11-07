<?php
$pageTitle = "Investment Form";
include '../includes/header.php'; 
date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/function.php';

checkRole(array('1','2','4'));

$database = new Database();
$pdo = $database->getConnection();
$message = "";

// Fetch bank list from bank_master
try {
    $stmt = $pdo->query("SELECT bankcode, bankname FROM bank_master WHERE dispflag='Y' ORDER BY bankname ASC");
    $banks = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $banks = array();
    $_SESSION['message'] = '<div class="error-message">Error fetching banks: ' . $e->getMessage() . '</div>';
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_investment'])) {
    $proceeding_no   = strtoupper(trim($_POST['proceeding_no']));
    $ledger_page_no  = trim($_POST['ledger_page_no']);
    $advocate_name   = trim($_POST['advocate_name']);
    $ledger_amount   = trim($_POST['ledger_amount']);
    $deposit_date    = $_POST['deposit_date'];
    $disposal_date    = $_POST['disposal_date'];
    $investment_bank = $_POST['investment_bank'];
    $party_name      = trim($_POST['party_name']);
    //$disposed_date   =!empty($_POST['disposed_date']) ? $_POST['disposed_date'] : null;
    $userid          = !empty($_POST['userid']) ? intval($_POST['userid']) : null;

    // Validation
    if (empty($proceeding_no)) {
        $_SESSION['message'] = '<div class="error-message">Proceeding No is required.</div>';
    } elseif (!empty($ledger_amount) && !is_numeric($ledger_amount)) {
        $_SESSION['message']= '<div class="error-message">Ledger Amount must be numeric.</div>';
    } elseif (empty($investment_bank)) {
        $_SESSION['message'] = '<div class="error-message">Please select an Investment Bank.</div>';
    } else {
        try {
       
            $sql = "INSERT INTO investment_bank(
                        proceeding_no,
                        ledger_page_no,
                        advocate_name,
                        ledger_amount,
                        deposit_date,
                        disposal_date,
                        investment_bank,
                        party_name,
                       
                        display,
                        userid
                      
                    ) VALUES (
                        :proceeding_no,
                        :ledger_page_no,
                        :advocate_name,
                        :ledger_amount,
                        :deposit_date,
                        :disposal_date,
                        :investment_bank,
                        :party_name,
                       
                        'Y',
                        :userid
                        
                    )";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(array(
                ':proceeding_no'   => $proceeding_no,
                ':ledger_page_no'  => $ledger_page_no,
                ':advocate_name'   => $advocate_name,
                ':ledger_amount'   => $ledger_amount,
                ':deposit_date'    => $deposit_date,
                ':disposal_date'  => $disposal_date,
                ':investment_bank' => $investment_bank, // store bankcode
                ':party_name'      => $party_name,
                //':disposed_date'   => $disposed_date,
                ':userid'          => $userid
            ));

            $_SESSION['message'] = '<div class="success-message">Investment record saved successfully!</div>';
            header('Location: investment_details.php');
            exit;

        } catch (PDOException $e) {
             $_SESSION['message'] = '<div class="error-message">Database Error: ' . $e->getMessage() . '</div>';
        }
    }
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
            <h3>Investment Form</h3>
        </header>

        <?php if (!empty($message)) echo $message; ?>

        <form method="POST" class="user-form">
            <input type="hidden" name="userid" value="<?php echo $_SESSION['user_id']; ?>">
            <div class="from-group">
            <label>Proceeding No <span class="text-danger">*</span></label>
            <input type="text" name="proceeding_no" 
           style="text-transform: uppercase;" 
           oninput="this.value = this.value.toUpperCase()" 
           required>
            </div><br>

            <div class="from-group">
                <label>Ledger Page No</label>
                <input type="text" name="ledger_page_no">
            </div><br>

            <div class="from-group">
                <label>Advocate Name</label>
                <input type="text" name="advocate_name">
            </div><br>

            <div class="from-group">
                <label>Ledger Amount</label>
                <input type="text" name="ledger_amount">
            </div><br>

            <div class="from-group">
                <label> Deposit Date <span class="text-danger">*</span></label>
                <input type="date" name="deposit_date" required>
            </div><br>

            
            <div class="from-group">
                <label>Investment Bank <span class="text-danger">*</span></label>
                <select name="investment_bank" required>
                    <option value="">Select Bank</option>
                    <?php
                // foreach ($banks as $bank) {
                //     echo '<option value="' . htmlspecialchars($bank['bankcode']) . '">' . htmlspecialchars($bank['bankname']) . '</option>';
                // }
                foreach ($banks as $bank) {
                    echo '<option value="' . htmlspecialchars($bank['bankcode']) . '">'
                        . htmlspecialchars($bank['bankname']) . ' (' . htmlspecialchars($bank['bankcode']) . ')</option>';
                }
                
                ?>
                </select>
            </div><br>

            <div class="from-group">
                <label>Party Name</label>
                <input type="text" name="party_name">
            </div><br>

            <div class="from-group">
                <label> Disposal Date <span class="text-danger">*</span></label>
                <input type="date" name="disposal_date" required>
            </div><br>

            <!-- <div class="from-group">
                <label>Disposed Date</label>
                <input type="date" name="disposed_date">
            </div><br> -->

            <div class="from-group">
                <button type="submit" name="save_investment" class="btn">Save Investment</button>
            </div>
        </form>
    </main>
</div>

<?php include '../includes/footer.php'; ?>