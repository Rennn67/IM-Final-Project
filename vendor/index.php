<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>StallHub | Find Your Perfect Stall</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="public-page">
    <header class="public-header">
        <a class="brand" href="index.php"><span class="brand-mark">S</span><span>StallHub</span></a>
        <nav class="public-nav" aria-label="Primary navigation">
            <a class="active" href="#home">Home</a>
            <a href="#stalls">Browse Stalls</a>
            <a href="#how-it-works">How It Works</a>
            <a href="#about">About</a>
            <a href="#contact">Contact</a>
        </nav>
        <div class="public-actions">
            <a class="btn btn-ghost" href="auth/login.php">Sign in</a>
            <a class="btn btn-primary" href="auth/register.php">Register as Vendor</a>
        </div>
        <button class="mobile-menu" aria-label="Open navigation" aria-expanded="false"><i data-lucide="menu"></i></button>
    </header>

    <main>
        <section class="hero" id="home">
            <div class="hero-content">
                <span class="eyebrow"><i data-lucide="sparkles"></i> Smarter stall bookings</span>
                <h1>Find Your Perfect Stall.<br><span>Book with Ease.</span></h1>
                <p>Discover verified stalls, compare locations and rates, and manage every reservation from one simple platform.</p>
                <form class="hero-search" onsubmit="event.preventDefault()">
                    <label><i data-lucide="map-pin"></i><input type="search" placeholder="Location or venue" aria-label="Location"></label>
                    <label><i data-lucide="store"></i><select aria-label="Stall type"><option value="">All stall types</option><option>Food & Beverage</option><option>Retail</option><option>Crafts</option></select></label>
                    <label><i data-lucide="calendar-days"></i><input type="date" aria-label="Rental date"></label>
                    <button class="btn btn-primary" type="submit"><i data-lucide="search"></i> Search stalls</button>
                </form>
                <div class="hero-trust"><span><strong>120+</strong> verified stalls</span><span><strong>15</strong> active venues</span><span><strong>4.9/5</strong> vendor rating</span></div>
            </div>
            <div class="hero-preview">
                <div class="preview-card">
                    <div class="preview-image preview-market">
                        <span class="status-dot available">Available</span>
                        <span class="image-tag"><i data-lucide="zap"></i> Featured</span>
                    </div>
                    <div class="preview-body">
                        <div><small>ZONE B · FOOD COURT</small><h3>Sunset Food Pavilion</h3></div>
                        <div class="stall-specs"><span><i data-lucide="ruler"></i> 3 × 3 m</span><span><i data-lucide="users"></i> Up to 4</span></div>
                        <div class="preview-price"><div><strong>₱500</strong><span>/ day</span></div><a href="auth/login.php" class="btn btn-dark">View stall <i data-lucide="arrow-right"></i></a></div>
                    </div>
                </div>
                <div class="floating-stat"><span class="stat-icon"><i data-lucide="calendar-check"></i></span><div><strong>Booking confirmed</strong><small>Carla's Kitchen · Stall B-01</small></div></div>
            </div>
        </section>

        <section class="section" id="stalls">
            <div class="section-heading"><div><span class="section-kicker">EXPLORE SPACES</span><h2>Featured stalls</h2></div><a href="auth/login.php" class="text-link">View all stalls <i data-lucide="arrow-right"></i></a></div>
            <div class="stall-grid">
                <article class="stall-card"><div class="stall-image market-one"><span class="badge badge-success">Available</span></div><div class="stall-card-body"><small>ZONE A · RETAIL HALL</small><h3>Corner Retail Stall A-01</h3><p>Prime corner location with excellent foot traffic.</p><div class="stall-card-foot"><div><strong>₱300</strong><span>/ day</span></div><a href="auth/login.php" class="btn btn-outline">View details</a></div></div></article>
                <article class="stall-card"><div class="stall-image market-two"><span class="badge badge-success">Available</span></div><div class="stall-card-body"><small>ZONE B · FOOD COURT</small><h3>Sunset Food Pavilion B-01</h3><p>Turn-key food space with water and electricity.</p><div class="stall-card-foot"><div><strong>₱500</strong><span>/ day</span></div><a href="auth/login.php" class="btn btn-outline">View details</a></div></div></article>
                <article class="stall-card"><div class="stall-image market-three"><span class="badge badge-success">Available</span></div><div class="stall-card-body"><small>ZONE C · EVENTS GALLERY</small><h3>Grand Exhibition Stall C-01</h3><p>Large showcase space for events and exhibitions.</p><div class="stall-card-foot"><div><strong>₱800</strong><span>/ day</span></div><a href="auth/login.php" class="btn btn-outline">View details</a></div></div></article>
            </div>
        </section>

        <section class="section process-section" id="how-it-works">
            <div class="section-heading centered"><div><span class="section-kicker">HOW IT WORKS</span><h2>Reserve a stall in three steps</h2></div></div>
            <div class="process-grid">
                <article><span>01</span><div class="process-icon"><i data-lucide="search"></i></div><h3>Explore spaces</h3><p>Search stalls by location, size, category, and rental date.</p></article>
                <article><span>02</span><div class="process-icon"><i data-lucide="calendar-check-2"></i></div><h3>Choose your dates</h3><p>Select an available period and review your rental breakdown.</p></article>
                <article><span>03</span><div class="process-icon"><i data-lucide="badge-check"></i></div><h3>Book and manage</h3><p>Submit your request, track approval, and pay securely online.</p></article>
            </div>
        </section>
    </main>

    <footer class="public-footer" id="contact">
        <div class="footer-brand"><a class="brand" href="#"><span class="brand-mark">S</span><span>StallHub</span></a><p>Reliable stall reservations for markets, events, and commercial spaces.</p></div>
        <div><strong>Platform</strong><a href="#stalls">Browse stalls</a><a href="auth/register.php">Vendor registration</a><a href="auth/login.php">Sign in</a></div>
        <div><strong>Support</strong><a href="#">Help center</a><a href="#">Cancellation policy</a><a href="mailto:hello@stallhub.local">Contact support</a></div>
        <div class="footer-bottom">© 2026 StallHub. All rights reserved.</div>
    </footer>
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>
