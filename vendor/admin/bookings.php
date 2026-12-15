<?php
function dashboard_content(): void { ?>
<div class="filters"><div class="field" style="width:250px"><input type="search" placeholder="Search reference or vendor"></div><div class="field"><select><option>All statuses</option><option>Pending</option><option>Approved</option><option>Rejected</option></select></div></div>
<section class="data-card"><div class="tabs"><button class="tab active">All bookings</button><button class="tab">Pending <span>18</span></button><button class="tab">Approved</button><button class="tab">Upcoming</button></div><div class="table-wrap"><table><thead><tr><th>Reference</th><th>Vendor</th><th>Stall</th><th>Period</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<tr><td><strong>BK-0482</strong></td><td>Carla's Kitchen</td><td>B-01</td><td>Dec 5–7, 2026</td><td>₱1,500</td><td><span class="badge badge-warning">Pending</span></td><td><button class="btn btn-outline">Review</button></td></tr>
<tr><td><strong>BK-0481</strong></td><td>Dante Crafts</td><td>A-04</td><td>Dec 8–14, 2026</td><td>₱2,100</td><td><span class="badge badge-success">Approved</span></td><td><button class="btn btn-outline">View</button></td></tr>
</tbody></table></div></section><?php }
$GLOBALS['page_action']=['Create booking','#'];
require_once '../includes/dashboard-shell.php';
$links=[['Dashboard','layout-dashboard','dashboard.php'],['Vendors','users','vendors.php'],['Stalls','store','stalls.php'],['Stall Types','tags','stall-types.php'],['Bookings','calendar-days','bookings.php'],['Payments','wallet','payments.php'],['Rentals','repeat-2','rentals.php'],['Feedback','star','feedback.php'],['Reports','chart-no-axes-combined','reports.php']];
dashboard_shell('Administrator','Bookings','Booking Management','Review requests and maintain reservation schedules',$links);
