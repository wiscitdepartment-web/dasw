<?php
require __DIR__ . '/bootstrap.php';
$user = portal_require_role(['admin', 'accounting']);
$db = portal_db();

$rev = (float) $db->query("SELECT COALESCE(SUM(amount),0) FROM accounting_entries WHERE type='credit' AND account IN ('Sales Revenue')")->fetchColumn();
$exp = (float) $db->query("SELECT COALESCE(SUM(amount),0) FROM accounting_entries WHERE type='debit' AND account IN ('Materials / COGS','Payroll Expense','Operating Expense')")->fetchColumn();
$cash = (float) $db->query("SELECT COALESCE(SUM(CASE WHEN type='debit' THEN amount ELSE -amount END),0) FROM accounting_entries WHERE account='Cash'")->fetchColumn();
$arOpen = (float) $db->query("SELECT COALESCE(SUM(amount),0) FROM invoices WHERE status!='paid'")->fetchColumn();
$invVal = (float) $db->query('SELECT COALESCE(SUM(qty * unit_cost),0) FROM warehouse')->fetchColumn();
$apOpen = (float) $db->query("SELECT COALESCE(SUM(amount),0) FROM purchase_orders WHERE status IN ('draft','ordered')")->fetchColumn();
$pipeVal = (float) $db->query("SELECT COALESCE(SUM(amount),0) FROM sales_orders WHERE status IN ('quotation','confirmed')")->fetchColumn();

$monthLabels = [];
$monthRev = [];
$monthExp = [];
$monthMap = $db->query("SELECT DATE_FORMAT(entry_date, '%Y-%m') AS ym,
    COALESCE(SUM(CASE WHEN account='Sales Revenue' AND type='credit' THEN amount ELSE 0 END),0) AS revenue,
    COALESCE(SUM(CASE WHEN type='debit' AND account IN ('Materials / COGS','Payroll Expense','Operating Expense') THEN amount ELSE 0 END),0) AS expense
  FROM accounting_entries
  WHERE entry_date >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
  GROUP BY ym")->fetchAll(PDO::FETCH_UNIQUE);
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime('-' . $i . ' months'));
    $monthLabels[] = date('M Y', strtotime($ym . '-01'));
    $monthRev[] = (float) ($monthMap[$ym]['revenue'] ?? 0);
    $monthExp[] = (float) ($monthMap[$ym]['expense'] ?? 0);
}

$expenseParts = $db->query("SELECT account, COALESCE(SUM(amount),0) AS total
  FROM accounting_entries
  WHERE type='debit' AND account IN ('Materials / COGS','Payroll Expense','Operating Expense')
  GROUP BY account")->fetchAll();
$salesMix = $db->query("SELECT status, COALESCE(SUM(amount),0) AS total FROM sales_orders GROUP BY status")->fetchAll();
$invoiceMix = $db->query("SELECT status, COALESCE(SUM(amount),0) AS total FROM invoices GROUP BY status")->fetchAll();
$stockTop = $db->query('SELECT item_name, (qty * unit_cost) AS value FROM warehouse ORDER BY value DESC LIMIT 6')->fetchAll();

$charts = [
    'pnl' => ['rev' => $rev, 'exp' => $exp, 'net' => $rev - $exp],
    'position' => ['ar' => $arOpen, 'ap' => $apOpen, 'stock' => $invVal, 'cash' => max(0, $cash)],
    'months' => ['labels' => $monthLabels, 'revenue' => $monthRev, 'expense' => $monthExp],
    'expenses' => [
        'labels' => array_column($expenseParts, 'account'),
        'values' => array_map('floatval', array_column($expenseParts, 'total')),
    ],
    'sales' => [
        'labels' => array_column($salesMix, 'status'),
        'values' => array_map('floatval', array_column($salesMix, 'total')),
    ],
    'invoices' => [
        'labels' => array_column($invoiceMix, 'status'),
        'values' => array_map('floatval', array_column($invoiceMix, 'total')),
    ],
    'stock' => [
        'labels' => array_column($stockTop, 'item_name'),
        'values' => array_map('floatval', array_column($stockTop, 'value')),
    ],
];

portal_header('ERP Reports', $user);
?>
<div class="page-head">
  <div>
    <p>Live totals and charts. Line items stay in Sales, Billing, Purchase, Warehouse, and Payroll.</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="accounts.php">Chart of accounts</a>
    <a class="btn ghost" href="erp.php">ERP</a>
  </div>
</div>
<div class="metrics">
  <article class="metric"><span>Revenue</span><b><?= peso($rev) ?></b></article>
  <article class="metric"><span>Expenses</span><b><?= peso($exp) ?></b></article>
  <article class="metric"><span>Net (rev − exp)</span><b><?= peso($rev - $exp) ?></b></article>
  <article class="metric"><span>Cash movement</span><b><?= peso($cash) ?></b></article>
  <article class="metric"><span>Open AR</span><b><?= peso($arOpen) ?></b></article>
  <article class="metric"><span>Open AP</span><b><?= peso($apOpen) ?></b></article>
  <article class="metric"><span>Inventory value</span><b><?= peso($invVal) ?></b></article>
  <article class="metric"><span>Sales pipeline</span><b><?= peso($pipeVal) ?></b></article>
</div>

<div class="chart-grid">
  <section class="chart-card wide">
    <h3>Revenue vs expenses (6 months)</h3>
    <div class="chart-box tall"><canvas id="chart-trend"></canvas></div>
  </section>
  <section class="chart-card">
    <h3>Profit snapshot</h3>
    <div class="chart-box"><canvas id="chart-pnl"></canvas></div>
  </section>
  <section class="chart-card">
    <h3>Expense mix</h3>
    <div class="chart-box"><canvas id="chart-expense"></canvas></div>
  </section>
  <section class="chart-card">
    <h3>Working capital</h3>
    <div class="chart-box"><canvas id="chart-position"></canvas></div>
  </section>
  <section class="chart-card">
    <h3>Sales by stage</h3>
    <div class="chart-box"><canvas id="chart-sales"></canvas></div>
  </section>
  <section class="chart-card">
    <h3>Inventory value by item</h3>
    <div class="chart-box"><canvas id="chart-stock"></canvas></div>
  </section>
  <section class="chart-card">
    <h3>Invoice collections</h3>
    <div class="chart-box"><canvas id="chart-invoices"></canvas></div>
  </section>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(() => {
  const data = <?= json_encode($charts, JSON_UNESCAPED_UNICODE) ?>;
  const navy = "#0a1f44";
  const orange = "#e85d04";
  const green = "#17803d";
  const blue = "#1d4ed8";
  const red = "#c1121f";
  const muted = "#94a3b8";
  const peso = (v) => "₱" + Number(v || 0).toLocaleString(undefined, { maximumFractionDigits: 0 });
  const moneyTick = { ticks: { callback: (v) => peso(v) } };
  const tooltip = { callbacks: { label: (ctx) => (ctx.dataset.label ? ctx.dataset.label + ": " : "") + peso(ctx.raw) } };
  Chart.defaults.font.family = '"Source Sans 3", Arial, sans-serif';
  Chart.defaults.color = "#66758b";
  Chart.defaults.plugins.legend.labels.boxWidth = 12;

  const el = (id) => document.getElementById(id);

  new Chart(el("chart-trend"), {
    type: "line",
    data: {
      labels: data.months.labels,
      datasets: [
        { label: "Revenue", data: data.months.revenue, borderColor: orange, backgroundColor: "rgb(232 93 4 / 0.12)", fill: true, tension: 0.35 },
        { label: "Expenses", data: data.months.expense, borderColor: navy, backgroundColor: "rgb(10 31 68 / 0.08)", fill: true, tension: 0.35 },
      ],
    },
    options: { maintainAspectRatio: false, scales: { y: moneyTick }, plugins: { tooltip } },
  });

  new Chart(el("chart-pnl"), {
    type: "bar",
    data: {
      labels: ["Revenue", "Expenses", "Net"],
      datasets: [{ data: [data.pnl.rev, data.pnl.exp, data.pnl.net], backgroundColor: [orange, navy, green], borderRadius: 6 }],
    },
    options: { maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip }, scales: { y: moneyTick } },
  });

  new Chart(el("chart-expense"), {
    type: "doughnut",
    data: {
      labels: data.expenses.labels.length ? data.expenses.labels : ["No expenses yet"],
      datasets: [{ data: data.expenses.values.length ? data.expenses.values : [1], backgroundColor: [orange, navy, blue, muted] }],
    },
    options: { maintainAspectRatio: false, plugins: { tooltip } },
  });

  new Chart(el("chart-position"), {
    type: "bar",
    data: {
      labels: ["AR", "AP", "Inventory", "Cash"],
      datasets: [{ data: [data.position.ar, data.position.ap, data.position.stock, data.position.cash], backgroundColor: [blue, red, navy, green], borderRadius: 6 }],
    },
    options: { maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip }, scales: { y: moneyTick } },
  });

  new Chart(el("chart-sales"), {
    type: "doughnut",
    data: {
      labels: data.sales.labels.length ? data.sales.labels : ["No sales yet"],
      datasets: [{ data: data.sales.values.length ? data.sales.values : [1], backgroundColor: [blue, orange, green, muted, red] }],
    },
    options: { maintainAspectRatio: false, plugins: { tooltip } },
  });

  new Chart(el("chart-invoices"), {
    type: "doughnut",
    data: {
      labels: data.invoices.labels.length ? data.invoices.labels : ["No invoices yet"],
      datasets: [{ data: data.invoices.values.length ? data.invoices.values : [1], backgroundColor: [red, orange, green, muted] }],
    },
    options: { maintainAspectRatio: false, plugins: { tooltip } },
  });

  new Chart(el("chart-stock"), {
    type: "bar",
    data: {
      labels: data.stock.labels,
      datasets: [{ label: "Value", data: data.stock.values, backgroundColor: navy, borderRadius: 6 }],
    },
    options: { indexAxis: "y", maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip }, scales: { x: moneyTick } },
  });
})();
</script>
<?php portal_footer(); ?>
