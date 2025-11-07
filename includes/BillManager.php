<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

date_default_timezone_set('Asia/Kolkata'); 

require_once __DIR__ . '/../config/db.php';

class BillManager {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function getActiveBillTypes() {
        $query = "SELECT bill_code, bill_title FROM billtype_master WHERE display = 'Y' ORDER BY bill_title ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC); 
    }
    

    public function getActiveDDOs() {
        $query = "SELECT id, ddoname FROM ddo_details WHERE display = 'Y' ORDER BY ddoname ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    
   

    public function addBill($bill_date, $bill_type, $particulars, $amount, $ddo, $date_lodge, $remark, $userid) {
        //$bill_year = date('Y', strtotime($bill_date));

    $month = (int)date('m', strtotime($bill_date));
    $year = (int)date('Y', strtotime($bill_date));
    $financial_year = ($month >= 4) ? $year : $year - 1;
    $bill_year = $financial_year;
    
    $grp = 'B'; 
    $description = 'BILL';



    // //Check if current date is within any valid bill_limit
    // $checkLimitQuery = "
    //     SELECT no_of_bills,
    //     FROM bill_limit
    //     WHERE display = 'Y'
    //     LIMIT 1
    // ";

    // $limitStmt = $this->conn->prepare($checkLimitQuery);
    // $limitStmt->execute();
    // $limitResult = $limitStmt->fetch(PDO::FETCH_ASSOC);

    // if ($limitResult) {
    //     // $fromDate = $limitResult['from_date'];
    //     // $toDate = $limitResult['to_date'];
    //     $allowedBills = (int)$limitResult['no_of_bills'];

    //     // Count how many bills are already submitted in this window
    //     $countQuery = "
    //         SELECT COUNT(*) as bill_count
    //         FROM bill_details
    //         WHERE DATE(bill_date) = CURDATE()
    //         AND display = 'Y'
    //     ";

    //     $countStmt = $this->conn->prepare($countQuery);
    //     $countStmt->execute();
    
    //     $countResult = $countStmt->fetch(PDO::FETCH_ASSOC);
    //     $existingBills = (int)$countResult['bill_count'];

    //     if ($existingBills >= $allowedBills) {
    //         return array(
    //             'success' => false,
    //             'message' => 'Bill submission limit reached for the current period.'
    //         );
    //     }
    // }
// Fetch bill_limit row


// $checkLimitQuery = "
//     SELECT no_of_bills, display
//     FROM bill_limit
//     LIMIT 1
// ";

// $limitStmt = $this->conn->prepare($checkLimitQuery);
// $limitStmt->execute();
// $limitResult = $limitStmt->fetch(PDO::FETCH_ASSOC);

// if ($limitResult && $limitResult['display'] === 'Y') {
//     $allowedBills = (int)$limitResult['no_of_bills'];

//     $countQuery = "
//         SELECT COUNT(*) as bill_count
//         FROM bill_details
//         WHERE DATE(bill_date) = :bill_date
//         AND display = 'Y'
//     ";

//     $countStmt = $this->conn->prepare($countQuery);
//     $countStmt->bindParam(':bill_date', $billDate);
//     $countStmt->execute();
//     $countResult = $countStmt->fetch(PDO::FETCH_ASSOC);
//     $existingBills = (int)$countResult['bill_count'];

//     // If today's bill count has reached or exceeded the allowed limit
//     if ($existingBills >= $allowedBills) {
//         return array(
//             'success' => false,
//             'message' => 'Bill submission limit reached for today.'
//         );
//     }
// }

$billDate = !empty($_POST['bill_date']) ? date('Y-m-d', strtotime($_POST['bill_date'])) : date('Y-m-d');
// echo $billDate;
// exit;
$formattedDate = date('d-m-Y', strtotime($billDate));

// Fetch daily bill submission limit
$checkLimitQuery = "
    SELECT no_of_bills, display
    FROM bill_limit
    LIMIT 1
";

$limitStmt = $this->conn->prepare($checkLimitQuery);
$limitStmt->execute();
$limitResult = $limitStmt->fetch(PDO::FETCH_ASSOC);

if ($limitResult && $limitResult['display'] === 'Y') {
    $allowedBills = (int)$limitResult['no_of_bills'];

    // Count existing bills for the given date
    $countQuery = "
        SELECT COUNT(*) as bill_count
        FROM bill_details
        WHERE DATE(bill_date) = :billDate
        AND display = 'Y'
    ";

    $countStmt = $this->conn->prepare($countQuery);
    $countStmt->bindParam(':billDate', $billDate);
    $countStmt->execute();
    $countResult = $countStmt->fetch(PDO::FETCH_ASSOC);
    $existingBills = (int)$countResult['bill_count'];



    if ($existingBills >= $allowedBills) {
    
        return array(
            'success' => false,
            'message' => 'Bill submission limit reached for ' . $formattedDate . '.'
        );
    }
}




    //Check if a counter record exists
    $checkQuery = "SELECT kounter FROM counter WHERE grp = :grp AND year = :year";
    $checkStmt = $this->conn->prepare($checkQuery);
    $checkStmt->execute(array(':grp' => $grp, ':year' => $financial_year));
    $counterResult = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if ($counterResult) {
        
        $bill_id = $counterResult['kounter'] + 1;

        $updateQuery = "UPDATE counter SET kounter = :kounter WHERE grp = :grp AND year = :year";
        $updateStmt = $this->conn->prepare($updateQuery);
        $updateStmt->execute(array(
            ':kounter' => $bill_id,
            ':grp' => $grp,
            ':year' => $financial_year
        ));
    } else {
       
        $bill_id = 1;

        $insertCounterQuery = "INSERT INTO counter (grp, year, kounter, description) 
                               VALUES (:grp, :year, :kounter, :description)";
        $insertCounterStmt = $this->conn->prepare($insertCounterQuery);
        $insertCounterStmt->execute(array(
            ':grp' => $grp,
            ':year' => $financial_year,
            ':kounter' => $bill_id,
            ':description' => $description
        ));
    }

    //Insert into bill_details
    $insertBillQuery = "INSERT INTO bill_details 
    (bill_id, bill_year, bill_date, bill_type, particulars, amt, ddo, date_lodge, remark, display, create_modify, userid)
    VALUES
    (:bill_id, :bill_year, :bill_date, :bill_type, :particulars, :amount, :ddo, :date_lodge, :remark, 'Y', NOW(), :userid)";

    $stmt = $this->conn->prepare($insertBillQuery);
    
        
        $data = array(
            ':bill_id'      =>$bill_id,
            ':bill_year'    => $bill_year,
            ':bill_date'    => $bill_date,
            ':bill_type'    => $bill_type,
            ':particulars'  => $particulars,
            ':amount'       => $amount,
            ':ddo'          => $ddo,
            ':date_lodge'   => $date_lodge,
            ':remark'       => $remark,
            ':userid'       => $userid
        );
    
        // echo "<pre>";
        // print_r($data);
        // echo "</pre>";
    
        $success = $stmt->execute($data);

if ($success) {
    return array(
    'bill_id' => $bill_id,   
    'bill_year' => $bill_year,
        'success' => true,
        'message' => 'Bill added successfully!'
    );
} else {
    $errorInfo = $stmt->errorInfo();
    return array(
        'success' => false,
        'message' => 'Failed to add the bill.'
    );
}
    }

    //=============================Added by SR-12-2025===================================
    public function updateBillStatus($id, $status) {
        $stmt = $this->conn->prepare("UPDATE billtype_master SET display = :display, create_modify = NOW() WHERE bill_code = :bill_code");
        if (!$stmt) return false;

        $stmt->bindParam(":display", $status);
        $stmt->bindParam(':bill_code', $id);
        $success = $stmt->execute();
        // $stmt->close();
        return $success;
    }

    public function insertBill($billtype) {
        $stmt = $this->conn->prepare("
            INSERT INTO billtype_master (bill_title, display, create_modify) 
            VALUES (:bill_title, 'Y', NOW())
        ");
        if (!$stmt) return false;

        $stmt->bindParam(':bill_title', $billtype);

        return $stmt->execute();
    }


    public function updateBill($id, $data) {
        $display = 'Y';
        $stmt = $this->conn->prepare("
            UPDATE billtype_master 
            SET bill_title = :bill_title, 
                display = :display,
                create_modify = NOW() 
            WHERE bill_code = :id
        ");
        if (!$stmt) return false;

        $stmt->bindParam(':bill_title', $data['bill_title']);
        $stmt->bindParam(':display', $display);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);

        return $stmt->execute();
    }


    public function getAllBillTypes() {
        $stmt = $this->conn->prepare("SELECT bill_code, bill_title, display, create_modify FROM billtype_master");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

        public function getBillById($id) {
        $query = "SELECT * FROM billtype_master WHERE bill_code = :bill_code";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':bill_code', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    public function insertBillLimit($fromdate, $todate, $numbill) {
        $query = "INSERT INTO bill_limit (from_date, to_date, no_of_bills, display) 
                  VALUES (:from_date, :to_date, :no_of_bills, 'Y')";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':from_date', $fromdate);
        $stmt->bindParam(':to_date', $todate);
        $stmt->bindParam(':no_of_bills', $numbill);

        return $stmt->execute();
    }

    public function getAllBillLimits() {
        $stmt = $this->conn->query("SELECT * FROM bill_limit ORDER BY srno DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBillLimitById($srno) {
        $stmt = $this->conn->prepare("SELECT * FROM bill_limit WHERE srno = :srno");
        $stmt->bindParam(':srno', $srno);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateBillLimitStatus($srno, $status) {
        $query = "UPDATE bill_limit SET display = :status WHERE srno = :srno";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':srno', $srno);
        $success = $stmt->execute();
        return $success;
    }

    
    public function getAllDDO() {
        $stmt = $this->conn->prepare("SELECT id, ddoname, entrydate, display FROM ddo_details");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function insertddo($ddoname, $entrydate)
    {
        $query = "SELECT COUNT(*) as cnt FROM ddo_details WHERE display = 'Y'";
        $checkStmt = $this->conn->prepare($query);
        $checkStmt->execute();
        $row = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if ($row['cnt'] > 0) {
            return array(
                'success' => false,
                'message' => 'Disable the active DDO before inserting a new one.'
            );
        }

        $sql = "INSERT INTO ddo_details (ddoname, entrydate, display) 
                VALUES (:ddoname, :entrydate, 'Y')";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':ddoname', $ddoname);
        $stmt->bindParam(':entrydate', $entrydate);

        if ($stmt->execute()) {
            return array(
                
                'success' => true,
                'message' => 'DDO inserted successfully.'
            );
        } else {
            return array(
                'success' => false,
                'message' => 'Failed to insert DDO.'
            );
        }
    }

    public function updateDisplayStatus($id, $status)
    {

        if ($status === 'Y') {
            $this->conn->exec("UPDATE ddo_details SET display = 'N'");
        }

        $sql = "UPDATE ddo_details SET display = :status WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    // Payment Details query
    public function getAllPaymentDetails() {
        $stmt = $this->conn->prepare("SELECT id, date_of_expenditure, particulars, amt, remark FROM payment_details");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function getPaymentByBill($billId, $billYear) {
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
            $stmt = $this->conn->prepare($sql);
            $stmt->execute(array(
                ':bill_id'   => $billId,
                ':bill_year' => $billYear
            ));

            return $stmt->fetch(PDO::FETCH_ASSOC);
           
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
        }
    }


    public function insertPaymentDetails($data) {

        try {

            $checkSql = "SELECT COUNT(*) FROM payment_details 
                        WHERE bill_id = :bill_id 
                        AND bill_year = :bill_year 
                        AND date_of_expenditure = :date_of_expenditure
                        AND particulars = :particulars 
                        AND amt = :amt 
                        AND remark = :remark";
            $checkStmt = $this->conn->prepare($checkSql);
            $checkStmt->execute(array(
                ':bill_id' => $data['bill_id'],
                ':bill_year' => $data['bill_year'],
                ':date_of_expenditure' => $data['date_of_expenditure'],
                ':particulars' => $data['particulars'],
                ':amt' => $data['amt'],
                ':remark' => $data['remark'],
            ));
            if ($checkStmt->fetchColumn() > 0) {
                return array(
                    'success' => false,
                    'message' => "Duplicate payment detected. Not inserted again."
                );
            }

            $grp = 'P';
            $month = (int)date('m', strtotime($data['date_of_expenditure']));
            $year = (int)date('Y', strtotime($data['date_of_expenditure']));
            $financial_year = ($month >= 4) ? $year : $year - 1;
            
            // $expYear = date('Y', strtotime($data['date_of_expenditure']));

            $sql = "SELECT * FROM counter WHERE grp = 'P' AND year = :year";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':year', $financial_year, PDO::PARAM_INT);
            $stmt->execute();
            $counter = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($counter) {
                $newCounter = $counter['kounter'] + 1;
                $updateSql = "UPDATE counter SET kounter = :kounter WHERE grp = :grp AND year = :year";
                $updateStmt = $this->conn->prepare($updateSql);
                $updateStmt->bindParam(':kounter', $newCounter);
                $updateStmt->bindParam(':grp', $grp);
                $updateStmt->bindParam(':year', $financial_year);
                $updateStmt->execute();
            } else {
                $newCounter = 1;
                $insertSql = "INSERT INTO counter (grp, year, kounter, description) VALUES (:grp, :year, :kounter , 'PAYMENT')";
                $insertStmt = $this->conn->prepare($insertSql);
                $insertStmt->bindParam(':grp', $grp);
                $insertStmt->bindParam(':year', $financial_year, PDO::PARAM_INT);
                $insertStmt->bindParam(':kounter', $newCounter, PDO::PARAM_INT);
                $insertStmt->execute();
            }

            $insertPayment = "INSERT INTO payment_details 
                    (bill_id, bill_year, date_of_expenditure, particulars, amt, remark,  payment_id, payment_year) 
                VALUES 
                    (:bill_id, :bill_year, :date_of_expenditure, :particulars, :amt, :remark,  :payment_id, :payment_year)";

            $stmt = $this->conn->prepare($insertPayment);
            
            $stmt->bindParam(':bill_id', $data['bill_id'], PDO::PARAM_INT);
            $stmt->bindParam(':bill_year', $data['bill_year'], PDO::PARAM_INT);
            $stmt->bindParam(':date_of_expenditure', $data['date_of_expenditure']);
            $stmt->bindParam(':particulars', $data['particulars']);
            $stmt->bindParam(':amt', $data['amt']);
            $stmt->bindParam(':remark', $data['remark']);
            $stmt->bindParam(':payment_id', $newCounter, PDO::PARAM_INT);
            $stmt->bindParam(':payment_year', $financial_year, PDO::PARAM_INT);

            if ($stmt->execute()) {
                return array(
                    'success' => true,
                    'message' => "Payment inserted successfully with Payment ID {$newCounter}/{$financial_year}"
                );
            } else {
                return array(
                    'success' => false,
                    'message' => "Failed to insert payment."
                );
            }

        } catch (PDOException $e) {
            return array(
                'success' => false,
                'message' => "Database error: " . $e->getMessage()
            );
        }
    }

   public function paymentDetailsFromDate($fromDate, $toDate = '') {
    try {
        if (empty($fromDate)) {
            return array('success' => false, 'message' => 'From date is required.');
        }

        if (empty($toDate)) {
            $toDate = date('Y-m-d');
        }

        $sql = "
            SELECT
                p.id,
                p.bill_id,
                p.bill_year,
                p.date_of_expenditure,
                p.particulars,
                p.amt,
                p.remark,
                p.payment_id,
                p.payment_year
            FROM payment_details p
            WHERE p.date_of_expenditure BETWEEN :from_date AND :to_date
            ORDER BY p.date_of_expenditure ASC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':from_date', $fromDate);
        $stmt->bindValue(':to_date', $toDate);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            return array('success' => false, 'message' => 'Database error: ' . $e->getMessage());
        }
    }

    public function getPaymentById($id) {
        try {
            $sql = "
                SELECT 
                    p.payment_id,
                    p.payment_year,
                    p.bill_id,
                    p.bill_year,
                    p.date_of_expenditure,
                    p.particulars,
                    p.amt,
                    p.remark
                FROM payment_details p
                WHERE p.id = :id  
                LIMIT 1
            ";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            return false;
        }
    }


    public function updatePayment($data) {
        try {
            $sql = "
                UPDATE payment_details
                SET 
                    bill_id = :bill_id,
                    bill_year = :bill_year,
                    date_of_expenditure = :date_of_expenditure,
                    particulars = :particulars,
                    amt = :amt,
                    remark = :remark
                WHERE id = :id
            ";

            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':bill_id', $data['bill_id'], PDO::PARAM_STR);
            $stmt->bindParam(':bill_year', $data['bill_year'], PDO::PARAM_STR);
            $stmt->bindParam(':date_of_expenditure', $data['date_of_expenditure'], PDO::PARAM_STR);
            $stmt->bindParam(':particulars', $data['particulars'], PDO::PARAM_STR);
            $stmt->bindParam(':amt', $data['amt'], PDO::PARAM_STR);
            $stmt->bindParam(':remark', $data['remark'], PDO::PARAM_STR);
            $stmt->bindParam(':id', $data['id'], PDO::PARAM_INT);

            return $stmt->execute();

        } catch (PDOException $e) {
            error_log("Update Payment Error: " . $e->getMessage());
            return false;
        }
    }

    public function updatePaymentStatus($id) {
        $stmt = $this->conn->prepare("UPDATE payment_details SET display='N' WHERE id = :id");
       $result= $stmt->execute(array(':id' => $id));

        if ($result) {
            return array(
                'success' => true,
                'message' => "Payment deleted successfully!"
            );
        } else {
            return array(
                'success' => false,
                'message' => "Failed to delete payment!"
            );
        }
    }


    // Cash book details query

    public function getCashBook($from_date, $to_date) {
        $result = array();

        $sql_receipts = "
        SELECT 
            td.date_of_voucher AS receipt_date,
            td.token_no,
            td.token_year,
            bd.bill_id,
            bd.particulars,
            SUM(CASE WHEN bm.bill_title = 'Pay and allowance drawn with pay' THEN bd.amt ELSE 0 END) AS pay_amt,
            SUM(CASE WHEN bm.bill_title = 'T.A' THEN bd.amt ELSE 0 END) AS ta_amt,
            SUM(CASE WHEN bm.bill_title = 'Out of Permanent Advance' THEN bd.amt ELSE 0 END) AS permanent_amt,
            SUM(CASE WHEN bm.bill_title = 'Amounts drawn on abstract or detailed bills' THEN bd.amt ELSE 0 END) AS abstract_amt,
            SUM(CASE WHEN bm.bill_title = 'Misc' THEN bd.amt ELSE 0 END) AS misc_amt
        FROM token_details td
        LEFT JOIN bill_details bd ON td.bill_id = bd.bill_id AND td.bill_year = bd.bill_year
        LEFT JOIN billtype_master bm ON bd.bill_type = bm.bill_code
        WHERE td.date_of_voucher BETWEEN :from_date AND :to_date AND td.display = 'Y' AND bd.display = 'Y'
        GROUP BY td.date_of_voucher, td.token_no, td.token_year, bd.bill_id, bd.particulars
        ORDER BY td.date_of_voucher ASC
    ";

        $stmt = $this->conn->prepare($sql_receipts);
        $stmt->execute(array(
            ':from_date' => $from_date,
            ':to_date'   => $to_date
        ));
        $result['receipts'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $sql_expenditures = "
        SELECT 
            pd.date_of_expenditure AS exp_date,
            bd.bill_id,
            bd.particulars,
            SUM(CASE WHEN bm.bill_title = 'Pay and allowance drawn with pay' THEN pd.amt ELSE 0 END) AS pay_amt,
            SUM(CASE WHEN bm.bill_title = 'T.A' THEN pd.amt ELSE 0 END) AS ta_amt,
            SUM(CASE WHEN bm.bill_title = 'Out of Permanent Advance' THEN pd.amt ELSE 0 END) AS permanent_amt,
            SUM(CASE WHEN bm.bill_title = 'Amounts drawn on abstract or detailed bills' THEN pd.amt ELSE 0 END) AS abstract_amt,
            SUM(CASE WHEN bm.bill_title = 'Misc' THEN pd.amt ELSE 0 END) AS misc_amt
        FROM payment_details pd
        LEFT JOIN bill_details bd ON pd.bill_id = bd.bill_id AND pd.bill_year = bd.bill_year
        LEFT JOIN billtype_master bm ON bd.bill_type = bm.bill_code
        WHERE pd.date_of_expenditure BETWEEN :from_date AND :to_date AND pd.display = 'Y'
        GROUP BY pd.date_of_expenditure, bd.bill_id, bd.particulars
        ORDER BY pd.date_of_expenditure ASC
    ";

        $stmt = $this->conn->prepare($sql_expenditures);
        $stmt->execute(array(
            ':from_date' => $from_date,
            ':to_date'   => $to_date
        ));
        $result['expenditures'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $result;
    }


    

    // public function getOpeningBalance($from_date) {
    //     $sql = "
    //         SELECT SUM(bd.amt) as opening_balance
    //         FROM payment_details pd
    //         LEFT JOIN token_details td ON pd.token_id = td.id
    //         LEFT JOIN bill_details bd ON td.bill_id = bd.sr_no
    //         WHERE pd.date_of_expenditure < :from_date
    //     ";
    //     $stmt = $this->conn->prepare($sql);
    //     $stmt->execute(array(':from_date' => $from_date));
    //     $row = $stmt->fetch(PDO::FETCH_ASSOC);
    //     return $row['opening_balance'] ?? 0;
    // }


    //=============================================END=============================================//

    // //Query related to Bill Details tables
    // public function getBillDetailsByDate($billDate) {
    //     $query = "SELECT * FROM bill_details WHERE bill_date = :billdate ORDER BY sr_no ASC";
    //     $stmt = $this->conn->prepare($query);
    //     $stmt->bindParam(':billdate', $billDate);
    //     $stmt->execute();
    //     return $stmt->fetchAll(PDO::FETCH_ASSOC);
    // }
    public function getBillDetailsByDate($billDate) {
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
        WHERE bd.bill_date = :billdate AND bd.display = 'Y'
        ORDER BY bd.sr_no ASC
    ";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':billdate', $billDate);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

}  

?>