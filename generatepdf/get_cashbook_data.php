<?php
require_once __DIR__ . '/../config/db.php';

class CashBookModel {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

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

}
?>
