<?php
/**
 * Experiment 6b — matrices with PHP arrays: transpose, addition, multiplication.
 * Each matrix is typed as rows on separate lines, numbers separated by spaces.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/lab_header.php';

/** "1 2\n3 4" → [[1,2],[3,4]], or a string error message. */
function parse_matrix(string $text, string $name)
{
    $rows = array_values(array_filter(array_map('trim', preg_split('/\R/', trim($text))), 'strlen'));
    if (!$rows) return "Matrix $name is empty.";
    if (count($rows) > 6) return "Matrix $name: at most 6 rows.";
    $m = [];
    foreach ($rows as $r) {
        $cells = preg_split('/[\s,]+/', $r);
        foreach ($cells as $c) if (!is_numeric($c)) return "Matrix $name: \"" . $c . "\" is not a number.";
        if (count($cells) > 6) return "Matrix $name: at most 6 columns.";
        $m[] = array_map('floatval', $cells);
    }
    $cols = count($m[0]);
    foreach ($m as $row) if (count($row) !== $cols) return "Matrix $name: every row must have the same number of values.";
    return $m;
}

function transpose(array $m): array
{
    $t = [];
    foreach ($m as $i => $row) foreach ($row as $j => $v) $t[$j][$i] = $v;    // row i, col j → row j, col i
    return $t;
}

function add_matrices(array $a, array $b): ?array
{
    if (count($a) !== count($b) || count($a[0]) !== count($b[0])) return null;   // must be the same size
    $c = [];
    for ($i = 0; $i < count($a); $i++)
        for ($j = 0; $j < count($a[0]); $j++)
            $c[$i][$j] = $a[$i][$j] + $b[$i][$j];
    return $c;
}

function multiply_matrices(array $a, array $b): ?array
{
    if (count($a[0]) !== count($b)) return null;           // columns of A must equal rows of B
    $c = [];
    for ($i = 0; $i < count($a); $i++)
        for ($j = 0; $j < count($b[0]); $j++) {
            $c[$i][$j] = 0;
            for ($k = 0; $k < count($b); $k++) $c[$i][$j] += $a[$i][$k] * $b[$k][$j];
        }
    return $c;
}

function show_matrix(array $m, string $caption): void
{
    $cols = count($m[0]);
    echo '<div><span class="matrix-caption">' . e($caption) . ' (' . count($m) . '×' . $cols . ')</span><div class="matrix" style="grid-template-columns:repeat(' . $cols . ',auto)">';
    foreach ($m as $row) foreach ($row as $v) echo '<span>' . e(rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.')) . '</span>';
    echo '</div></div>';
}

$textA = $_POST['a'] ?? "1 2 3\n4 5 6";
$textB = $_POST['b'] ?? "7 8 9\n1 2 3";
$A = parse_matrix($textA, 'A');
$B = parse_matrix($textB, 'B');
if ($_SERVER['REQUEST_METHOD'] === 'POST') verify_csrf();

$pageTitle = 'Experiment 6 · Matrices — CanteenQ';
$pageCss = ['practicals.css'];
require __DIR__ . '/../includes/header.php';
lab_heading('6b', 'Matrix operations with PHP arrays', 'Type each matrix with one row per line and spaces between numbers (up to 6×6). PHP works out the transpose, sum and product.');
?>
<section class="section--tight">
    <div class="container lab-page">
        <form class="lab-box lab-form" method="post">
            <?= csrf_field() ?>
            <label>Matrix A <textarea name="a" rows="4" maxlength="300"><?= e($textA) ?></textarea></label>
            <label>Matrix B <textarea name="b" rows="4" maxlength="300"><?= e($textB) ?></textarea></label>
            <button class="btn btn-primary" type="submit">Calculate</button>
        </form>

        <?php if (is_string($A) || is_string($B)): ?>
            <div class="lab-result is-error"><?= e(is_string($A) ? $A : $B) ?></div>
        <?php else: ?>
            <div class="lab-box">
                <h2>Inputs</h2>
                <div class="matrix-row"><?php show_matrix($A, 'A'); show_matrix($B, 'B'); ?></div>
            </div>
            <div class="lab-box">
                <h2>Transpose</h2>
                <div class="matrix-row"><?php show_matrix(transpose($A), 'Aᵀ'); show_matrix(transpose($B), 'Bᵀ'); ?></div>
            </div>
            <div class="lab-box">
                <h2>Addition A + B</h2>
                <?php $sum = add_matrices($A, $B); ?>
                <?php if ($sum): ?><div class="matrix-row"><?php show_matrix($sum, 'A + B'); ?></div>
                <?php else: ?><p class="lab-result is-error">Not possible: A is <?= count($A) ?>×<?= count($A[0]) ?> and B is <?= count($B) ?>×<?= count($B[0]) ?>. Addition needs matrices of the same size.</p><?php endif; ?>
            </div>
            <div class="lab-box">
                <h2>Multiplication A × B</h2>
                <?php $prod = multiply_matrices($A, $B); ?>
                <?php if ($prod): ?><div class="matrix-row"><?php show_matrix($prod, 'A × B'); ?></div>
                <?php else: ?><p class="lab-result is-error">Not possible: A has <?= count($A[0]) ?> columns but B has <?= count($B) ?> rows. For A × B, columns of A must equal rows of B.</p>
                    <?php $prodT = multiply_matrices($A, transpose($B)); if ($prodT): ?>
                        <p class="muted">For example, A × Bᵀ works:</p><div class="matrix-row"><?php show_matrix($prodT, 'A × Bᵀ'); ?></div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
