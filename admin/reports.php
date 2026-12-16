<?php
require_once '../includes/dashboard-shell.php';
require_once '../includes/admin-links.php';

$admin = require_role('admin');
$pdo = db();
$export = isset($_GET['export']) && is_string($_GET['export']) ? $_GET['export'] : '';

if (in_array($export, ['bookings', 'payments'], true)) {
    if ($export === 'bookings') {
        $rows = $pdo->query(
            'SELECT b.booking_id, v.business_name, s.stall_code, b.start_date, b.end_date, b.total_amount, b.status, b.created_at
               FROM bookings b
               JOIN vendors v ON v.vendor_id = b.vendor_id
               JOIN stalls s ON s.stall_id = b.stall_id
              ORDER BY b.created_at DESC'
        );
        $headers = ['Booking', 'Vendor', 'Stall', 'Start date', 'End date', 'Total', 'Status', 'Created'];
    } else {
        $rows = $pdo->query(
            'SELECT p.payment_id, b.booking_id, v.business_name, s.stall_code, p.amount, p.payment_method,
                    p.payment_type, p.reference_no, p.status, p.created_at
               FROM payments p
               JOIN bookings b ON b.booking_id = p.booking_id
               JOIN vendors v ON v.vendor_id = b.vendor_id
               JOIN stalls s ON s.stall_id = b.stall_id
              ORDER BY p.created_at DESC'
        );
        $headers = ['Payment', 'Booking', 'Vendor', 'Stall', 'Amount', 'Method', 'Type', 'Reference', 'Status', 'Created'];
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="stallhub-' . $export . '-' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    if ($output === false) {
        throw new RuntimeException('Could not open the CSV output stream.');
    }
    fputcsv($output, $headers);
    while ($row = $rows->fetch(PDO::FETCH_NUM)) {
        $safeRow = array_map(static function ($value): string {
            $value = (string) ($value ?? '');
            return preg_match('/^\s*[=+\-@]/', $value) === 1 ? "'" . $value : $value;
        }, $row);
        fputcsv($output, $safeRow);
    }
    fclose($output);
    exit;
}

$summary = [];
$loadError = '';
try {
    $summary['vendors'] = (int) $pdo->query('SELECT COUNT(*) FROM vendors')->fetchColumn();
    $summary['stalls'] = (int) $pdo->query('SELECT COUNT(*) FROM stalls')->fetchColumn();
    $summary['bookings'] = $pdo->query(
        'SELECT status, COUNT(*) AS total FROM bookings GROUP BY status ORDER BY status'
    )->fetchAll();
    $summary['payments'] = $pdo->query(
        'SELECT status, COUNT(*) AS total, COALESCE(SUM(amount), 0) AS amount
           FROM payments
          GROUP BY status
          ORDER BY status'
    )->fetchAll();
} catch (PDOException $e) {
    error_log('Admin reports load error: ' . $e->getMessage());
    $loadError = 'Report data could not be loaded.';
}

function dashboard_content(): void
{
    global $summary, $loadError;
    ?>
    <?php if ($loadError !== ''): ?><div class="badge badge-danger" role="alert"><?= htmlspecialchars($loadError) ?></div><?php endif; ?>
    <section class="stats-grid">
        <article class="stat-card"><div class="stat-card-head"><span>Total vendors</span><div class="stat-icon-box"><i data-lucide="users"></i></div></div><h2><?= (int) ($summary['vendors'] ?? 0) ?></h2></article>
        <article class="stat-card"><div class="stat-card-head"><span>Total stalls</span><div class="stat-icon-box"><i data-lucide="store"></i></div></div><h2><?= (int) ($summary['stalls'] ?? 0) ?></h2></article>
    </section>
    <section class="dashboard-grid">
        <article class="data-card">
            <div class="panel-header"><h3>Bookings by status</h3><a href="reports.php?export=bookings">Export CSV</a></div>
            <div class="table-wrap"><table><thead><tr><th>Status</th><th>Count</th></tr></thead><tbody>
            <?php if (empty($summary['bookings'])): ?><tr><td colspan="2">No booking records.</td></tr>
            <?php else: foreach ($summary['bookings'] as $row): ?><tr><td><?= htmlspecialchars(ucfirst($row['status'])) ?></td><td><?= (int) $row['total'] ?></td></tr><?php endforeach; endif; ?>
            </tbody></table></div>
        </article>
        <article class="data-card">
            <div class="panel-header"><h3>Payments by status</h3><a href="reports.php?export=payments">Export CSV</a></div>
            <div class="table-wrap"><table><thead><tr><th>Status</th><th>Count</th><th>Amount</th></tr></thead><tbody>
            <?php if (empty($summary['payments'])): ?><tr><td colspan="3">No payment records.</td></tr>
            <?php else: foreach ($summary['payments'] as $row): ?><tr><td><?= htmlspecialchars(ucfirst($row['status'])) ?></td><td><?= (int) $row['total'] ?></td><td>₱<?= number_format((float) $row['amount'], 2) ?></td></tr><?php endforeach; endif; ?>
            </tbody></table></div>
        </article>
    </section>
    <?php
}

dashboard_shell('Admin', 'Reports', 'Reports', 'Review operational totals and export booking or payment records.', admin_navigation_links());
