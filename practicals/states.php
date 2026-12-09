<?php
/**
 * Experiment 7 — PHP strings, regular expressions and associative arrays.
 *
 * $states = "Mississippi Alabama Texas Massachusetts Kansas"
 *   statesList[0] ← word ending in "xas"
 *   statesList[1] ← word beginning with "k" and ending in "s" (case-insensitive)
 *   statesList[2] ← word beginning with "M" and ending in "s"
 *   statesList[3] ← word ending in "a"
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/lab_header.php';

$states = 'Mississippi Alabama Texas Massachusetts Kansas';
$words  = explode(' ', $states);

// Associative array: state name => capital (extra information per state)
$capitals = [
    'Mississippi'   => 'Jackson',
    'Alabama'       => 'Montgomery',
    'Texas'         => 'Austin',
    'Massachusetts' => 'Boston',
    'Kansas'        => 'Topeka',
];

$rules = [
    ['/xas$/',    'ends in "xas"'],
    ['/^k.*s$/i', 'begins with "k" and ends in "s" (case-insensitive — the i flag)'],
    ['/^M.*s$/',  'begins with "M" and ends in "s"'],
    ['/a$/',      'ends in "a"'],
];

$statesList = [];
foreach ($rules as $i => [$pattern]) {
    foreach ($words as $w) {
        if (preg_match($pattern, $w)) { $statesList[$i] = $w; break; }   // first match goes in element $i
    }
}

// Extra: user search — begins with / ends with, case-insensitive
$begin = mb_substr(trim((string) ($_GET['begin'] ?? '')), 0, 10);
$end   = mb_substr(trim((string) ($_GET['end'] ?? '')), 0, 10);
$custom = [];
if ($begin !== '' || $end !== '') {
    $pattern = '/^' . preg_quote($begin, '/') . '.*' . preg_quote($end, '/') . '$/i';   // preg_quote makes user text safe
    foreach (array_keys($capitals) as $w) if (preg_match($pattern, $w)) $custom[] = $w;
}

$pageTitle = 'Experiment 7 · States search — CanteenQ';
$pageCss = ['practicals.css'];
require __DIR__ . '/../includes/header.php';
lab_heading('7', 'States search with regular expressions', 'PHP splits the string into words, tests each one with preg_match(), and stores the first match in the statesList array.');
?>
<section class="section--tight">
    <div class="container lab-page">
        <div class="lab-box">
            <h2>Input</h2>
            <p><code>$states = "<?= e($states) ?>";</code></p>
        </div>
        <div class="lab-box">
            <h2>statesList</h2>
            <ol class="lab-list" start="0">
                <?php foreach ($rules as $i => [$pattern, $desc]): ?>
                    <li><b><?= e($statesList[$i] ?? '(no match)') ?></b> — <?= e($desc) ?> <code><?= e($pattern) ?></code></li>
                <?php endforeach; ?>
            </ol>
        </div>
        <div class="lab-box">
            <h2>Associative array: state ⇒ capital</h2>
            <ul class="lab-list">
                <?php foreach ($capitals as $state => $capital): ?>
                    <li><b><?= e($state) ?></b> ⇒ <?= e($capital) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <form class="lab-box lab-form" method="get">
            <label>Begins with <input type="text" name="begin" value="<?= e($begin) ?>" maxlength="10" pattern="[A-Za-z]*" title="Letters only"></label>
            <label>Ends with <input type="text" name="end" value="<?= e($end) ?>" maxlength="10" pattern="[A-Za-z]*" title="Letters only"></label>
            <button class="btn btn-primary" type="submit">Search (case-insensitive)</button>
            <?php if ($begin !== '' || $end !== ''): ?>
                <div class="lab-result<?= $custom ? '' : ' is-error' ?>" style="flex-basis:100%">
                    <?= $custom ? 'Matches: <b>' . e(implode(', ', $custom)) . '</b>' : 'No state matches.' ?>
                </div>
            <?php endif; ?>
        </form>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
