
<?php


$cardWidth = $cardWidth ?? '100%';
$cardHeight = $cardHeight ?? '220px';
$cardContent = $cardContent ?? '';

?>

<div
    class="noq-card-wrapper"
    style="
        --card-width: <?= htmlspecialchars((string)$cardWidth, ENT_QUOTES, 'UTF-8') ?>;
        --card-height: <?= htmlspecialchars((string)$cardHeight, ENT_QUOTES, 'UTF-8') ?>;
    "
>
    <div class="noq-card-glow"></div>

    <div class="noq-card-content">
        <?= $cardContent ?>
    </div>
</div>
