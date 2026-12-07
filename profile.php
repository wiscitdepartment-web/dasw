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
<div class="dash pf">
    <section class="dash-hero">
        <div class="dash-hero-grid">
            <div class="dash-hero-copy">
                <p class="dash-kicker"><span class="dash-dot"></span>Account</p>
                <h1>My <em>profile</em></h1>
                <p class="dash-lede">
                    <?= $isStaff
                        ? 'Add a clear photo of your face so HR and the Board can recognize you on the monitoring pages.'
                        : 'Your photo appears in the sidebar.' ?>
                </p>
            </div>
        </div>
    </section>

    <div class="dash-hazard"></div>

    <div class="pf-wrap">
        <section class="dash-panel">
            <div class="dash-panel-head">
                <div>
                    <p class="dash-kicker"><span class="dash-dot"></span>Profile</p>
                    <h2>Details</h2>
                </div>
            </div>

            <div class="pf-photo-section">
                <div id="photo-preview-wrap" class="relative shrink-0">
                    <?= user_avatar($me, 'h-32 w-32 text-3xl') ?>
                    <img id="photo-preview" alt="Selected photo preview" class="hidden h-32 w-32 rounded-full bg-muted object-cover ring-2 ring-accent">
                </div>
                <dl class="pf-details">
                    <div class="pf-name">
                        <dt>Name</dt>
                        <dd><?= e((string) $me['name']) ?></dd>
                    </div>
                    <div>
                        <dt><?= $isStaff ? 'Employee ID' : 'Username' ?></dt>
                        <dd class="pf-username"><?= e((string) $me['username']) ?></dd>
                    </div>
                    <div>
                        <dt>Position</dt>
                        <dd><?= e(user_position($me)) ?></dd>
                    </div>
                    <div>
                        <dt>Department</dt>
                        <dd><?= e((string) ($me['department_name'] ?? '—')) ?></dd>
                    </div>
                    <?php if (!empty($me['hired_on'])): ?>
                        <div>
                            <dt>Hire date</dt>
                            <dd><?= e(date('M j, Y', strtotime((string) $me['hired_on']))) ?></dd>
                        </div>
                    <?php endif; ?>
                    <div>
                        <dt>Using DASW since</dt>
                        <dd><?= e(date('M j, Y', strtotime((string) $me['joined_on']))) ?></dd>
                    </div>
                </dl>
            </div>

            <form method="post" enctype="multipart/form-data" class="pf-upload-box">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="upload">
                <label class="<?= e(ui_label()) ?>" for="photo-input"><?= $hasPhoto ? 'Change photo' : 'Upload photo' ?></label>
                <input id="photo-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required
                       class="mt-2 block w-full text-sm text-foreground file:mr-3 file:rounded-md file:border-0 file:bg-accent file:px-4 file:py-2 file:text-sm file:font-medium file:text-accent-foreground hover:file:bg-accent/90">
                <p class="pf-upload-hint">JPG, PNG, or WebP up to 5 MB. Use a front-facing photo with your face centered; it is cropped to a square.</p>
                <p id="photo-error" class="pf-error hidden" role="alert"></p>
                <div class="mt-4">
                    <button class="dash-btn dash-btn-primary" type="submit">Save photo</button>
                </div>
            </form>

            <?php if ($hasPhoto): ?>
                <form method="post" class="mt-3" onsubmit="return confirm('Remove your photo?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="remove">
                    <button class="dash-btn dash-btn-secondary dept-del" type="submit">Remove photo</button>
                </form>
            <?php endif; ?>
        </section>
    </div>
</div>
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
</div>
<?php render_footer(); ?>
