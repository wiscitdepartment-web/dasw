<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$user = require_manager();

[$from, $to, $dates] = request_date_range(31);
$departmentId = (int) ($_GET['department_id'] ?? 0);
$q = trim((string) ($_GET['q'] ?? ''));
$singleUserId = (int) ($_GET['user_id'] ?? 0);

$where = ["u.role = 'staff'", 'u.active = 1'];
$params = [];
if ($singleUserId > 0) {
    $where[] = 'u.id = ?';
    $params[] = $singleUserId;
}
if ($departmentId > 0) {
    $where[] = 'u.department_id = ?';
    $params[] = $departmentId;
}
if ($q !== '') {
    $where[] = '(u.name LIKE ? OR u.username LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}
$whereSql = implode(' AND ', $where);

$sql = "SELECT u.id, u.name, d.name AS department_name
        FROM users u
        LEFT JOIN departments d ON d.id = u.department_id
        WHERE $whereSql
        ORDER BY d.name IS NULL, d.name, u.name";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$staffRows = $stmt->fetchAll();

$template = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'qf_hr_061.xlsx';
if (!is_file($template)) {
    // Fallback: original sample in project root
    $template = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'report.xlsx';
}
if (!is_file($template)) {
    http_response_code(500);
    echo 'Form template missing. Upload templates/qf_hr_061.xlsx';
    exit;
}

/** @return array<string,int> app time_slot => Excel row */
function qf_form_slot_rows(): array
{
    return [
        '8:00 - 9:00am' => 15,
        '9:00 - 10:00am' => 16,
        '10:00 - 11am' => 17,
        '11:00 - 12:00nn' => 18,
        '1:00 - 2:00pm' => 22,
        '2:00 - 3:00pm' => 23,
        '3:00 - 4:00pm' => 24,
        '4:00 - 5:00pm' => 25,
    ];
}

function qf_fill_form(Worksheet $sheet, array $staff, string $date, ?array $advance, ?array $actual): void
{
    $name = (string) $staff['name'];
    $dept = (string) ($staff['department_name'] ?? '');
    $position = 'Staff';
    $dateLabel = $date;

    $sheet->setCellValue('D10', $name);
    $sheet->setCellValue('I10', $dateLabel);
    $sheet->setCellValue('D11', $dept);
    $sheet->setCellValue('I11', $position);

    $sheet->setCellValue('P10', $name);
    $sheet->setCellValue('U10', $dateLabel);
    $sheet->setCellValue('P11', $dept);
    $sheet->setCellValue('U11', $position);

    $advMap = [];
    $actMap = [];
    if ($advance) {
        foreach ($advance['rows'] as $row) {
            $advMap[(string) $row['time_slot']] = $row;
        }
    }
    if ($actual) {
        foreach ($actual['rows'] as $row) {
            $actMap[(string) $row['time_slot']] = $row;
        }
    }

    foreach (qf_form_slot_rows() as $slot => $excelRow) {
        $a = $advMap[$slot] ?? null;
        $b = $actMap[$slot] ?? null;
        $sheet->setCellValue('E' . $excelRow, $a['scope_of_work'] ?? '');
        $sheet->setCellValue('H' . $excelRow, $a['qty'] ?? '');
        $sheet->setCellValue('I' . $excelRow, $a['percent'] ?? '');
        $sheet->setCellValue('J' . $excelRow, $a['remarks'] ?? '');
        $sheet->setCellValue('Q' . $excelRow, $b['scope_of_work'] ?? '');
        $sheet->setCellValue('T' . $excelRow, $b['qty'] ?? '');
        $sheet->setCellValue('U' . $excelRow, $b['percent'] ?? '');
        $sheet->setCellValue('V' . $excelRow, $b['remarks'] ?? '');
    }
}

function qf_sheet_title(string $name, string $date, int $index, array &$used): string
{
    $clean = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', '', $name) ?? 'Staff';
    $base = trim(substr($clean, 0, 16) . ' ' . $date);
    if ($base === '') {
        $base = 'Form ' . ($index + 1);
    }
    $title = substr($base, 0, 31);
    $n = 2;
    while (isset($used[$title])) {
        $suffix = ' (' . $n . ')';
        $title = substr($base, 0, 31 - strlen($suffix)) . $suffix;
        $n++;
    }
    $used[$title] = true;
    return $title;
}

$forms = [];
foreach ($dates as $date) {
    foreach ($staffRows as $staff) {
        $forms[] = [
            'staff' => $staff,
            'date' => $date,
            'advance' => fetch_report((int) $staff['id'], $date, 'advance'),
            'actual' => fetch_report((int) $staff['id'], $date, 'actual'),
        ];
    }
}

if (!$forms) {
    http_response_code(404);
    echo 'No staff found for this filter.';
    exit;
}

$out = new Spreadsheet();
$out->removeSheetByIndex(0);
$usedTitles = [];

foreach ($forms as $i => $form) {
    $book = IOFactory::load($template);
    $sheet = $book->getActiveSheet();
    qf_fill_form($sheet, $form['staff'], $form['date'], $form['advance'], $form['actual']);
    $sheet->setTitle(qf_sheet_title((string) $form['staff']['name'], $form['date'], $i, $usedTitles));
    $out->addExternalSheet($sheet);
}

$out->setActiveSheetIndex(0);

$filename = $from === $to
    ? 'dasw-qf-hr-061-' . $from . '.xlsx'
    : 'dasw-qf-hr-061-' . $from . '-to-' . $to . '.xlsx';

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($out);
$writer->save('php://output');
exit;
