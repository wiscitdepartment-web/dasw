<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

require_manager();
flash('info', 'Late requests are not available.');
redirect('dashboard.php');
