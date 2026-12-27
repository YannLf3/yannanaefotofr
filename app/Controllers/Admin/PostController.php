<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Photo;
use App\Models\Post;
use App\Models\Tag;

final class PostController extends AdminController
{
    protected string $nav = 'posts';

    public const FIELDS = [
        'title'            => ['label' => 'Titre', 'type' => 'text', 'max' => 200, 'required' => true],
        'slug'             => ['label' => 'Adresse de la page', 'type' => 'slug', 'from' => 'title', 'required' => true,
                               'help' => 'Remplie automatiquement à partir du titre si vous la laissez vide.'],
        'excerpt'          => ['label' => 'Chapô (liste des articles)', 'type' => 'textarea', 'max' => 400, 'required' => false],
        'body'             => ['label' => 'Article', 'type' => 'richtext', 'required' => true],
        'meta_description' => ['label' => 'Description pour Google', 'type' => 'text', 'max' => 160, 'required' => false],
    ];

    public function index(Request $request): Response
    {
        return $this->view('posts/index', ['posts' => Post::all()]);
    }

    public function create(Request $request): Response
    {
        return $this->form(['id' => null, 'status' => 'draft', 'published_at' => null, 'cover_photo_id' => null, 'version' => 1, 'tag_ids' => [], 'photo_ids' => []], []);
    }

    public function store(Request $request): Response
    {
        return $this->save($request, null);
    }

    public function edit(Request $request): Response
    {
        $post = Post::find($this->id($request)) ?? throw new HttpException(404);

        return $this->form($post, $post['translations']);
    }

    public function update(Request $request): Response
    {
        $post = Post::find($this->id($request)) ?? throw new HttpException(404);

        return $this->save($request, $post);
    }

    public function destroy(Request $request): Response
    {
        Post::delete($this->id($request));

        return $this->redirectWith('/admin/articles', 'success', 'Article supprimé.');
    }

    private function save(Request $request, ?array $post): Response
    {
        $validator = new Validator();
        $translations = $this->translationsInput($request, self::FIELDS, $validator);
        $status = $validator->in('status', $this->input($request, 'status'), ['draft', 'published'], 'Statut');
        $coverId = (int) $this->input($request, 'cover_photo_id') ?: null;
        $tagIds = array_map('intval', array_filter((array) ($request->post['tag_ids'] ?? []), 'is_string'));
        $photoIds = array_values(array_unique(array_map('intval', array_filter((array) ($request->post['photo_ids'] ?? []), 'is_string'))));
        if (count($photoIds) > Post::MAX_PHOTOS) {
            $validator->addError('photo_ids', 'La galerie est limitée à ' . Post::MAX_PHOTOS . ' photos.');
        }

        // Date de publication : vide → maintenant (si publié). Date future = publication programmée.
        $rawDate = $this->input($request, 'published_at');
        $publishedAt = null;
        if ($rawDate !== '') {
            $date = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $rawDate);
            $date === false ? $validator->addError('published_at', 'Date de publication invalide.') : $publishedAt = $date->format('Y-m-d H:i:00');
        } elseif ($status === 'published') {
            $publishedAt = date('Y-m-d H:i:00');
        }

        $version = (int) $this->input($request, 'version');
        $draft = ['id' => $post['id'] ?? null, 'status' => $status, 'published_at' => $publishedAt, 'cover_photo_id' => $coverId, 'version' => $version, 'tag_ids' => $tagIds, 'photo_ids' => $photoIds];

        if ($validator->fails()) {
            return $this->form($draft, $translations, $validator->errors(), 422);
        }

        try {
            $id = Post::save($post['id'] ?? null, $version, $status, $publishedAt, $coverId, $translations, $tagIds, Auth::id(), $photoIds);
        } catch (\PDOException $e) {
            if (!$this->isDuplicate($e)) {
                throw $e;
            }

            return $this->form($draft, $translations, ['_form' => 'Un autre article utilise déjà cette adresse de page dans l’une des langues.'], 422);
        }

        if ($id === null) {
            $draft['version'] = (int) (Post::find((int) $post['id'])['version'] ?? 0);

            return $this->form($draft, $translations, ['_conflict' => 'Quelqu’un a modifié cet article pendant que vous l’éditiez. Vérifiez vos textes, puis enregistrez à nouveau.'], 409);
        }

        $message = match (true) {
            $status === 'draft' => 'Brouillon enregistré (pas encore visible sur le site).',
            $publishedAt > date('Y-m-d H:i:s') => 'Article programmé : il apparaîtra le ' . date('d/m/Y à H:i', (int) strtotime((string) $publishedAt)) . '.',
            default => 'Article publié.',
        };

        $this->confirmReviewed($request, Post::TABLE_TR, $id);

        return $this->redirectWith("/admin/articles/{$id}", 'success', $message);
    }

    private function form(array $post, array $translations, array $errors = [], int $status = 200): Response
    {
        $this->shareReview(Post::TABLE_TR, $post['id']);
        return $this->view('posts/form', [
            'post'         => $post,
            'translations' => $translations,
            'fields'       => self::FIELDS,
            'photos'       => Photo::list(),
            'tags'         => Tag::all(),
            'errors'       => $errors,
        ], $status);
    }
}
