<?php
/**
 * Experiment 6a — PHP calculator. The form is sent to the server; PHP checks
 * the inputs and does the arithmetic.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/lab_header.php';

$ops = ['+' => 'Add (+)', '-' => 'Subtract (−)', '*' => 'Multiply (×)', '/' => 'Divide (÷)', '%' => 'Remainder (%)', '^' => 'Power (^)'];
$a = $_POST['a'] ?? ''; $b = $_POST['b'] ?? ''; $op = $_POST['op'] ?? '+';
$result = null; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (!is_numeric($a) || !is_numeric($b)) {
        $error = 'Please enter two valid numbers.';
    } elseif (!isset($ops[$op])) {
        $error = 'Please choose an operation.';
    } else {
        $x = (float) $a; $y = (float) $b;
        switch ($op) {
            case '+': $result = $x + $y; break;
            case '-': $result = $x - $y; break;
            case '*': $result = $x * $y; break;
            case '/':
            case '%':
                if ($y == 0) { $error = 'Cannot divide by zero.'; break; }
                $result = $op === '/' ? $x / $y : fmod($x, $y);
                break;
            case '^': $result = pow($x, $y); break;
        }
        if ($result !== null && (is_nan($result) || is_infinite($result))) { $error = 'The result is too large to show.'; $result = null; }
    }
}
$fmt = fn($n) => rtrim(rtrim(number_format($n, 6, '.', ''), '0'), '.');

$pageTitle = 'Experiment 6 · PHP calculator — CanteenQ';
$pageCss = ['practicals.css'];
require __DIR__ . '/../includes/header.php';
lab_heading('6a', 'PHP calculator', 'The numbers are sent to the server and calculated in PHP — refresh-free JavaScript is in Experiment 1.');
?>
<section class="section--tight">
    <div class="container lab-page">
        <form class="lab-box lab-form" method="post">
            <?= csrf_field() ?>
            <label>First number <input type="text" inputmode="decimal" name="a" value="<?= e($a) ?>" required maxlength="20"></label>
            <label>Operation
                <select name="op"><?php foreach ($ops as $k => $label): ?><option value="<?= e($k) ?>" <?= $op === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
            </label>
            <label>Second number <input type="text" inputmode="decimal" name="b" value="<?= e($b) ?>" required maxlength="20"></label>
            <button class="btn btn-primary" type="submit">Calculate</button>
            <?php if ($error): ?>
                <div class="lab-result is-error" style="flex-basis:100%"><?= e($error) ?></div>
            <?php elseif ($result !== null): ?>
                <div class="lab-result" style="flex-basis:100%"><?= e($fmt((float) $a)) ?> <?= e($op === '*' ? '×' : ($op === '/' ? '÷' : $op)) ?> <?= e($fmt((float) $b)) ?> = <b><?= e($fmt($result)) ?></b></div>
            <?php endif; ?>
        </form>
        <div class="lab-box">
            <h2>The PHP part</h2>
<div class="lab-code">if (!is_numeric($a) || !is_numeric($b)) { $error = 'Please enter two valid numbers.'; }
switch ($op) {
    case '+': $result = $a + $b; break;
    case '/': $result = ($b == 0) ? 'Cannot divide by zero' : $a / $b; break;
    // … -, *, %, ^ (pow)
}</div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
