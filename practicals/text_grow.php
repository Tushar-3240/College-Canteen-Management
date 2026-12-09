<?php
/**
 * Experiment 2 — Text growing: grows from 5pt to 50pt in 1pt steps every
 * 100 ms, then shrinks back to 5pt, using setInterval().
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/lab_header.php';
$pageTitle = 'Experiment 2 · Text growing — CanteenQ';
$pageCss = ['practicals.css'];
require __DIR__ . '/../includes/header.php';
lab_heading('2', 'Text growing', 'The text grows by 1pt every 100 ms until it reaches 50pt, then shrinks back to 5pt — all with setInterval().');
?>
<section class="section--tight">
    <div class="container lab-page">
        <div class="lab-box">
            <div class="grow-stage"><span id="growText" style="font-size:5pt">TEXT-GROWING</span></div>
            <p class="grow-status" id="growStatus">Size: 5pt · growing</p>
            <div class="lab-form" style="margin-top:10px">
                <button class="btn btn-primary btn-sm" id="growStart" type="button">Start</button>
                <button class="btn btn-ghost btn-sm" id="growStop" type="button">Stop</button>
            </div>
        </div>
        <div class="lab-box">
            <h2>The code</h2>
<div class="lab-code">let size = 5, growing = true;
const timer = setInterval(() => {
    size += growing ? 1 : -1;                  // 1pt per tick
    text.style.fontSize = size + 'pt';
    if (size >= 50) { growing = false; text.textContent = 'TEXT-SHRINKING'; }
    if (size <= 5)  { growing = true;  text.textContent = 'TEXT-GROWING'; }
}, 100);                                       // every 100 milliseconds</div>
        </div>
    </div>
</section>
<script>
(function () {
    const text = document.getElementById('growText');
    const status = document.getElementById('growStatus');
    let size = 5, growing = true, timer = null;

    function tick() {
        size += growing ? 1 : -1;
        text.style.fontSize = size + 'pt';
        if (size >= 50) { growing = false; text.textContent = 'TEXT-SHRINKING'; }
        if (size <= 5)  { growing = true;  text.textContent = 'TEXT-GROWING'; }
        status.textContent = 'Size: ' + size + 'pt · ' + (growing ? 'growing' : 'shrinking');
    }
    document.getElementById('growStart').addEventListener('click', () => { if (!timer) timer = setInterval(tick, 100); });
    document.getElementById('growStop').addEventListener('click', () => { clearInterval(timer); timer = null; });
    timer = setInterval(tick, 100);
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
