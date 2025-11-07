<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/../config/db.php';

class ChequeManager {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function getActiveDDOs() {
        $query = "SELECT id, ddoname FROM ddo_details WHERE display = 'Y' ORDER BY ddoname ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function addChequeDetail($bill_id, $bill_year, $cheque_no, $cheque_date, $gross_amt, $net_amt, $ddo, $userid, $cheque_det_id ) {
        // $grp = 'C'; // for cheque
        // $description = 'CHEQUE DETAIL';
    
        // if (empty($cheque_det_id)) {
        //     // Generate cheque_det_id using counter logic only if not provided
        //     $year = (int)date('Y');
        //     $checkQuery = "SELECT kounter FROM counter WHERE grp = :grp AND year = :year";
        //     $checkStmt = $this->conn->prepare($checkQuery);
        //     $checkStmt->execute(array(':grp' => $grp, ':year' => $year));
        //     $counterResult = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
        //     if ($counterResult) {
        //         $cheque_det_id = $counterResult['kounter'] + 1;
        //         $updateQuery = "UPDATE counter SET kounter = :kounter WHERE grp = :grp AND year = :year";
        //         $updateStmt = $this->conn->prepare($updateQuery);
        //         $updateStmt->execute(array(
        //             ':kounter' => $cheque_det_id,
        //             ':grp' => $grp,
        //             ':year' => $year
        //         ));
        //     } else {
        //         $cheque_det_id = 1;
        //         $insertCounterQuery = "INSERT INTO counter (grp, year, kounter, description) VALUES (:grp, :year, :kounter, :description)";
        //         $insertCounterStmt = $this->conn->prepare($insertCounterQuery);
        //         $insertCounterStmt->execute(array(
        //             ':grp' => $grp,
        //             ':year' => $year,
        //             ':kounter' => $cheque_det_id,
        //             ':description' => $description
        //         ));
        //     }
        // }
        // Insert into cheque_details
        $insertQuery = "INSERT INTO cheque_details 
        (bill_id, bill_year, cheque_no, cheque_date, gross_amt, net_amt, cheque_det_id, ddo, display, create_modify, userid) 
        VALUES 
        (:bill_id, :bill_year, :cheque_no, :cheque_date, :gross_amt, :net_amt, :cheque_det_id, :ddo, 'Y', NOW(), :userid)";
    
    $stmt = $this->conn->prepare($insertQuery);
    $success = $stmt->execute(array(
        ':bill_id'        => $bill_id,
        ':bill_year'      => $bill_year,
        ':cheque_no'      => $cheque_no,
        ':cheque_date'    => $cheque_date,
        ':gross_amt'      => $gross_amt,
        ':net_amt'        => $net_amt,
        ':cheque_det_id'  => $cheque_det_id,
        ':ddo'            => $ddo,
        ':userid'         => $userid
    ));

    if ($success) {
        return array(
            'success' => true,
            'message' => 'Cheque details added successfully!'
        );
    } else {
        $errorInfo = $stmt->errorInfo();
        return array(
            'success' => false,
            'message' => 'Failed to add cheque detail.'
        );
    }
}

    public function getbillAmount($id) {
        $query = "SELECT amt FROM bill_details WHERE bill_id = :bill_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':bill_id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>