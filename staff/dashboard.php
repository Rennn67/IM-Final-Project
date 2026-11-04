<?php
function dashboard_content(): void { ?>
    <section class="stats-grid">
        <article class="stat-card"><div class="stat-card-head"><span>Assigned requests</span><div class="stat-icon-box"><i data-lucide="clipboard-list"></i></div></div><h2>24</h2><small>8 awaiting action</small></article>
        <article class="stat-card"><div class="stat-card-head"><span>Payments to verify</span><div class="stat-icon-box"><i data-lucide="badge-dollar-sign"></i></div></div><h2>11</h2><small>3 high priority</small></article>
        <article class="stat-card"><div class="stat-card-head"><span>Available stalls</span><div class="stat-icon-box"><i data-lucide="store"></i></div></div><h2>32</h2><small>Across 3 zones</small></article>
        <article class="stat-card"><div class="stat-card-head"><span>Today's arrivals</span><div class="stat-icon-box"><i data-lucide="calendar-check"></i></div></div><h2>14</h2><small>All check-ins available</small></article>
    </section>
    <section class="dashboard-grid">
        <article class="panel"><div class="panel-header"><h3>Assigned booking requests</h3><a href="#">View all</a></div><div class="table-wrap"><table><thead><tr><th>Reference</th><th>Vendor</th><th>Stall</th><th>Date</th><th>Status</th></tr></thead><tbody><tr><td><strong>BK-0482</strong></td><td>Carla's Kitchen</td><td>B-01</td><td>Dec 5–7</td><td><span class="badge badge-warning">Pending</span></td></tr><tr><td><strong>BK-0480</strong></td><td>Maya Apparel</td><td>C-02</td><td>Dec 12–15</td><td><span class="badge badge-info">Payment review</span></td></tr><tr><td><strong>BK-0477</strong></td><td>Fresh Brew Co.</td><td>B-06</td><td>Dec 15–20</td><td><span class="badge badge-warning">Pending</span></td></tr></tbody></table></div></article>
        <article class="panel"><div class="panel-header"><h3>Today's schedule</h3></div><div class="activity-list"><div class="activity-item"><div class="activity-dot"><i data-lucide="log-in"></i></div><div><strong>09:00 · Vendor check-in</strong><small>Dante Crafts · Stall A-04</small></div></div><div class="activity-item"><div class="activity-dot"><i data-lucide="badge-dollar-sign"></i></div><div><strong>11:30 · Payment verification</strong><small>3 transactions</small></div></div><div class="activity-item"><div class="activity-dot"><i data-lucide="search-check"></i></div><div><strong>15:00 · Stall inspection</strong><small>Zone C</small></div></div></div></article>
    </section>
<?php }
require_once '../includes/dashboard-shell.php';
$links = [['Dashboard','layout-dashboard','dashboard.php'],['Bookings','calendar-days','bookings.php'],['Stalls','store','stalls.php'],['Payments','wallet','payments.php'],['Schedule','calendar-clock','schedule.php'],['Vendor Directory','users','vendors.php']];
dashboard_shell('Staff','Dashboard','Dashboard','Manage assigned bookings and daily stall operations',$links);
