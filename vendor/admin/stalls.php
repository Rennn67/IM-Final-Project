<?php
function dashboard_content(): void { ?>
<div class="filters"><div class="field" style="width:250px"><input type="search" placeholder="Search stall code..."></div><div class="field"><select><option>All zones</option><option>Zone A</option><option>Zone B</option><option>Zone C</option></select></div><div class="field"><select><option>All statuses</option><option>Active</option><option>Maintenance</option><option>Inactive</option></select></div></div>
<section class="data-card"><div class="table-wrap"><table><thead><tr><th>Stall</th><th>Type</th><th>Location</th><th>Size</th><th>Daily rate</th><th>Status</th><th></th></tr></thead><tbody>
<tr><td><strong>A-01</strong></td><td>Small</td><td>Zone A</td><td>2 × 2 m</td><td>₱300.00</td><td><span class="badge badge-success">Available</span></td><td>•••</td></tr>
<tr><td><strong>B-01</strong></td><td>Medium</td><td>Zone B</td><td>3 × 3 m</td><td>₱500.00</td><td><span class="badge badge-info">Booked</span></td><td>•••</td></tr>
<tr><td><strong>C-01</strong></td><td>Large</td><td>Zone C</td><td>4 × 4 m</td><td>₱800.00</td><td><span class="badge badge-warning">Maintenance</span></td><td>•••</td></tr>
</tbody></table></div></section><?php }
$GLOBALS['page_action']=['Add new stall','#'];
require_once '../includes/dashboard-shell.php';
$links = [['Dashboard','layout-dashboard','dashboard.php'],['Vendors','users','vendors.php'],['Stalls','store','stalls.php'],['Stall Types','tags','stall-types.php'],['Bookings','calendar-days','bookings.php'],['Payments','wallet','payments.php'],['Rentals','repeat-2','rentals.php'],['Feedback','star','feedback.php'],['Reports','chart-no-axes-combined','reports.php']];
dashboard_shell('Administrator','Stalls','Stall Management','Configure stall inventory, locations, pricing, and availability',$links);
