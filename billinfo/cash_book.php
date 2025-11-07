<?php

$pageTitle = "Cash book";
include '../includes/header.php';

require_once dirname(__FILE__) . "/../includes/session.php";
require_once dirname(__FILE__) . "/../includes/function.php";
require_once dirname(__FILE__) . "/../includes/BillManager.php";

checkRole(array('1', '2'));

$message = "";

$billManager = new BillManager();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search_cashbook'])) {
    $from_date = isset($_POST['from_date']) ? trim($_POST['from_date']) : '';
    $to_date   = isset($_POST['to_date']) ? trim($_POST['to_date']) : date('Y-m-d');

    $cashbook = $billManager->getCashBook($from_date, $to_date);

    $receipts = $cashbook['receipts'];
    $expenditures = $cashbook['expenditures'];
}
?>

<div class="dashboard">
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <header>
            <h3>Cash Book</h3>
        </header>

        <?php echo $message; ?>

        <form method="POST" class="user-form">
            <div class="from-group">
                <label for="from_date">Cash Book From Date <span style="color:red;">*</span></label>
                <input type="date" name="from_date" id="from_date"
                    value="<?php echo isset($from_date) ? htmlspecialchars($from_date) : ''; ?>" required>
            </div>
            <br>
            <div class="from-group">
                <label for="to_date">To Date</label>
                <input type="date" name="to_date" id="to_date"
                    value="<?php echo isset($to_date) ? htmlspecialchars($to_date) : date('Y-m-d'); ?>">
            </div>

            <button type="submit" name="search_cashbook" class="btn">Search</button>
        </form>


        <!-- Download PDF Button -->
        <?php if (!empty($expenditures) && !empty($receipts)): ?>
            <div id="pdf-content">
                <div class="table-content">
                <header class="report-header">
                        <h3>Receipt & Expenditure Reports</h3>
                            <form method="post" action="../generatepdf/generate_fpdf.php" target="_blank">
                                <input type="hidden" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>">
                                <input type="hidden" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>">
                                <button type="submit" name="download_pdf" class="btn" style="margin:20px 0; width:200px;">
                                    Download PDF
                                </button>
                            </form>
                    </header>

                    <!-- Flex container -->
                    <div class="users-table" style="display: flex; gap: 20px; flex-wrap: wrap;">
                        <?php if (!empty($receipts)): ?>

                        <!-- <div class="table-container" style="overflow-x: auto; width: 100%; max-width: 1000px; flex: 1;"> -->
                        <div class="table-container">
                            <header>
                                <h3>Receipts</h3>
                            </header>
                            <table cellspacing="0" cellpadding="5"
                                style="border-collapse: collapse; width: 100%;">
                                <thead>
                                    <tr>
                                        <!-- <th rowspan="2">Bill Date</th> -->
                                        <th rowspan="2">Sr No.</th>
                                        <th rowspan="2">Token Year</th>
                                        <th rowspan="2">Token No.</th>
                                        <th rowspan="2">Particulars of Receipts</th>
                                        <th colspan="2">Pay and allowance drawn with pay</th>
                                        <th colspan="2">T.A</th>
                                        <th colspan="2">Out of Permanent Advance</th>
                                        <th colspan="2">Amounts drawn on abstract or detailed bills</th>
                                        <th colspan="2">Misc</th>
                                        <!-- <th rowspan="2">Expenditure Date</th> -->
                                        <th rowspan="2">Total</th>
                                    </tr>
                                    <tr>
                                        <th>Rs</th>
                                        <th>Paisa</th>
                                        <th>Rs</th>
                                        <th>Paisa</th>
                                        <th>Rs</th>
                                        <th>Paisa</th>
                                        <th>Rs</th>
                                        <th>Paisa</th>
                                        <th>Rs</th>
                                        <th>Paisa</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                        $grandTotal = 0;
                                        foreach ($receipts as $index => $row):

                                            $payAmt  = floatval($row['pay_amt']);
                                            $payRs   = floor($payAmt);
                                            $payPs   = round(($payAmt - $payRs) * 100);

                                            $taAmt   = floatval($row['ta_amt']);
                                            $taRs    = floor($taAmt);
                                            $taPs    = round(($taAmt - $taRs) * 100);

                                            $permAmt = floatval($row['permanent_amt']);
                                            $permRs  = floor($permAmt);
                                            $permPs  = round(($permAmt - $permRs) * 100);

                                            $abstractAmt = floatval($row['abstract_amt']);
                                            $abstractRs  = floor($abstractAmt);
                                            $abstractPs  = round(($abstractAmt - $abstractRs) * 100);

                                            $miscAmt = floatval($row['misc_amt']);
                                            $miscRs  = floor($miscAmt);
                                            $miscPs  = round(($miscAmt - $miscRs) * 100);

                                            $totalAmt = $payAmt + $taAmt + $permAmt + $abstractAmt + $miscAmt;
                                            $grandTotal += $totalAmt;
                                    ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td><?php echo htmlspecialchars($row['receipt_date']); ?></td>
                                            <td><?php echo htmlspecialchars($row['token_no']); ?></td>
                                            <td><?php echo htmlspecialchars($row['particulars']); ?></td>

                                            <td><?php echo $payRs; ?></td>
                                            <td><?php echo str_pad($payPs, 2, "0", STR_PAD_LEFT); ?></td>
                                            <td><?php echo $taRs; ?></td>
                                            <td><?php echo str_pad($taPs, 2, "0", STR_PAD_LEFT); ?></td>
                                            <td><?php echo $permRs; ?></td>
                                            <td><?php echo str_pad($permPs, 2, "0", STR_PAD_LEFT); ?></td>
                                            <td><?php echo $abstractRs; ?></td>
                                            <td><?php echo str_pad($abstractPs, 2, "0", STR_PAD_LEFT); ?></td>
                                            <td><?php echo $miscRs; ?></td>
                                            <td><?php echo str_pad($miscPs, 2, "0", STR_PAD_LEFT); ?></td>

                                            <!-- <td><?php //echo date('d-m-Y', strtotime($row['date_of_expenditure'])); ?></td> -->
                                            <td><?php echo number_format($totalAmt, 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="14" style="text-align:right;">Grand Total</th>
                                        <th><?php echo number_format($grandTotal, 2); ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($expenditures)): ?>
                    

                        <!-- <div class="table-container" style="overflow-x: auto; width: 100%; max-width: 1000px; flex: 1;"> -->
                        <div class="table-container">
                            <header>
                                <h3>Expenditure</h3>
                            </header>
                            <table cellspacing="0" cellpadding="5"
                                style="border-collapse: collapse; width: 100%;">
                                <thead>
                                    <tr>
                                        <th rowspan="2">Date of Expenditure</th>
                                        <th rowspan="2">Sr No.</th>
                                        <!-- <th rowspan="2">Token Year</th> -->
                                        <!-- <th rowspan="2">Token No.</th> -->
                                        <th rowspan="2">Particulars of Expenditure</th>
                                        <th colspan="2">Pay and allowance drawn with pay</th>
                                        <th colspan="2">T.A</th>
                                        <th colspan="2">Out of Permanent Advance</th>
                                        <th colspan="2">Amounts drawn on abstract or detailed bills</th>
                                        <th colspan="2">Misc</th>
                                        <!-- <th rowspan="2">Expenditure Date</th> -->
                                        <th rowspan="2">Total</th>
                                    </tr>
                                    <tr>
                                        <th>Rs</th>
                                        <th>Paisa</th>
                                        <th>Rs</th>
                                        <th>Paisa</th>
                                        <th>Rs</th>
                                        <th>Paisa</th>
                                        <th>Rs</th>
                                        <th>Paisa</th>
                                        <th>Rs</th>
                                        <th>Paisa</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 

                                        $receiptCount = !empty($receipts) ? count($receipts) : 0;
                                        $expenditureCount = !empty($expenditures) ? count($expenditures) : 0;
                                        $maxCount = max($receiptCount, $expenditureCount);


                                        $grandTotal = 0;
                                        foreach ($expenditures as $index => $row):

                                            $payAmt  = floatval($row['pay_amt']);
                                            $payRs   = floor($payAmt);
                                            $payPs   = round(($payAmt - $payRs) * 100);

                                            $taAmt   = floatval($row['ta_amt']);
                                            $taRs    = floor($taAmt);
                                            $taPs    = round(($taAmt - $taRs) * 100);

                                            $permAmt = floatval($row['permanent_amt']);
                                            $permRs  = floor($permAmt);
                                            $permPs  = round(($permAmt - $permRs) * 100);

                                            $abstractAmt = floatval($row['abstract_amt']);
                                            $abstractRs  = floor($abstractAmt);
                                            $abstractPs  = round(($abstractAmt - $abstractRs) * 100);

                                            $miscAmt = floatval($row['misc_amt']);
                                            $miscRs  = floor($miscAmt);
                                            $miscPs  = round(($miscAmt - $miscRs) * 100);

                                            $totalAmt = $payAmt + $taAmt + $permAmt + $abstractAmt + $miscAmt;
                                            $grandTotal += $totalAmt;
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['exp_date']); ?></td>
                                            <td><?php echo $index + 1; ?></td>
                                            <!-- <td><?php //echo htmlspecialchars($row['token_no']); ?></td> -->
                                            <td><?php echo htmlspecialchars($row['particulars']); ?></td>

                                            <td><?php echo $payRs; ?></td>
                                            <td><?php echo str_pad($payPs, 2, "0", STR_PAD_LEFT); ?></td>
                                            <td><?php echo $taRs; ?></td>
                                            <td><?php echo str_pad($taPs, 2, "0", STR_PAD_LEFT); ?></td>
                                            <td><?php echo $permRs; ?></td>
                                            <td><?php echo str_pad($permPs, 2, "0", STR_PAD_LEFT); ?></td>
                                            <td><?php echo $abstractRs; ?></td>
                                            <td><?php echo str_pad($abstractPs, 2, "0", STR_PAD_LEFT); ?></td>
                                            <td><?php echo $miscRs; ?></td>
                                            <td><?php echo str_pad($miscPs, 2, "0", STR_PAD_LEFT); ?></td>

                                            <!-- <td><?php //echo date('d-m-Y', strtotime($row['date_of_expenditure'])); ?></td> -->
                                            <td><?php echo number_format($totalAmt, 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>

                                    <!-- <?php //for ($i = $expenditureCount; $i < $maxCount; $i++): ?>
                                        <tr>
                                            <td>&nbsp;</td>
                                            <td><?php // echo $i + 1; ?></td>
                                            <td>&nbsp;</td> 
                                            <td colspan="11">&nbsp;</td> 
                                            <td>&nbsp;</td> 
                                        </tr>
                                    <?php //endfor; ?> -->
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="13" style="text-align:right;">Grand Total</th>
                                        <th><?php echo number_format($grandTotal, 2); ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php elseif ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search_cashbook'])): ?>
        <div class="error-message">
            No Cashbook Transactions Found.
        </div>
        <?php endif; ?>
    </main>
</div>

<?php include '../includes/footer.php' ?>