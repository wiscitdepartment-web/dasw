<?php

function portal_migrate_erp(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS customers (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(190) NOT NULL,
        contact VARCHAR(120) DEFAULT NULL,
        email VARCHAR(190) DEFAULT NULL,
        phone VARCHAR(40) DEFAULT NULL,
        city VARCHAR(120) DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS vendors (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(190) NOT NULL,
        contact VARCHAR(120) DEFAULT NULL,
        phone VARCHAR(40) DEFAULT NULL,
        category VARCHAR(120) DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS sales_orders (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        ref VARCHAR(40) NOT NULL,
        customer_id INT UNSIGNED NOT NULL,
        project_id INT UNSIGNED DEFAULT NULL,
        title VARCHAR(190) NOT NULL,
        amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        status VARCHAR(32) NOT NULL DEFAULT 'quotation',
        order_date DATE DEFAULT NULL,
        created_by INT UNSIGNED DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_so_ref (ref),
        CONSTRAINT fk_so_customer FOREIGN KEY (customer_id) REFERENCES customers (id),
        CONSTRAINT fk_so_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE SET NULL,
        CONSTRAINT fk_so_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS purchase_orders (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        ref VARCHAR(40) NOT NULL,
        vendor_id INT UNSIGNED NOT NULL,
        items TEXT NOT NULL,
        amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        status VARCHAR(32) NOT NULL DEFAULT 'draft',
        order_date DATE DEFAULT NULL,
        branch_id INT UNSIGNED DEFAULT NULL,
        created_by INT UNSIGNED DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_po_ref (ref),
        CONSTRAINT fk_po_vendor FOREIGN KEY (vendor_id) REFERENCES vendors (id),
        CONSTRAINT fk_po_branch FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE SET NULL,
        CONSTRAINT fk_po_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS work_orders (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        ref VARCHAR(40) NOT NULL,
        project_id INT UNSIGNED DEFAULT NULL,
        title VARCHAR(190) NOT NULL,
        crew VARCHAR(190) DEFAULT NULL,
        status VARCHAR(32) NOT NULL DEFAULT 'queued',
        due_date DATE DEFAULT NULL,
        created_by INT UNSIGNED DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_wo_ref (ref),
        CONSTRAINT fk_wo_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE SET NULL,
        CONSTRAINT fk_wo_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS employees (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT UNSIGNED DEFAULT NULL,
        name VARCHAR(120) NOT NULL,
        email VARCHAR(190) DEFAULT NULL,
        phone VARCHAR(40) DEFAULT NULL,
        job_title VARCHAR(120) DEFAULT NULL,
        department VARCHAR(120) DEFAULT NULL,
        salary DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        hire_date DATE DEFAULT NULL,
        status VARCHAR(32) NOT NULL DEFAULT 'active',
        branch_id INT UNSIGNED DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_emp_user (user_id),
        CONSTRAINT fk_emp_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
        CONSTRAINT fk_emp_branch FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS leave_requests (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        employee_id INT UNSIGNED NOT NULL,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        type VARCHAR(32) NOT NULL DEFAULT 'vacation',
        reason VARCHAR(255) DEFAULT NULL,
        status VARCHAR(32) NOT NULL DEFAULT 'pending',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        CONSTRAINT fk_leave_emp FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS payroll_entries (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        employee_id INT UNSIGNED NOT NULL,
        period VARCHAR(32) NOT NULL,
        basic_pay DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        deductions DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        net_pay DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        status VARCHAR(32) NOT NULL DEFAULT 'draft',
        paid_at DATE DEFAULT NULL,
        created_by INT UNSIGNED DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        CONSTRAINT fk_pay_emp FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE CASCADE,
        CONSTRAINT fk_pay_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS erp_sequences (
        prefix VARCHAR(16) NOT NULL,
        last_no INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (prefix)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS gl_accounts (
        code VARCHAR(16) NOT NULL,
        name VARCHAR(120) NOT NULL,
        type VARCHAR(24) NOT NULL,
        PRIMARY KEY (code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS stock_movements (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        warehouse_id INT UNSIGNED DEFAULT NULL,
        sku VARCHAR(64) DEFAULT NULL,
        item_name VARCHAR(190) NOT NULL,
        qty DECIMAL(12,2) NOT NULL,
        unit_cost DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        movement VARCHAR(16) NOT NULL,
        ref VARCHAR(40) DEFAULT NULL,
        notes VARCHAR(255) DEFAULT NULL,
        created_by INT UNSIGNED DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_stock_ref (ref),
        CONSTRAINT fk_sm_wh FOREIGN KEY (warehouse_id) REFERENCES warehouse (id) ON DELETE SET NULL,
        CONSTRAINT fk_sm_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    portal_ensure_column($pdo, 'invoices', 'sales_order_id', 'INT UNSIGNED DEFAULT NULL');
    portal_ensure_column($pdo, 'invoices', 'posted_ar', 'TINYINT(1) NOT NULL DEFAULT 0');
    portal_ensure_column($pdo, 'invoices', 'posted_cash', 'TINYINT(1) NOT NULL DEFAULT 0');
    portal_ensure_column($pdo, 'sales_orders', 'invoice_id', 'INT UNSIGNED DEFAULT NULL');
    portal_ensure_column($pdo, 'sales_orders', 'vat_amount', 'DECIMAL(14,2) NOT NULL DEFAULT 0.00');
    portal_ensure_column($pdo, 'purchase_orders', 'sku', 'VARCHAR(64) DEFAULT NULL');
    portal_ensure_column($pdo, 'purchase_orders', 'qty', 'DECIMAL(12,2) NOT NULL DEFAULT 1.00');
    portal_ensure_column($pdo, 'purchase_orders', 'unit', 'VARCHAR(24) NOT NULL DEFAULT \'pc\'');
    portal_ensure_column($pdo, 'purchase_orders', 'posted_receive', 'TINYINT(1) NOT NULL DEFAULT 0');
    portal_ensure_column($pdo, 'payroll_entries', 'posted', 'TINYINT(1) NOT NULL DEFAULT 0');
    portal_ensure_column($pdo, 'warehouse', 'unit_cost', 'DECIMAL(14,2) NOT NULL DEFAULT 0.00');
    portal_ensure_column($pdo, 'warehouse', 'reserved_qty', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00');
    portal_ensure_column($pdo, 'disbursements', 'posted', 'TINYINT(1) NOT NULL DEFAULT 0');

    $pdo->exec("CREATE TABLE IF NOT EXISTS website_inquiries (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        ref VARCHAR(40) NOT NULL,
        first_name VARCHAR(120) DEFAULT NULL,
        last_name VARCHAR(120) DEFAULT NULL,
        name VARCHAR(190) NOT NULL,
        company VARCHAR(190) DEFAULT NULL,
        email VARCHAR(190) NOT NULL,
        phone VARCHAR(40) DEFAULT NULL,
        service VARCHAR(120) DEFAULT NULL,
        message TEXT NOT NULL,
        status VARCHAR(32) NOT NULL DEFAULT 'new',
        branch_id INT UNSIGNED DEFAULT NULL,
        assigned_to INT UNSIGNED DEFAULT NULL,
        quote_amount DECIMAL(14,2) DEFAULT NULL,
        notes TEXT DEFAULT NULL,
        customer_id INT UNSIGNED DEFAULT NULL,
        sales_order_id INT UNSIGNED DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uq_inq_ref (ref),
        KEY idx_inq_status (status),
        CONSTRAINT fk_inq_branch FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE SET NULL,
        CONSTRAINT fk_inq_user FOREIGN KEY (assigned_to) REFERENCES users (id) ON DELETE SET NULL,
        CONSTRAINT fk_inq_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL,
        CONSTRAINT fk_inq_so FOREIGN KEY (sales_order_id) REFERENCES sales_orders (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS material_request_lines (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        request_id INT UNSIGNED NOT NULL,
        warehouse_id INT UNSIGNED DEFAULT NULL,
        sku VARCHAR(64) DEFAULT NULL,
        item_name VARCHAR(190) NOT NULL,
        qty DECIMAL(12,2) NOT NULL DEFAULT 1.00,
        unit VARCHAR(24) NOT NULL DEFAULT 'pc',
        unit_cost DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        PRIMARY KEY (id),
        KEY idx_mrl_request (request_id),
        CONSTRAINT fk_mrl_request FOREIGN KEY (request_id) REFERENCES material_requests (id) ON DELETE CASCADE,
        CONSTRAINT fk_mrl_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouse (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS document_files (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        entity_type VARCHAR(32) NOT NULL,
        entity_id INT UNSIGNED NOT NULL,
        kind VARCHAR(32) NOT NULL DEFAULT 'other',
        original_name VARCHAR(190) NOT NULL,
        stored_name VARCHAR(80) NOT NULL,
        mime VARCHAR(120) NOT NULL DEFAULT 'application/octet-stream',
        size_bytes INT UNSIGNED NOT NULL DEFAULT 0,
        uploaded_by INT UNSIGNED DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_doc_entity (entity_type, entity_id),
        CONSTRAINT fk_doc_user FOREIGN KEY (uploaded_by) REFERENCES users (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function portal_seed_erp(PDO $pdo): void {
    $count = (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $pdo->exec("INSERT INTO customers (name, contact, email, phone, city) VALUES
        ('Wilcon Depot', 'Procurement Desk', 'orders@wilcon.example', '0288631111', 'Antipolo'),
        ('LGU Cadiz', 'City Engineer', 'engineering@cadiz.example', '0344882211', 'Cadiz City'),
        ('Riverside Medical Center', 'Facilities', 'facilities@riverside.example', '0344339900', 'Bacolod')
    ");

    $pdo->exec("INSERT INTO vendors (name, contact, phone, category) VALUES
        ('Koppel PH', 'Sales desk', '0288123344', 'HVAC'),
        ('Metro Steel Trading', 'Warehouse', '0344332211', 'Fabrication'),
        ('Tyco Fire Supply', 'Counter', '0287991100', 'Fire protection')
    ");

    $pdo->exec("INSERT INTO sales_orders (ref, customer_id, project_id, title, amount, status, order_date, created_by) VALUES
        ('SO-2026-021', 1, 2, 'Mayamot HVAC package', 950000, 'invoiced', '2026-08-28', 2),
        ('SO-2026-022', 2, 3, 'Cadiz market electrical', 420000, 'confirmed', '2026-09-01', 2),
        ('SO-2026-023', 3, 4, 'Riverside chiller proposal', 1850000, 'quotation', '2026-09-05', 1)
    ");

    $pdo->exec("INSERT INTO purchase_orders (ref, vendor_id, items, amount, status, order_date, branch_id, created_by) VALUES
        ('PO-2026-011', 1, '2x VRF 10HP outdoor units', 162000, 'ordered', '2026-09-02', 1, 3),
        ('PO-2026-012', 2, 'GI sheets and angle bars', 28000, 'received', '2026-08-28', 1, 3),
        ('PO-2026-013', 3, 'Sprinkler heads and alarm valves', 54000, 'draft', '2026-09-06', 1, 1)
    ");

    $pdo->exec("INSERT INTO work_orders (ref, project_id, title, crew, status, due_date, created_by) VALUES
        ('WO-2026-008', 2, 'Install VRF branch boxes — Mayamot', 'Juan / MEP', 'in-progress', '2026-09-12', 3),
        ('WO-2026-009', 3, 'Fabricate kitchen hoods — Cadiz', 'Fab shop', 'queued', '2026-09-18', 3),
        ('WO-2026-007', 1, 'Punchlist Laguna store', 'Iloilo crew', 'completed', '2026-08-15', 4)
    ");

    $pdo->exec("INSERT INTO employees (user_id, name, email, phone, job_title, department, salary, hire_date, status, branch_id) VALUES
        (1, 'Maria Santos', 'admin@dekasales.com', '09179110001', 'Administrator', 'Management', 45000, '2018-03-01', 'active', 1),
        (2, 'Rico Villanueva', 'accounting@dekasales.com', '09179110002', 'Accountant', 'Finance', 32000, '2020-06-15', 'active', 1),
        (3, 'Juan Dela Cruz', 'juan.delacruz@dekasales.com', '09179110003', 'Field technician', 'Operations', 22000, '2022-01-10', 'active', 1),
        (4, 'Ana Reyes', 'ana.reyes@dekasales.com', '09179110004', 'Site coordinator', 'Operations', 24000, '2023-04-02', 'active', 2)
    ");

    $pdo->exec("INSERT INTO leave_requests (employee_id, start_date, end_date, type, reason, status) VALUES
        (3, '2026-09-18', '2026-09-19', 'vacation', 'Family event', 'pending'),
        (4, '2026-08-12', '2026-08-13', 'sick', 'Clinic visit', 'approved')
    ");

    $pdo->exec("INSERT INTO payroll_entries (employee_id, period, basic_pay, deductions, net_pay, status, paid_at, created_by) VALUES
        (3, '2026-08', 22000, 1800, 20200, 'paid', '2026-08-30', 2),
        (4, '2026-08', 24000, 1950, 22050, 'paid', '2026-08-30', 2),
        (3, '2026-09', 22000, 1800, 20200, 'draft', NULL, 2)
    ");
}

function portal_erp_modules(?array $user = null): array {
    return [
        [
            'key' => 'accounting',
            'title' => 'Accounting',
            'desc' => 'Ledger, collections, and funds',
            'href' => 'accounting.php',
            'icon' => 'bank',
            'roles' => ['admin', 'accounting'],
        ],
        [
            'key' => 'sales',
            'title' => 'Sales',
            'desc' => 'Customers, quotes, and orders',
            'href' => 'sales.php',
            'icon' => 'briefcase',
            'roles' => ['admin', 'accounting'],
        ],
        [
            'key' => 'production',
            'title' => 'Production',
            'desc' => 'Fabrication and site work orders',
            'href' => 'production.php',
            'icon' => 'factory',
            'roles' => ['admin', 'accounting', 'employee'],
        ],
        [
            'key' => 'collaboration',
            'title' => 'Collaboration',
            'desc' => 'Team channels and updates',
            'href' => 'channels.php',
            'icon' => 'handshake',
            'roles' => ['admin', 'accounting', 'employee'],
        ],
        [
            'key' => 'payroll',
            'title' => 'Payroll',
            'desc' => 'Salaries and pay periods',
            'href' => 'payroll.php',
            'icon' => 'wallet',
            'roles' => ['admin', 'accounting'],
        ],
        [
            'key' => 'hr',
            'title' => 'Human Resource',
            'desc' => 'Employees and leave',
            'href' => 'hr.php',
            'icon' => 'users',
            'roles' => ['admin', 'accounting', 'employee'],
        ],
        [
            'key' => 'purchase',
            'title' => 'Purchase',
            'desc' => 'Vendors and purchase orders',
            'href' => 'purchase.php',
            'icon' => 'cart',
            'roles' => ['admin', 'accounting', 'employee'],
        ],
    ];
}

function portal_seed_enterprise(PDO $pdo): void {
    $count = (int) $pdo->query('SELECT COUNT(*) FROM gl_accounts')->fetchColumn();
    if ($count > 0) {
        return;
    }
    $pdo->exec("INSERT INTO gl_accounts (code, name, type) VALUES
        ('1000', 'Cash', 'asset'),
        ('1100', 'Accounts Receivable', 'asset'),
        ('1200', 'Inventory', 'asset'),
        ('2000', 'Accounts Payable', 'liability'),
        ('2100', 'Accrued Payroll', 'liability'),
        ('2200', 'VAT Payable', 'liability'),
        ('3100', 'Retained Earnings', 'equity'),
        ('4000', 'Sales Revenue', 'revenue'),
        ('5000', 'Materials / COGS', 'expense'),
        ('5100', 'Payroll Expense', 'expense'),
        ('5200', 'Operating Expense', 'expense')
    ");
}

function erp_next_ref(PDO $pdo, string $prefix): string {
    $prefix = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $prefix) ?: 'DOC');
    $pdo->prepare('INSERT INTO erp_sequences (prefix, last_no) VALUES (?, 0) ON DUPLICATE KEY UPDATE prefix = prefix')->execute([$prefix]);
    $pdo->prepare('UPDATE erp_sequences SET last_no = last_no + 1 WHERE prefix = ?')->execute([$prefix]);
    $stmt = $pdo->prepare('SELECT last_no FROM erp_sequences WHERE prefix = ?');
    $stmt->execute([$prefix]);
    $n = (int) $stmt->fetchColumn();
    return $prefix . '-' . date('Y') . '-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
}

function erp_post(PDO $pdo, ?int $userId, string $date, string $account, string $type, string $desc, float $amount, string $ref): void {
    if ($amount <= 0) {
        return;
    }
    $check = $pdo->prepare('SELECT COUNT(*) FROM accounting_entries WHERE ref=? AND account=? AND type=? AND description=?');
    $check->execute([$ref, $account, $type, $desc]);
    if ((int) $check->fetchColumn() > 0) {
        return;
    }
    $pdo->prepare('INSERT INTO accounting_entries (entry_date, account, type, description, amount, ref, created_by) VALUES (?,?,?,?,?,?,?)')
        ->execute([$date, $account, $type === 'credit' ? 'credit' : 'debit', $desc, $amount, $ref, $userId]);
}

function erp_vat(float $amount): array {
    $vat = round($amount * 0.12, 2);
    return [$vat, round($amount + $vat, 2)];
}

function erp_invoice_from_sales(PDO $pdo, int $orderId, array $user): string {
    $stmt = $pdo->prepare('SELECT s.*, c.name AS customer_name FROM sales_orders s JOIN customers c ON c.id = s.customer_id WHERE s.id=?');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    if (!$order) {
        throw new RuntimeException('Sales order not found.');
    }
    if (!empty($order['invoice_id'])) {
        $inv = $pdo->prepare('SELECT invoice_no FROM invoices WHERE id=?');
        $inv->execute([$order['invoice_id']]);
        return (string) $inv->fetchColumn();
    }
    [$vat, $total] = erp_vat((float) $order['amount']);
    $no = portal_ref('INV');
    $pdo->prepare('INSERT INTO invoices (invoice_no, client, project_id, amount, status, due_date, created_by, sales_order_id, posted_ar) VALUES (?,?,?,?,?,?,?,?,1)')
        ->execute([
            $no,
            $order['customer_name'],
            $order['project_id'] ?: null,
            $total,
            'unpaid',
            date('Y-m-d', strtotime('+30 days')),
            $user['id'],
            $orderId,
        ]);
    $invoiceId = (int) $pdo->lastInsertId();
    $pdo->prepare('UPDATE sales_orders SET status=?, invoice_id=?, vat_amount=? WHERE id=?')
        ->execute(['invoiced', $invoiceId, $vat, $orderId]);
    $date = date('Y-m-d');
    erp_post($pdo, (int) $user['id'], $date, 'Accounts Receivable', 'debit', 'AR from ' . $order['ref'], $total, $no);
    erp_post($pdo, (int) $user['id'], $date, 'Sales Revenue', 'credit', 'Revenue from ' . $order['ref'], (float) $order['amount'], $no);
    erp_post($pdo, (int) $user['id'], $date, 'VAT Payable', 'credit', 'Output VAT ' . $order['ref'], $vat, $no);
    portal_log('ERP billed sales order', $order['ref'] . ' → ' . $no);
    return $no;
}

function erp_collect_invoice(PDO $pdo, int $invoiceId, array $user): void {
    $stmt = $pdo->prepare('SELECT * FROM invoices WHERE id=?');
    $stmt->execute([$invoiceId]);
    $invoice = $stmt->fetch();
    if (!$invoice || $invoice['status'] === 'paid' && !empty($invoice['posted_cash'])) {
        return;
    }
    $pdo->prepare("UPDATE invoices SET status='paid', posted_cash=1 WHERE id=?")->execute([$invoiceId]);
    $date = date('Y-m-d');
    erp_post($pdo, (int) $user['id'], $date, 'Cash', 'debit', 'Collection ' . $invoice['invoice_no'], (float) $invoice['amount'], $invoice['invoice_no']);
    erp_post($pdo, (int) $user['id'], $date, 'Accounts Receivable', 'credit', 'Collection ' . $invoice['invoice_no'], (float) $invoice['amount'], $invoice['invoice_no']);
    portal_log('ERP collected invoice', $invoice['invoice_no']);
}

function erp_receive_po(PDO $pdo, int $poId, array $user): void {
    $stmt = $pdo->prepare('SELECT p.*, v.name AS vendor_name FROM purchase_orders p JOIN vendors v ON v.id = p.vendor_id WHERE p.id=?');
    $stmt->execute([$poId]);
    $po = $stmt->fetch();
    if (!$po) {
        throw new RuntimeException('Purchase order not found.');
    }
    $pdo->prepare("UPDATE purchase_orders SET status='received', posted_receive=1 WHERE id=?")->execute([$poId]);
    $date = $po['order_date'] ?: date('Y-m-d');
    $amount = (float) $po['amount'];
    erp_post($pdo, (int) $user['id'], $date, 'Inventory', 'debit', 'PO receive ' . $po['ref'], $amount, $po['ref']);
    erp_post($pdo, (int) $user['id'], $date, 'Accounts Payable', 'credit', 'AP from ' . $po['ref'], $amount, $po['ref']);

    $sku = trim((string) ($po['sku'] ?? ''));
    $qty = (float) ($po['qty'] ?? 1);
    $item = $sku !== '' ? $sku : trim((string) $po['items']);
    $unitCost = $qty > 0 ? round($amount / $qty, 2) : $amount;
    $warehouseId = null;
    if ($sku !== '') {
        $find = $pdo->prepare('SELECT id, qty FROM warehouse WHERE sku=? LIMIT 1');
        $find->execute([$sku]);
        $stock = $find->fetch();
        if ($stock) {
            $warehouseId = (int) $stock['id'];
            $pdo->prepare('UPDATE warehouse SET qty = qty + ?, unit_cost=? WHERE id=?')->execute([$qty, $unitCost, $warehouseId]);
        } else {
            $pdo->prepare('INSERT INTO warehouse (sku, item_name, qty, unit, location, branch_id, unit_cost) VALUES (?,?,?,?,?,?,?)')
                ->execute([$sku, $po['items'], $qty, $po['unit'] ?: 'pc', 'Received from PO', $po['branch_id'] ?: $user['branch_id'], $unitCost]);
            $warehouseId = (int) $pdo->lastInsertId();
        }
    }
    $pdo->prepare('INSERT INTO stock_movements (warehouse_id, sku, item_name, qty, unit_cost, movement, ref, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?)')
        ->execute([$warehouseId, $sku ?: null, $item, $qty, $unitCost, 'in', $po['ref'], 'Received from ' . $po['vendor_name'], $user['id']]);
    portal_log('ERP received purchase order', $po['ref']);
}

function erp_pay_payroll(PDO $pdo, int $entryId, array $user): void {
    $stmt = $pdo->prepare('SELECT p.*, e.name FROM payroll_entries p JOIN employees e ON e.id = p.employee_id WHERE p.id=?');
    $stmt->execute([$entryId]);
    $row = $stmt->fetch();
    if (!$row) {
        return;
    }
    $pdo->prepare("UPDATE payroll_entries SET status='paid', paid_at=?, posted=1 WHERE id=?")->execute([date('Y-m-d'), $entryId]);
    $ref = 'PAY-' . $row['period'] . '-' . $row['employee_id'];
    $date = date('Y-m-d');
    erp_post($pdo, (int) $user['id'], $date, 'Payroll Expense', 'debit', 'Payroll ' . $row['name'] . ' ' . $row['period'], (float) $row['net_pay'], $ref);
    erp_post($pdo, (int) $user['id'], $date, 'Cash', 'credit', 'Payroll ' . $row['name'] . ' ' . $row['period'], (float) $row['net_pay'], $ref);
    portal_log('ERP posted payroll', $ref);
}

function erp_issue_stock(PDO $pdo, int $warehouseId, float $qty, string $ref, string $notes, array $user): void {
    $stmt = $pdo->prepare('SELECT * FROM warehouse WHERE id=?');
    $stmt->execute([$warehouseId]);
    $item = $stmt->fetch();
    if (!$item || $qty <= 0) {
        throw new RuntimeException('Stock item not found.');
    }
    if ((float) $item['qty'] < $qty) {
        throw new RuntimeException('Not enough stock for ' . $item['sku'] . '.');
    }
    $pdo->prepare('UPDATE warehouse SET qty = qty - ? WHERE id=?')->execute([$qty, $warehouseId]);
    $cost = $qty * (float) $item['unit_cost'];
    $pdo->prepare('INSERT INTO stock_movements (warehouse_id, sku, item_name, qty, unit_cost, movement, ref, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?)')
        ->execute([$warehouseId, $item['sku'], $item['item_name'], $qty, $item['unit_cost'], 'out', $ref, $notes, $user['id']]);
    if ($cost > 0) {
        $date = date('Y-m-d');
        erp_post($pdo, (int) $user['id'], $date, 'Materials / COGS', 'debit', 'Issued to ' . $ref, $cost, $ref);
        erp_post($pdo, (int) $user['id'], $date, 'Inventory', 'credit', 'Issued to ' . $ref, $cost, $ref);
    }
    portal_log('ERP issued stock', $item['sku'] . ' → ' . $ref);
}

function erp_wh_available(array $row): float {
    return max(0, (float) ($row['qty'] ?? 0) - (float) ($row['reserved_qty'] ?? 0));
}

function erp_qty_label(float $qty): string {
    return rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.');
}

function erp_mr_has_stock_lines(array $lines): bool {
    foreach ($lines as $line) {
        if (!empty($line['warehouse_id'])) {
            return true;
        }
    }
    return false;
}

function erp_mr_cost(array $lines): float {
    $total = 0.0;
    foreach ($lines as $line) {
        $total += (float) $line['qty'] * (float) ($line['unit_cost'] ?? 0);
    }
    return round($total, 2);
}

function erp_mr_lines_html(array $lines, string $fallback = ''): string {
    if (!$lines) {
        return h($fallback);
    }
    $html = '<div class="mr-items">';
    foreach ($lines as $line) {
        $qty = erp_qty_label((float) $line['qty']) . ' ' . $line['unit'];
        $sku = trim((string) ($line['sku'] ?? ''));
        $html .= '<div>';
        if ($sku !== '') {
            $html .= '<span class="ref">' . h($sku) . '</span> ';
        }
        $html .= h($qty . ' · ' . $line['item_name']);
        $html .= '</div>';
    }
    $html .= '</div>';
    return $html;
}

function erp_mr_lines(PDO $pdo, int $requestId): array {
    $stmt = $pdo->prepare(
        'SELECT l.*, w.qty AS on_hand, w.reserved_qty
         FROM material_request_lines l
         LEFT JOIN warehouse w ON w.id = l.warehouse_id
         WHERE l.request_id = ?
         ORDER BY l.id'
    );
    $stmt->execute([$requestId]);
    return $stmt->fetchAll();
}

function erp_mr_lines_map(PDO $pdo, array $requestIds): array {
    $map = [];
    $ids = array_values(array_filter(array_map('intval', $requestIds)));
    if (!$ids) {
        return $map;
    }
    $sql = 'SELECT * FROM material_request_lines WHERE request_id IN (' . implode(',', $ids) . ') ORDER BY id';
    foreach ($pdo->query($sql) as $line) {
        $map[(int) $line['request_id']][] = $line;
    }
    return $map;
}

function erp_mr_summary(array $lines, string $fallback = ''): string {
    if (!$lines) {
        return $fallback;
    }
    $parts = [];
    foreach ($lines as $line) {
        $qty = rtrim(rtrim(number_format((float) $line['qty'], 2, '.', ''), '0'), '.');
        $parts[] = $qty . '× ' . $line['item_name'];
    }
    return implode(', ', $parts);
}

function erp_mr_collect_lines(PDO $pdo, array $src): array {
    $ids = is_array($src['line_sku'] ?? null) ? $src['line_sku'] : [];
    $names = is_array($src['line_name'] ?? null) ? $src['line_name'] : [];
    $qtys = is_array($src['line_qty'] ?? null) ? $src['line_qty'] : [];
    $units = is_array($src['line_unit'] ?? null) ? $src['line_unit'] : [];
    $count = max(count($ids), count($names), count($qtys));
    $lines = [];
    for ($i = 0; $i < $count; $i++) {
        $wid = (int) ($ids[$i] ?? 0);
        $qty = (float) ($qtys[$i] ?? 0);
        $name = trim((string) ($names[$i] ?? ''));
        $unit = trim((string) ($units[$i] ?? ''));
        if ($wid < 1 && $name === '' && $qty <= 0) {
            continue;
        }
        if ($qty <= 0) {
            throw new RuntimeException('Each line needs a quantity greater than zero.');
        }
        $sku = null;
        $cost = 0.0;
        if ($wid > 0) {
            $stmt = $pdo->prepare('SELECT * FROM warehouse WHERE id = ?');
            $stmt->execute([$wid]);
            $wh = $stmt->fetch();
            if (!$wh) {
                throw new RuntimeException('A selected warehouse item is no longer available.');
            }
            $sku = $wh['sku'];
            $name = $name !== '' ? $name : (string) $wh['item_name'];
            $unit = (string) ($wh['unit'] ?: 'pc');
            $cost = (float) ($wh['unit_cost'] ?? 0);
        }
        if ($unit === '') {
            $unit = 'pc';
        }
        if ($name === '') {
            throw new RuntimeException('Name the custom item, or pick a warehouse SKU.');
        }
        $lines[] = [
            'warehouse_id' => $wid > 0 ? $wid : null,
            'sku' => $sku,
            'item_name' => $name,
            'qty' => $qty,
            'unit' => $unit,
            'unit_cost' => $cost,
        ];
    }
    if (!$lines) {
        throw new RuntimeException('Add at least one line item.');
    }
    $type = ($src['request_type'] ?? 'stock') === 'purchase' ? 'purchase' : 'stock';
    if ($type === 'stock' && !erp_mr_has_stock_lines($lines)) {
        throw new RuntimeException('Pick warehouse SKUs for a stock request. Use Purchase for items you do not stock.');
    }
    return $lines;
}

function erp_mr_save_lines(PDO $pdo, int $requestId, array $lines): void {
    $pdo->prepare('DELETE FROM material_request_lines WHERE request_id = ?')->execute([$requestId]);
    $ins = $pdo->prepare('INSERT INTO material_request_lines (request_id, warehouse_id, sku, item_name, qty, unit, unit_cost) VALUES (?,?,?,?,?,?,?)');
    foreach ($lines as $line) {
        $ins->execute([
            $requestId,
            $line['warehouse_id'],
            $line['sku'],
            $line['item_name'],
            $line['qty'],
            $line['unit'],
            $line['unit_cost'],
        ]);
    }
}

function erp_mr_reserve(PDO $pdo, int $requestId, array $user, string $ref): void {
    $lines = erp_mr_lines($pdo, $requestId);
    foreach ($lines as $line) {
        if (empty($line['warehouse_id'])) {
            continue;
        }
        $lock = $pdo->prepare('SELECT * FROM warehouse WHERE id = ? FOR UPDATE');
        $lock->execute([(int) $line['warehouse_id']]);
        $wh = $lock->fetch();
        if (!$wh) {
            throw new RuntimeException('Warehouse item missing for ' . $line['item_name'] . '.');
        }
        $need = (float) $line['qty'];
        $avail = erp_wh_available($wh);
        if ($avail + 0.0001 < $need) {
            throw new RuntimeException('Not enough available stock for ' . $wh['sku'] . ' (need ' . erp_qty_label($need) . ', available ' . erp_qty_label($avail) . ').');
        }
        $pdo->prepare('UPDATE warehouse SET reserved_qty = reserved_qty + ? WHERE id = ?')->execute([$need, $wh['id']]);
        $pdo->prepare('INSERT INTO stock_movements (warehouse_id, sku, item_name, qty, unit_cost, movement, ref, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([$wh['id'], $wh['sku'], $wh['item_name'], $need, $wh['unit_cost'] ?? 0, 'reserve', $ref, 'Reserved for material request', $user['id'] ?? null]);
    }
}

function erp_mr_set_status(PDO $pdo, int $id, string $status, array $user): array {
    $stmt = $pdo->prepare('SELECT * FROM material_requests WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('Material request not found.');
    }
    if (!in_array($status, ['approved', 'rejected'], true)) {
        throw new RuntimeException('Invalid status.');
    }
    if ($row['status'] !== 'pending') {
        throw new RuntimeException($row['ref'] . ' is already ' . $row['status'] . '.');
    }
    if ($status === 'approved' && ($row['request_type'] ?? 'stock') === 'stock') {
        $pdo->beginTransaction();
        try {
            erp_mr_reserve($pdo, $id, $user, (string) $row['ref']);
            $pdo->prepare('UPDATE material_requests SET status = ? WHERE id = ?')->execute(['approved', $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    } else {
        $pdo->prepare('UPDATE material_requests SET status = ? WHERE id = ?')->execute([$status, $id]);
    }
    portal_log('Updated material request', $row['ref'] . ' ' . $status);
    portal_notify(
        (int) $row['requested_by'],
        $row['ref'] . ' ' . $status,
        'Your material request was ' . $status . '.',
        'material-request.php',
        (int) ($user['id'] ?? 0)
    );
    $row['status'] = $status;
    return $row;
}

function erp_mr_issue(PDO $pdo, int $id, array $user): void {
    $stmt = $pdo->prepare('SELECT * FROM material_requests WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('Material request not found.');
    }
    if ($row['status'] !== 'approved') {
        throw new RuntimeException('Approve the request before issuing stock.');
    }
    if (($row['request_type'] ?? 'stock') === 'purchase') {
        throw new RuntimeException('Purchase requests are not issued from warehouse. Open a purchase order instead.');
    }
    $lines = erp_mr_lines($pdo, $id);
    $pdo->beginTransaction();
    try {
        $issued = 0;
        foreach ($lines as $line) {
            if (empty($line['warehouse_id'])) {
                continue;
            }
            $need = (float) $line['qty'];
            $lock = $pdo->prepare('SELECT * FROM warehouse WHERE id = ? FOR UPDATE');
            $lock->execute([(int) $line['warehouse_id']]);
            $wh = $lock->fetch();
            if (!$wh) {
                throw new RuntimeException('Warehouse item missing for ' . $line['item_name'] . '.');
            }
            if ((float) $wh['qty'] + 0.0001 < $need) {
                throw new RuntimeException('Not enough on-hand stock for ' . $wh['sku'] . '.');
            }
            $reserved = max($need, 0);
            $pdo->prepare('UPDATE warehouse SET qty = qty - ?, reserved_qty = GREATEST(0, reserved_qty - ?) WHERE id = ?')
                ->execute([$need, $reserved, $wh['id']]);
            $cost = $need * (float) ($wh['unit_cost'] ?? 0);
            $pdo->prepare('INSERT INTO stock_movements (warehouse_id, sku, item_name, qty, unit_cost, movement, ref, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$wh['id'], $wh['sku'], $wh['item_name'], $need, $wh['unit_cost'] ?? 0, 'out', $row['ref'], 'Issued from material request', $user['id'] ?? null]);
            if ($cost > 0) {
                erp_post($pdo, (int) ($user['id'] ?? 0), date('Y-m-d'), 'Materials / COGS', 'debit', 'Issued to ' . $row['ref'], $cost, $row['ref']);
                erp_post($pdo, (int) ($user['id'] ?? 0), date('Y-m-d'), 'Inventory', 'credit', 'Issued to ' . $row['ref'], $cost, $row['ref']);
            }
            $issued++;
        }
        if ($issued < 1) {
            throw new RuntimeException('This request has no warehouse SKUs to issue. Use a purchase order for custom items.');
        }
        $pdo->prepare("UPDATE material_requests SET status = 'issued' WHERE id = ?")->execute([$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    portal_log('Issued material request', $row['ref']);
    portal_notify(
        (int) $row['requested_by'],
        $row['ref'] . ' issued',
        'Warehouse released the reserved items.',
        'material-request.php',
        (int) ($user['id'] ?? 0)
    );
}

function erp_post_disbursement(PDO $pdo, int $id, array $user): void {
    $stmt = $pdo->prepare('SELECT * FROM disbursements WHERE id=?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row || !empty($row['posted'])) {
        return;
    }
    $pdo->prepare("UPDATE disbursements SET status='released', date_disbursed=?, posted=1 WHERE id=?")->execute([date('Y-m-d'), $id]);
    erp_post($pdo, (int) $user['id'], date('Y-m-d'), 'Operating Expense', 'debit', $row['purpose'], (float) $row['amount'], $row['ref']);
    erp_post($pdo, (int) $user['id'], date('Y-m-d'), 'Cash', 'credit', 'Disbursement ' . $row['ref'], (float) $row['amount'], $row['ref']);
    portal_log('ERP posted disbursement', $row['ref']);
}

function portal_save_website_inquiry(array $fields): string {
    $db = portal_db();
    $ref = erp_next_ref($db, 'INQ');
    $db->prepare(
        'INSERT INTO website_inquiries (ref, first_name, last_name, name, company, email, phone, service, message, status)
         VALUES (?,?,?,?,?,?,?,?,?,?)'
    )->execute([
        $ref,
        trim((string) ($fields['first_name'] ?? '')) ?: null,
        trim((string) ($fields['last_name'] ?? '')) ?: null,
        trim((string) ($fields['name'] ?? '')),
        trim((string) ($fields['company'] ?? '')) ?: null,
        trim((string) ($fields['email'] ?? '')),
        trim((string) ($fields['phone'] ?? '')) ?: null,
        trim((string) ($fields['service'] ?? '')) ?: null,
        trim((string) ($fields['message'] ?? '')),
        'new',
    ]);
    $db->prepare('INSERT INTO activity_log (user_id, action, details) VALUES (?,?,?)')
        ->execute([null, 'Website inquiry received', $ref]);
    return $ref;
}

function erp_find_or_create_customer(PDO $pdo, array $inquiry): int {
    $email = trim((string) ($inquiry['email'] ?? ''));
    if ($email !== '') {
        $stmt = $pdo->prepare('SELECT id FROM customers WHERE LOWER(email) = LOWER(?) LIMIT 1');
        $stmt->execute([$email]);
        $id = $stmt->fetchColumn();
        if ($id) {
            $phone = trim((string) ($inquiry['phone'] ?? ''));
            if ($phone !== '') {
                $pdo->prepare('UPDATE customers SET phone = COALESCE(NULLIF(phone, \'\'), ?) WHERE id = ?')->execute([$phone, $id]);
            }
            return (int) $id;
        }
    }

    $company = trim((string) ($inquiry['company'] ?? ''));
    $person = trim((string) ($inquiry['name'] ?? 'Website lead'));
    $name = $company !== '' ? $company : $person;
    $pdo->prepare('INSERT INTO customers (name, contact, email, phone, city) VALUES (?,?,?,?,?)')
        ->execute([
            $name,
            $person,
            $email !== '' ? $email : null,
            trim((string) ($inquiry['phone'] ?? '')) ?: null,
            null,
        ]);
    return (int) $pdo->lastInsertId();
}

function erp_convert_inquiry(PDO $pdo, int $inquiryId, array $user, array $input): string {
    $stmt = $pdo->prepare('SELECT * FROM website_inquiries WHERE id = ?');
    $stmt->execute([$inquiryId]);
    $inquiry = $stmt->fetch();
    if (!$inquiry) {
        throw new RuntimeException('Inquiry not found.');
    }
    if ($inquiry['status'] === 'converted' && !empty($inquiry['sales_order_id'])) {
        throw new RuntimeException('This inquiry is already a sales order.');
    }
    if ($inquiry['status'] === 'closed') {
        throw new RuntimeException('Reopen is not available. Closed inquiries cannot be converted.');
    }

    $amount = (float) ($input['amount'] ?? 0);
    if ($amount <= 0 && (float) ($inquiry['quote_amount'] ?? 0) > 0) {
        $amount = (float) $inquiry['quote_amount'];
    }
    if ($amount <= 0) {
        throw new RuntimeException('Enter a quote amount before converting.');
    }

    $title = trim((string) ($input['title'] ?? ''));
    if ($title === '') {
        $title = trim((string) ($inquiry['service'] ?? '')) ?: 'Website inquiry';
    }
    $projectId = !empty($input['project_id']) ? (int) $input['project_id'] : null;
    $notes = trim((string) ($input['notes'] ?? ''));

    $customerId = erp_find_or_create_customer($pdo, $inquiry);
    $ref = erp_next_ref($pdo, 'SO');
    $pdo->prepare('INSERT INTO sales_orders (ref, customer_id, project_id, title, amount, status, order_date, created_by) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([
            $ref,
            $customerId,
            $projectId ?: null,
            $title,
            $amount,
            'quotation',
            date('Y-m-d'),
            $user['id'] ?? null,
        ]);
    $orderId = (int) $pdo->lastInsertId();
    $pdo->prepare(
        'UPDATE website_inquiries
         SET status = ?, customer_id = ?, sales_order_id = ?, quote_amount = ?, assigned_to = ?, notes = ?, updated_at = NOW()
         WHERE id = ?'
    )->execute([
        'converted',
        $customerId,
        $orderId,
        $amount,
        $user['id'] ?? null,
        $notes !== '' ? $notes : ($inquiry['notes'] ?? null),
        $inquiryId,
    ]);
    return $ref;
}

function erp_file_entities(): array {
    return [
        'sales_order' => [
            'print' => 'quote',
            'kinds' => ['quote' => 'Quote', 'contract' => 'Contract', 'other' => 'Other'],
        ],
        'invoice' => [
            'print' => 'invoice',
            'kinds' => ['si' => 'SI', 'or' => 'OR', 'dr' => 'DR', 'other' => 'Other'],
        ],
        'purchase_order' => [
            'print' => 'po',
            'kinds' => ['po' => 'PO', 'dr' => 'DR', 'si' => 'SI', 'other' => 'Other'],
        ],
        'logistics' => [
            'print' => 'dr',
            'kinds' => ['dr' => 'DR', 'photo' => 'Photo', 'other' => 'Other'],
        ],
        'payroll' => [
            'print' => 'payslip',
            'kinds' => ['payslip' => 'Payslip', 'other' => 'Other'],
        ],
    ];
}

function erp_file_can(string $entity, array $user): bool {
    if ($entity === 'invoice') {
        return in_array($user['role'], ['admin', 'accounting'], true);
    }
    if ($entity === 'logistics') {
        return true;
    }
    $map = [
        'sales_order' => 'sales',
        'purchase_order' => 'purchase',
        'payroll' => 'payroll',
    ];
    return isset($map[$entity]) && portal_can_module($map[$entity], $user);
}

function erp_file_dir(): string {
    $dir = PORTAL_ROOT . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    return $dir;
}

function erp_files_map(PDO $pdo, string $entity, array $ids): array {
    $map = [];
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) {
        return $map;
    }
    $sql = 'SELECT * FROM document_files WHERE entity_type = ? AND entity_id IN (' . implode(',', $ids) . ') ORDER BY id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$entity]);
    foreach ($stmt as $row) {
        $map[(int) $row['entity_id']][] = $row;
    }
    return $map;
}

function erp_file_kind_label(string $kind): string {
    $map = [
        'quote' => 'Quote',
        'contract' => 'Contract',
        'si' => 'SI',
        'or' => 'OR',
        'dr' => 'DR',
        'po' => 'PO',
        'photo' => 'Photo',
        'payslip' => 'Payslip',
        'other' => 'File',
    ];
    return $map[$kind] ?? 'File';
}

function erp_safe_return(string $url): string {
    if (preg_match('/^[a-z0-9._-]+\.php(?:\?[\w&=%.-]*)?$/i', $url)) {
        return $url;
    }
    return 'erp.php';
}

function erp_file_upload(PDO $pdo, string $entity, int $entityId, string $kind, array $file, array $user): void {
    $entities = erp_file_entities();
    if (!isset($entities[$entity]) || $entityId < 1) {
        throw new RuntimeException('Invalid document target.');
    }
    $kinds = $entities[$entity]['kinds'];
    if (!isset($kinds[$kind])) {
        $kind = 'other';
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Choose a file to upload.');
    }
    if (($file['size'] ?? 0) > 8 * 1024 * 1024) {
        throw new RuntimeException('File must be 8 MB or smaller.');
    }
    $name = (string) ($file['name'] ?? 'file');
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'doc', 'docx', 'xls', 'xlsx'];
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException('Allowed files: PDF, image, Word, or Excel.');
    }
    $stored = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest = erp_file_dir() . DIRECTORY_SEPARATOR . $stored;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Could not save the file.');
    }
    $mime = 'application/octet-stream';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detected = $finfo ? finfo_file($finfo, $dest) : false;
        if ($finfo) {
            finfo_close($finfo);
        }
        if (is_string($detected) && $detected !== '') {
            $mime = $detected;
        }
    }
    $original = preg_replace('/[^\w.\- ()]+/', '_', basename($name)) ?: ('file.' . $ext);
    $pdo->prepare('INSERT INTO document_files (entity_type, entity_id, kind, original_name, stored_name, mime, size_bytes, uploaded_by) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$entity, $entityId, $kind, $original, $stored, $mime, (int) ($file['size'] ?? 0), $user['id'] ?? null]);
    portal_log('Uploaded document', $entity . ' ' . $original);
}

function erp_docs_cell(string $entity, int $id, string $return, array $files = []): string {
    $meta = erp_file_entities()[$entity] ?? null;
    if (!$meta) {
        return '';
    }
    $html = '<div class="doc-box">';
    $html .= '<a class="btn ghost sm" href="print.php?type=' . h($meta['print']) . '&amp;id=' . $id . '" target="_blank" rel="noopener">' . portal_icon('file') . ' Print PDF</a>';
    if ($files) {
        $html .= '<ul class="doc-files">';
        foreach ($files as $file) {
            $html .= '<li><a href="files.php?id=' . (int) $file['id'] . '">' . h($file['original_name']) . '</a>';
            $html .= ' <span class="muted">' . h(erp_file_kind_label((string) $file['kind'])) . '</span>';
            $html .= '<form method="post" action="files.php" class="doc-del">';
            $html .= '<input type="hidden" name="csrf" value="' . h(portal_csrf_token()) . '">';
            $html .= '<input type="hidden" name="action" value="delete">';
            $html .= '<input type="hidden" name="id" value="' . (int) $file['id'] . '">';
            $html .= '<input type="hidden" name="return" value="' . h($return) . '">';
            $html .= '<button class="link" type="submit">Remove</button>';
            $html .= '</form></li>';
        }
        $html .= '</ul>';
    }
    $html .= '<details class="doc-attach"><summary>Attach file</summary>';
    $html .= '<form method="post" action="files.php" enctype="multipart/form-data" class="doc-upload">';
    $html .= '<input type="hidden" name="csrf" value="' . h(portal_csrf_token()) . '">';
    $html .= '<input type="hidden" name="action" value="upload">';
    $html .= '<input type="hidden" name="entity" value="' . h($entity) . '">';
    $html .= '<input type="hidden" name="entity_id" value="' . $id . '">';
    $html .= '<input type="hidden" name="return" value="' . h($return) . '">';
    $html .= '<input type="file" name="file" required>';
    $html .= '<select name="kind">';
    foreach ($meta['kinds'] as $value => $label) {
        $html .= '<option value="' . h($value) . '">' . h($label) . '</option>';
    }
    $html .= '</select>';
    $html .= '<button class="btn ghost sm" type="submit">Upload</button>';
    $html .= '</form></details></div>';
    return $html;
}

function portal_can_module(string $key, ?array $user = null): bool {
    $user = $user ?? portal_user();
    if (!$user) {
        return false;
    }
    if ($key === 'security') {
        return $user['role'] === 'admin';
    }
    foreach (portal_erp_modules($user) as $module) {
        if ($module['key'] === $key) {
            return in_array($user['role'], $module['roles'], true);
        }
    }
    return false;
}

function portal_require_module(string $key): array {
    $user = current_user_row();
    if (!portal_can_module($key, $user)) {
        http_response_code(403);
        echo 'You do not have access to this ERP module.';
        exit;
    }
    return $user;
}
