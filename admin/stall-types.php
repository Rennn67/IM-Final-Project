<?php
require_once '../includes/dashboard-shell.php';
require_once '../includes/admin-links.php';

$admin = require_role('admin');
$error = '';
$notice = $_SESSION['admin_types_notice'] ?? '';
unset($_SESSION['admin_types_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
    $typeId = filter_var($_POST['type_id'] ?? null, FILTER_VALIDATE_INT);
    $name = trim((string) ($_POST['type_name'] ?? ''));
    $rateValue = trim((string) ($_POST['daily_rate'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));

    $csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : null;
    if (!csrf_valid($csrf)) {
        $error = 'Your session expired. Please try again.';
    } elseif (!in_array($action, ['create', 'update'], true)
        || ($action === 'update' && (!$typeId || $typeId < 1))
        || $name === '' || strlen($name) > 50
        || preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $rateValue) !== 1
        || strlen($description) > 255) {
        $error = 'Enter a valid type name, daily rate, and description.';
    } else {
        try {
            if ($action === 'create') {
                $stmt = db()->prepare('INSERT INTO stall_types (type_name, daily_rate, description) VALUES (?, ?, ?)');
                $stmt->execute([$name, $rateValue, $description ?: null]);
                $notice = 'The stall type was added.';
            } else {
                $stmt = db()->prepare(
                    'UPDATE stall_types SET type_name = ?, daily_rate = ?, description = ? WHERE type_id = ?'
                );
                $stmt->execute([$name, $rateValue, $description ?: null, $typeId]);
                if ($stmt->rowCount() === 0) {
                    $check = db()->prepare('SELECT 1 FROM stall_types WHERE type_id = ?');
                    $check->execute([$typeId]);
                    if (!$check->fetchColumn()) {
                        throw new RuntimeException('That stall type could not be found.');
                    }
                }
                $notice = 'The stall type was updated.';
            }
            $_SESSION['admin_types_notice'] = $notice;
            header('Location: stall-types.php');
            exit;
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        } catch (PDOException $e) {
            error_log('Admin stall type save error: ' . $e->getMessage());
            $error = (string) ($e->errorInfo[1] ?? 0) === '1062'
                ? 'A stall type with that name already exists.'
                : 'The stall type could not be saved.';
        }
    }
}

$types = [];
$loadError = '';
try {
    $types = db()->query(
        'SELECT t.type_id, t.type_name, t.daily_rate, t.description, COUNT(s.stall_id) AS stall_count
           FROM stall_types t
           LEFT JOIN stalls s ON s.type_id = t.type_id
          GROUP BY t.type_id, t.type_name, t.daily_rate, t.description
          ORDER BY t.type_name'
    )->fetchAll();
} catch (PDOException $e) {
    error_log('Admin stall types load error: ' . $e->getMessage());
    $loadError = 'Stall types could not be loaded.';
}

function dashboard_content(): void
{
    global $types, $error, $notice, $loadError;
    ?>
    <?php if ($error !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($notice !== ''): ?><div class="badge badge-success" role="status"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
    <?php if ($loadError !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($loadError) ?></div><?php endif; ?>
    <section class="panel" style="margin-bottom:18px">
        <div class="panel-header"><h3>Add a stall type</h3></div>
        <form method="post" action="stall-types.php" style="padding:20px">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>"><input type="hidden" name="action" value="create">
            <div class="form-grid">
                <div class="field"><label for="new-type-name">Name</label><input id="new-type-name" name="type_name" maxlength="50" required></div>
                <div class="field"><label for="new-type-rate">Daily rate</label><input id="new-type-rate" name="daily_rate" type="number" min="0" max="99999999.99" step="0.01" required></div>
                <div class="field full"><label for="new-type-description">Description</label><input id="new-type-description" name="description" maxlength="255"></div>
            </div>
            <div style="display:flex;justify-content:flex-end"><button class="btn btn-primary" type="submit">Add type</button></div>
        </form>
    </section>
    <section class="data-card">
        <div class="panel-header"><h3>Stall types and pricing</h3><span class="badge badge-info"><?= count($types) ?> types</span></div>
        <div class="table-wrap"><table><thead><tr><th>Name</th><th>Daily rate</th><th>Description</th><th>Stalls</th><th>Update</th></tr></thead><tbody>
        <?php if (!$types): ?><tr><td colspan="5">No stall types found.</td></tr>
        <?php else: foreach ($types as $type): ?>
            <tr>
                <td><strong><?= htmlspecialchars($type['type_name']) ?></strong></td>
                <td>₱<?= number_format((float) $type['daily_rate'], 2) ?></td>
                <td><?= htmlspecialchars($type['description'] ?? '—') ?></td>
                <td><?= (int) $type['stall_count'] ?></td>
                <td>
                    <details>
                        <summary>Edit</summary>
                        <form method="post" action="stall-types.php" class="form-grid" style="min-width:420px;padding:12px">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="type_id" value="<?= (int) $type['type_id'] ?>">
                            <div class="field"><label>Name</label><input name="type_name" maxlength="50" value="<?= htmlspecialchars($type['type_name']) ?>" required></div>
                            <div class="field"><label>Daily rate</label><input name="daily_rate" type="number" min="0" max="99999999.99" step="0.01" value="<?= htmlspecialchars((string) $type['daily_rate']) ?>" required></div>
                            <div class="field full"><label>Description</label><input name="description" maxlength="255" value="<?= htmlspecialchars($type['description'] ?? '') ?>"></div>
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

dashboard_shell('Admin', 'Stall Types', 'Stall Types', 'Manage stall categories and their daily rates.', admin_navigation_links());
