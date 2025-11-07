<?php
require_once __DIR__ . '/../config/db.php';

class TokenManager {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    /**
     * Add token details to database
     * Returns array('success' => true/false, 'message' => '...')
     */
    public function addToken($bill_id, $bill_year, $voucher_date, $ppo, $voucher_no, $payment_date, $userid, $token_no) {
        // Token number is mandatory
        if (trim($token_no) === '') {
            return array('success' => false, 'message' => 'Token number is required.');
        }

        // Validate token number format
        // if (!$this->validateTokenNo($token_no)) {
        //     return array('success' => false, 'message' => 'Invalid token number format. Must contain at least 1 uppercase, 1 lowercase, 1 digit, 1 special character.');
        // }

        // ✅ Check for duplicate token_no
        $checkTokenQuery = "SELECT COUNT(*) as cnt FROM token_details WHERE token_no = :token_no AND display = 'Y'";
        $checkTokenStmt = $this->conn->prepare($checkTokenQuery);
        $checkTokenStmt->execute(array(':token_no' => $token_no));
        $row = $checkTokenStmt->fetch(PDO::FETCH_ASSOC);

        if ($row['cnt'] > 0) {
            return array('success' => false, 'message' => 'Token number already exists. Please enter a unique token number.');
        }

        // Financial year calculation
        $month = (int) date('m', strtotime($voucher_date));
        $year  = (int) date('Y', strtotime($voucher_date));
        $financial_year = ($month >= 4) ? $year : $year - 1;

        $grp = 'T';
        $description = 'TOKEN';

        try {
            $this->conn->beginTransaction();

            // Check counter
            $checkQuery = "SELECT kounter FROM counter WHERE grp = :grp AND year = :year FOR UPDATE";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->execute(array(':grp' => $grp, ':year' => $financial_year));
            $counterResult = $checkStmt->fetch(PDO::FETCH_ASSOC);

            if ($counterResult) {
                // Increment in DB (safer against race conditions)
                $updateQuery = "UPDATE counter SET kounter = kounter + 1 WHERE grp = :grp AND year = :year";
                $updateStmt = $this->conn->prepare($updateQuery);
                $updateStmt->execute(array(':grp' => $grp, ':year' => $financial_year));

                // Get the latest counter value
                $fetchQuery = "SELECT kounter FROM counter WHERE grp = :grp AND year = :year";
                $fetchStmt = $this->conn->prepare($fetchQuery);
                $fetchStmt->execute(array(':grp' => $grp, ':year' => $financial_year));
                $row = $fetchStmt->fetch(PDO::FETCH_ASSOC);
                $token_id = $row['kounter'];
            } else {
                $token_id = 1;
                $insertCounterQuery = "INSERT INTO counter (grp, year, kounter, description) 
                                       VALUES (:grp, :year, :kounter, :description)";
                $insertCounterStmt = $this->conn->prepare($insertCounterQuery);
                $insertCounterStmt->execute(array(
                    ':grp'         => $grp,
                    ':year'        => $financial_year,
                    ':kounter'     => $token_id,
                    ':description' => $description
                ));
            }

            // Insert token details
            $insertQuery = "INSERT INTO token_details
                (bill_id, bill_year, token_id, token_year, token_no, date_of_voucher, ppo, voucher_no, date_of_payment, display, create_modify, userid)
                VALUES
                (:bill_id, :bill_year, :token_id, :token_year, :token_no, :voucher_date, :ppo, :voucher_no, :payment_date, 'Y', NOW(), :userid)";
            $stmt = $this->conn->prepare($insertQuery);
            $stmt->execute(array(
                ':bill_id'      => $bill_id,
                ':bill_year'    => $bill_year,
                ':token_id'     => $token_id,
                ':token_year'   => $financial_year,
                ':token_no'     => $token_no,
                ':voucher_date' => $voucher_date,
                ':ppo'          => $ppo,
                ':voucher_no'   => $voucher_no,
                ':payment_date' => $payment_date,
                ':userid'       => $userid
            ));

            $this->conn->commit();

            return array('success' => true, 'message' => 'Token details saved successfully.');

        } catch (PDOException $e) {
            $this->conn->rollBack();
            return array('success' => false, 'message' => 'Database error: ' . $e->getMessage());
        }
    }

    /**
     * Validate token number
     */
    private function validateTokenNo($token) {
        // No minimum length check
        return preg_match(
            '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&#^_\-+])[A-Za-z\d@$!%*?&#^_\-+]+$/',
            $token
        ) === 1;
    }
    

    /**
     * Fetch all tokens where display = 'Y'
     * Returns an array of associative arrays (rows) or empty array.
     */
    public function getAllTokensWithDisplayY() {
        try {
            $query = "SELECT srno, bill_id, bill_year, token_id, token_year, token_no, date_of_voucher, ppo, voucher_no, date_of_payment, display, create_modify, userid
                      FROM token_details
                      WHERE display = 'Y'
                      ORDER BY token_year DESC, token_id DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($rows === false) {
                return array();
            }
            return $rows;
        } catch (PDOException $e) {
            return array();
        }
    }

    /**
     * Soft-delete token by srno (sets display = 'N')
     * Returns true on success, false on failure.
     */
    public function deleteToken($id) {
        try {
            $query = "UPDATE token_details SET display = 'N', create_modify = NOW() WHERE srno = :id";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute(array(':id' => $id));
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Hard delete (permanent) if you ever need it.
     * NOT used by default — call explicitly.
     */
    public function hardDeleteToken($id) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM token_details WHERE srno = :id");
            return $stmt->execute(array(':id' => $id));
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Fetch tokens between given date range where display = 'Y'
     */
    public function getTokensByDateRange($from, $to) {
        try {
            $query = "SELECT srno, bill_id, bill_year, token_id, token_year, token_no, 
                             date_of_voucher, ppo, voucher_no, date_of_payment, display, create_modify, userid
                      FROM token_details
                      WHERE display = 'Y'
                        AND date_of_voucher BETWEEN :from AND :to
                      ORDER BY date_of_voucher DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute(array(':from' => $from, ':to' => $to));
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return $rows ? $rows : array();
        } catch (PDOException $e) {
            return array();
        }
    }

}
?>