<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_manager();
[$from, $to, $dates] = request_date_range(31);
$departmentId = (int) ($_GET['department_id'] ?? 0);

header('Content-Type: text/csv; charset=utf-8');
$filename = $from === $to
    ? 'dasw-attendance-' . $from . '.csv'
    : 'dasw-attendance-' . $from . '-to-' . $to . '.csv';
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Date', 'Staff', 'Department', 'Attendance', 'Note', 'Advance Submitted At', 'Daily SOW Submitted At']);

foreach ($dates as $date) {
    ensure_absent_for_date($date);

    $sql = "SELECT u.name, d.name AS department_name,
                   a.status AS attendance_status,
                   a.note AS attendance_note,
                   ra.submitted_at AS advance_at,
                   rx.submitted_at AS actual_at
            FROM users u
            LEFT JOIN departments d ON d.id = u.department_id
            LEFT JOIN attendance a ON a.user_id = u.id AND a.attendance_date = ?
            LEFT JOIN reports ra ON ra.user_id = u.id AND ra.report_date = ? AND ra.type = 'advance'
            LEFT JOIN reports rx ON rx.user_id = u.id AND rx.report_date = ? AND rx.type = 'actual'
            WHERE u.role = 'staff' AND u.active = 1";
    $params = [$date, $date, $date];
    if ($departmentId > 0) {
        $sql .= ' AND u.department_id = ?';
        $params[] = $departmentId;
    }
    $sql .= ' ORDER BY d.name IS NULL, d.name, u.name';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    foreach ($stmt->fetchAll() as $row) {
        fputcsv($out, [
            $date,
            $row['name'],
            $row['department_name'] ?? '',
            $row['attendance_status'] ?? 'pending',
            $row['attendance_note'] ?? '',
            $row['advance_at'] ?? '',
            $row['actual_at'] ?? '',
        ]);
    }
}

fclose($out);
exit;
