<?php function dashboard_content(): void { ?>
<section class="data-card"><div class="tabs"><button class="tab active">All bookings</button><button class="tab">Pending</button><button class="tab">Upcoming</button><button class="tab">Completed</button><button class="tab">Cancelled</button></div><div class="table-wrap"><table><thead><tr><th>Reference</th><th>Stall</th><th>Venue</th><th>Rental period</th><th>Amount</th><th>Payment</th><th>Booking status</th></tr></thead><tbody>
<tr><td><strong>BK-0482</strong></td><td>B-01</td><td>Sunset Food Pavilion</td><td>Dec 5–7, 2026</td><td>₱1,500</td><td><span class="badge badge-warning">Pending verification</span></td><td><span class="badge badge-warning">Pending approval</span></td></tr>
<tr><td><strong>BK-0456</strong></td><td>A-03</td><td>Community Retail Hall</td><td>Nov 12–14, 2026</td><td>₱900</td><td><span class="badge badge-success">Paid</span></td><td><span class="badge badge-success">Confirmed</span></td></tr>
<tr><td><strong>BK-0412</strong></td><td>B-02</td><td>Sunset Food Pavilion</td><td>Oct 18–20, 2026</td><td>₱1,500</td><td><span class="badge badge-success">Paid</span></td><td><span class="badge badge-info">Completed</span></td></tr>
</tbody></table></div></section><?php }
$GLOBALS['page_action']=['New booking','available-stalls.php'];
require_once '../includes/dashboard-shell.php';
$links=[['Dashboard','layout-dashboard','dashboard.php'],['Browse Stalls','store','available-stalls.php'],['My Bookings','calendar-days','my-bookings.php'],['Calendar','calendar','calendar.php'],['Payments','wallet','payments.php'],['Receipts & Documents','file-text','documents.php'],['Notifications','bell','notifications.php'],['Messages / Support','messages-square','support.php'],['Business Profile','building-2','profile.php'],['Settings','settings','settings.php']];
dashboard_shell('Vendor','My Bookings','My Bookings','Search, monitor, and manage all of your stall reservations',$links);
