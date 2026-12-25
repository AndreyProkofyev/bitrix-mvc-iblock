<?php

declare(strict_types=1);

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    return;
}
?>
<article>
    <a href="<?= $hit['URL'] ?>"><?= isset($hit['EVENT']) ? $hit['EVENT']->titleHtml() : $hit['TITLE_FORMATED'] ?></a>
    <?php if (isset($hit['EVENT']) && (string) $hit['EVENT']->propertyCity !== ''): ?>
        <span><?= $hit['EVENT']->cityHtml() ?></span>
    <?php endif; ?>
    <p><?= $hit['BODY_FORMATED'] ?? '' ?></p>
</article>
