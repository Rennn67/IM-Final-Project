<?php
require_once '../includes/dashboard-shell.php';
require_once '../includes/admin-links.php';

$admin = require_role('admin');
$error = '';
$notice = $_SESSION['admin_vendor_notice'] ?? '';
unset($_SESSION['admin_vendor_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accountId = filter_var($_POST['account_id'] ?? null, FILTER_VALIDATE_INT);
    $accountType = isset($_POST['account_type']) && is_string($_POST['account_type']) ? $_POST['account_type'] : '';
    $status = isset($_POST['status']) && is_string($_POST['status']) ? $_POST['status'] : '';
    $csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : null;
    if (!csrf_valid($csrf)) {
        $error = 'Your session expired. Please try again.';
    } elseif (!$accountId || $accountId < 1 || !in_array($accountType, ['owner', 'vendor'], true)) {
        $error = 'Select a valid account action.';
    } elseif (
        ($accountType === 'vendor' && !in_array($status, ['approved', 'suspended'], true)) ||
        ($accountType === 'owner' && !in_array($status, ['active', 'deactivated'], true))
    ) {
        $error = 'Select a valid account status.';
    } else {
        try {
            if ($accountType === 'vendor') {
                $stmt = db()->prepare('UPDATE vendors SET status = ? WHERE vendor_id = ?');
                $stmt->execute([$status, $accountId]);
                $lookup = db()->prepare('SELECT 1 FROM vendors WHERE vendor_id = ?');
                $lookup->execute([$accountId]);
            } else {
                $stmt = db()->prepare("UPDATE users SET is_active = ? WHERE user_id = ? AND role = 'owner'");
                $stmt->execute([$status === 'active' ? 1 : 0, $accountId]);
                $lookup = db()->prepare("SELECT 1 FROM users WHERE user_id = ? AND role = 'owner'");
                $lookup->execute([$accountId]);
            }
            if ($stmt->rowCount() === 0) {
                if (!$lookup->fetchColumn()) {
                    throw new RuntimeException('That account could not be found.');
                }
            }
            $roleLabel = $accountType === 'vendor' ? 'Vendor' : 'Owner';
            $statusLabel = $status === 'deactivated' ? 'deactivated' : $status;
            $_SESSION['admin_vendor_notice'] = $roleLabel . ' account ' . $statusLabel . '.';
            header('Location: vendors.php');
            exit;
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        } catch (PDOException $e) {
            error_log('Admin account update error: ' . $e->getMessage());
            $error = 'The account status could not be updated.';
        }
    }
}

$accounts = [];
$loadError = '';
try {
    $accounts = db()->query(
        "SELECT u.user_id, u.role, u.first_name, u.last_name, u.email, u.is_active,
                COALESCE(o.owner_name, CONCAT_WS(' ', u.first_name, u.last_name), '') AS owner_name,
                o.contact_no AS owner_contact,
                v.vendor_id, v.business_name, v.contact_no AS vendor_contact,
                v.business_category, v.permit_no, v.status AS vendor_status,
                COALESCE(v.created_at, o.created_at, u.created_at) AS created_at
           FROM users u
           LEFT JOIN vendors v ON v.user_id = u.user_id
           LEFT JOIN stall_owners o ON o.user_id = u.user_id
          WHERE u.role IN ('owner', 'vendor')
          ORDER BY u.role, u.created_at DESC"
    )->fetchAll();
} catch (PDOException $e) {
    error_log('Admin accounts load error: ' . $e->getMessage());
    $loadError = 'User accounts could not be loaded.';
}

function dashboard_content(): void
{
    global $accounts, $error, $notice, $loadError;
    ?>
    <?php if ($error !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($notice !== ''): ?><div class="badge badge-success" role="status"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
    <?php if ($loadError !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($loadError) ?></div><?php endif; ?>
    <section class="data-card">
        <div class="panel-header"><h3>User accounts</h3><span class="badge badge-info"><?= count($accounts) ?> accounts</span></div>
        <div class="table-wrap"><table><thead><tr><th>Account</th><th>Role</th><th>Contact</th><th>Business details</th><th>Status</th><th>Action</th></tr></thead><tbody>
        <?php if (!$accounts): ?><tr><td colspan="6">No user accounts found.</td></tr>
        <?php else: foreach ($accounts as $account): ?>
            <?php
            $isVendor = $account['role'] === 'vendor';
            $accountStatus = $isVendor
                ? ($account['vendor_status'] ?? 'pending')
                : ((bool) $account['is_active'] ? 'active' : 'deactivated');
            $accountName = $isVendor
                ? ($account['business_name'] ?? trim($account['first_name'] . ' ' . $account['last_name']))
                : $account['owner_name'];
            ?>
            <tr>
                <td><strong><?= htmlspecialchars($accountName) ?></strong><br><small><?= htmlspecialchars($account['first_name'] . ' ' . $account['last_name'] . ' · ' . $account['email']) ?></small></td>
                <td><?= $isVendor ? 'Vendor' : 'Owner' ?></td>
                <td><?= htmlspecialchars(($isVendor ? $account['vendor_contact'] : $account['owner_contact']) ?? '—') ?></td>
                <td><?= $isVendor ? htmlspecialchars(($account['business_category'] ?? '—') . ' · ' . ($account['permit_no'] ?? '—')) : '—' ?></td>
                <td><?= htmlspecialchars(ucfirst($accountStatus)) ?></td>
                <td>
                    <form method="post" action="vendors.php">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                        <input type="hidden" name="account_type" value="<?= $isVendor ? 'vendor' : 'owner' ?>">
                        <input type="hidden" name="account_id" value="<?= (int) ($isVendor ? $account['vendor_id'] : $account['user_id']) ?>">
                        <?php if ($isVendor && $accountStatus === 'suspended'): ?>
                            <button class="btn btn-primary" type="submit" name="status" value="approved">Approve</button>
                        <?php elseif ($isVendor): ?>
                            <button class="btn btn-outline" type="submit" name="status" value="suspended">Suspend</button>
                            <?php if ($accountStatus === 'pending'): ?><button class="btn btn-primary" type="submit" name="status" value="approved">Approve</button><?php endif; ?>
                        <?php elseif ($accountStatus === 'deactivated'): ?>
                            <button class="btn btn-primary" type="submit" name="status" value="active">Activate</button>
                        <?php else: ?>
                            <button class="btn btn-outline" type="submit" name="status" value="deactivated">Deactivate</button>
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
    <?php
}

dashboard_shell('Admin', 'Accounts', 'User Accounts', 'Review vendors and manage owner accounts.', admin_navigation_links());
