<?php
/**
 * Page « Nous » : introduction commune, puis Yann et Anaé, chacun avec sa photo
 * (mise en page alternée : texte / photo, puis photo / texte).
 *
 * @var array<string, array<string, mixed>> $s       sections about.intro, about.yann, about.anae
 * @var array<int, array<string, mixed>>    $photos
 * @var string                              $default langue par défaut (repli)
 */
use App\Core\Picture;

$photo = fn (?int $id): ?array => $id !== null ? ($photos[$id] ?? null) : null;
$langOf = fn (array $section): string => $section['translated'] ? '' : ' lang="' . e($default) . '"';
$intro = $s['intro'];
$introPhoto = $photo($intro['photo_id']);
?>
<header class="page-head container"<?= $langOf($intro) ?>>
    <h1 data-reveal="lines" class="page-head__title"><?= em($intro['title'] ?: t('about.title')) ?></h1>
    <div data-reveal="up" class="page-head__intro prose"><?= paragraphs((string) $intro['body']) ?></div>
</header>

<?php if ($introPhoto !== null): ?>
<div class="about-cover">
    <?= Picture::render($introPhoto, '100vw', ['alt' => (string) $introPhoto['alt'], 'priority' => true]) ?>
</div>
<?php endif; ?>

<?php foreach (['yann', 'anae'] as $i => $key): $person = $s[$key]; $personPhoto = $photo($person['photo_id']); ?>
<section class="person section<?= $i % 2 === 1 ? ' person--reverse' : '' ?>" aria-labelledby="person-<?= $key ?>"<?= $langOf($person) ?>>
    <div class="container person__grid">
        <div class="person__text">
            <h2 data-reveal="lines" class="section-title" id="person-<?= $key ?>"><?= e($person['name']) ?></h2>
            <div class="prose" data-reveal="up"><?= paragraphs((string) $person['body']) ?></div>
        </div>
<?php if ($personPhoto !== null): ?>
        <div class="person__media">
            <?= Picture::render($personPhoto, '(min-width: 64rem) 40vw, 100vw', ['alt' => (string) $personPhoto['alt'], 'reveal' => true]) ?>
        </div>
<?php endif; ?>
    </div>
</section>
<?php endforeach; ?>
