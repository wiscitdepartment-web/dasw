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
<section class="<?= e(ui_panel()) ?>">
    <h1 class="text-2xl font-semibold tracking-tight text-foreground">Departments</h1>
    <p class="mt-1 text-sm text-muted-foreground">Create departments, then assign staff under Users.</p>
    <form method="post" class="mt-4 grid gap-3 sm:flex sm:flex-wrap sm:items-end">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <label class="<?= e(ui_label()) ?> w-full sm:min-w-[220px] sm:flex-1">New department
            <input class="<?= e(ui_input()) ?>" type="text" name="name" required minlength="2" maxlength="120" placeholder="e.g. Accounting">
        </label>
        <button class="<?= e(ui_btn()) ?>" type="submit">Add</button>
    </form>
</section>
<section class="<?= e(ui_panel()) ?>">
    <div class="space-y-3 md:hidden">
        <?php if (!$departments): ?>
            <p class="text-sm text-muted-foreground">No departments yet. Add one above.</p>
        <?php endif; ?>
        <?php foreach ($departments as $dept): ?>
            <article class="rounded-lg border border-border bg-muted/50 p-3">
                <div class="font-semibold text-foreground"><?= e($dept['name']) ?></div>
                <div class="mt-1 text-sm text-muted-foreground">Active staff: <?= (int) $dept['staff_count'] ?></div>
                <form method="post" class="mt-3" onsubmit="return confirm('Delete this department?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $dept['id'] ?>">
                    <button class="<?= e(ui_btn('danger')) ?>" type="submit">Delete</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
    <div class="hidden overflow-x-auto rounded-lg border border-border md:block">
        <table class="min-w-full border-collapse">
            <thead>
                <tr>
                    <th class="<?= e(ui_th()) ?> sticky top-0">Name</th>
                    <th class="<?= e(ui_th()) ?> sticky top-0">Active staff</th>
                    <th class="<?= e(ui_th()) ?> sticky top-0"></th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$departments): ?>
                <tr><td class="<?= e(ui_td()) ?> text-muted-foreground" colspan="3">No departments yet. Add one above.</td></tr>
            <?php endif; ?>
            <?php foreach ($departments as $dept): ?>
                <tr class="odd:bg-white even:bg-muted/50/60">
                    <td class="<?= e(ui_td()) ?> font-medium"><?= e($dept['name']) ?></td>
                    <td class="<?= e(ui_td()) ?>"><?= (int) $dept['staff_count'] ?></td>
                    <td class="<?= e(ui_td()) ?>">
                        <form method="post" onsubmit="return confirm('Delete this department?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $dept['id'] ?>">
                            <button class="<?= e(ui_btn('danger')) ?>" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php render_pagination('manager/departments.php', $pager, [], 'Departments pagination'); ?>
</section>
<?php render_footer(); ?>
