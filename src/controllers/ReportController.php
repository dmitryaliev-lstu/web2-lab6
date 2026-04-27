<?php

require_once __DIR__ . '/../models/Order.php';

class ReportController {
    
    private Order $orderModel;

    public function __construct() {
        $this->orderModel = new Order();
    }

    private function requireAdmin(): void {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            header("Location: /");
            exit();
        }
    }

    private function getFilteredData(): array {
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';
        return $this->orderModel->getReportData($dateFrom, $dateTo);
    }

    private function getPeriodText(): string {
        $range = $this->orderModel->getOrderDateRange();
        
        $fromRaw = !empty($_GET['date_from']) ? $_GET['date_from'] : $range['min'];
        $toRaw = !empty($_GET['date_to']) ? $_GET['date_to'] : $range['max'];

        if ($fromRaw > $toRaw) {
            $temp = $fromRaw;
            $fromRaw = $toRaw;
            $toRaw = $temp;
        }

        $from = date('d.m.Y', strtotime($fromRaw));
        $to = date('d.m.Y', strtotime($toRaw));
        
        return "Период: с $from по $to";
    }

    public function downloadCsv(): void {
        $this->requireAdmin();
        $data = $this->getFilteredData();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="report_' . date('Y-m-d') . '.csv"');

        $output = fopen('php://output', 'w');
        fputs($output, "\xEF\xBB\xBF");

        fputcsv($output, ['ОТЧЕТ ПО ПРОДАЖАМ РЕСТОРАНА'], ';');
        fputcsv($output, [$this->getPeriodText()], ';');
        fputcsv($output, ['Сформировал: ' . $_SESSION['full_name']], ';');
        fputcsv($output, [], ';');

        fputcsv($output, ['Дата', 'Клиент', 'Блюдо', 'Повар', 'Кол-во', 'Сумма (руб.)', 'Статус'], ';');

        $totalRevenue = 0; $totalPortions = 0;
        foreach ($data as $row) {
            fputcsv($output, [$row['order_date'], $row['client_name'], $row['dish'], $row['chef'], $row['quantity'], $row['total_price'], $row['status']], ';');
            if ($row['status'] !== 'Отменен') { $totalRevenue += $row['total_price']; $totalPortions += $row['quantity']; }
        }
        fputcsv($output, [], ';');
        fputcsv($output, ['ИТОГО:', '', '', '', $totalPortions . ' шт.', $totalRevenue . ' руб.', ''], ';');
        fclose($output);
        exit();
    }

    public function downloadExcel(): void {
        $this->requireAdmin();
        $data = $this->getFilteredData();

        header("Content-Type: application/vnd.ms-excel; charset=utf-8");
        header("Content-Disposition: attachment; filename=\"report_" . date('Y-m-d') . ".xls\"");

        echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="utf-8"></head><body>';
        echo '<h2>Отчет по продажам ресторана</h2>';
        echo '<p><b>' . $this->getPeriodText() . '</b><br>';
        echo 'Сформировал: ' . $_SESSION['full_name'] . '</p>';
        
        echo '<table border="1">';
        echo '<tr style="background-color: #007bff; color: white;"><th>Дата</th><th>Клиент</th><th>Блюдо</th><th>Повар</th><th>Кол-во</th><th>Сумма (руб.)</th><th>Статус</th></tr>';

        $totalRevenue = 0; $totalPortions = 0;
        foreach ($data as $row) {
            $color = ($row['status'] === 'Отменен') ? '#f8d7da' : '#ffffff';
            echo "<tr style='background-color: {$color};'><td>{$row['order_date']}</td><td>{$row['client_name']}</td><td>{$row['dish']}</td><td>{$row['chef']}</td><td>{$row['quantity']}</td><td>{$row['total_price']}</td><td>{$row['status']}</td></tr>";
            if ($row['status'] !== 'Отменен') { $totalRevenue += $row['total_price']; $totalPortions += $row['quantity']; }
        }
        echo "<tr><td colspan='4' style='text-align:right; font-weight:bold;'>ИТОГО ПРОДАНО:</td><td style='font-weight:bold;'>{$totalPortions} шт.</td><td style='font-weight:bold;'>{$totalRevenue} руб.</td><td></td></tr></table></body></html>";
        exit();
    }

    public function downloadPdf(): void {
        $this->requireAdmin();
        $data = $this->getFilteredData();

        require_once __DIR__ . '/../core/tfpdf.php';

        $pdf = new tFPDF('L', 'mm', 'A4');
        $pdf->AddPage();
        
        $pdf->AddFont('DejaVu','','DejaVuSans.ttf',true);
        $pdf->SetFont('DejaVu','',16);

        $pdf->Cell(0, 10, 'Отчет по продажам ресторана', 0, 1, 'C');
        
        $pdf->SetFont('DejaVu','',11);
        $pdf->Cell(0, 7, $this->getPeriodText(), 0, 1, 'C');
        $pdf->Cell(0, 7, 'Сформировал: ' . $_SESSION['full_name'], 0, 1, 'C');
        $pdf->Ln(5);

        $pdf->SetFont('DejaVu','',10);
        $pdf->Cell(35, 8, 'Дата', 1, 0, 'C');
        $pdf->Cell(50, 8, 'Клиент', 1, 0, 'C');
        $pdf->Cell(70, 8, 'Блюдо', 1, 0, 'C');
        $pdf->Cell(45, 8, 'Повар', 1, 0, 'C');
        $pdf->Cell(20, 8, 'Кол.', 1, 0, 'C');
        $pdf->Cell(25, 8, 'Сумма', 1, 0, 'C');
        $pdf->Cell(30, 8, 'Статус', 1, 0, 'C');
        $pdf->Ln();

        $pdf->SetFont('DejaVu','',9);
        $totalRevenue = 0; $totalPortions = 0;

        foreach ($data as $row) {
            $pdf->Cell(35, 8, $row['order_date'], 1);
            $pdf->Cell(50, 8, mb_substr($row['client_name'], 0, 25), 1);
            $pdf->Cell(70, 8, mb_substr($row['dish'], 0, 35), 1); 
            $pdf->Cell(45, 8, mb_substr($row['chef'], 0, 20), 1);
            $pdf->Cell(20, 8, $row['quantity'], 1, 0, 'C');
            $pdf->Cell(25, 8, $row['total_price'] . ' р.', 1);
            $pdf->Cell(30, 8, $row['status'], 1);
            $pdf->Ln();

            if ($row['status'] !== 'Отменен') {
                $totalRevenue += $row['total_price'];
                $totalPortions += $row['quantity'];
            }
        }

        $pdf->Ln(10);
        $pdf->SetFont('DejaVu','',12);
        $pdf->Cell(0, 8, "ИТОГО ПРОДАНО ПОРЦИЙ: {$totalPortions} шт.    ", 0, 1, 'R');
        $pdf->Cell(0, 8, "ОБЩАЯ ВЫРУЧКА: {$totalRevenue} руб.    ", 0, 1, 'R');

        $pdf->Output('D', 'report_' . date('Y-m-d') . '.pdf');
        exit();
    }
}