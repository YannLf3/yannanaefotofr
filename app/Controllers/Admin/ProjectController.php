<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Ordering;
use App\Models\Photo;
use App\Models\Project;

final class ProjectController extends AdminController
{
    protected string $nav = 'projects';

    public const FIELDS = [
        'title'            => ['label' => 'Titre', 'type' => 'text', 'max' => 160, 'required' => true],
        'slug'             => ['label' => 'Adresse de la page', 'type' => 'slug', 'from' => 'title', 'required' => true,
                               'help' => 'Remplie automatiquement à partir du titre si vous la laissez vide.'],
        'category_label'   => ['label' => 'Étiquette', 'type' => 'text', 'max' => 40, 'required' => true,
                               'help' => 'Un mot affiché en capitales sur la carte : Reportage, Paysage, Faune…'],
        'summary'          => ['label' => 'Résumé (carte)', 'type' => 'textarea', 'max' => 400, 'required' => true],
        'story'            => ['label' => 'Récit', 'type' => 'richtext', 'required' => false],
        'meta_description' => ['label' => 'Description pour Google', 'type' => 'text', 'max' => 160, 'required' => false],
    ];

    public function index(Request $request): Response
    {
        return $this->view('projects/index', ['projects' => Project::all()]);
    }

    public function create(Request $request): Response
    {
        return $this->form(['id' => null, 'status' => 'draft', 'cover_photo_id' => null, 'version' => 1, 'photos' => []], []);
    }

    public function store(Request $request): Response
    {
        return $this->save($request, null);
    }

    public function edit(Request $request): Response
    {
        $project = Project::find($this->id($request)) ?? throw new HttpException(404);

        return $this->form($project, $project['translations']);
    }

    public function update(Request $request): Response
    {
        $project = Project::find($this->id($request)) ?? throw new HttpException(404);

        return $this->save($request, $project);
    }

    public function destroy(Request $request): Response
    {
        Project::delete($this->id($request));

        return $this->redirectWith('/admin/projets', 'success', 'Projet supprimé. Les photos restent dans la médiathèque.');
    }

    public function move(Request $request): Response
    {
        Ordering::move('projects', 'id', $this->id($request), $this->input($request, 'dir') === 'up' ? -1 : 1);

        return Response::redirect('/admin/projets', 303);
    }

    public function addPhotos(Request $request): Response
    {
        $id = $this->id($request);
        Project::find($id) ?? throw new HttpException(404);
        $ids = array_map('intval', array_filter((array) ($request->post['photo_ids'] ?? []), 'is_string'));
        Project::addPhotos($id, $ids);

        return $this->redirectWith("/admin/projets/{$id}#serie", 'success', count($ids) . ' photo(s) ajoutée(s) à la série.');
    }

    public function removePhoto(Request $request): Response
    {
        $id = $this->id($request);
        Project::removePhoto($id, (int) $this->input($request, 'photo_id'));

        return $this->redirectWith("/admin/projets/{$id}#serie", 'success', 'Photo retirée de la série.');
    }

    public function movePhoto(Request $request): Response
    {
        $id = $this->id($request);
        Ordering::move('project_photos', 'photo_id', (int) $this->input($request, 'photo_id'), $this->input($request, 'dir') === 'up' ? -1 : 1, 'project_id', $id);

        return Response::redirect("/admin/projets/{$id}#serie", 303);
    }

    public function orderPhotos(Request $request): Response
    {
        $data = json_decode($request->body(), true);
        Ordering::reorder('project_photos', 'photo_id', array_map('intval', (array) ($data['ids'] ?? [])), 'project_id', $this->id($request));

        return $this->json(['ok' => true]);
    }

    private function save(Request $request, ?array $project): Response
    {
        $validator = new Validator();
        $translations = $this->translationsInput($request, self::FIELDS, $validator);
        $status = $validator->in('status', $this->input($request, 'status'), ['draft', 'published'], 'Statut');
        $coverId = (int) $this->input($request, 'cover_photo_id') ?: null;
        $version = (int) $this->input($request, 'version');
        $draft = ['id' => $project['id'] ?? null, 'status' => $status, 'cover_photo_id' => $coverId, 'version' => $version, 'photos' => $project['photos'] ?? []];

        if ($validator->fails()) {
            return $this->form($draft, $translations, $validator->errors(), 422);
        }

        try {
            $id = Project::save($project['id'] ?? null, $version, $status, $coverId, $translations);
        } catch (\PDOException $e) {
            if (!$this->isDuplicate($e)) {
                throw $e;
            }

            return $this->form($draft, $translations, ['_form' => 'Un autre projet utilise déjà cette adresse de page dans l’une des langues.'], 422);
        }

        if ($id === null) {
            $fresh = Project::find((int) $project['id']);
            $draft['version'] = (int) ($fresh['version'] ?? 0);

            return $this->form($draft, $translations, ['_conflict' => 'Quelqu’un a modifié ce projet pendant que vous l’éditiez. Vérifiez vos textes, puis enregistrez à nouveau.'], 409);
        }

        $this->confirmReviewed($request, Project::TABLE_TR, $id);

        return $this->redirectWith("/admin/projets/{$id}", 'success', $status === 'published' ? 'Projet enregistré et publié.' : 'Brouillon enregistré (pas encore visible sur le site).');
    }

    private function form(array $project, array $translations, array $errors = [], int $status = 200): Response
    {
        $this->shareReview(Project::TABLE_TR, $project['id']);
        return $this->view('projects/form', [
            'project'      => $project,
            'translations' => $translations,
            'fields'       => self::FIELDS,
            'photos'       => Photo::list(),
            'errors'       => $errors,
        ], $status);
    }
}
