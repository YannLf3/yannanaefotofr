<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Core\Picture;
use App\Core\Request;
use App\Core\Response;
use App\Core\RichText;
use App\Models\Photo;
use App\Models\Post;
use App\Models\Tag;
use App\Models\Translation;

/**
 * Blog : liste paginée (?page=n), filtre par tag, article.
 * Un article est visible quand il est publié ET que sa date de publication est passée
 * (programmation depuis le BO).
 */
final class BlogController extends FrontController
{
    public function index(Request $request): Response
    {
        return $this->listing($request, null);
    }

    public function tag(Request $request): Response
    {
        $lang = $this->app->i18n->current();
        $slug = $request->attributes['slug'];
        $id = Translation::idBySlug(Tag::TABLE_TR, 'tag_id', $slug, $lang) ?? $this->notFound();
        $tag = Tag::findForSite($id, $lang) ?? $this->notFound();
        $this->redirectIfSlugDiffers($slug, (string) $tag['slug'], 'blog.tag');
        $this->shareSlugAlternates('blog.tag', Translation::slugs(Tag::TABLE_TR, 'tag_id', $id));

        return $this->listing($request, $tag);
    }

    public function show(Request $request): Response
    {
        $lang = $this->app->i18n->current();
        $slug = $request->attributes['slug'];
        $id = Translation::idBySlug(Post::TABLE_TR, 'post_id', $slug, $lang) ?? $this->notFound();
        $post = Post::findOnline($id, $lang) ?? $this->notFound();
        $this->redirectIfSlugDiffers($slug, (string) $post['slug'], 'blog.show');
        $this->shareSlugAlternates('blog.show', Translation::slugs(Post::TABLE_TR, 'post_id', $id));

        return $this->renderPost($id, $post, $lang, false);
    }

    /** Aperçu d'un article depuis le BO, même s'il est en brouillon ou programmé. */
    public function preview(Request $request): Response
    {
        $id = (int) ($request->attributes['id'] ?? 0);
        [$id, $lang] = $this->startPreview($request, '/admin/articles/' . $id . '/apercu', '/admin/articles/' . $id);
        $post = Post::findOnline($id, $lang, true) ?? $this->notFound();

        return $this->renderPost($id, $post, $lang, true);
    }

    /** @param array<string, mixed> $post */
    private function renderPost(int $id, array $post, string $lang, bool $preview): Response
    {
        $coverId = $post['cover_photo_id'] !== null ? (int) $post['cover_photo_id'] : null;
        $cover = $coverId !== null ? (Photo::byIds([$coverId], $lang)[$coverId] ?? null) : null;
        $tags = Tag::forPosts([$id], $lang)[$id] ?? [];
        $description = (string) ($post['meta_description'] ?: $post['excerpt'] ?: RichText::plainText($post['body']));
        $baseUrl = rtrim((string) config('app.url'), '/');
        $date = new \DateTimeImmutable((string) ($post['published_at'] ?? 'now'));

        return $this->render('front/blog/show', [
            'title'       => (string) $post['title'],
            'description' => mb_strimwidth($description, 0, 160, '…'),
            'noindex'     => $preview,
            'ogImage'     => $cover,
            'ogType'      => 'article',
            'jsonLd'      => $preview ? [] : [array_filter([
                '@context'      => 'https://schema.org',
                '@type'         => 'BlogPosting',
                'headline'      => (string) $post['title'],
                'description'   => $description,
                'url'           => $baseUrl . route('blog.show', ['slug' => (string) $post['slug']]),
                'datePublished' => $date->format(DATE_ATOM),
                'dateModified'  => (new \DateTimeImmutable((string) $post['updated_at']))->format(DATE_ATOM),
                'image'         => $cover !== null ? Picture::absoluteUrl($cover) : null,
                'inLanguage'    => $post['translated'] ? $lang : $this->app->i18n->default(),
                'author'        => ['@type' => 'Organization', 'name' => brand('name')],
            ])],
            'post'        => $post,
            'cover'       => $cover,
            'tags'        => $tags,
            'bodyHtml'    => RichText::toHtml($post['body']),
            'gallery'     => Post::sitePhotos($id, $lang),
            'contentLang' => $post['translated'] ? null : $this->app->i18n->default(),
        ]);
    }

    /** @param array<string, mixed>|null $tag */
    private function listing(Request $request, ?array $tag): Response
    {
        $lang = $this->app->i18n->current();
        $page = $this->pageNumber($request);
        $result = Post::onlinePage($lang, $page, $tag !== null ? (int) $tag['id'] : null);
        $pages = max(1, (int) ceil($result['total'] / Post::PER_PAGE));
        if ($page > $pages) {
            $this->notFound(); // ?page=99 : la page n'existe pas
        }

        $posts = $result['items'];
        $photos = Photo::byIds(array_column($posts, 'cover_photo_id'), $lang);
        $tagsByPost = Tag::forPosts(array_map('intval', array_column($posts, 'id')), $lang);
        $title = $tag !== null ? t('blog.tag_title', ['tag' => (string) $tag['name']]) : t('blog.title');

        return $this->render('front/blog/index', [
            'title'       => $page > 1 ? $title . ' — ' . t('pagination.page', ['n' => $page, 'total' => $pages]) : $title,
            'heading'     => $title,
            'description' => t('blog.description'),
            // Pages 2 et suivantes, pages de tag : utiles à la navigation, pas à l'index des moteurs
            'noindex'     => $page > 1 || $tag !== null || $result['total'] === 0,
            'posts'       => $posts,
            'photos'      => $photos,
            'tagsByPost'  => $tagsByPost,
            'allTags'     => Tag::withOnlinePosts($lang),
            'currentTag'  => $tag,
            'page'        => $page,
            'pages'       => $pages,
        ]);
    }
}
