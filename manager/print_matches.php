<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

require_manager();
flash('info', 'Match reports are not part of this system (Advance only).');
redirect('dashboard.php');
