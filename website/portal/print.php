<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_login();
$db = portal_db();
$type = (string) ($_GET['type'] ?? '');
$id = (int) ($_GET['id'] ?? 0);

$doc = null;
try {
    if ($type === 'quote') {
        if (!erp_file_can('sales_order', $user)) {
            throw new RuntimeException('No access.');
        }
        $stmt = $db->prepare(
            'SELECT s.*, c.name AS party, c.contact, c.email, c.phone, c.city, p.name AS project_name, u.name AS prepared
             FROM sales_orders s
             JOIN customers c ON c.id = s.customer_id
             LEFT JOIN projects p ON p.id = s.project_id
             LEFT JOIN users u ON u.id = s.created_by
             WHERE s.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Quotation not found.');
        }
        $doc = [
            'title' => $row['status'] === 'quotation' ? 'Quotation' : 'Sales Order',
            'ref' => $row['ref'],
            'date' => $row['order_date'] ?: substr((string) $row['created_at'], 0, 10),
            'party_label' => 'Customer',
            'party' => $row['party'],
            'meta' => array_filter([
                'Contact' => $row['contact'],
                'Email' => $row['email'],
                'Phone' => $row['phone'],
                'City' => $row['city'],
                'Project' => $row['project_name'],
                'Status' => ucfirst((string) $row['status']),
            ]),
            'lines' => [['item' => $row['title'], 'qty' => '1', 'amount' => (float) $row['amount']]],
            'note' => 'This quotation is valid for 30 days. VAT is billed on invoice.',
            'prepared' => $row['prepared'] ?: $user['name'],
        ];
    } elseif ($type === 'invoice') {
        if (!erp_file_can('invoice', $user)) {
            throw new RuntimeException('No access.');
        }
        $stmt = $db->prepare(
            'SELECT i.*, p.name AS project_name, s.ref AS so_ref, s.title, s.amount AS net_amount, s.vat_amount, u.name AS prepared
             FROM invoices i
             LEFT JOIN projects p ON p.id = i.project_id
             LEFT JOIN sales_orders s ON s.id = i.sales_order_id
             LEFT JOIN users u ON u.id = i.created_by
             WHERE i.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Invoice not found.');
        }
        $vat = (float) ($row['vat_amount'] ?? 0);
        $net = (float) ($row['net_amount'] ?? 0);
        $total = (float) $row['amount'];
        $lines = [];
        if ($row['title']) {
            $lines[] = ['item' => $row['title'], 'qty' => '1', 'amount' => $net > 0 ? $net : $total];
            if ($vat > 0) {
                $lines[] = ['item' => 'VAT 12%', 'qty' => '', 'amount' => $vat];
            }
        } else {
            $lines[] = ['item' => 'Services / materials', 'qty' => '1', 'amount' => $total];
        }
        $doc = [
            'title' => 'Sales Invoice',
            'ref' => $row['invoice_no'],
            'date' => substr((string) $row['created_at'], 0, 10),
            'party_label' => 'Bill to',
            'party' => $row['client'],
            'meta' => array_filter([
                'Project' => $row['project_name'],
                'Sales order' => $row['so_ref'],
                'Due' => $row['due_date'],
                'Status' => ucfirst((string) $row['status']),
            ]),
            'lines' => $lines,
            'total' => $total,
            'note' => 'Please make payment payable to Warlen Industrial Sales Corporation.',
            'prepared' => $row['prepared'] ?: $user['name'],
        ];
    } elseif ($type === 'po') {
        if (!erp_file_can('purchase_order', $user)) {
            throw new RuntimeException('No access.');
        }
        $stmt = $db->prepare(
            'SELECT p.*, v.name AS party, v.contact, v.phone, u.name AS prepared
             FROM purchase_orders p
             JOIN vendors v ON v.id = p.vendor_id
             LEFT JOIN users u ON u.id = p.created_by
             WHERE p.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Purchase order not found.');
        }
        $qty = erp_qty_label((float) ($row['qty'] ?? 1)) . ' ' . ($row['unit'] ?: 'pc');
        $item = trim((string) ($row['sku'] ? $row['sku'] . ' — ' : '') . $row['items']);
        $doc = [
            'title' => 'Purchase Order',
            'ref' => $row['ref'],
            'date' => $row['order_date'] ?: substr((string) $row['created_at'], 0, 10),
            'party_label' => 'Vendor',
            'party' => $row['party'],
            'meta' => array_filter([
                'Contact' => $row['contact'],
                'Phone' => $row['phone'],
                'Status' => ucfirst((string) $row['status']),
            ]),
            'lines' => [['item' => $item, 'qty' => $qty, 'amount' => (float) $row['amount']]],
            'note' => 'Deliver to the Deka warehouse or site named on this order. Attach the vendor DR/SI when received.',
            'prepared' => $row['prepared'] ?: $user['name'],
        ];
    } elseif ($type === 'dr') {
        if (!erp_file_can('logistics', $user)) {
            throw new RuntimeException('No access.');
        }
        $stmt = $db->prepare(
            'SELECT l.*, u.name AS prepared FROM logistics l LEFT JOIN users u ON u.id = l.created_by WHERE l.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Delivery record not found.');
        }
        $outgoing = ($row['direction'] ?? '') === 'outgoing';
        $doc = [
            'title' => $outgoing ? 'Delivery Receipt' : 'Receiving Report',
            'ref' => $row['ref'],
            'date' => $row['order_date'] ?: substr((string) $row['created_at'], 0, 10),
            'party_label' => $outgoing ? 'Deliver to' : 'Vendor',
            'party' => $outgoing ? ($row['destination'] ?: 'Site') : ($row['vendor'] ?: '—'),
            'meta' => array_filter([
                'Status' => ucfirst((string) $row['status']),
            ]),
            'lines' => [[
                'item' => $row['items'],
                'qty' => erp_qty_label((float) $row['qty']),
                'amount' => (float) ($row['total_cost'] ?? 0),
            ]],
            'hide_amount' => $outgoing && (float) ($row['total_cost'] ?? 0) <= 0,
            'note' => $outgoing ? 'Received in good order and condition.' : 'Checked against the vendor delivery receipt.',
            'prepared' => $row['prepared'] ?: $user['name'],
            'sign_right' => $outgoing ? 'Received by' : 'Inspected by',
        ];
    } elseif ($type === 'payslip') {
        if (!erp_file_can('payroll', $user)) {
            throw new RuntimeException('No access.');
        }
        $stmt = $db->prepare(
            'SELECT p.*, e.name AS party, e.job_title, e.department, u.name AS prepared
             FROM payroll_entries p
             JOIN employees e ON e.id = p.employee_id
             LEFT JOIN users u ON u.id = p.created_by
             WHERE p.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Payslip not found.');
        }
        $doc = [
            'title' => 'Payslip',
            'ref' => 'PAY-' . $row['period'] . '-' . $row['employee_id'],
            'date' => $row['paid_at'] ?: substr((string) $row['created_at'], 0, 10),
            'party_label' => 'Employee',
            'party' => $row['party'],
            'meta' => array_filter([
                'Position' => $row['job_title'],
                'Department' => $row['department'],
                'Period' => $row['period'],
                'Status' => ucfirst((string) $row['status']),
            ]),
            'lines' => [
                ['item' => 'Basic pay', 'qty' => '', 'amount' => (float) $row['basic_pay']],
                ['item' => 'Deductions', 'qty' => '', 'amount' => (float) $row['deductions']],
            ],
            'total' => (float) $row['net_pay'],
            'total_label' => 'Net pay',
            'note' => 'Confidential. For the employee named above.',
            'prepared' => $row['prepared'] ?: $user['name'],
            'sign_right' => 'Employee',
        ];
    } else {
        throw new RuntimeException('Unknown document.');
    }
} catch (Throwable $e) {
    http_response_code(404);
    echo h($e->getMessage());
    exit;
}

$hideAmount = !empty($doc['hide_amount']);
$total = $doc['total'] ?? null;
if ($total === null && !$hideAmount) {
    $total = 0;
    foreach ($doc['lines'] as $line) {
        $total += (float) $line['amount'];
    }
}
$logo = portal_asset('images/wisc-mark.png') . '?v=4';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($doc['ref'] . ' ' . $doc['title']) ?></title>
  <link rel="icon" type="image/png" href="<?= h(portal_asset('images/wisc-mark.png')) ?>?v=4">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    :root { --navy:#0a1f44; --muted:#66758b; --line:#e6ebf2; --orange:#e85d04; }
    * { box-sizing: border-box; }
    body { margin: 0; font: 15px/1.45 "Source Sans 3", Arial, sans-serif; color: #15233b; background: #eef2f8; }
    .bar {
      position: sticky; top: 0; z-index: 2;
      display: flex; justify-content: space-between; align-items: center; gap: 1rem;
      padding: 0.7rem 1rem; background: #fff; border-bottom: 1px solid var(--line);
    }
    .bar p { margin: 0; color: var(--muted); font-size: 13px; }
    .btn {
      background: var(--orange); color: #fff; border: 0; border-radius: 8px;
      padding: 0.45rem 0.9rem; font-weight: 700; cursor: pointer;
    }
    .sheet {
      width: min(210mm, 100% - 2rem); margin: 1.25rem auto 2rem;
      background: #fff; padding: 18mm 16mm; box-shadow: 0 8px 30px rgb(10 31 68 / 0.12);
    }
    .head { display: flex; justify-content: space-between; gap: 1.5rem; padding-bottom: 1rem; border-bottom: 2px solid var(--navy); }
    .brand { display: flex; gap: 0.75rem; align-items: center; }
    .brand img { width: 52px; height: 52px; }
    .brand strong { display: block; font-size: 1.25rem; color: var(--navy); }
    .brand small { color: var(--muted); }
    .doc-id { text-align: right; }
    .doc-id b { display: block; font-size: 1.35rem; color: var(--navy); letter-spacing: -0.02em; }
    .doc-id span { color: var(--muted); font-size: 13px; }
    .party { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin: 1.1rem 0; }
    .party h3 { margin: 0 0 0.25rem; font-size: 11px; letter-spacing: 0.08em; text-transform: uppercase; color: var(--muted); }
    .party p { margin: 0; }
    table { width: 100%; border-collapse: collapse; margin: 0.5rem 0 1rem; }
    th, td { padding: 0.55rem 0.4rem; border-bottom: 1px solid var(--line); text-align: left; vertical-align: top; }
    th { font-size: 11px; letter-spacing: 0.06em; text-transform: uppercase; color: var(--muted); }
    td.num, th.num { text-align: right; white-space: nowrap; }
    tfoot td { font-weight: 700; border-bottom: 0; padding-top: 0.8rem; color: var(--navy); }
    .note { color: var(--muted); font-size: 13px; }
    .signs { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-top: 2.4rem; }
    .signs p { margin: 0 0 2.2rem; font-size: 13px; color: var(--muted); }
    .signs b { display: block; border-top: 1px solid #cfd8e6; padding-top: 0.35rem; color: var(--navy); }
    .foot { margin-top: 1.8rem; font-size: 12px; color: var(--muted); }
    @media print {
      body { background: #fff; }
      .bar { display: none; }
      .sheet { width: auto; margin: 0; padding: 0; box-shadow: none; }
      @page { size: A4; margin: 14mm; }
    }
  </style>
</head>
<body>
  <div class="bar">
    <p>Print this page and choose <strong>Save as PDF</strong>.</p>
    <button class="btn" type="button" onclick="window.print()">Print / Save PDF</button>
  </div>
  <article class="sheet">
    <header class="head">
      <div class="brand">
        <img src="<?= h($logo) ?>" alt="Deka Sales">
        <div>
          <strong>Deka Sales</strong>
          <small>Warlen Industrial Sales Corporation</small>
        </div>
      </div>
      <div class="doc-id">
        <b><?= h($doc['title']) ?></b>
        <span><?= h($doc['ref']) ?><br><?= h(date('M j, Y', strtotime((string) $doc['date']))) ?></span>
      </div>
    </header>
    <section class="party">
      <div>
        <h3><?= h($doc['party_label']) ?></h3>
        <p><strong><?= h($doc['party']) ?></strong></p>
      </div>
      <div>
        <h3>Details</h3>
        <?php foreach ($doc['meta'] as $label => $value): ?>
          <p><?= h($label) ?>: <?= h((string) $value) ?></p>
        <?php endforeach; ?>
      </div>
    </section>
    <table>
      <thead>
        <tr>
          <th>Description</th>
          <th>Qty</th>
          <?php if (!$hideAmount): ?><th class="num">Amount</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($doc['lines'] as $line): ?>
          <tr>
            <td><?= h($line['item']) ?></td>
            <td><?= h((string) $line['qty']) ?></td>
            <?php if (!$hideAmount): ?><td class="num"><?= peso($line['amount']) ?></td><?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <?php if (!$hideAmount): ?>
      <tfoot>
        <tr>
          <td colspan="2"><?= h($doc['total_label'] ?? 'Total') ?></td>
          <td class="num"><?= peso($total) ?></td>
        </tr>
      </tfoot>
      <?php endif; ?>
    </table>
    <p class="note"><?= h($doc['note']) ?></p>
    <div class="signs">
      <div>
        <p>Prepared by</p>
        <b><?= h($doc['prepared']) ?></b>
      </div>
      <div>
        <p><?= h($doc['sign_right'] ?? 'Approved / received by') ?></p>
        <b>&nbsp;</b>
      </div>
    </div>
    <p class="foot">Warlen Building, Greenplains Alijis National Road, Bacolod City 6100 · deka_bcd.sservice@yahoo.com · 0919-991-0946<br>Bacolod · Iloilo · Palawan · Makati</p>
  </article>
</body>
</html>
