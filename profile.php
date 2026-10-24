<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_login();
ensure_user_photo_column();
$userId = (int) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'upload');
    if ($action === 'remove') {
        delete_user_photo($userId);
        flash('success', 'Photo removed.');
    } else {
        $error = save_user_photo($userId, $_FILES['photo'] ?? []);
        if ($error !== null) {
            flash('error', $error);
        } else {
            flash('success', 'Photo saved. HR and the Board will now see it in monitoring.');
        }
    }
    redirect('profile.php');
}

$stmt = db()->prepare(
    "SELECT u.id, u.name, u.username, u.role, u.position, u.photo,
            COALESCE(u.joined_on, DATE(u.created_at)) AS joined_on, d.name AS department_name,
            " . (ensure_user_hired_column() ? 'u.hired_on' : 'NULL AS hired_on') . "
     FROM users u
     LEFT JOIN departments d ON d.id = u.department_id
     WHERE u.id = ? LIMIT 1"
);
$stmt->execute([$userId]);
$me = $stmt->fetch() ?: $user + ['photo' => null];
$hasPhoto = !empty($me['photo']);
$isStaff = ($user['role'] ?? '') === 'staff';

render_header('My profile', $user);
?>
<section class="<?= e(ui_panel()) ?> mx-auto max-w-2xl">
    <div class="<?= e(ui_card_header()) ?>">
        <h1 class="<?= e(ui_card_title()) ?>">My profile</h1>
        <p class="<?= e(ui_card_desc()) ?>">
            <?= $isStaff
                ? 'Add a clear photo of your face so HR and the Board can recognize you on the monitoring pages.'
                : 'Your photo appears in the sidebar.' ?>
        </p>
    </div>

    <div class="flex flex-col items-center gap-5 sm:flex-row sm:items-start">
        <div id="photo-preview-wrap" class="relative shrink-0">
            <?= user_avatar($me, 'h-32 w-32 text-3xl') ?>
            <img id="photo-preview" alt="Selected photo preview" class="hidden h-32 w-32 rounded-full bg-muted object-cover ring-2 ring-accent">
        </div>
        <dl class="grid w-full grid-cols-2 gap-x-4 gap-y-3 text-sm">
            <div class="col-span-2">
                <dt class="text-xs text-muted-foreground">Name</dt>
                <dd class="mt-0.5 text-base font-semibold text-foreground"><?= e((string) $me['name']) ?></dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground"><?= $isStaff ? 'Employee ID' : 'Username' ?></dt>
                <dd class="mt-0.5 font-mono font-medium text-foreground"><?= e((string) $me['username']) ?></dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">Position</dt>
                <dd class="mt-0.5 font-medium text-foreground"><?= e(user_position($me)) ?></dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">Department</dt>
                <dd class="mt-0.5 font-medium text-foreground"><?= e((string) ($me['department_name'] ?? '—')) ?></dd>
            </div>
            <?php if (!empty($me['hired_on'])): ?>
                <div>
                    <dt class="text-xs text-muted-foreground">Hire date</dt>
                    <dd class="mt-0.5 font-medium text-foreground"><?= e(date('M j, Y', strtotime((string) $me['hired_on']))) ?></dd>
                </div>
            <?php endif; ?>
            <div>
                <dt class="text-xs text-muted-foreground">Using DASW since</dt>
                <dd class="mt-0.5 font-medium text-foreground"><?= e(date('M j, Y', strtotime((string) $me['joined_on']))) ?></dd>
            </div>
        </dl>
    </div>

    <form method="post" enctype="multipart/form-data" class="mt-6 rounded-lg border border-border bg-muted/40 p-4">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="upload">
        <label class="<?= e(ui_label()) ?>" for="photo-input"><?= $hasPhoto ? 'Change photo' : 'Upload photo' ?></label>
        <input id="photo-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required
               class="mt-2 block w-full text-sm text-foreground file:mr-3 file:rounded-md file:border-0 file:bg-accent file:px-4 file:py-2 file:text-sm file:font-medium file:text-accent-foreground hover:file:bg-accent/90">
        <p class="mt-2 text-xs text-muted-foreground">JPG, PNG, or WebP up to 5 MB. Use a front-facing photo with your face centered; it is cropped to a square.</p>
        <p id="photo-error" class="mt-2 hidden text-sm text-destructive" role="alert"></p>
        <div class="mt-4 flex flex-col gap-2 sm:flex-row">
            <button class="<?= e(ui_btn()) ?>" type="submit">Save photo</button>
        </div>
    </form>

    <?php if ($hasPhoto): ?>
        <form method="post" class="mt-3" onsubmit="return confirm('Remove your photo?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="remove">
            <button class="<?= e(ui_btn('link')) ?> text-destructive" type="submit">Remove photo</button>
        </form>
    <?php endif; ?>
</section>
<script>
(function () {
    var input = document.getElementById('photo-input');
    var preview = document.getElementById('photo-preview');
    var error = document.getElementById('photo-error');
    if (!input || !preview) return;
    var current = preview.previousElementSibling;
    input.addEventListener('change', function () {
        error.classList.add('hidden');
        var file = input.files && input.files[0];
        if (!file) return;
        if (file.size > 5 * 1024 * 1024) {
            error.textContent = 'The photo is too large. Use an image up to 5 MB.';
            error.classList.remove('hidden');
            input.value = '';
            return;
        }
        var reader = new FileReader();
        reader.onload = function (ev) {
            preview.src = ev.target.result;
            preview.classList.remove('hidden');
            if (current) current.classList.add('hidden');
        };
        reader.readAsDataURL(file);
    });
})();
</script>
<?php render_footer(); ?>
