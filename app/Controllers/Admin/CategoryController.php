<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Photo;

final class CategoryController extends AdminController
{
    protected string $nav = 'categories';

    public const FIELDS = [
        'name'             => ['label' => 'Nom', 'type' => 'text', 'max' => 80, 'required' => true],
        'slug'             => ['label' => 'Adresse de la page', 'type' => 'slug', 'from' => 'name', 'required' => true,
                               'help' => 'Remplie automatiquement à partir du nom si vous la laissez vide.'],
        'intro'            => ['label' => 'Texte d’introduction', 'type' => 'richtext', 'max' => 1000, 'required' => false],
        'seo_title'        => ['label' => 'Titre pour Google', 'type' => 'text', 'max' => 60, 'required' => false,
                               'help' => '45 caractères conseillés : le nom du site est ajouté après. Vide : le nom de la catégorie.'],
        'meta_description' => ['label' => 'Description pour Google', 'type' => 'text', 'max' => 160, 'required' => false,
                               'help' => '160 caractères maximum. Résume la page dans les résultats de recherche.'],
    ];

    public function index(Request $request): Response
    {
        return $this->view('categories/index', ['categories' => Category::all()]);
    }

    public function edit(Request $request): Response
    {
        $category = Category::find($this->id($request)) ?? throw new HttpException(404);

        return $this->form($category, $category['translations'], $category['cover_photo_id']);
    }

    public function update(Request $request): Response
    {
        $category = Category::find($this->id($request)) ?? throw new HttpException(404);
        $validator = new Validator();
        $translations = $this->translationsInput($request, self::FIELDS, $validator);
        $coverId = (int) $this->input($request, 'cover_photo_id') ?: null;

        if (!$validator->fails()) {
            try {
                Category::save((int) $category['id'], $coverId, $translations);
                $this->confirmReviewed($request, Category::TABLE_TR, (int) $category['id']);

                return $this->redirectWith('/admin/categories', 'success', 'Catégorie enregistrée.');
            } catch (\PDOException $e) {
                if (!$this->isDuplicate($e)) {
                    throw $e;
                }
                $validator->addError('_form', 'Une autre catégorie utilise déjà cette adresse de page dans l’une des langues.');
            }
        }

        return $this->form($category, $translations, $coverId, $validator->errors(), 422);
    }

    private function form(array $category, array $translations, mixed $coverId, array $errors = [], int $status = 200): Response
    {
        $this->shareReview(Category::TABLE_TR, $category['id']);
        return $this->view('categories/edit', [
            'category'     => $category,
            'translations' => $translations,
            'fields'       => self::FIELDS,
            'coverId'      => $coverId !== null ? (int) $coverId : null,
            'photos'       => Photo::list((int) $category['id']),
            'errors'       => $errors,
        ], $status);
    }
}
