<?php function dashboard_content(): void { ?>
<div class="filters">
    <div class="field" style="width:260px">
        <input type="search" placeholder="Search stalls or locations">
    </div>
    <div class="field">
        <select>
            <option>All categories</option>
            <option>Food & Beverage</option>
            <option>Retail</option>
            <option>Crafts</option>
        </select>
    </div>
    <div class="field">
        <select>
            <option>All prices</option>
            <option>₱300 and below</option>
            <option>₱301–₱600</option>
        </select>
    </div>
    <div class="field">
        <select>
            <option>Any size</option>
            <option>Small</option>
            <option>Medium</option>
            <option>Large</option>
        </select>
    </div>
</div>
<div class="stall-grid" style="max-width:none">
<article class="stall-card">
    <div class="stall-image market-one">
        <span class="badge badge-success">Available</span>
    </div>
    <div class="stall-card-body">
        <small>ZONE A · RETAIL</small>
        <h3>Corner Stall A-01</h3>
        <p>2 × 2 m · Electricity included</p>
        <div class="stall-card-foot">
            <div>
                <strong>₱300</strong>
                <span>/ day</span>
            </div>
            <a class="btn btn-primary" href="book-stall.php">Book now</a>
        </div>
    </div>
</article>
<article class="stall-card">
    <div class="stall-image market-two">
        <span class="badge badge-success">Available</span>
    </div>
    <div class="stall-card-body">
        <small>ZONE B · FOOD COURT</small>
        <h3>Pavilion Stall B-01</h3>
        <p>3 × 3 m · Water and electricity</p>
        <div class="stall-card-foot">
            <div>
                <strong>₱500</strong>
                <span>/ day</span>
            </div>
            <a class="btn btn-primary" href="book-stall.php">Book now</a>
        </div>
    </div>
</article>
<article class="stall-card">
    <div class="stall-image market-three">
        <span class="badge badge-success">Available</span>
    </div>
    <div class="stall-card-body">
        <small>ZONE C · EVENTS</small>
        <h3>Gallery Stall C-01</h3>
        <p>4 × 4 m · Storage available</p>
        <div class="stall-card-foot">
            <div>
                <strong>₱800</strong>
                <span>/ day</span>
            </div>
            <a class="btn btn-primary" href="book-stall.php">Book now</a>
        </div>
    </div>
</article>
</div><?php }
$GLOBALS['page_action']=['Booking calendar','calendar.php'];
require_once '../includes/dashboard-shell.php';
$links=[['Dashboard','layout-dashboard','dashboard.php'],['Browse Stalls','store','available-stalls.php'],['My Bookings','calendar-days','my-bookings.php'],['Calendar','calendar','calendar.php'],['Payments','wallet','payments.php'],['Receipts & Documents','file-text','documents.php'],['Notifications','bell','notifications.php'],['Messages / Support','messages-square','support.php'],['Business Profile','building-2','profile.php'],['Settings','settings','settings.php']];
dashboard_shell('Vendor','Browse Stalls','Browse Available Stalls','Discover and compare stalls for your next market or event',$links);
