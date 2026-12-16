<?php
require_once '../includes/dashboard-shell.php';
require_once __DIR__ . '/includes/owner-helpers.php';

$user = require_role('owner');
$ownerId = owner_require_profile($user);
$error = '';
$types = [];
$loadError = '';

try {
    $types = db()->query('SELECT type_id, type_name FROM stall_types ORDER BY type_name')->fetchAll();
} catch (PDOException $e) {
    error_log('Owner add stall types load error: ' . $e->getMessage());
    $loadError = 'Stall types could not be loaded. Please try again later.';
}

$code = '';
$typeId = '';
$location = '';
$size = '';
$dailyRate = '';
$imagePath = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = isset($_POST['stall_code']) && is_string($_POST['stall_code']) ? trim($_POST['stall_code']) : '';
    $typeId = filter_var($_POST['type_id'] ?? null, FILTER_VALIDATE_INT);
    $location = isset($_POST['location']) && is_string($_POST['location']) ? trim($_POST['location']) : '';
    $size = isset($_POST['size']) && is_string($_POST['size']) ? trim($_POST['size']) : '';
    $dailyRate = isset($_POST['daily_rate']) && is_string($_POST['daily_rate']) ? trim($_POST['daily_rate']) : '';
    $csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : null;

    if (!csrf_valid($csrf)) {
        $error = 'Your session expired. Please try again.';
    } elseif ($code === '' || strlen($code) > 20 || !$typeId || $typeId < 1
        || $location === '' || strlen($location) > 100
        || $size === '' || strlen($size) > 30
        || preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $dailyRate) !== 1
        || (float) $dailyRate <= 0) {
        $error = 'Complete every required field, enter a valid positive daily rate, and use the allowed lengths.';
    } else {
        try {
            $typeStmt = db()->prepare('SELECT type_id FROM stall_types WHERE type_id = ? LIMIT 1');
            $typeStmt->execute([$typeId]);
            if (!$typeStmt->fetchColumn()) {
                throw new RuntimeException('Select a valid stall type.');
            }

            if (isset($_FILES['stall_image']) && is_array($_FILES['stall_image'])
                && ($_FILES['stall_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $imagePath = owner_store_stall_image($_FILES['stall_image']);
            }

            try {
                $insert = db()->prepare(
                    "INSERT INTO stalls (type_id, owner_id, stall_code, location, size, daily_rate, image_path, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'active')"
                );
                $insert->execute([$typeId, $ownerId, $code, $location, $size, number_format((float) $dailyRate, 2, '.', ''), $imagePath]);
            } catch (PDOException $e) {
                owner_delete_stall_image($imagePath);
                throw $e;
            }
            $_SESSION['owner_stalls_notice'] = 'The stall was added.';
            header('Location: stalls.php');
            exit;
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        } catch (PDOException $e) {
            error_log('Owner add stall save error: ' . $e->getMessage());
            $error = (string) ($e->errorInfo[1] ?? 0) === '1062'
                ? 'That stall code is already in use.'
                : 'The stall could not be added. Check the stall type and try again.';
        }
    }
}

function dashboard_content(): void
{
    global $types, $error, $loadError, $code, $typeId, $location, $size, $dailyRate;
    ?>
    <?php if ($error !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($loadError !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($loadError) ?></div><?php endif; ?>
    <section class="panel" style="max-width:820px;margin:auto">
        <div class="panel-header"><h3>Stall information</h3></div>
        <form method="post" action="add-stall.php" enctype="multipart/form-data" style="padding:24px">
            <input type="hidden" name="MAX_FILE_SIZE" value="5242880">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
            <div class="form-grid">
                <div class="field">
                    <label for="stall-code">Stall code <span aria-hidden="true">*</span></label>
                    <input id="stall-code" name="stall_code" value="<?= htmlspecialchars($code) ?>" placeholder="e.g., A-01" maxlength="20" required>
                    <small>Required; maximum 20 characters.</small>
                </div>
                <div class="field">
                    <label for="stall-type">Stall type <span aria-hidden="true">*</span></label>
                    <select id="stall-type" name="type_id" required>
                        <option value="" disabled <?= !$typeId ? 'selected' : '' ?>>Select a stall type</option>
                        <?php foreach ($types as $type): ?>
                            <option value="<?= (int) $type['type_id'] ?>" <?= (int) $type['type_id'] === (int) $typeId ? 'selected' : '' ?>>
                                <?= htmlspecialchars($type['type_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="stall-location">Location <span aria-hidden="true">*</span></label>
                    <input id="stall-location" name="location" value="<?= htmlspecialchars($location) ?>" maxlength="100" required>
                    <small>Required; maximum 100 characters.</small>
                </div>
                <div class="field">
                    <label for="stall-size">Size <span aria-hidden="true">*</span></label>
                    <input id="stall-size" name="size" value="<?= htmlspecialchars($size) ?>" maxlength="30" required>
                    <small>Required; maximum 30 characters.</small>
                </div>
                <div class="field">
                    <label for="stall-daily-rate">Manual daily price (₱) <span aria-hidden="true">*</span></label>
                    <input id="stall-daily-rate" name="daily_rate" type="number" min="0.01" max="99999999.99" step="0.01" value="<?= htmlspecialchars($dailyRate) ?>" required>
                    <small>Set the price for this stall; this is the rate vendors will see and be charged.</small>
                </div>
                <div class="field">
                    <label for="stall-image">Stall image</label>
                    <input id="stall-image" name="stall_image" type="file" accept="image/jpeg,image/png,image/webp">
                    <small>Optional. JPG, PNG, or WebP; maximum 5 MB.</small>
                </div>
            </div>
            <p>New stalls are created with Active status.</p>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:20px">
                <a class="btn btn-outline" href="stalls.php">Cancel</a>
                <button class="btn btn-primary" type="submit" <?= !$types || $loadError !== '' ? 'disabled' : '' ?>>Add stall</button>
            </div>
        </form>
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
dashboard_shell('Owner', 'Add Stall', 'Add a Stall', 'Provide all required information to add a stall.', $links);
