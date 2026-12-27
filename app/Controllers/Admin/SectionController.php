<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\RichText;
use App\Core\Validator;
use App\Models\Photo;
use App\Models\Section;

/** Textes des blocs de l'accueil, de la page Nous, etc. (citation comprise). */
final class SectionController extends AdminController
{
    protected string $nav = 'sections';

    public function index(Request $request): Response
    {
        Section::sync();

        return $this->view('sections/index', ['sections' => Section::all(), 'definitions' => Section::definitions()]);
    }

    public function edit(Request $request): Response
    {
        $section = Section::find($this->id($request)) ?? throw new HttpException(404);

        return $this->form($section, $section['content'], (int) $section['version'], $section['photo_id']);
    }

    public function update(Request $request): Response
    {
        $section = Section::find($this->id($request)) ?? throw new HttpException(404);
        [$contents, $photoId, $validator] = $this->read($request, $section);

        if ($validator->fails()) {
            return $this->form($section, $contents, (int) $this->input($request, 'version'), $photoId, $validator->errors(), 422);
        }

        $saved = Section::save((int) $section['id'], (int) $this->input($request, 'version'), $photoId, $contents, Auth::id());
        if (!$saved) {
            $fresh = Section::find((int) $section['id']);
            $errors = ['_conflict' => 'Quelqu’un a modifié ce bloc pendant que vous l’éditiez. Vos textes sont toujours dans le formulaire : vérifiez-les, puis enregistrez à nouveau.'];

            return $this->form($section, $contents, (int) ($fresh['version'] ?? 0), $photoId, $errors, 409);
        }

        $this->confirmReviewed($request, 'section_translations', (int) $section['id']);

        return $this->redirectWith('/admin/sections/' . $section['id'], 'success', 'Bloc enregistré. Les changements sont en ligne.');
    }

    /** Aperçu du texte saisi (non enregistré), ouvert dans un nouvel onglet. */
    public function preview(Request $request): Response
    {
        $section = Section::find($this->id($request)) ?? throw new HttpException(404);
        [$contents, $photoId] = $this->read($request, $section);
        $def = Section::definitions()['sections'][$section['code']];

        return $this->view('sections/preview', [
            'section'  => $section,
            'def'      => $def,
            'contents' => $contents,
            'photo'    => $photoId !== null ? Photo::find($photoId) : null,
        ]);
    }

    /** @return array{0: array<string, array<string, string>>, 1: ?int, 2: Validator} */
    private function read(Request $request, array $section): array
    {
        $def = Section::definitions()['sections'][$section['code']];
        $raw = $this->inputArray($request, 't');
        $validator = new Validator();
        $contents = [];

        foreach ($this->app->i18n->codes() as $lang) {
            $data = is_array($raw[$lang] ?? null) ? $raw[$lang] : [];
            $values = [];
            foreach ($def['fields'] as $name => $field) {
                $value = Validator::scalar($data[$name] ?? '');
                $values[$name] = ($field['type'] ?? 'text') === 'richtext' ? RichText::sanitize($value) : $value;
            }
            $started = array_filter($values, fn ($v) => $v !== '') !== [];
            foreach ($def['fields'] as $name => $field) {
                $required = !empty($field['required']) && ($lang === $this->app->i18n->default() || $started);
                $label = $field['label'] . ' (' . strtoupper($lang) . ')';
                if (($field['type'] ?? 'text') === 'richtext') {
                    $validator->richText("{$lang}.{$name}", $values[$name], (int) $field['max'], $required, $label);
                } else {
                    $validator->text("{$lang}.{$name}", $values[$name], (int) $field['max'], $required, $label);
                }
            }
            $contents[$lang] = $values;
        }

        $photoId = null;
        if ($def['photo']) {
            $photoId = (int) $this->input($request, 'photo_id') ?: null;
            if ($photoId !== null && Photo::find($photoId) === null) {
                $validator->addError('photo_id', 'Cette photo n’existe plus.');
                $photoId = null;
            }
        }

        return [$contents, $photoId, $validator];
    }

    /** @param array<string, array<string, string>> $contents */
    private function form(array $section, array $contents, int $version, mixed $photoId, array $errors = [], int $status = 200): Response
    {
        $this->shareReview('section_translations', $section['id']);
        $def = Section::definitions()['sections'][$section['code']];

        return $this->view('sections/edit', [
            'section'  => $section,
            'def'      => $def,
            'contents' => $contents,
            'version'  => $version,
            'photoId'  => $photoId !== null ? (int) $photoId : null,
            'photos'   => $def['photo'] ? Photo::list() : [],
            'errors'   => $errors,
            'pageLabel' => Section::definitions()['pages'][$def['page']] ?? $def['page'],
        ], $status);
    }
}
