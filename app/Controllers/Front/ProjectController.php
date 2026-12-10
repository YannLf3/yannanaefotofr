<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Core\Picture;
use App\Core\Request;
use App\Core\Response;
use App\Core\RichText;
use App\Models\Photo;
use App\Models\Project;
use App\Models\Translation;

/** Projets : liste des projets publiés, puis récit + série photo de chacun. */
final class ProjectController extends FrontController
{
    public function index(Request $request): Response
    {
        $lang = $this->app->i18n->current();
        $projects = Project::published($lang);
        $photos = Photo::byIds(array_column($projects, 'cover_photo_id'), $lang);

        return $this->render('front/projects/index', [
            'title'       => t('projects.title'),
            'description' => mb_strimwidth(implode(' ', array_column($projects, 'title')), 0, 160, '…') ?: null,
            'ogImage'     => $photos[(int) ($projects[0]['cover_photo_id'] ?? 0)] ?? null,
            'projects'    => $projects,
            'photos'      => $photos,
        ]);
    }

    public function show(Request $request): Response
    {
        $lang = $this->app->i18n->current();
        $slug = $request->attributes['slug'];
        $id = Translation::idBySlug(Project::TABLE_TR, 'project_id', $slug, $lang) ?? $this->notFound();
        $project = Project::findPublished($id, $lang) ?? $this->notFound();
        $this->redirectIfSlugDiffers($slug, (string) $project['slug'], 'projects.show');
        $this->shareSlugAlternates('projects.show', Translation::slugs(Project::TABLE_TR, 'project_id', $id));

        return $this->renderProject($id, $project, $lang, false);
    }

    /** Aperçu d'un projet depuis le BO, même s'il est en brouillon. */
    public function preview(Request $request): Response
    {
        $id = (int) ($request->attributes['id'] ?? 0);
        [$id, $lang] = $this->startPreview($request, '/admin/projets/' . $id . '/apercu', '/admin/projets/' . $id);
        $project = Project::findPublished($id, $lang, true) ?? $this->notFound();

        return $this->renderProject($id, $project, $lang, true);
    }

    /** @param array<string, mixed> $project */
    private function renderProject(int $id, array $project, string $lang, bool $preview): Response
    {
        $series = Project::sitePhotos($id, $lang);
        $cover = $project['cover_photo_id'] !== null ? (Photo::byIds([(int) $project['cover_photo_id']], $lang)[(int) $project['cover_photo_id']] ?? null) : null;

        // Projet suivant dans l'ordre du BO (le dernier renvoie au premier) ; pas en aperçu
        $all = $preview ? [] : Project::published($lang);
        $next = null;
        foreach ($all as $i => $p) {
            if ((int) $p['id'] === $id && count($all) > 1) {
                $next = $all[($i + 1) % count($all)];
            }
        }

        $storyHtml = RichText::toHtml($project['story']);
        $description = (string) ($project['meta_description'] ?: $project['summary']);
        $baseUrl = rtrim((string) config('app.url'), '/');

        return $this->render('front/projects/show', [
            'title'       => (string) $project['title'],
            'description' => mb_strimwidth($description, 0, 160, '…'),
            'noindex'     => $preview,
            'ogImage'     => $cover ?? ($series[0] ?? null),
            'ogType'      => 'article',
            'jsonLd'      => $preview ? [] : [array_filter([
                '@context'    => 'https://schema.org',
                '@type'       => 'CreativeWork',
                'name'        => (string) $project['title'],
                'description' => $description,
                'url'         => $baseUrl . route('projects.show', ['slug' => (string) $project['slug']]),
                'image'       => $cover !== null ? Picture::absoluteUrl($cover) : null,
                'inLanguage'  => $project['translated'] ? $lang : $this->app->i18n->default(),
                'creator'     => ['@type' => 'Organization', 'name' => brand('name')],
            ])],
            'project'     => $project,
            'cover'       => $cover,
            'series'      => $series,
            'storyHtml'   => $storyHtml,
            'next'        => $next,
            'contentLang' => $project['translated'] ? null : $this->app->i18n->default(),
        ]);
    }
}
