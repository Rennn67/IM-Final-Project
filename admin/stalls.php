<?php
require_once '../includes/dashboard-shell.php';
require_once '../includes/admin-links.php';

$admin = require_role('admin');
$error = '';
$notice = $_SESSION['admin_stalls_notice'] ?? '';
unset($_SESSION['admin_stalls_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
    $stallId = filter_var($_POST['stall_id'] ?? null, FILTER_VALIDATE_INT);
    $typeId = filter_var($_POST['type_id'] ?? null, FILTER_VALIDATE_INT);
    $ownerId = ($_POST['owner_id'] ?? '') === '' ? null : filter_var($_POST['owner_id'], FILTER_VALIDATE_INT);
    $code = trim((string) ($_POST['stall_code'] ?? ''));
    $location = trim((string) ($_POST['location'] ?? ''));
    $size = trim((string) ($_POST['size'] ?? ''));
    $status = isset($_POST['status']) && is_string($_POST['status']) ? $_POST['status'] : '';

    $csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : null;
    if (!csrf_valid($csrf)) {
        $error = 'Your session expired. Please try again.';
    } elseif (!in_array($action, ['create', 'update'], true)
        || ($action === 'update' && (!$stallId || $stallId < 1))
        || !$typeId || $typeId < 1
        || ($ownerId !== null && (!$ownerId || $ownerId < 1))
        || $code === '' || strlen($code) > 20 || strlen($location) > 100 || strlen($size) > 30
        || !in_array($status, ['active', 'maintenance', 'inactive'], true)) {
        $error = 'Check the stall details and try again.';
    } else {
        try {
            if ($action === 'create') {
                $stmt = db()->prepare(
                    'INSERT INTO stalls (type_id, owner_id, stall_code, location, size, status)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$typeId, $ownerId, $code, $location ?: null, $size ?: null, $status]);
                $notice = 'The stall was added.';
            } else {
                $pdo = db();
                $pdo->beginTransaction();
                try {
                    $lock = $pdo->prepare('SELECT stall_id FROM stalls WHERE stall_id = ? FOR UPDATE');
                    $lock->execute([$stallId]);
                    if (!$lock->fetchColumn()) {
                        throw new RuntimeException('That stall could not be found.');
                    }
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
                    $stmt = $pdo->prepare(
                        'UPDATE stalls
                            SET type_id = ?, owner_id = ?, stall_code = ?, location = ?, size = ?, status = ?
                          WHERE stall_id = ?'
                    );
                    $stmt->execute([$typeId, $ownerId, $code, $location ?: null, $size ?: null, $status, $stallId]);
                    $pdo->commit();
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $e;
                }
                $notice = 'The stall was updated.';
            }

            $_SESSION['admin_stalls_notice'] = $notice;
            header('Location: stalls.php');
            exit;
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        } catch (PDOException $e) {
            error_log('Admin stall save error: ' . $e->getMessage());
            $error = (string) ($e->errorInfo[1] ?? 0) === '1062'
                ? 'That stall code is already in use.'
                : 'The stall could not be saved. Check its type and owner assignment.';
        }
    }
}

$types = [];
$owners = [];
$stalls = [];
$loadError = '';
try {
    $types = db()->query('SELECT type_id, type_name, daily_rate FROM stall_types ORDER BY type_name')->fetchAll();
    $owners = db()->query('SELECT owner_id, owner_name FROM stall_owners ORDER BY owner_name')->fetchAll();
    $stalls = db()->query(
        "SELECT s.stall_id, s.type_id, s.owner_id, s.stall_code, s.location, s.size, s.status,
                CASE
                    WHEN s.status <> 'active' THEN s.status
                    WHEN EXISTS (
                        SELECT 1
                          FROM bookings b
                         WHERE b.stall_id = s.stall_id
                           AND b.status = 'approved'
                           AND b.start_date <= CURDATE()
                           AND b.end_date >= CURDATE()
                    ) THEN 'occupied'
                    WHEN EXISTS (
                        SELECT 1
                          FROM bookings b
                         WHERE b.stall_id = s.stall_id
                           AND b.status = 'approved'
                           AND b.start_date > CURDATE()
                    ) THEN 'reserved'
                    ELSE 'active'
                END AS availability_status,
                t.type_name, t.daily_rate, o.owner_name
           FROM stalls s
           JOIN stall_types t ON t.type_id = s.type_id
           LEFT JOIN stall_owners o ON o.owner_id = s.owner_id
          ORDER BY s.stall_code"
    )->fetchAll();
} catch (PDOException $e) {
    error_log('Admin stalls load error: ' . $e->getMessage());
    $loadError = 'Stall inventory could not be loaded.';
}

function dashboard_content(): void
{
    global $types, $owners, $stalls, $error, $notice, $loadError;
    ?>
    <?php if ($error !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($notice !== ''): ?><div class="badge badge-success" role="status"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
    <?php if ($loadError !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($loadError) ?></div><?php endif; ?>
    <section class="panel" style="margin-bottom:18px">
        <div class="panel-header"><h3>Add a stall</h3></div>
        <form method="post" action="stalls.php" style="padding:20px">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
            <input type="hidden" name="action" value="create">
            <div class="form-grid">
                <div class="field"><label for="stall-code">Stall code</label><input id="stall-code" name="stall_code" maxlength="20" required></div>
                <div class="field"><label for="stall-type">Type</label><select id="stall-type" name="type_id" required><?php foreach ($types as $type): ?><option value="<?= (int) $type['type_id'] ?>"><?= htmlspecialchars($type['type_name']) ?> · ₱<?= number_format((float) $type['daily_rate'], 2) ?>/day</option><?php endforeach; ?></select></div>
                <div class="field"><label for="stall-owner">Owner</label><select id="stall-owner" name="owner_id"><option value="">Unassigned</option><?php foreach ($owners as $owner): ?><option value="<?= (int) $owner['owner_id'] ?>"><?= htmlspecialchars($owner['owner_name']) ?></option><?php endforeach; ?></select></div>
                <div class="field"><label for="stall-location">Location</label><input id="stall-location" name="location" maxlength="100"></div>
                <div class="field"><label for="stall-size">Size</label><input id="stall-size" name="size" maxlength="30"></div>
                <div class="field"><label for="stall-status">Status</label><select id="stall-status" name="status"><option value="active">Active</option><option value="maintenance">Maintenance</option><option value="inactive">Inactive</option></select></div>
            </div>
            <div style="display:flex;justify-content:flex-end"><button class="btn btn-primary" type="submit" <?= $types ? '' : 'disabled' ?>>Add stall</button></div>
        </form>
    </section>
    <section class="data-card">
        <div class="panel-header"><h3>Stall inventory</h3><span class="badge badge-info"><?= count($stalls) ?> stalls</span></div>
        <div class="table-wrap"><table><thead><tr><th>Code</th><th>Location</th><th>Size</th><th>Type</th><th>Owner</th><th>Status</th><th>Save</th></tr></thead><tbody>
        <?php if (!$stalls): ?><tr><td colspan="7">No stalls found.</td></tr>
        <?php else: foreach ($stalls as $stall): ?>
            <?php
            $availabilityStatus = $stall['availability_status'];
            $availabilityClass = match ($availabilityStatus) {
                'occupied' => 'badge-info',
                'reserved', 'maintenance' => 'badge-warning',
                'inactive' => 'badge-danger',
                default => 'badge-success',
            };
            ?>
            <tr>
                <td><strong><?= htmlspecialchars($stall['stall_code']) ?></strong></td>
                <td><?= htmlspecialchars($stall['location'] ?? '—') ?></td>
                <td><?= htmlspecialchars($stall['size'] ?? '—') ?></td>
                <td><?= htmlspecialchars($stall['type_name']) ?> · ₱<?= number_format((float) $stall['daily_rate'], 2) ?>/day</td>
                <td><?= htmlspecialchars($stall['owner_name'] ?? 'Unassigned') ?></td>
                <td><span class="badge <?= $availabilityClass ?>"><?= htmlspecialchars(ucfirst($availabilityStatus)) ?></span></td>
                <td>
                    <details>
                        <summary>Edit</summary>
                        <form method="post" action="stalls.php" class="form-grid" style="min-width:520px;padding:12px">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="stall_id" value="<?= (int) $stall['stall_id'] ?>">
                            <div class="field"><label>Code</label><input name="stall_code" maxlength="20" value="<?= htmlspecialchars($stall['stall_code']) ?>" required></div>
                            <div class="field"><label>Location</label><input name="location" maxlength="100" value="<?= htmlspecialchars($stall['location'] ?? '') ?>"></div>
                            <div class="field"><label>Size</label><input name="size" maxlength="30" value="<?= htmlspecialchars($stall['size'] ?? '') ?>"></div>
                            <div class="field"><label>Type</label><select name="type_id" required><?php foreach ($types as $type): ?><option value="<?= (int) $type['type_id'] ?>" <?= (int) $type['type_id'] === (int) $stall['type_id'] ? 'selected' : '' ?>><?= htmlspecialchars($type['type_name']) ?> · ₱<?= number_format((float) $type['daily_rate'], 2) ?>/day</option><?php endforeach; ?></select></div>
                            <div class="field"><label>Owner</label><select name="owner_id"><option value="">Unassigned</option><?php foreach ($owners as $owner): ?><option value="<?= (int) $owner['owner_id'] ?>" <?= (int) $owner['owner_id'] === (int) $stall['owner_id'] ? 'selected' : '' ?>><?= htmlspecialchars($owner['owner_name']) ?></option><?php endforeach; ?></select></div>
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

dashboard_shell('Admin', 'Stalls', 'Stall Inventory', 'Create stalls, assign owners, and manage availability.', admin_navigation_links());
