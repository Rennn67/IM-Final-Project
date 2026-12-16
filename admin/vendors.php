<?php
require_once '../includes/dashboard-shell.php';
require_once '../includes/admin-links.php';

$admin = require_role('admin');
$error = '';
$notice = $_SESSION['admin_vendor_notice'] ?? '';
unset($_SESSION['admin_vendor_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vendorId = filter_var($_POST['vendor_id'] ?? null, FILTER_VALIDATE_INT);
    $status = isset($_POST['status']) && is_string($_POST['status']) ? $_POST['status'] : '';
    $csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : null;
    if (!csrf_valid($csrf)) {
        $error = 'Your session expired. Please try again.';
    } elseif (!$vendorId || $vendorId < 1 || !in_array($status, ['approved', 'suspended'], true)) {
        $error = 'Select a valid vendor action.';
    } else {
        try {
            $stmt = db()->prepare('UPDATE vendors SET status = ? WHERE vendor_id = ?');
            $stmt->execute([$status, $vendorId]);
            if ($stmt->rowCount() === 0) {
                $check = db()->prepare('SELECT 1 FROM vendors WHERE vendor_id = ?');
                $check->execute([$vendorId]);
                if (!$check->fetchColumn()) {
                    throw new RuntimeException('That vendor could not be found.');
                }
            }
            $_SESSION['admin_vendor_notice'] = 'Vendor status updated to ' . $status . '.';
            header('Location: vendors.php');
            exit;
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        } catch (PDOException $e) {
            error_log('Admin vendor update error: ' . $e->getMessage());
            $error = 'The vendor status could not be updated.';
        }
    }
}

$vendors = [];
$loadError = '';
try {
    $vendors = db()->query(
        "SELECT v.vendor_id, v.business_name, v.contact_no, v.business_category, v.permit_no, v.status, v.created_at,
                u.first_name, u.last_name, u.email
           FROM vendors v
           JOIN users u ON u.user_id = v.user_id
          ORDER BY FIELD(v.status, 'pending', 'approved', 'suspended'), v.created_at DESC"
    )->fetchAll();
} catch (PDOException $e) {
    error_log('Admin vendors load error: ' . $e->getMessage());
    $loadError = 'Vendor accounts could not be loaded.';
}

function dashboard_content(): void
{
    global $vendors, $error, $notice, $loadError;
    ?>
    <?php if ($error !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($notice !== ''): ?><div class="badge badge-success" role="status"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
    <?php if ($loadError !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($loadError) ?></div><?php endif; ?>
    <section class="data-card">
        <div class="panel-header"><h3>Vendor accounts</h3><span class="badge badge-info"><?= count($vendors) ?> vendors</span></div>
        <div class="table-wrap"><table><thead><tr><th>Business</th><th>Contact</th><th>Category</th><th>Permit</th><th>Status</th><th>Action</th></tr></thead><tbody>
        <?php if (!$vendors): ?><tr><td colspan="6">No vendor accounts found.</td></tr>
        <?php else: foreach ($vendors as $vendor): ?>
            <tr>
                <td><strong><?= htmlspecialchars($vendor['business_name']) ?></strong><br><small><?= htmlspecialchars($vendor['first_name'] . ' ' . $vendor['last_name'] . ' · ' . $vendor['email']) ?></small></td>
                <td><?= htmlspecialchars($vendor['contact_no'] ?? '—') ?></td>
                <td><?= htmlspecialchars($vendor['business_category'] ?? '—') ?></td>
                <td><?= htmlspecialchars($vendor['permit_no'] ?? '—') ?></td>
                <td><?= htmlspecialchars(ucfirst($vendor['status'])) ?></td>
                <td>
                    <form method="post" action="vendors.php">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                        <input type="hidden" name="vendor_id" value="<?= (int) $vendor['vendor_id'] ?>">
                        <?php if ($vendor['status'] === 'suspended'): ?>
                            <button class="btn btn-primary" type="submit" name="status" value="approved">Approve</button>
                        <?php else: ?>
                            <button class="btn btn-outline" type="submit" name="status" value="suspended">Suspend</button>
                            <?php if ($vendor['status'] === 'pending'): ?><button class="btn btn-primary" type="submit" name="status" value="approved">Approve</button><?php endif; ?>
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
    <?php
}

dashboard_shell('Admin', 'Vendors', 'Vendor Accounts', 'Review and manage vendor account approvals.', admin_navigation_links());
