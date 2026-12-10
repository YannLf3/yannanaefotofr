<?php
/**
 * Page Contact : formulaire HTML classique (aucun JavaScript nécessaire).
 *
 * Accessibilité : chaque champ a un <label> visible ; en cas d'erreur, un résumé
 * reçoit le focus au chargement (autofocus) et liste des liens vers les champs ;
 * chaque champ fautif porte aria-invalid et est relié à son message (aria-describedby).
 *
 * @var array<string, mixed>   $section
 * @var array<string, string>  $errors   clé de champ (ou 'form') => message
 * @var array<string, string>  $values
 * @var bool                   $sent
 * @var string                 $token
 * @var string                 $directEmail
 * @var string|null            $contentLang
 */
$langAttr = $contentLang !== null ? ' lang="' . e($contentLang) . '"' : '';
$fieldErrors = array_diff_key($errors, ['form' => true]);

/** Attributs ARIA d'un champ : aide éventuelle + message d'erreur éventuel. */
$aria = function (string $field, ?string $helpId = null) use ($errors): string {
    $ids = array_filter([$helpId, isset($errors[$field]) ? 'contact-' . $field . '-error' : null]);
    $attr = $ids !== [] ? ' aria-describedby="' . implode(' ', $ids) . '"' : '';

    return $attr . (isset($errors[$field]) ? ' aria-invalid="true"' : '');
};
$required = ' <span class="field__required">(' . e(t('contact.required')) . ')</span>';
?>
<header class="page-head container"<?= $langAttr ?>>
    <h1 data-reveal="lines" class="page-head__title"><?= em($section['title'] ?: t('nav.contact')) ?></h1>
<?php if ((string) $section['body'] !== ''): ?>
    <div data-reveal="up" class="page-head__intro prose"><?= paragraphs((string) $section['body']) ?></div>
<?php endif; ?>
</header>

<div class="container contact section">
<?php if ($sent): ?>
    <div class="notice notice--success" role="status" tabindex="-1" autofocus>
        <?= $view->partial('partials/icon', ['name' => 'check']) ?>
        <div>
            <h2 class="notice__title"><?= e(t('contact.sent_title')) ?></h2>
            <p><?= e(t('contact.sent')) ?></p>
        </div>
    </div>
<?php else: ?>
<?php if ($errors !== []): ?>
    <div class="notice notice--error" role="alert" tabindex="-1" autofocus aria-labelledby="contact-errors-title">
        <div>
            <h2 class="notice__title" id="contact-errors-title"><?= e(t('contact.errors_title')) ?></h2>
            <ul>
<?php if (isset($errors['form'])): ?>
                <li><?= e($errors['form']) ?></li>
<?php endif; ?>
<?php foreach ($fieldErrors as $field => $message): ?>
                <li><a href="#contact-<?= e($field) ?>"><?= e($message) ?></a></li>
<?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

    <form class="contact-form" method="post" action="<?= e(route('contact.send')) ?>" novalidate>
        <input type="hidden" name="token" value="<?= e($token) ?>">

        <div class="field">
            <label class="field__label" for="contact-name"><?= e(t('contact.name')) ?><?= $required ?></label>
<?php if (isset($errors['name'])): ?>
            <p class="field__error" id="contact-name-error"><?= e($errors['name']) ?></p>
<?php endif; ?>
            <input class="field__input" id="contact-name" name="name" type="text" maxlength="120"
                   autocomplete="name" required value="<?= e($values['name']) ?>"<?= $aria('name') ?>>
        </div>

        <div class="field">
            <label class="field__label" for="contact-email"><?= e(t('contact.email')) ?><?= $required ?></label>
            <p class="field__help" id="contact-email-help"><?= e(t('contact.email_help')) ?></p>
<?php if (isset($errors['email'])): ?>
            <p class="field__error" id="contact-email-error"><?= e($errors['email']) ?></p>
<?php endif; ?>
            <input class="field__input" id="contact-email" name="email" type="email" maxlength="254"
                   autocomplete="email" spellcheck="false" required value="<?= e($values['email']) ?>"<?= $aria('email', 'contact-email-help') ?>>
        </div>

        <div class="field">
            <label class="field__label" for="contact-message"><?= e(t('contact.message')) ?><?= $required ?></label>
<?php if (isset($errors['message'])): ?>
            <p class="field__error" id="contact-message-error"><?= e($errors['message']) ?></p>
<?php endif; ?>
            <textarea class="field__input field__input--area" id="contact-message" name="message" rows="8"
                      maxlength="5000" required<?= $aria('message') ?>><?= e($values['message']) ?></textarea>
        </div>

        <!-- Pot de miel : masqué aux humains et aux lecteurs d'écran, rempli par les robots -->
        <div class="visually-hidden" aria-hidden="true">
            <label for="contact-website"><?= e(t('contact.honeypot')) ?></label>
            <input id="contact-website" name="website" type="text" tabindex="-1" autocomplete="off">
        </div>

        <p class="contact-form__privacy">
            <?= e(t('contact.privacy')) ?>
            <a href="<?= e(route('privacy')) ?>"><?= e(t('contact.privacy_link')) ?></a>
        </p>

        <button class="button" type="submit"><?= e(t('contact.send')) ?></button>
    </form>
<?php endif; ?>

<?php if ($directEmail !== ''): ?>
    <p class="contact__direct">
        <?= e(t('contact.direct')) ?>
        <a href="mailto:<?= e($directEmail) ?>"><?= e($directEmail) ?></a>
    </p>
<?php endif; ?>
</div>
