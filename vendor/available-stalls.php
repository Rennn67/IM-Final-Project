<?php
require_once '../includes/stalls.php';
require_once '../includes/dashboard-shell.php';

$today = date('Y-m-d');
$dateParam = static function (string $key) use ($today): string {
    $value = $_GET[$key] ?? null;
    if (!is_string($value)) {
        return $today;
    }

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) !== 1) {
        return $today;
    }

    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value && $value >= $today
        ? $value
        : $today;
};
$startDate = $dateParam('start');
$endDate = $dateParam('end');
if ($endDate < $startDate) {
    $endDate = $startDate;
}
$allStalls = [];
$stalls = [];
$stallListError = '';
try {
    $allStalls = get_stalls();
    $bookedStatement = db()->prepare(
        "SELECT DISTINCT s.stall_code
           FROM bookings b
           JOIN stalls s ON s.stall_id = b.stall_id
          WHERE b.status IN ('pending', 'approved')
            AND b.start_date <= ?
            AND b.end_date >= ?"
    );
    $bookedStatement->execute([$endDate, $startDate]);
    $bookedCodes = array_fill_keys($bookedStatement->fetchAll(PDO::FETCH_COLUMN), true);
    $stalls = array_filter(
        $allStalls,
        static fn(array $stall): bool => !isset($bookedCodes[$stall['id']])
    );
} catch (PDOException $e) {
    error_log('Available stalls query error: ' . $e->getMessage());
    $stallListError = 'Available stalls could not be loaded. Please try again later.';
}
$requestedStallCode = isset($_GET['stall']) && is_string($_GET['stall']) ? $_GET['stall'] : null;
$selectedStall = $requestedStallCode !== null
    ? ($stalls[$requestedStallCode] ?? null)
    : null;
$bookingError = isset($_GET['error']) && is_string($_GET['error']) ? $_GET['error'] : '';
$bookingErrorMessage = match ($bookingError) {
    'dates' => 'Please choose valid booking dates and try again.',
    'unavailable' => 'This stall has already been booked and is no longer available.',
    'csrf' => 'Your session expired. Refresh the page and try again.',
    'account' => 'Your vendor profile could not be found. Please contact support.',
    'save' => 'We could not save your booking. Please try again later.',
    'stall' => 'That stall is no longer available.',
    default => '',
};

function dashboard_content(): void {
    global $stalls, $selectedStall, $today, $startDate, $endDate, $bookingErrorMessage, $stallListError;
?>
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

<?php if ($stallListError !== ''): ?>
    <div class="badge badge-danger" role="alert"><?= htmlspecialchars($stallListError) ?></div>
<?php elseif ($bookingErrorMessage !== '' && !$selectedStall): ?>
    <div class="badge badge-danger" role="alert"><?= htmlspecialchars($bookingErrorMessage) ?></div>
<?php endif; ?>

<div class="stall-grid" style="max-width:none">
<?php if ($stalls === []): ?>
    <p>No stalls are currently available.</p>
<?php else: ?>
<?php foreach ($stalls as $stall): ?>
<article class="stall-card">
    <div class="stall-image <?= htmlspecialchars($stall['image']) ?>">
        <?php if ($stall['image_path'] !== null): ?><img src="../owner/<?= htmlspecialchars($stall['image_path']) ?>" alt="<?= htmlspecialchars($stall['name']) ?>" loading="lazy"><?php endif; ?>
        <span class="badge badge-success">Available</span>
    </div>
    <div class="stall-card-body">
        <small><?= htmlspecialchars(strtoupper($stall['zone'])) ?></small>
        <h3><?= htmlspecialchars($stall['name']) ?></h3>
        <p><?= htmlspecialchars($stall['details']) ?></p>
        <div class="stall-card-foot">
            <div>
                <strong>₱<?= number_format($stall['price'], 2) ?></strong>
                <span>/ day</span>
            </div>
            <button class="btn btn-primary" type="button" data-book-stall="<?= htmlspecialchars($stall['id']) ?>">Book now</button>
        </div>
    </div>
</article>
<?php endforeach; ?>
<?php endif; ?>
</div>

<dialog class="booking-modal" id="booking-modal" aria-labelledby="booking-modal-title" data-open="<?= $selectedStall ? 'true' : 'false' ?>">
    <div class="booking-modal-header">
        <div>
            <h2 id="booking-modal-title">Request a reservation</h2>
            <p id="booking-modal-description">Choose your stall and dates to review the estimated total.</p>
        </div>
        <button class="icon-button" type="button" aria-label="Close booking dialog" data-close-booking><i data-lucide="x"></i></button>
    </div>
    <div class="booking-modal-body">
        <?php if ($bookingErrorMessage !== ''): ?>
            <div class="badge badge-danger" role="alert"><?= htmlspecialchars($bookingErrorMessage) ?></div>
        <?php endif; ?>
        <form id="booking-form" method="post" action="reserve-submit.php">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
            <div class="booking-modal-step" id="booking-details-step">
                <div class="form-grid">
                    <div class="field full">
                        <label for="booking-stall">Selected stall</label>
                        <select name="stall_id" id="booking-stall" required>
                            <?php foreach ($stalls as $stall): ?>
                                <option value="<?= htmlspecialchars($stall['id']) ?>"
                                        data-price="<?= htmlspecialchars(number_format((float) $stall['price'], 2, '.', '')) ?>"
                                        <?= $selectedStall && $stall['id'] === $selectedStall['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($stall['id'] . ' · ' . $stall['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="booking-start">Start date</label>
                        <input type="date" name="start" id="booking-start" min="<?= htmlspecialchars($today) ?>" value="<?= htmlspecialchars($startDate) ?>" required>
                    </div>
                    <div class="field">
                        <label for="booking-end">End date</label>
                        <input type="date" name="end" id="booking-end" min="<?= htmlspecialchars($startDate) ?>" value="<?= htmlspecialchars($endDate) ?>" required>
                    </div>
                </div>

                <article class="booking-total">
                    <div>
                        <strong>Estimated total</strong><br>
                        <small id="booking-breakdown"></small>
                    </div>
                    <strong id="booking-total-amount"></strong>
                </article>

                <div class="booking-modal-actions">
                    <button class="btn btn-outline" type="button" data-close-booking>Cancel</button>
                    <button class="btn btn-primary" type="button" data-show-booking-review>Review reservation<i data-lucide="arrow-right"></i></button>
                </div>
            </div>

            <div class="booking-modal-step" id="booking-review-step" hidden>
                <div class="form-grid">
                    <div class="field">
                        <label>Stall</label>
                        <p class="booking-review-value" id="booking-review-stall"></p>
                    </div>
                    <div class="field">
                        <label>Rate</label>
                        <p class="booking-review-value" id="booking-review-rate"></p>
                    </div>
                    <div class="field">
                        <label>Start date</label>
                        <p class="booking-review-value" id="booking-review-start"></p>
                    </div>
                    <div class="field">
                        <label>End date</label>
                        <p class="booking-review-value" id="booking-review-end"></p>
                    </div>
                </div>

                <article class="booking-total">
                    <div>
                        <strong>Total</strong><br>
                        <small id="booking-review-breakdown"></small>
                    </div>
                    <strong id="booking-review-total"></strong>
                </article>

                <div class="booking-modal-actions">
                    <button class="btn btn-outline" type="button" data-edit-booking>Back</button>
                    <button type="submit" class="btn btn-primary">Submit request<i data-lucide="arrow-right"></i></button>
                </div>
            </div>
        </form>
    </div>
</dialog>

<script>
const bookingModal = document.getElementById('booking-modal');
const bookingStall = document.getElementById('booking-stall');
const bookingStart = document.getElementById('booking-start');
const bookingEnd = document.getElementById('booking-end');
const bookingForm = document.getElementById('booking-form');
const bookingDetailsStep = document.getElementById('booking-details-step');
const bookingReviewStep = document.getElementById('booking-review-step');
const bookingBreakdown = document.getElementById('booking-breakdown');
const bookingTotal = document.getElementById('booking-total-amount');
const bookingModalTitle = document.getElementById('booking-modal-title');
const bookingModalDescription = document.getElementById('booking-modal-description');

function updateBookingTotal() {
    if (!bookingStart.value || !bookingEnd.value || bookingEnd.value < bookingStart.value) {
        bookingBreakdown.textContent = 'Select valid dates to calculate.';
        bookingTotal.textContent = '—';
        return;
    }

    const price = Number(bookingStall.selectedOptions[0].dataset.price);
    const start = new Date(bookingStart.value + 'T00:00:00');
    const end = new Date(bookingEnd.value + 'T00:00:00');
    const days = Math.max(0, Math.round((end - start) / 86400000) + 1);
    bookingBreakdown.textContent = `${days} rental day${days === 1 ? '' : 's'} × ₱${price.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
    bookingTotal.textContent = '₱' + (days * price).toLocaleString('en-PH', {minimumFractionDigits: 2});
}

function showBookingDetails() {
    bookingDetailsStep.hidden = false;
    bookingReviewStep.hidden = true;
    bookingModalTitle.textContent = 'Request a reservation';
    bookingModalDescription.textContent = 'Choose your stall and dates to review the estimated total.';
}

function showBookingReview() {
    if (!bookingForm.reportValidity()) return;

    updateBookingTotal();
    const option = bookingStall.selectedOptions[0];
    const formatDate = value => new Intl.DateTimeFormat('en-PH', {dateStyle: 'medium'})
        .format(new Date(value + 'T00:00:00'));

    document.getElementById('booking-review-stall').textContent = option.textContent.trim();
    document.getElementById('booking-review-rate').textContent =
        '₱' + Number(option.dataset.price).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' / day';
    document.getElementById('booking-review-start').textContent = formatDate(bookingStart.value);
    document.getElementById('booking-review-end').textContent = formatDate(bookingEnd.value);
    document.getElementById('booking-review-breakdown').textContent = bookingBreakdown.textContent;
    document.getElementById('booking-review-total').textContent = bookingTotal.textContent;

    bookingDetailsStep.hidden = true;
    bookingReviewStep.hidden = false;
    bookingModalTitle.textContent = 'Review your reservation';
    bookingModalDescription.textContent = 'Confirm the details before submitting your request.';
}

document.querySelectorAll('[data-book-stall]').forEach(button => {
    button.addEventListener('click', () => {
        showBookingDetails();
        bookingStall.value = button.dataset.bookStall;
        updateBookingTotal();
        bookingModal.showModal();
    });
});
document.querySelectorAll('[data-close-booking]').forEach(button => {
    button.addEventListener('click', () => bookingModal.close());
});
document.querySelector('[data-show-booking-review]').addEventListener('click', showBookingReview);
document.querySelector('[data-edit-booking]').addEventListener('click', showBookingDetails);
bookingModal.addEventListener('click', event => {
    if (event.target === bookingModal) bookingModal.close();
});
bookingStart.addEventListener('change', () => {
    bookingEnd.min = bookingStart.value;
    if (bookingEnd.value < bookingStart.value) bookingEnd.value = bookingStart.value;
    updateBookingTotal();
});
[bookingStall, bookingEnd].forEach(element => element.addEventListener('change', updateBookingTotal));
updateBookingTotal();
if (bookingModal.dataset.open === 'true') bookingModal.showModal();
</script>
<?php }

$GLOBALS['page_action']=['Booking calendar','calendar.php'];
$links=[['Dashboard','layout-dashboard','dashboard.php'],['Browse Stalls','store','available-stalls.php'],['My Bookings','calendar-days','my-bookings.php'],['Calendar','calendar','calendar.php'],['Payments','wallet','payments.php'],['Receipts & Documents','file-text','documents.php'],['Notifications','bell','notifications.php'],['Messages / Support','messages-square','support.php'],['Business Profile','building-2','profile.php'],['Settings','settings','settings.php']];
dashboard_shell('Vendor','Browse Stalls','Browse Available Stalls','Discover and compare stalls for your next market or event',$links);