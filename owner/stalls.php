<?php
require_once '../includes/dashboard-shell.php';

function dashboard_content(): void
{
    $owner = require_role('owner');
    $stmt = db()->prepare(
        'SELECT s.stall_id, s.stall_code, s.location, s.size, s.status, t.type_name, t.daily_rate
           FROM stalls s
           JOIN stall_types t ON t.type_id = s.type_id
           JOIN stall_owners o ON o.owner_id = s.owner_id
          WHERE o.user_id = ?
          ORDER BY s.stall_code'
    );
    $stmt->execute([(int) $owner['id']]);
    $stalls = $stmt->fetchAll();
    ?>
    <section class="data-card">
        <div class="panel-header"><h3>Stalls owned</h3><span class="badge badge-info"><?= count($stalls) ?> stalls</span></div>
        <div class="table-wrap"><table><thead><tr><th>Code</th><th>Location</th><th>Size</th><th>Type</th><th>Daily rate</th><th>Status</th></tr></thead><tbody>
        <?php if (!$stalls): ?>
            <tr><td colspan="6">No stalls are assigned to this owner account.</td></tr>
        <?php else: foreach ($stalls as $stall): ?>
            <tr><td><strong><?= htmlspecialchars($stall['stall_code']) ?></strong></td><td><?= htmlspecialchars($stall['location'] ?? '-') ?></td><td><?= htmlspecialchars($stall['size'] ?? '-') ?></td><td><?= htmlspecialchars($stall['type_name']) ?></td><td>₱<?= number_format((float) $stall['daily_rate'], 2) ?></td><td><span class="badge <?= $stall['status'] === 'active' ? 'badge-success' : 'badge-warning' ?>"><?= htmlspecialchars(ucfirst($stall['status'])) ?></span></td></tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
<?php }
$links = [['Dashboard','layout-dashboard','dashboard.php'],['My Stalls','store','stalls.php'],['Booking Requests','calendar-days','bookings.php'],['Owner Profile','building-2','profile.php']];
dashboard_shell('Owner', 'My Stalls', 'My Stalls', 'View stalls assigned to your owner account.', $links);
