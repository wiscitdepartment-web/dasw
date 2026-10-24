<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$src = dirname(__DIR__) . '/report.xlsx';
$destDir = dirname(__DIR__) . '/templates';
$dest = $destDir . '/qf_hr_061.xlsx';

if (!is_dir($destDir)) {
    mkdir($destDir, 0777, true);
}
copy($src, $dest);

$ss = IOFactory::load($dest);
$s = $ss->getActiveSheet();
$s->setTitle('Form');
foreach (['D10', 'I10', 'D11', 'I11', 'P10', 'U10', 'P11', 'U11'] as $c) {
    $s->setCellValue($c, '');
}
// Clear any leftover task sample data in task cells
foreach ([15, 16, 17, 18, 22, 23, 24, 25] as $r) {
    foreach (['E', 'H', 'I', 'J', 'Q', 'T', 'U', 'V'] as $col) {
        $s->setCellValue($col . $r, '');
    }
}

$w = new Xlsx($ss);
$w->save($dest);
echo "OK: {$dest}\n";
