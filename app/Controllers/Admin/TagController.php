<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Tag;

final class TagController extends AdminController
{
    protected string $nav = 'tags';

    public const FIELDS = [
        'name' => ['label' => 'Nom', 'type' => 'text', 'max' => 60, 'required' => true],
        'slug' => ['label' => 'Adresse', 'type' => 'slug', 'from' => 'name', 'required' => true,
                   'help' => 'Remplie automatiquement à partir du nom si vous la laissez vide.'],
    ];

    public function index(Request $request): Response
    {
        return $this->view('tags/index', ['tags' => Tag::all()]);
    }

    public function create(Request $request): Response
    {
        return $this->form(['id' => null], []);
    }

    public function store(Request $request): Response
    {
        return $this->save($request, null);
    }

    public function edit(Request $request): Response
    {
        $tag = Tag::find($this->id($request)) ?? throw new HttpException(404);

        return $this->form($tag, $tag['translations']);
    }

    public function update(Request $request): Response
    {
        $tag = Tag::find($this->id($request)) ?? throw new HttpException(404);

        return $this->save($request, $tag);
    }

    public function destroy(Request $request): Response
    {
        Tag::delete($this->id($request));

        return $this->redirectWith('/admin/tags', 'success', 'Tag supprimé (les articles, eux, sont conservés).');
    }

    private function save(Request $request, ?array $tag): Response
    {
        $validator = new Validator();
        $translations = $this->translationsInput($request, self::FIELDS, $validator);
        if (!$validator->fails()) {
            try {
                $id = Tag::save($tag['id'] ?? null, $translations);
                $this->confirmReviewed($request, Tag::TABLE_TR, $id);

                return $this->redirectWith('/admin/tags', 'success', 'Tag enregistré.');
            } catch (\PDOException $e) {
                if (!$this->isDuplicate($e)) {
                    throw $e;
                }
                $validator->addError('_form', 'Un autre tag utilise déjà cette adresse dans l’une des langues.');
            }
        }

        return $this->form(['id' => $tag['id'] ?? null], $translations, $validator->errors(), 422);
    }

    private function form(array $tag, array $translations, array $errors = [], int $status = 200): Response
    {
        $this->shareReview(Tag::TABLE_TR, $tag['id']);
        return $this->view('tags/form', ['tag' => $tag, 'translations' => $translations, 'fields' => self::FIELDS, 'errors' => $errors], $status);
    }
}
