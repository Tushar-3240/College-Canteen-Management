<?php
/**
 * Experiment 5 — PHP visitor counter, stored in MySQL.
 *  • Page hits: +1 every time THIS page loads (table page_hits).
 *  • Site visits: +1 per browser session on any public page (table site_visits,
 *    recorded by record_visit() in includes/data.php).
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/data.php';
require_once __DIR__ . '/lab_header.php';

// Add one hit for this page. UPDATE first; if no row existed yet, INSERT it.
$page = 'visitor_counter';
$upd = db()->prepare('UPDATE page_hits SET hits = hits + 1 WHERE page = ?');
$upd->execute([$page]);
if ($upd->rowCount() === 0) {
    db()->prepare('INSERT INTO page_hits (page, hits) VALUES (?, 1)')->execute([$page]);
}
$hits = db()->prepare('SELECT hits FROM page_hits WHERE page = ?');
$hits->execute([$page]);
$hits = (int) $hits->fetchColumn();

$pageTitle = 'Experiment 5 · Visitor counter — CanteenQ';
$pageCss = ['practicals.css'];
require __DIR__ . '/../includes/header.php';           // this also records the site visit
$visits = visit_stats();
lab_heading('5', 'PHP visitor counter', 'Refresh this page and watch the number go up. The count is saved in MySQL, so it is kept even after Apache restarts.');
?>
<section class="section--tight">
    <div class="container lab-page">
        <div class="lab-box" style="text-align:center">
            <p class="muted">This page has been opened</p>
            <div class="big-number"><?= number_format($hits) ?></div>
            <p class="muted">time<?= $hits === 1 ? '' : 's' ?></p>
            <button class="btn btn-primary btn-sm" type="button" onclick="location.reload()">Refresh to count again</button>
        </div>
        <div class="lab-box">
            <h2>Whole website</h2>
            <ul class="lab-list">
                <li><b><?= number_format((int) $visits['total']) ?></b> visits in total (one per browser session)</li>
                <li><b><?= number_format((int) $visits['today']) ?></b> visits today</li>
                <li><b><?= number_format((int) $visits['unique_visitors']) ?></b> unique visitors (counted by a hash of the IP address, not the IP itself)</li>
            </ul>
        </div>
        <div class="lab-box">
            <h2>Why a database and not a PHP variable?</h2>
            <p>A PHP variable lives only while one request runs — every page load starts again from zero. Saving the count in MySQL keeps it between requests, between users and across server restarts.</p>
<div class="lab-code">UPDATE page_hits SET hits = hits + 1 WHERE page = 'visitor_counter';
-- if no row was updated (first visit ever):
INSERT INTO page_hits (page, hits) VALUES ('visitor_counter', 1);</div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
