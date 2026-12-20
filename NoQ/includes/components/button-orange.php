
<?php


$buttonText = $buttonText ?? 'Cancel';
$buttonHref = $buttonHref ?? '';
$buttonSize = $buttonSize ?? 'medium';
$buttonType = $buttonType ?? 'button';
$buttonName = $buttonName ?? '';
$buttonValue = $buttonValue ?? '';
$buttonClass = $buttonClass ?? '';

$allowedSizes = ['small', 'medium', 'large'];

if (!in_array($buttonSize, $allowedSizes, true)) {
    $buttonSize = 'medium';
}

$buttonClasses = 'noq-button noq-button-orange noq-button-' . $buttonSize;

if ($buttonClass !== '') {
    $buttonClasses .= ' ' . $buttonClass;
}

?>

<?php if ($buttonHref !== ''): ?>

    <a
        href="<?= htmlspecialchars((string)$buttonHref, ENT_QUOTES, 'UTF-8') ?>"
        class="<?= htmlspecialchars($buttonClasses, ENT_QUOTES, 'UTF-8') ?>"
    >
        <?= htmlspecialchars((string)$buttonText, ENT_QUOTES, 'UTF-8') ?>
    </a>

<?php else: ?>

    <button
        type="<?= htmlspecialchars((string)$buttonType, ENT_QUOTES, 'UTF-8') ?>"
        class="<?= htmlspecialchars($buttonClasses, ENT_QUOTES, 'UTF-8') ?>"
        <?php if ($buttonName !== ''): ?>
            name="<?= htmlspecialchars((string)$buttonName, ENT_QUOTES, 'UTF-8') ?>"
        <?php endif; ?>
        <?php if ($buttonValue !== ''): ?>
            value="<?= htmlspecialchars((string)$buttonValue, ENT_QUOTES, 'UTF-8') ?>"
        <?php endif; ?>
    >
        <?= htmlspecialchars((string)$buttonText, ENT_QUOTES, 'UTF-8') ?>
    </button>

<?php endif; ?>
