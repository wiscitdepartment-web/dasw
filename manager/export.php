<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_monitor();
ensure_absent_backfill();
[$from, $to, $dates] = request_date_range(31);
$departmentId = (int) ($_GET['department_id'] ?? 0);

header('Content-Type: text/csv; charset=utf-8');
$filename = $from === $to
    ? 'dasw-attendance-' . $from . '.csv'
    : 'dasw-attendance-' . $from . '-to-' . $to . '.csv';
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Date', 'Staff', 'Department', 'Attendance', 'Note', 'Advance Submitted At']);

// The backfill above covers the last 120 days; only older dates need filling one by one.
$backfillFloor = now_dt()->modify('-120 days')->format('Y-m-d');
foreach ($dates as $date) {
    if ($date < $backfillFloor) {
        ensure_absent_for_date($date);
    }
}

$staffSql = "SELECT u.id, u.name, d.name AS department_name, COALESCE(u.joined_on, DATE(u.created_at)) AS joined_on
             FROM users u
             LEFT JOIN departments d ON d.id = u.department_id
             WHERE u.role = 'staff' AND u.active = 1";
$params = [];
if ($departmentId > 0) {
    $staffSql .= ' AND u.department_id = ?';
    $params[] = $departmentId;
}
$staffSql .= ' ORDER BY d.name IS NULL, d.name, u.name';
$staffStmt = db()->prepare($staffSql);
$staffStmt->execute($params);
$staff = $staffStmt->fetchAll();

$attendance = [];
$advanceAt = [];
if ($staff) {
    $ids = array_map(static fn($s) => (int) $s['id'], $staff);
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $att = db()->prepare("SELECT user_id, attendance_date, status, note FROM attendance WHERE attendance_date BETWEEN ? AND ? AND user_id IN ($ph)");
    $att->execute(array_merge([$from, $to], $ids));
    foreach ($att->fetchAll() as $r) {
        $attendance[(int) $r['user_id']][(string) $r['attendance_date']] = $r;
    }
    $adv = db()->prepare("SELECT user_id, report_date, submitted_at FROM reports WHERE type = 'advance' AND report_date BETWEEN ? AND ? AND user_id IN ($ph)");
    $adv->execute(array_merge([$from, $to], $ids));
    foreach ($adv->fetchAll() as $r) {
        $advanceAt[(int) $r['user_id']][(string) $r['report_date']] = (string) $r['submitted_at'];
    }
}

foreach ($dates as $date) {
    $workingDay = is_working_day($date);
    foreach ($staff as $row) {
        $uid = (int) $row['id'];
        $a = $attendance[$uid][$date] ?? null;
        $status = $a['status'] ?? null;
        if ($status === null) {
            $status = match (true) {
                $date < (string) $row['joined_on'] => 'not_started',
                !$workingDay => 'day_off',
                $date === (string) $row['joined_on'] => 'first_day',
                default => 'pending',
            };
        }
        fputcsv($out, [
            $date,
            $row['name'],
            $row['department_name'] ?? '',
            $status,
            $a['note'] ?? '',
            $advanceAt[$uid][$date] ?? '',
        ]);
    }
}

fclose($out);
exit;
