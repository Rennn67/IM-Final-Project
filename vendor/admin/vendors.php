<?php
function dashboard_content(): void { ?>
<div class="filters"><div class="field" style="width:250px"><input type="search" placeholder="Search vendors..."></div><div class="field"><select><option>All statuses</option><option>Approved</option><option>Pending</option><option>Suspended</option></select></div></div>
<section class="data-card"><div class="tabs"><button class="tab active">All vendors <span>248</span></button><button class="tab">Pending <span>18</span></button><button class="tab">Approved</button><button class="tab">Suspended</button></div><div class="table-wrap"><table><thead><tr><th>Vendor</th><th>Business</th><th>Category</th><th>Contact</th><th>Status</th><th>Joined</th><th></th></tr></thead><tbody>
<tr><td><strong>Carla Diaz</strong><br><small>carla@example.com</small></td><td>Carla's Kitchen</td><td>Food & Beverage</td><td>0917 123 4567</td><td><span class="badge badge-success">Approved</span></td><td>Oct 12, 2026</td><td>•••</td></tr>
<tr><td><strong>Dante Ramos</strong><br><small>dante@example.com</small></td><td>Dante Crafts</td><td>Handicraft</td><td>0918 123 4567</td><td><span class="badge badge-success">Approved</span></td><td>Oct 10, 2026</td><td>•••</td></tr>
<tr><td><strong>Maya Santos</strong><br><small>maya@example.com</small></td><td>Maya Apparel</td><td>Clothing</td><td>0919 456 1234</td><td><span class="badge badge-warning">Pending</span></td><td>Nov 3, 2026</td><td>•••</td></tr>
</tbody></table></div></section><?php }
$GLOBALS['page_action']=['Invite vendor','#'];
require_once '../includes/dashboard-shell.php';
$links = [['Dashboard','layout-dashboard','dashboard.php'],['Vendors','users','vendors.php'],['Stalls','store','stalls.php'],['Stall Types','tags','stall-types.php'],['Bookings','calendar-days','bookings.php'],['Payments','wallet','payments.php'],['Rentals','repeat-2','rentals.php'],['Feedback','star','feedback.php'],['Reports','chart-no-axes-combined','reports.php']];
dashboard_shell('Administrator','Vendors','Vendor Management','Review vendor accounts, profiles, and approval status',$links);
