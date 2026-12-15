<?php
function dashboard_content(): void { ?>
    <section class="stats-grid">
        <article class="stat-card"><div class="stat-card-head"><span>Total vendors</span><div class="stat-icon-box"><i data-lucide="users"></i></div></div><h2>248</h2><small>↑ 12 this month</small></article>
        <article class="stat-card"><div class="stat-card-head"><span>Total stalls</span><div class="stat-icon-box"><i data-lucide="store"></i></div></div><h2>86</h2><small>74 active stalls</small></article>
        <article class="stat-card"><div class="stat-card-head"><span>Pending bookings</span><div class="stat-icon-box"><i data-lucide="clock-3"></i></div></div><h2>18</h2><small>5 require review</small></article>
        <article class="stat-card"><div class="stat-card-head"><span>Payments collected</span><div class="stat-icon-box"><i data-lucide="wallet"></i></div></div><h2>₱284K</h2><small>↑ 8.4% this month</small></article>
    </section>
    <section class="dashboard-grid">
        <article class="panel">
            <div class="panel-header"><h3>Recent booking requests</h3><a href="#">View all bookings</a></div>
            <div class="table-wrap"><table><thead><tr><th>Reference</th><th>Vendor</th><th>Stall</th><th>Period</th><th>Status</th></tr></thead><tbody>
                <tr><td><strong>BK-2026-0482</strong></td><td>Carla's Kitchen</td><td>B-01</td><td>Dec 5–7</td><td><span class="badge badge-warning">Pending</span></td></tr>
                <tr><td><strong>BK-2026-0481</strong></td><td>Dante Crafts</td><td>A-04</td><td>Dec 8–14</td><td><span class="badge badge-success">Approved</span></td></tr>
                <tr><td><strong>BK-2026-0480</strong></td><td>Maya Apparel</td><td>C-02</td><td>Dec 12–15</td><td><span class="badge badge-info">Payment review</span></td></tr>
                <tr><td><strong>BK-2026-0479</strong></td><td>Fresh Brew Co.</td><td>B-06</td><td>Dec 15–20</td><td><span class="badge badge-danger">Rejected</span></td></tr>
            </tbody></table></div>
        </article>
        <article class="panel"><div class="panel-header"><h3>Occupancy this week</h3><a href="#">Details</a></div><div class="chart-bars"><div class="chart-bar" style="height:55%"><span>Mon</span></div><div class="chart-bar" style="height:72%"><span>Tue</span></div><div class="chart-bar" style="height:62%"><span>Wed</span></div><div class="chart-bar" style="height:88%"><span>Thu</span></div><div class="chart-bar" style="height:76%;background:#83c9c1"><span>Fri</span></div><div class="chart-bar" style="height:95%;background:#0f766e"><span>Sat</span></div><div class="chart-bar" style="height:68%"><span>Sun</span></div></div></article>
    </section>
    <section class="dashboard-grid">
        <article class="panel"><div class="panel-header"><h3>Latest activity</h3></div><div class="activity-list">
            <div class="activity-item"><div class="activity-dot"><i data-lucide="check"></i></div><div><strong>Booking BK-2026-0478 approved</strong><small>Carla's Kitchen · 12 minutes ago</small></div></div>
            <div class="activity-item"><div class="activity-dot"><i data-lucide="badge-dollar-sign"></i></div><div><strong>Payment of ₱3,500 verified</strong><small>Dante Crafts · 38 minutes ago</small></div></div>
            <div class="activity-item"><div class="activity-dot"><i data-lucide="user-plus"></i></div><div><strong>New vendor account registered</strong><small>Maya Apparel · 1 hour ago</small></div></div>
        </div></article>
        <article class="panel"><div class="panel-header"><h3>Quick actions</h3></div><div class="quick-actions">
            <a class="quick-action" href="#"><i data-lucide="plus-square"></i>Add stall</a><a class="quick-action" href="#"><i data-lucide="user-check"></i>Approve vendor</a><a class="quick-action" href="#"><i data-lucide="file-bar-chart"></i>Generate report</a>
        </div></article>
    </section>
<?php }
$GLOBALS['page_action'] = ['Add new stall', '#'];
require_once '../includes/dashboard-shell.php';
$links = [['Dashboard','layout-dashboard','dashboard.php'],['Vendors','users','vendors.php'],['Stalls','store','stalls.php'],['Stall Types','tags','stall-types.php'],['Bookings','calendar-days','bookings.php'],['Payments','wallet','payments.php'],['Rentals','repeat-2','rentals.php'],['Feedback','star','feedback.php'],['Reports','chart-no-axes-combined','reports.php']];
dashboard_shell('Administrator','Dashboard','Dashboard','Operations overview and key performance indicators',$links);
