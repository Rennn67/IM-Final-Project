<?php
function dashboard_content(): void { ?>
    <section class="stats-grid">
        <article class="stat-card">
            <div class="stat-card-head">
                <span>Total bookings</span>
                <div class="stat-icon-box">
                    <i data-lucide="calendar-days"></i>
                </div>
            </div>
            <h2>12</h2>
            <small>3 bookings this year</small>
        </article>

        <article class="stat-card">
            <div class="stat-card-head">
                <span>Pending requests</span>
                <div class="stat-icon-box">
                    <i data-lucide="clock-3"></i>
                </div>
            </div>
            <h2>2</h2>
            <small>Awaiting review</small>
        </article>
        <article class="stat-card">
            <div class="stat-card-head">
                <span>Upcoming stalls</span>
                <div class="stat-icon-box">
                    <i data-lucide="store"></i>
                </div>
            </div>
            <h2>3</h2>
            <small>Next reservation Dec 5</small>
        </article>
        <article class="stat-card">
            <div class="stat-card-head">
                <span>Payment balance</span>
                <div class="stat-icon-box">
                    <i data-lucide="wallet"></i>
                </div>
            </div>
            <h2>₱2.5K</h2>
            <small>1 payment pending</small>
        </article>
    </section>

    <section class="dashboard-grid">
        <article class="panel">
            <div class="panel-header">
                <h3>My recent bookings</h3>
                <a href="my-bookings.php">View all</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Stall</th>
                            <th>Dates</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>BK-0482</strong></td>
                            <td>B-01</td>
                            <td>Dec 5–7</td>
                            <td>₱1,500</td>
                            <td><span class="badge badge-warning">Pending</span></td>
                        </tr>
                        <tr>
                            <td><strong>BK-0456</strong></td>
                            <td>A-03</td>
                            <td>Nov 12–14</td>
                            <td>₱900</td>
                            <td><span class="badge badge-success">Confirmed</span></td>
                        </tr>
                        <tr>
                            <td><strong>BK-0412</strong></td>
                            <td>B-02</td>
                            <td>Oct 18–20</td>
                            <td>₱1,500</td>
                            <td><span class="badge badge-info">Completed</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </article>
        <article class="panel">
            <div class="panel-header">
                <h3>Payment status</h3>
                <a href="payments.php">View payments</a>
            </div>
            <div class="activity-list">
                <div class="activity-item">
                    <div class="activity-dot">
                        <i data-lucide="clock"></i>
                    </div>
                    <div>
                        <strong>₱2,500 pending verification</strong>
                        <small>BK-0482 · Uploaded today</small>
                    </div>
                </div>
                <div class="activity-item">
                    <div class="activity-dot">
                        <i data-lucide="circle-check"></i>
                    </div>
                    <div>
                        <strong>₱900 paid</strong>
                        <small>BK-0456 · Nov 10, 2026</small>
                    </div>
                </div>
            </div>
        </article>
    </section>
    <section class="panel" style="margin-top:18px">
        <div class="panel-header"><h3>Quick actions</h3></div><div class="quick-actions">
            <a class="quick-action" href="available-stalls.php"><i data-lucide="search"></i>Find a stall</a>
            <a class="quick-action" href="my-bookings.php"><i data-lucide="calendar-check"></i>My bookings</a>
            <a class="quick-action" href="payments.php"><i data-lucide="badge-dollar-sign"></i>Make a payment</a>
        </div>
    </section>
<?php }
$GLOBALS['page_action'] = 
['Find a stall', 'available-stalls.php'];
require_once '../includes/dashboard-shell.php';
$links = [['Dashboard','layout-dashboard','dashboard.php'],
    ['Browse Stalls','store','available-stalls.php'],
    ['My Bookings','calendar-days','my-bookings.php'],
    ['Calendar','calendar','calendar.php'],
    ['Payments','wallet','payments.php'],
    ['Receipts & Documents','file-text','documents.php'],
    ['Notifications','bell','notifications.php'],
    ['Messages / Support','messages-square','support.php'],
    ['Business Profile','building-2','profile.php'],
    ['Settings','settings','settings.php']];
dashboard_shell('Vendor','Dashboard','Dashboard','Welcome back, ' . strtok(current_user()['name'] ?? '', ' ') . '. Here is your stall activity overview.',$links);
