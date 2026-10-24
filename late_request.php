<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

require_login();
flash('info', 'Late requests are not available. Miss the Advance deadline and you are marked Absent.');
redirect('dashboard.php');
