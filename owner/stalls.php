<?php
require_once '../includes/dashboard-shell.php';
require_once __DIR__ . '/includes/owner-helpers.php';

$user = require_role('owner');
$ownerId = owner_require_profile($user);
$pdo = db();

$error = '';
$notice = $_SESSION['owner_stalls_notice'] ?? '';
unset($_SESSION['owner_stalls_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
    $stallId = filter_var($_POST['stall_id'] ?? null, FILTER_VALIDATE_INT);
    $code = trim((string) ($_POST['stall_code'] ?? ''));
    $typeId = filter_var($_POST['type_id'] ?? null, FILTER_VALIDATE_INT);
    $location = trim((string) ($_POST['location'] ?? ''));
    $size = trim((string) ($_POST['size'] ?? ''));
    $dailyRate = isset($_POST['daily_rate']) && is_string($_POST['daily_rate']) ? trim($_POST['daily_rate']) : '';
    $status = isset($_POST['status']) && is_string($_POST['status']) ? $_POST['status'] : '';
    $newImagePath = null;
    $oldImagePath = null;

    $csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : null;
    if (!csrf_valid($csrf)) {
        $error = 'Your session expired. Please try again.';
    } elseif ($action !== 'update' || !$stallId || $stallId < 1
        || $code === '' || strlen($code) > 20
        || !$typeId || $typeId < 1
        || strlen($location) > 100 || strlen($size) > 30
        || preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $dailyRate) !== 1
        || (float) $dailyRate <= 0
        || !in_array($status, ['active', 'maintenance', 'inactive'], true)) {
        $error = 'Check the stall code, type, location, size, daily rate, and status, then try again.';
    } else {
        try {
            $pdo->beginTransaction();
            try {
                $lock = $pdo->prepare('SELECT stall_id, image_path FROM stalls WHERE stall_id = ? AND owner_id = ? FOR UPDATE');
                $lock->execute([$stallId, $ownerId]);
                $lockedStall = $lock->fetch();
                if (!$lockedStall) {
                    throw new RuntimeException('That stall could not be found for your account.');
                }
                $oldImagePath = $lockedStall['image_path'];
                if ($status !== 'active') {
                    $reservationCheck = $pdo->prepare(
                        "SELECT COUNT(*)
                           FROM bookings
                          WHERE stall_id = ?
                            AND status IN ('pending', 'approved')
                            AND end_date >= CURDATE()"
                    );
                    $reservationCheck->execute([$stallId]);
                    if ((int) $reservationCheck->fetchColumn() > 0) {
                        throw new RuntimeException('This stall has upcoming bookings and cannot be taken offline.');
                    }
                }
                $imagePath = $oldImagePath;
                if (isset($_FILES['stall_image']) && is_array($_FILES['stall_image'])
                    && ($_FILES['stall_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $newImagePath = owner_store_stall_image($_FILES['stall_image']);
                    $imagePath = $newImagePath;
                }
                $stmt = $pdo->prepare(
                    'UPDATE stalls
                        SET type_id = ?, stall_code = ?, location = ?, size = ?, daily_rate = ?, image_path = ?, status = ?
                      WHERE stall_id = ? AND owner_id = ?'
                );
                $stmt->execute([
                    $typeId,
                    $code,
                    $location ?: null,
                    $size ?: null,
                    number_format((float) $dailyRate, 2, '.', ''),
                    $imagePath,
                    $status,
                    $stallId,
                    $ownerId,
                ]);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                owner_delete_stall_image($newImagePath);
                throw $e;
            }
            if ($newImagePath !== null) {
                owner_delete_stall_image($oldImagePath);
            }
            $notice = 'The stall was updated.';

            $_SESSION['owner_stalls_notice'] = $notice;
            header('Location: stalls.php');
            exit;
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        } catch (PDOException $e) {
            error_log('Owner stall save error: ' . $e->getMessage());
            $error = (string) ($e->errorInfo[1] ?? 0) === '1062'
                ? 'That stall code is already in use.'
                : 'The stall could not be saved. Check the stall type and try again.';
        }
    }
}

$types = [];
$stalls = [];
$loadError = '';
try {
    $types = $pdo->query('SELECT type_id, type_name FROM stall_types ORDER BY type_name')->fetchAll();
    $stmt = $pdo->prepare(
        'SELECT s.stall_id, s.stall_code, s.location, s.size, s.status, s.type_id,
                COALESCE(s.daily_rate, t.daily_rate) AS daily_rate, s.image_path, t.type_name
           FROM stalls s
           JOIN stall_types t ON t.type_id = s.type_id
          WHERE s.owner_id = ?
          ORDER BY s.stall_code'
    );
    $stmt->execute([$ownerId]);
    $stalls = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Owner stalls load error: ' . $e->getMessage());
    $loadError = 'Stalls could not be loaded. Please try again later.';
}

function dashboard_content(): void
{
    global $types, $stalls, $error, $notice, $loadError;
    ?>
    <?php if ($error !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($notice !== ''): ?><div class="badge badge-success" role="status"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
    <?php if ($loadError !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($loadError) ?></div><?php endif; ?>
    <section class="data-card">
        <div class="panel-header"><h3>Stalls owned</h3><span class="badge badge-info"><?= count($stalls) ?> stalls</span></div>
        <div class="table-wrap"><table><thead><tr><th>Code</th><th>Location</th><th>Size</th><th>Type</th><th>Daily rate</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        <?php if (!$stalls): ?>
            <tr><td colspan="7">No stalls are assigned to your account.</td></tr>
        <?php else: foreach ($stalls as $stall): $stallImage = owner_stall_image_url($stall['image_path'] ?? null); ?>
            <tr>
                <td><strong><?= htmlspecialchars($stall['stall_code']) ?></strong></td>
                <td><?= htmlspecialchars($stall['location'] ?? '—') ?></td>
                <td><?= htmlspecialchars($stall['size'] ?? '—') ?></td>
                <td><?= htmlspecialchars($stall['type_name']) ?></td>
                <td>₱<?= number_format((float) $stall['daily_rate'], 2) ?></td>
                <td><span class="badge <?= $stall['status'] === 'active' ? 'badge-success' : 'badge-warning' ?>"><?= htmlspecialchars(ucfirst($stall['status'])) ?></span></td>
                <td>
                    <button class="btn btn-outline" type="button" onclick="document.getElementById('stall-view-<?= (int) $stall['stall_id'] ?>').showModal()">View</button>
                    <dialog id="stall-view-<?= (int) $stall['stall_id'] ?>" aria-labelledby="stall-view-title-<?= (int) $stall['stall_id'] ?>" style="max-width:560px;width:calc(100% - 32px);border:0;border-radius:12px;padding:24px">
                        <div class="panel-header"><h3 id="stall-view-title-<?= (int) $stall['stall_id'] ?>">Stall <?= htmlspecialchars($stall['stall_code']) ?></h3></div>
                        <div class="activity-list">
                            <?php if ($stallImage !== null): ?><img src="<?= htmlspecialchars($stallImage) ?>" alt="Stall <?= htmlspecialchars($stall['stall_code']) ?>" style="display:block;width:100%;max-height:240px;object-fit:cover;border-radius:10px;margin-bottom:16px"><?php endif; ?>
                            <div class="activity-item"><div><strong>Location</strong><small><?= htmlspecialchars($stall['location'] ?? 'Not provided') ?></small></div></div>
                            <div class="activity-item"><div><strong>Size</strong><small><?= htmlspecialchars($stall['size'] ?? 'Not provided') ?></small></div></div>
                            <div class="activity-item"><div><strong>Type</strong><small><?= htmlspecialchars($stall['type_name']) ?></small></div></div>
                            <div class="activity-item"><div><strong>Daily rate</strong><small>₱<?= number_format((float) $stall['daily_rate'], 2) ?></small></div></div>
                            <div class="activity-item"><div><strong>Status</strong><small><?= htmlspecialchars(ucfirst($stall['status'])) ?></small></div></div>
                        </div>
                        <form method="dialog" style="display:flex;justify-content:flex-end;margin-top:16px"><button class="btn btn-primary" type="submit">Close</button></form>
                    </dialog>
                    <details>
                        <summary>Edit</summary>
                        <form method="post" action="stalls.php" enctype="multipart/form-data" class="form-grid" style="min-width:420px;padding:12px">
                            <input type="hidden" name="MAX_FILE_SIZE" value="5242880">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="stall_id" value="<?= (int) $stall['stall_id'] ?>">
                            <div class="field"><label>Code</label><input name="stall_code" maxlength="20" value="<?= htmlspecialchars($stall['stall_code']) ?>" required></div>
                            <div class="field"><label>Location</label><input name="location" maxlength="100" value="<?= htmlspecialchars($stall['location'] ?? '') ?>"></div>
                            <div class="field"><label>Size</label><input name="size" maxlength="30" value="<?= htmlspecialchars($stall['size'] ?? '') ?>"></div>
                            <div class="field"><label>Type</label><select name="type_id" required><?php foreach ($types as $type): ?><option value="<?= (int) $type['type_id'] ?>" <?= (int) $type['type_id'] === (int) $stall['type_id'] ? 'selected' : '' ?>><?= htmlspecialchars($type['type_name']) ?></option><?php endforeach; ?></select></div>
                            <div class="field"><label>Manual daily price (₱)</label><input name="daily_rate" type="number" min="0.01" max="99999999.99" step="0.01" value="<?= htmlspecialchars(number_format((float) $stall['daily_rate'], 2, '.', '')) ?>" required></div>
                            <div class="field"><label for="stall-image-<?= (int) $stall['stall_id'] ?>">Replace stall image</label><input id="stall-image-<?= (int) $stall['stall_id'] ?>" name="stall_image" type="file" accept="image/jpeg,image/png,image/webp"><small>Optional. JPG, PNG, or WebP; maximum 5 MB.</small></div>
                            <div class="field"><label>Status</label><select name="status"><?php foreach (['active', 'maintenance', 'inactive'] as $status): ?><option value="<?= $status ?>" <?= $status === $stall['status'] ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($status)) ?></option><?php endforeach; ?></select></div>
                            <div class="field"><button class="btn btn-outline" type="submit">Save changes</button></div>
                        </form>
                    </details>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
    <?php
}

$links = [
    ['Dashboard', 'layout-dashboard', 'dashboard.php'],
    ['My Stalls', 'store', 'stalls.php'],
    ['Add Stall', 'plus', 'add-stall.php'],
    ['Booking Requests', 'calendar-days', 'bookings.php'],
    ['Payments', 'wallet', 'payments.php'],
    ['Booking Details', 'file-text', 'booking-view.php'],
    ['Notifications', 'bell', 'notifications.php'],
    ['Owner Profile', 'building-2', 'profile.php'],
];
$GLOBALS['page_action'] = ['Add stall', 'add-stall.php'];
dashboard_shell('Owner', 'My Stalls', 'My Stalls', 'Add stalls, update details, and manage availability.', $links);
