<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_manager();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'create') {
        $name = clean_line(posted_text($_POST, 'name'));
        $exists = db()->prepare('SELECT name FROM departments WHERE name = ? LIMIT 1');
        $exists->execute([$name]);
        $existing = $exists->fetchColumn();
        if ($name === '') {
            flash('error', 'Department name is required.');
        } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            flash('error', 'Department name must be 2 to 120 characters.');
        } elseif ($existing !== false) {
            flash('error', 'A department named ' . $existing . ' already exists.');
        } else {
            try {
                $stmt = db()->prepare('INSERT INTO departments (name, created_by) VALUES (?, ?)');
                $stmt->execute([$name, (int) $user['id']]);
                flash('success', 'Department created.');
            } catch (PDOException $e) {
                flash('error', 'Department already exists or could not be saved.');
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) posted_text($_POST, 'id');
        $staff = db()->prepare('SELECT COUNT(*) FROM users WHERE department_id = ? AND active = 1');
        $staff->execute([$id]);
        $assigned = (int) $staff->fetchColumn();
        if ($assigned > 0) {
            flash('error', 'This department still has ' . $assigned . ' active staff. Move them to another department under Users first.');
        } else {
            $stmt = db()->prepare('DELETE FROM departments WHERE id = ?');
            $stmt->execute([$id]);
            flash('success', 'Department deleted.');
        }
    }
    redirect('manager/departments.php');
}

$total = (int) db()->query('SELECT COUNT(*) FROM departments')->fetchColumn();
$pager = paginate($total, 10);

$stmt = db()->prepare(
    'SELECT d.*, (SELECT COUNT(*) FROM users u WHERE u.department_id = d.id AND u.active = 1) AS staff_count
     FROM departments d
     ORDER BY d.name ASC
     LIMIT ? OFFSET ?'
);
$stmt->bindValue(1, $pager['per_page'], PDO::PARAM_INT);
$stmt->bindValue(2, $pager['offset'], PDO::PARAM_INT);
$stmt->execute();
$departments = $stmt->fetchAll();

render_header('Departments', $user);
?>
<div class="dash dept">
    <section class="dash-hero">
        <div class="dash-hero-grid">
            <div class="dash-hero-copy">
                <p class="dash-kicker"><span class="dash-dot"></span>Organization</p>
                <h1>Departments</h1>
                <p class="dash-lede">Create departments, then assign staff under Users.</p>
            </div>
            <aside class="dash-hero-card">
                <p class="dash-hero-card-label">Departments</p>
                <strong><?= $total ?></strong>
                <p>Manage org units and staffing.</p>
            </aside>
        </div>
    </section>

    <div class="dash-hazard"></div>

    <section class="dash-panel">
        <div class="dash-panel-head">
            <div>
                <p class="dash-kicker"><span class="dash-dot"></span>New</p>
                <h2>Add department</h2>
            </div>
        </div>
        <form method="post" class="dept-create">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <label class="dept-create-field <?= e(ui_label()) ?>">New department
                <input class="<?= e(ui_input()) ?>" type="text" name="name" required minlength="2" maxlength="120" placeholder="e.g. Accounting">
            </label>
            <button class="dash-btn dash-btn-primary" type="submit">Add</button>
        </form>
    </section>

    <section class="dash-panel">
        <div class="dash-panel-head">
            <div>
                <p class="dash-kicker"><span class="dash-dot"></span>Directory</p>
                <h2>All departments</h2>
            </div>
            <span class="dash-chip"><?= count($departments) ?> shown</span>
        </div>
        <?php if (!$departments): ?>
            <p class="dept-empty">No departments yet. Add one above.</p>
        <?php else: ?>
            <div class="dept-cards md:hidden">
                <?php foreach ($departments as $dept): ?>
                    <article class="dept-card">
                        <div class="dept-card-head">
                            <span class="dept-name"><?= e($dept['name']) ?></span>
                        </div>
                        <div class="dept-count">Active staff: <?= (int) $dept['staff_count'] ?></div>
                        <form method="post" class="mt-3" onsubmit="return confirm('Delete this department?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $dept['id'] ?>">
                            <button class="dash-btn dash-btn-secondary dept-del" type="submit">Delete</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="emp-table-wrap hidden md:block">
                <table class="emp-table dept-table">
                    <thead>
                        <tr>
                            <th class="<?= e(ui_th()) ?>">Name</th>
                            <th class="<?= e(ui_th()) ?>">Active staff</th>
                            <th class="<?= e(ui_th()) ?>"></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($departments as $dept): ?>
                        <tr>
                            <td class="<?= e(ui_td()) ?>"><span class="dept-name"><?= e($dept['name']) ?></span></td>
                            <td class="<?= e(ui_td()) ?>"><?= (int) $dept['staff_count'] ?></td>
                            <td class="<?= e(ui_td()) ?>">
                                <form method="post" onsubmit="return confirm('Delete this department?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $dept['id'] ?>">
                                    <button class="dash-btn dash-btn-secondary dept-del" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <?php render_pagination('manager/departments.php', $pager, [], 'Departments pagination'); ?>
    </section>
</div>
<?php render_footer(); ?>
