<?php
/**
 * Experiment 1 — JavaScript calculator.
 * All logic runs in the browser (assets/js/js_calculator.js). It does NOT use
 * eval(): the expression is calculated by our own small parser, which is safer.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/lab_header.php';
$pageTitle = 'Experiment 1 · JavaScript calculator — CanteenQ';
$pageCss = ['practicals.css'];
$pageJs  = ['js_calculator.js'];
require __DIR__ . '/../includes/header.php';
lab_heading('1', 'JavaScript calculator', 'Buttons and the keyboard both work. Supports + − × ÷ %, brackets-free left-to-right precedence (× ÷ % before + −), decimals and clear.');
?>
<section class="section--tight">
    <div class="container lab-page">
        <div class="lab-box" style="display:flex;gap:32px;flex-wrap:wrap;align-items:flex-start">
            <div class="calc" id="calc">
                <div class="calc-screen"><div class="calc-expr" id="calcExpr"></div><div class="calc-out" id="calcOut">0</div></div>
                <div class="calc-keys">
                    <button class="clr" data-k="C">C</button><button class="clr" data-k="⌫">⌫</button><button class="op" data-k="%">%</button><button class="op" data-k="/">÷</button>
                    <button data-k="7">7</button><button data-k="8">8</button><button data-k="9">9</button><button class="op" data-k="*">×</button>
                    <button data-k="4">4</button><button data-k="5">5</button><button data-k="6">6</button><button class="op" data-k="-">−</button>
                    <button data-k="1">1</button><button data-k="2">2</button><button data-k="3">3</button><button class="op" data-k="+">+</button>
                    <button data-k="0">0</button><button data-k=".">.</button><button class="eq" data-k="=">=</button>
                </div>
            </div>
            <div style="flex:1;min-width:240px">
                <h2>How it works</h2>
                <ol class="lab-list">
                    <li>Each button has a <code>data-k</code> value; one click listener reads it.</li>
                    <li>The expression is split into numbers and operators.</li>
                    <li><code>×</code>, <code>÷</code> and <code>%</code> are worked out first, then <code>+</code> and <code>−</code> (operator precedence).</li>
                    <li>Dividing by zero shows an error instead of <code>Infinity</code>.</li>
                </ol>
                <p class="muted" style="margin-top:12px">In CanteenQ itself, the same idea calculates every cart line (price × quantity), the item count and the bill total.</p>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
