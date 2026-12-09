<?php
/** Small heading + back link shared by the demo pages. */
function lab_heading(string $num, string $title, string $intro): void
{ ?>
    <section class="lab-hero">
        <div class="container lab-page">
            <a class="link-arrow back-link" href="<?= url('practicals/index.php') ?>">← All lab demonstrations</a>
            <span class="eyebrow" style="display:block">Experiment <?= e($num) ?></span>
            <h1><?= e($title) ?></h1>
            <p class="section-sub"><?= e($intro) ?></p>
        </div>
    </section>
<?php }
