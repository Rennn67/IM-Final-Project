<?php
function dashboard_content(): void {
    $title = $GLOBALS['generic_title'];
    ?>
    <section class="filters">
        <div class="field" style="width:260px"><input type="search" placeholder="Search <?= htmlspecialchars(strtolower($title)) ?>..."></div>
        <div class="field"><select><option>All statuses</option><option>Active</option><option>Pending</option></select></div>
    </section>
    <section class="data-card">
        <div class="panel-header"><h3><?= htmlspecialchars($title) ?> overview</h3><span class="badge badge-info">UI Preview</span></div>
        <div class="empty-state">
            <i data-lucide="layout-list" style="width:36px;height:36px"></i>
            <h3><?= htmlspecialchars($title) ?> workspace</h3>
            <p>This interface is ready for database records and workflow actions.</p>
        </div>
    </section>
    <?php
}
require_once __DIR__ . '/dashboard-shell.php';
dashboard_shell($GLOBALS['generic_role'], $GLOBALS['generic_active'], $GLOBALS['generic_title'], $GLOBALS['generic_subtitle'], $GLOBALS['generic_links']);
