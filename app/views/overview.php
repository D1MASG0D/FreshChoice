<?php
/**
 * The page a signed-in user lands on, built from Niya's overview mockup:
 * a dark green title band over a grid of large tiles. Each tile opens a page
 * that really exists; the tiles she had no page for are not shown.
 */
?>
<header class="overview-header">
    <h1>OVERVIEW</h1>
</header>

<main class="overview-container">
    <?php foreach ($tiles as $tile): ?>
        <a class="overview-button" href="<?= url($tile['path']) ?>"><?= e($tile['label']) ?></a>
    <?php endforeach; ?>
</main>
