<?php
/**
 * Mentions légales / politique de confidentialité : texte du BO, « ## » = intertitre.
 *
 * @var string                $title
 * @var array<string, mixed>  $section
 * @var string|null           $contentLang
 */
$langAttr = $contentLang !== null ? ' lang="' . e($contentLang) . '"' : '';
?>
<header class="page-head container">
    <h1 data-reveal="lines" class="page-head__title"><?= e($title) ?></h1>
</header>

<div class="container section legal"<?= $langAttr ?>>
<?php if (trim((string) $section['body']) === ''): ?>
    <p class="empty-state">[À REMPLIR]</p>
<?php else: ?>
    <div class="prose" data-reveal="up"><?= paragraphs((string) $section['body'], true) ?></div>
<?php endif; ?>
</div>
