<?php
/**
 * CanteenQ — Laboratory Demonstrations hub.
 * Each prescribed experiment, where it lives in CanteenQ, and a standalone demo page.
 */
require_once __DIR__ . '/../includes/auth.php';

$labs = [
    ['1', 'JavaScript calculator', 'A working calculator built with JavaScript functions and events.',
     'In the app: cart quantities, subtotals and bill (assets/js/cart.js).',
     [['js_calculator.php', 'Open calculator'], ['../cart.php', 'See the cart']]],
    ['2', 'Text growing', 'Text grows step by step with setInterval(), then shrinks back.',
     'In the app: the promo line in the home page hero (assets/js/text_grow.js).',
     [['text_grow.php', 'Open demo'], ['../index.php', 'See it on Home']]],
    ['3', 'JavaScript form validation', 'Inputs are checked in the browser before submitting, then again in PHP.',
     'In the app: register, login, checkout, menu search, admin forms (assets/js/validation.js).',
     [['../register.php', 'Register form'], ['../login.php', 'Login form']]],
    ['4', 'HTML + CSS structured data', 'Canteen information presented as a structured HTML document styled entirely with CSS.',
     'Data read from MySQL by PHP and laid out with semantic HTML + CSS.',
     [['html_css_demo.php', 'Open demo']]],
    ['5', 'PHP visitor counter', 'Counts website visits and stores them in MySQL so the count survives restarts.',
     'In the app: every public page records a visit; shown on the admin dashboard.',
     [['visitor_counter.php', 'Open counter']]],
    ['6', 'PHP calculator & matrices', 'Arithmetic with PHP, plus matrix addition, multiplication and transpose using arrays.',
     'Standalone demonstrations (server-side PHP).',
     [['calculator.php', 'PHP calculator'], ['matrices.php', 'Matrices']]],
    ['7', 'PHP associative arrays & state search', 'Regular-expression searches over a list of states, results stored in a list.',
     'Standalone demonstration with preg_match() and an associative array.',
     [['states.php', 'Open demo']]],
    ['8', 'PHP + MySQL CRUD', 'Insert, display, update and delete database records.',
     'In the app: the admin Menu items screen (admin/manage_menu.php, add_item.php, edit_item.php).',
     [['../admin/manage_menu.php', 'Admin menu (admin login)']]],
];

$pageTitle = 'Lab Demonstrations — CanteenQ';
$pageCss   = ['practicals.css'];
require __DIR__ . '/../includes/header.php';
?>
<section class="lab-hero">
    <div class="container">
        <span class="eyebrow">Web Technology Laboratory</span>
        <h1>Laboratory demonstrations</h1>
        <p class="section-sub">Every prescribed experiment, where it is used inside CanteenQ, and a quick standalone demo for the practical exam.</p>
    </div>
</section>
<section class="section--tight">
    <div class="container lab-grid">
        <?php foreach ($labs as [$num, $title, $what, $where, $links]): ?>
            <article class="lab-card">
                <span class="lab-num">Experiment <?= e($num) ?></span>
                <h2><?= e($title) ?></h2>
                <p><?= e($what) ?></p>
                <p class="lab-where"><?= e($where) ?></p>
                <div class="lab-links">
                    <?php foreach ($links as $i => [$href, $label]): ?>
                        <a class="btn <?= $i === 0 ? 'btn-primary' : 'btn-ghost' ?> btn-sm" href="<?= e($href) ?>"><?= e($label) ?></a>
                    <?php endforeach; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
