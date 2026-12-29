<?php

declare(strict_types=1);

use App\Controllers\Admin;
use App\Controllers\Front\AgentController;
use App\Controllers\Front\BeaconController;
use App\Controllers\Front\BlogController;
use App\Controllers\Front\ContactController;
use App\Controllers\Front\GalleryController;
use App\Controllers\Front\HomeController;
use App\Controllers\Front\LocaleRedirectController;
use App\Controllers\Front\PageController;
use App\Controllers\Front\ProjectController;
use App\Controllers\Front\SeoController;
use App\Core\Router;
use App\Middleware\RequireAuth;
use App\Middleware\StartSession;
use App\Middleware\VerifyCsrf;

/*
 * Table des routes. {@clé} = segment traduit (resources/lang/xx.php → routes.clé).
 * L'ordre compte : une route fixe doit précéder une route à paramètre qui la recouvre
 * (ex. /blog/tag/{slug} avant /blog/{slug}).
 */
return static function (Router $router): void {
    $router->global('GET', '/', 'root', [LocaleRedirectController::class, 'redirect']);

    $router->localized('GET', '/', 'home', [HomeController::class, 'index']);

    // Pages publiques. Les routes fixes précèdent celles à paramètre qui les recouvrent :
    // /blog/tag/{slug} doit être testée avant /blog/{slug}.
    $router->localized('GET', '/{@about}', 'about', [PageController::class, 'about']);
    $router->localized('GET', '/{@gallery}', 'gallery', [GalleryController::class, 'index']);
    $router->localized('GET', '/{@gallery}/{slug}', 'gallery.category', [GalleryController::class, 'category']);
    $router->localized('GET', '/{@gallery}/{slug}/{photo}', 'gallery.photo', [GalleryController::class, 'photo']);
    $router->localized('GET', '/{@projects}', 'projects', [ProjectController::class, 'index']);
    $router->localized('GET', '/{@projects}/{slug}', 'projects.show', [ProjectController::class, 'show']);
    $router->localized('GET', '/{@blog}', 'blog', [BlogController::class, 'index']);
    $router->localized('GET', '/{@blog}/{@tag}/{slug}', 'blog.tag', [BlogController::class, 'tag']);
    $router->localized('GET', '/{@blog}/{slug}', 'blog.show', [BlogController::class, 'show']);
    $router->localized('GET', '/{@contact}', 'contact', [ContactController::class, 'show']);
    $router->localized('POST', '/{@contact}', 'contact.send', [ContactController::class, 'send']);
    $router->localized('GET', '/{@legal}', 'legal', [PageController::class, 'legal']);
    $router->localized('GET', '/{@privacy}', 'privacy', [PageController::class, 'privacy']);

    $router->global('GET', '/sitemap.xml', 'sitemap', [SeoController::class, 'sitemap']);
    $router->global('GET', '/robots.txt', 'robots', [SeoController::class, 'robots']);

    // Agents IA : résumé du site, fiche et serveur MCP en lecture seule (sans session ni cookie)
    $router->global('GET', '/llms.txt', 'llms', [AgentController::class, 'llms']);
    $router->global('GET', '/.well-known/mcp/server-card.json', 'mcp.card', [AgentController::class, 'serverCard']);
    $router->global('POST', '/mcp', 'mcp', [AgentController::class, 'mcp']);

    // Compteur de clics Patreon (sendBeacon, sans cookie)
    $router->global('POST', '/api/beacon/donate', 'beacon.donate', [BeaconController::class, 'donate']);

    /*
     * Back office. Filtres appliqués dans l'ordre :
     *   StartSession → RequireAuth (sauf connexion) → VerifyCsrf (tout POST).
     * Aucune écriture en GET : chaque modification passe par un POST protégé.
     */
    $guest = [StartSession::class, VerifyCsrf::class];
    $admin = [StartSession::class, RequireAuth::class, VerifyCsrf::class];

    $router->global('GET', '/admin/connexion', 'admin.login', [Admin\AuthController::class, 'showLogin'], $guest);
    $router->global('POST', '/admin/connexion', 'admin.login.post', [Admin\AuthController::class, 'login'], $guest);
    $router->global('GET', '/admin/connexion/code', 'admin.login.code', [Admin\AuthController::class, 'showCode'], $guest);
    $router->global('POST', '/admin/connexion/code', 'admin.login.code.post', [Admin\AuthController::class, 'code'], $guest);
    $router->global('POST', '/admin/deconnexion', 'admin.logout', [Admin\AuthController::class, 'logout'], $admin);

    $router->global('GET', '/admin', 'admin.dashboard', [Admin\DashboardController::class, 'index'], $admin);
    $router->global('POST', '/admin/traduire', 'admin.translate', [Admin\TranslateController::class, 'translate'], $admin);

    $router->global('GET', '/admin/sections', 'admin.sections', [Admin\SectionController::class, 'index'], $admin);
    $router->global('GET', '/admin/sections/{id}', 'admin.sections.edit', [Admin\SectionController::class, 'edit'], $admin);
    $router->global('POST', '/admin/sections/{id}', 'admin.sections.update', [Admin\SectionController::class, 'update'], $admin);
    $router->global('POST', '/admin/sections/{id}/apercu', 'admin.sections.preview', [Admin\SectionController::class, 'preview'], $admin);

    $router->global('GET', '/admin/categories', 'admin.categories', [Admin\CategoryController::class, 'index'], $admin);
    $router->global('GET', '/admin/categories/{id}', 'admin.categories.edit', [Admin\CategoryController::class, 'edit'], $admin);
    $router->global('POST', '/admin/categories/{id}', 'admin.categories.update', [Admin\CategoryController::class, 'update'], $admin);

    $router->global('GET', '/admin/photos', 'admin.photos', [Admin\PhotoController::class, 'index'], $admin);
    $router->global('POST', '/admin/photos/import', 'admin.photos.import', [Admin\PhotoController::class, 'import'], $admin);
    $router->global('POST', '/admin/photos/traduire', 'admin.photos.translate', [Admin\TranslateController::class, 'photos'], $admin);
    $router->global('POST', '/admin/photos/ordre', 'admin.photos.order', [Admin\PhotoController::class, 'order'], $admin);
    $router->global('GET', '/admin/photos/{id}', 'admin.photos.edit', [Admin\PhotoController::class, 'edit'], $admin);
    $router->global('POST', '/admin/photos/{id}', 'admin.photos.update', [Admin\PhotoController::class, 'update'], $admin);
    $router->global('POST', '/admin/photos/{id}/deplacer', 'admin.photos.move', [Admin\PhotoController::class, 'move'], $admin);
    $router->global('POST', '/admin/photos/{id}/supprimer', 'admin.photos.destroy', [Admin\PhotoController::class, 'destroy'], $admin);

    $router->global('GET', '/admin/projets/{id}/apercu', 'admin.projects.preview', [ProjectController::class, 'preview'], $admin);
    $router->global('GET', '/admin/projets', 'admin.projects', [Admin\ProjectController::class, 'index'], $admin);
    $router->global('GET', '/admin/projets/nouveau', 'admin.projects.create', [Admin\ProjectController::class, 'create'], $admin);
    $router->global('POST', '/admin/projets/nouveau', 'admin.projects.store', [Admin\ProjectController::class, 'store'], $admin);
    $router->global('GET', '/admin/projets/{id}', 'admin.projects.edit', [Admin\ProjectController::class, 'edit'], $admin);
    $router->global('POST', '/admin/projets/{id}', 'admin.projects.update', [Admin\ProjectController::class, 'update'], $admin);
    $router->global('POST', '/admin/projets/{id}/deplacer', 'admin.projects.move', [Admin\ProjectController::class, 'move'], $admin);
    $router->global('POST', '/admin/projets/{id}/supprimer', 'admin.projects.destroy', [Admin\ProjectController::class, 'destroy'], $admin);
    $router->global('POST', '/admin/projets/{id}/photos', 'admin.projects.photos.add', [Admin\ProjectController::class, 'addPhotos'], $admin);
    $router->global('POST', '/admin/projets/{id}/photos/retirer', 'admin.projects.photos.remove', [Admin\ProjectController::class, 'removePhoto'], $admin);
    $router->global('POST', '/admin/projets/{id}/photos/deplacer', 'admin.projects.photos.move', [Admin\ProjectController::class, 'movePhoto'], $admin);
    $router->global('POST', '/admin/projets/{id}/photos/ordre', 'admin.projects.photos.order', [Admin\ProjectController::class, 'orderPhotos'], $admin);

    $router->global('GET', '/admin/articles', 'admin.posts', [Admin\PostController::class, 'index'], $admin);
    $router->global('GET', '/admin/articles/nouveau', 'admin.posts.create', [Admin\PostController::class, 'create'], $admin);
    $router->global('POST', '/admin/articles/nouveau', 'admin.posts.store', [Admin\PostController::class, 'store'], $admin);
    $router->global('GET', '/admin/articles/{id}/apercu', 'admin.posts.preview', [BlogController::class, 'preview'], $admin);
    $router->global('GET', '/admin/articles/{id}', 'admin.posts.edit', [Admin\PostController::class, 'edit'], $admin);
    $router->global('POST', '/admin/articles/{id}', 'admin.posts.update', [Admin\PostController::class, 'update'], $admin);
    $router->global('POST', '/admin/articles/{id}/supprimer', 'admin.posts.destroy', [Admin\PostController::class, 'destroy'], $admin);

    $router->global('GET', '/admin/tags', 'admin.tags', [Admin\TagController::class, 'index'], $admin);
    $router->global('GET', '/admin/tags/nouveau', 'admin.tags.create', [Admin\TagController::class, 'create'], $admin);
    $router->global('POST', '/admin/tags/nouveau', 'admin.tags.store', [Admin\TagController::class, 'store'], $admin);
    $router->global('GET', '/admin/tags/{id}', 'admin.tags.edit', [Admin\TagController::class, 'edit'], $admin);
    $router->global('POST', '/admin/tags/{id}', 'admin.tags.update', [Admin\TagController::class, 'update'], $admin);
    $router->global('POST', '/admin/tags/{id}/supprimer', 'admin.tags.destroy', [Admin\TagController::class, 'destroy'], $admin);

    $router->global('GET', '/admin/messages', 'admin.messages', [Admin\MessageController::class, 'index'], $admin);
    $router->global('GET', '/admin/messages/{id}', 'admin.messages.show', [Admin\MessageController::class, 'show'], $admin);
    $router->global('POST', '/admin/messages/{id}/non-lu', 'admin.messages.unread', [Admin\MessageController::class, 'unread'], $admin);
    $router->global('POST', '/admin/messages/{id}/supprimer', 'admin.messages.destroy', [Admin\MessageController::class, 'destroy'], $admin);

    $router->global('GET', '/admin/statistiques', 'admin.stats', [Admin\StatsController::class, 'index'], $admin);
    $router->global('GET', '/admin/reglages', 'admin.settings', [Admin\SettingsController::class, 'edit'], $admin);
    $router->global('POST', '/admin/reglages', 'admin.settings.update', [Admin\SettingsController::class, 'update'], $admin);
    $router->global('GET', '/admin/sauvegarde', 'admin.backup', [Admin\BackupController::class, 'index'], $admin);
    $router->global('POST', '/admin/sauvegarde/base', 'admin.backup.database', [Admin\BackupController::class, 'database'], $admin);
    $router->global('POST', '/admin/sauvegarde/photos', 'admin.backup.photos', [Admin\BackupController::class, 'photos'], $admin);
    $router->global('GET', '/admin/comptes', 'admin.users', [Admin\UserController::class, 'index'], $admin);
    $router->global('POST', '/admin/comptes/nouveau', 'admin.users.store', [Admin\UserController::class, 'store'], $admin);
    $router->global('POST', '/admin/comptes/{id}/mot-de-passe', 'admin.users.password', [Admin\UserController::class, 'resetPassword'], $admin);
    $router->global('GET', '/admin/compte', 'admin.account', [Admin\AccountController::class, 'edit'], $admin);
    $router->global('POST', '/admin/compte', 'admin.account.update', [Admin\AccountController::class, 'update'], $admin);
    $router->global('POST', '/admin/compte/2fa/preparer', 'admin.account.2fa.prepare', [Admin\AccountController::class, 'prepareTotp'], $admin);
    $router->global('POST', '/admin/compte/2fa/activer', 'admin.account.2fa.enable', [Admin\AccountController::class, 'enableTotp'], $admin);
    $router->global('POST', '/admin/compte/2fa/desactiver', 'admin.account.2fa.disable', [Admin\AccountController::class, 'disableTotp'], $admin);
};
