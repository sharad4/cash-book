<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once dirname(__FILE__) . '/../fpdf/fpdf.php'; 
require_once 'get_cashbook_data.php';  

// Fetch POST dates
$from_date = $_POST['from_date'];
$to_date   = $_POST['to_date'];

// Get data
$cashBook = new CashBookModel();
$data = $cashBook->getCashBook($from_date, $to_date);

$receipts = $data['receipts'];
$expenditures = $data['expenditures'];

class PDF extends FPDF {
    var $widths;
    var $aligns;

    function SetWidths($w) { $this->widths = $w; }
    function SetAligns($a) { $this->aligns = $a; }

    // Count number of lines a MultiCell will take
    function NbLines($w, $txt) {
        $cw = $this->CurrentFont['cw'];
        if ($w == 0) $w = $this->w - $this->rMargin - $this->x;
        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $s = str_replace("\r", '', $txt);
        $nb = strlen($s);
        if ($nb > 0 && $s[$nb - 1] == "\n") $nb--;
        $sep = -1;
        $i = 0; $j = 0; $l = 0; $nl = 1;
        while ($i < $nb) {
            $c = $s[$i];
            if ($c == "\n") { $i++; $sep = -1; $j = $i; $l = 0; $nl++; continue; }
            if ($c == ' ') $sep = $i;
            if (!isset($cw[$c])) $cw[$c] = 0;
            $l += $cw[$c];
            if ($l > $wmax) {
                if ($sep == -1) {
                    if ($i == $j) $i++;
                } else $i = $sep + 1;
                $sep = -1; $j = $i; $l = 0; $nl++;
            } else $i++;
        }
        return $nl;
    }

    function CheckPageBreak($h) {
        if ($this->GetY() + $h > $this->PageBreakTrigger) {
            $this->AddPage($this->CurOrientation);
        }
    }
}

// Create table function
function createTable($pdf, $title, $columns, $rows, $isReceipt = true, $maxRows) {
    $headers = is_array($columns) && isset($columns[0]) ? $columns[0] : array();

    $widths = array(25, 12, 22, 60, 18, 12, 14, 12, 18, 12, 18, 12, 14, 12, 20);
    $pdf->SetFont('Arial','B',12);
    $pdf->AddPage();
    $pdf->Cell(0,10,$title,0,1,'C');
    $pdf->Ln(2);

    $lineHeight = 5;
    $subHeaderHeight = $lineHeight;

    // Build header labels
    if (count($headers) < ($isReceipt ? 10 : 9)) {
        if ($isReceipt) {
            $headers = array(
                'Date','Sr No.','Token No.','Particulars',
                'Pay and allowance drawn with pay','T.A',
                'Out of Permanent Advance','Amounts drawn on abstract or detailed bills',
                'Misc','Total'
            );
        } else {
            $headers = array(
                'Date of Expenditure','Sr No.','Particulars of Expenditure',
                'Pay and allowance drawn with pay','T.A',
                'Out of Permanent Advance','Amounts drawn on abstract or detailed bills',
                'Misc','Total'
            );
        }
    }

    // Helper to compute the cell width for header position
    $getHeaderWidth = function($idx) use ($widths, $isReceipt) {
        if ($isReceipt) {
            // Receipt: 10 headers
            if ($idx == 0) return $widths[0];
            if ($idx == 1) return $widths[1];
            if ($idx == 2) return $widths[2];
            if ($idx == 3) return $widths[3];
            if ($idx >= 4 && $idx <= 8) {
                $start = 4 + ($idx - 4) * 2;
                return $widths[$start] + $widths[$start + 1];
            }
            if ($idx == 9) return $widths[14];
        } else {
            // Expenditure: 9 headers (no Token No)
            if ($idx == 0) return $widths[0];
            if ($idx == 1) return $widths[1];
            if ($idx == 2) return $widths[2] + $widths[3];
            if ($idx >= 3 && $idx <= 7) {
                $start = 4 + ($idx - 3) * 2;
                return $widths[$start] + $widths[$start + 1];
            }
            if ($idx == 8) return $widths[14];
        }
        return 50;
    };

    $pdf->SetFont('Arial','B',8);
    $pdf->SetFillColor(52,73,94);
    $pdf->SetTextColor(255,255,255);

    // Calculate header height with correct header count
    $maxHeaderLines = 1;
    $headerCount = $isReceipt ? 10 : 9;
    for ($i = 0; $i < $headerCount; $i++) {
        $w = $getHeaderWidth($i);
        $n = $pdf->NbLines($w, $headers[$i]);
        if ($n > $maxHeaderLines) $maxHeaderLines = $n;
    }
    $header1Height = $maxHeaderLines * $lineHeight;
    $totalHeaderHeight = $header1Height + $subHeaderHeight;

    // Draw header row 1
    $startX = $pdf->GetX();
    $startY = $pdf->GetY();
    $pdf->SetFont('Arial','B',8);
    $pdf->SetFillColor(52,73,94);
    $pdf->SetTextColor(255,255,255);

    for ($i = 0; $i < $headerCount; $i++) {
        $w = $getHeaderWidth($i);
        $x = $pdf->GetX();
        $y = $pdf->GetY();
        
        $pdf->Rect($x, $y, $w, $header1Height, 'DF'); 
        
        $nlines = $pdf->NbLines($w, $headers[$i]);
        $dy = ($header1Height - $nlines * $lineHeight) / 2;
        
        $pdf->SetXY($x, $y + $dy);
        $pdf->MultiCell($w, $lineHeight, $headers[$i], 0, 'C');
        
        $pdf->SetXY($x + $w, $y);
    }

    // Second header row (Rs/Ps)
    $pdf->SetXY($startX, $startY + $header1Height);
    $pdf->SetFont('Arial','B',8);
    $pdf->SetFillColor(200,200,200);
    $pdf->SetTextColor(0,0,0);

    // First columns are empty in subrow
    $subCells = array();
    if ($isReceipt) {
        $subCells[] = ''; 
        $subCells[] = ''; 
        $subCells[] = ''; 
        $subCells[] = ''; 
    } else {
        $subCells[] = ''; 
        $subCells[] = ''; 
        $subCells[] = ''; 
    }

    // Five groups with Rs/Ps pairs
    for ($g = 0; $g < 5; $g++) {
        $subCells[] = 'Rs';
        $subCells[] = 'Ps';
    }
    $subCells[] = '';

    // Adjust subWidths for expenditure (skip token column)
    if ($isReceipt) {
        $subWidths = array(
            $widths[0], $widths[1], $widths[2], $widths[3],
            $widths[4], $widths[5], $widths[6], $widths[7],
            $widths[8], $widths[9], $widths[10], $widths[11],
            $widths[12], $widths[13], $widths[14]
        );
    } else {
        // For expenditure: skip token column (index 2), combine widths[2] and widths[3] for particulars
        $subWidths = array(
            $widths[0], $widths[1], 
            $widths[2] + $widths[3], 
            $widths[4], $widths[5], $widths[6], $widths[7],
            $widths[8], $widths[9], $widths[10], $widths[11],
            $widths[12], $widths[13], $widths[14]
        );
    }

    for ($i = 0; $i < count($subCells); $i++) {
        $x = $pdf->GetX();
        $y = $pdf->GetY();
        $pdf->Rect($x, $y, $subWidths[$i], $subHeaderHeight, 'DF');
        $pdf->SetXY($x, $y + ($subHeaderHeight - $lineHeight) / 2);
        $pdf->MultiCell($subWidths[$i], $lineHeight, $subCells[$i], 0, 'C');
        $pdf->SetXY($x + $subWidths[$i], $y);
    }

    $pdf->SetXY($startX, $startY + $totalHeaderHeight);

    // Data rows
    $pdf->SetFont('Arial','',8);
    $grandTotal = 0;
   
    if ($maxRows && count($rows) < $maxRows) {
        $needed = $maxRows - count($rows);
        for ($i=0; $i<$needed; $i++) {
            $rows[] = array();
        }
    }
    
    $serialCounter = 0; 
    foreach ($rows as $index => $row) {
        // $srNo = $index + 1;
        $date = $isReceipt ? (isset($row['receipt_date']) ? $row['receipt_date'] : '') : (isset($row['exp_date']) ? $row['exp_date'] : '');
        $token = $isReceipt ? (isset($row['token_no']) ? $row['token_no'] : '') : '';
        $part = isset($row['particulars']) ? $row['particulars'] : '';

        $payAmt      = floatval(isset($row['pay_amt']) ? $row['pay_amt'] : 0);
        $taAmt       = floatval(isset($row['ta_amt']) ? $row['ta_amt'] : 0);
        $permAmt     = floatval(isset($row['permanent_amt']) ? $row['permanent_amt'] : 0);
        $abstractAmt = floatval(isset($row['abstract_amt']) ? $row['abstract_amt'] : 0);
        $miscAmt     = floatval(isset($row['misc_amt']) ? $row['misc_amt'] : 0);

        $payRs = floor($payAmt); $payPs = round(($payAmt - $payRs) * 100);
        $taRs  = floor($taAmt);  $taPs  = round(($taAmt - $taRs) * 100);
        $permRs= floor($permAmt);$permPs= round(($permAmt - $permRs) * 100);
        $absRs = floor($abstractAmt); $absPs = round(($abstractAmt - $absRs) * 100);
        $miscRs= floor($miscAmt); $miscPs = round(($miscAmt - $miscRs) * 100);

        $totalAmt = $payAmt + $taAmt + $permAmt + $abstractAmt + $miscAmt;
        $grandTotal += $totalAmt;

        $srNo = '';
        if ($date || $token || $part || $payAmt > 0 || $taAmt > 0 || $permAmt > 0 || $abstractAmt > 0 || $miscAmt > 0) {
            $serialCounter++; 
            $srNo = $serialCounter;
        }

        // Prepare cells based on table type
        $cells = array();
        
        if ($isReceipt) {
            $cells[] = $date;
            $cells[] = $srNo;
            $cells[] = $token;
            $cells[] = $part;
        } else {
            $cells[] = $date;
            $cells[] = $srNo;
            $cells[] = $part;
        }

        // Show empty string if value is zero
        $cells[] = $payAmt > 0 ? number_format($payRs, 0, '.', '') : '';
        $cells[] = $payAmt > 0 ? str_pad($payPs, 2, '0', STR_PAD_LEFT) : '';
        $cells[] = $taAmt > 0 ? number_format($taRs, 0, '.', '') : '';
        $cells[] = $taAmt > 0 ? str_pad($taPs, 2, '0', STR_PAD_LEFT) : '';
        $cells[] = $permAmt > 0 ? number_format($permRs, 0, '.', '') : '';
        $cells[] = $permAmt > 0 ? str_pad($permPs, 2, '0', STR_PAD_LEFT) : '';
        $cells[] = $abstractAmt > 0 ? number_format($absRs, 0, '.', '') : '';
        $cells[] = $abstractAmt > 0 ? str_pad($absPs, 2, '0', STR_PAD_LEFT) : '';
        $cells[] = $miscAmt > 0 ? number_format($miscRs, 0, '.', '') : '';
        $cells[] = $miscAmt > 0 ? str_pad($miscPs, 2, '0', STR_PAD_LEFT) : '';
        $cells[] = $totalAmt > 0 ? number_format($totalAmt, 2) : '';


        // Calculate row height
        $maxLines = 1;
        for ($i = 0; $i < count($cells); $i++) {
            $n = $pdf->NbLines($subWidths[$i], (string)$cells[$i]);
            if ($n > $maxLines) $maxLines = $n;
        }
        $rowHeight = $maxLines * $lineHeight;

        $pdf->CheckPageBreak($rowHeight + 2);

        // Draw cells
        for ($i = 0; $i < count($cells); $i++) {
            $x = $pdf->GetX();
            $y = $pdf->GetY();
            $w = $subWidths[$i];
            
            $pdf->Rect($x, $y, $w, $rowHeight);
            
            $align = 'L';
            if ($i == 0 || ($isReceipt && $i == 2)) $align = 'C';
            if ($i == 1) $align = 'C';
            if ($i >= ($isReceipt ? 4 : 3) && $i <= (count($cells)-2)) $align = 'R'; 
            if ($i == (count($cells)-1)) $align = 'R';

            $pdf->SetXY($x + 1, $y + 1); 
            $pdf->MultiCell($w - 2, $lineHeight, (string)$cells[$i], 0, $align);
            $pdf->SetXY($x + $w, $y);
        }
        // $srNo = '';
        $pdf->Ln($rowHeight);
    }

    // Grand total row
    $pdf->SetFont('Arial','B',9);
    
    $sumLeft = 0;
    for ($i = 0; $i < count($subWidths)-1; $i++) {
        $sumLeft += $subWidths[$i];
    }
    $pdf->Cell($sumLeft, 8, 'Grand Total', 1, 0, 'R');
    $pdf->Cell($subWidths[count($subWidths)-1], 8, number_format($grandTotal, 2), 1, 0, 'R');
    //exit;
    $pdf->Ln(12);
}

$pdf = new PDF('L', 'mm', 'A4');
$pdf->SetFont('Arial', '', 9);

$maxRows = max(count($receipts), count($expenditures));

if (!empty($receipts)) {
    $columns = array(array(
        'Date','Sr No.','Token No.','Particulars',
        'Pay and allowance drawn with pay','T.A',
        'Out of Permanent Advance','Amounts drawn on abstract or detailed bills',
        'Misc','Total'
    ));
   
    createTable($pdf, 'Receipts', $columns, $receipts, true, $maxRows);
}

// call for expenditures
if (!empty($expenditures)) {
    $columns = array(array(
        'Date of Expenditure','Sr No.','Particulars of Expenditure',
        'Pay and allowance drawn with pay','T.A',
        'Out of Permanent Advance','Amounts drawn on abstract or detailed bills',
        'Misc','Total'
    ));
    createTable($pdf, 'Expenditure', $columns, $expenditures, false, $maxRows);
}

// output PDF in new tab/browser
$pdf->Output('D', 'cashbook_reports.pdf');