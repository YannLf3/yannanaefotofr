<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\ImageException;
use App\Core\ImageProcessor;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Translator;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Ordering;
use App\Models\Photo;

/** Médiathèque : import par glisser-déposer, tri, textes alternatifs, catégories. */
final class PhotoController extends AdminController
{
    protected string $nav = 'photos';

    public const FIELDS = [
        'alt'     => ['label' => 'Description de la photo', 'type' => 'text', 'max' => 250, 'required' => true,
                      'help' => 'Ce que montre la photo, pour les personnes aveugles et pour Google. Ex. : « Lac de Braies au lever du soleil, barque en bois au premier plan ».'],
        'caption' => ['label' => 'Légende (facultative)', 'type' => 'text', 'max' => 500, 'required' => false,
                      'help' => 'Affichée sous la photo quand on l’ouvre en grand.'],
        'place'   => ['alone' => true, 'label' => 'Lieu (facultatif)', 'type' => 'text', 'max' => 120, 'required' => false,
                      'help' => 'Affiché avec la date sous la légende. Ex. : « Lac de Braies, Dolomites ».'],
    ];

    /** Date de prise de vue : année seule, année et mois, ou date complète. */
    private const TAKEN_ON_PATTERN = '/^\d{4}(-(0[1-9]|1[0-2])(-(0[1-9]|[12]\d|3[01]))?)?$/';

    public function index(Request $request): Response
    {
        $filter = $request->queryString('categorie', 'toutes');
        $categoryId = match ($filter) {
            'toutes' => false,
            'sans'   => null,
            default  => ctype_digit($filter) ? (int) $filter : false,
        };

        // « À décrire » : photos sans description, toutes catégories (le tri n'a pas de sens ici)
        $missingOnly = $filter === 'a-decrire';
        if ($missingOnly) {
            $categoryId = false;
        }

        return $this->view('photos/index', [
            'photos'     => Photo::list($categoryId, $missingOnly),
            'categories' => Category::options(),
            'filter'     => $filter,
            'missing'    => Photo::countMissingAlt(),
            'untranslated' => Photo::countUntranslated(),
            'translator' => Translator::configured(),
            'sortable'   => !$missingOnly && (is_int($categoryId) || $categoryId === null),
            'maxSize'    => ini_get('upload_max_filesize'),
            'maxFiles'   => (int) ini_get('max_file_uploads'),
        ]);
    }

    public function import(Request $request): Response
    {
        $categoryId = (int) $this->input($request, 'category_id') ?: null;
        if ($categoryId !== null && !array_key_exists($categoryId, Category::options())) {
            $categoryId = null;
        }

        $processor = $this->processor();
        $results = [];
        foreach ($request->files('photos') as $file) {
            $results[] = ['name' => mb_substr($file['name'], 0, 120)] + $this->importOne($processor, $file, $categoryId);
        }
        if ($results === []) {
            $results[] = ['name' => '', 'ok' => false, 'error' => 'Aucun fichier reçu. L’envoi dépasse peut-être la limite du serveur (' . ini_get('post_max_size') . ').'];
        }

        if ($this->wantsJson($request)) {
            return $this->json(['results' => $results]);
        }

        $ok = count(array_filter($results, fn ($r) => $r['ok']));
        $errors = array_map(fn ($r) => $r['name'] . ' : ' . $r['error'], array_filter($results, fn ($r) => !$r['ok']));
        $message = $ok . ' photo(s) importée(s).' . ($errors !== [] ? ' Refusées : ' . implode(' ; ', $errors) : '');

        return $this->redirectWith('/admin/photos?categorie=' . ($categoryId ?? 'sans'), $errors === [] ? 'success' : 'error', $message);
    }

    public function edit(Request $request): Response
    {
        $photo = Photo::find($this->id($request)) ?? throw new HttpException(404);

        return $this->form($photo, $photo['translations']);
    }

    public function update(Request $request): Response
    {
        $photo = Photo::find($this->id($request)) ?? throw new HttpException(404);
        $validator = new Validator();
        $translations = $this->translationsInput($request, self::FIELDS, $validator);
        $categoryId = (int) $this->input($request, 'category_id') ?: null;
        if ($categoryId !== null && !array_key_exists($categoryId, Category::options())) {
            $validator->addError('category_id', 'Catégorie inconnue.');
        }

        $takenOn = trim($this->input($request, 'taken_on'));
        if ($takenOn !== '' && (!preg_match(self::TAKEN_ON_PATTERN, $takenOn) || !self::realDate($takenOn))) {
            $validator->addError('taken_on', 'Date de prise de vue : écrivez 2025, 2025-08 ou 2025-08-14.');
        }
        // Point focal : pourcentages 0 à 100 ; une valeur absente ou fausse revient au centre
        $focal = static fn (string $v): int => ctype_digit($v) ? min(100, (int) $v) : 50;
        $focalX = $focal($this->input($request, 'focal_x'));
        $focalY = $focal($this->input($request, 'focal_y'));

        if ($validator->fails()) {
            return $this->form(array_merge($photo, ['category_id' => $categoryId, 'taken_on' => $takenOn, 'focal_x' => $focalX, 'focal_y' => $focalY]),
                $translations, $validator->errors(), 422);
        }

        Photo::update((int) $photo['id'], $categoryId, $this->input($request, 'is_visible') === '1', $translations,
            $takenOn !== '' ? $takenOn : null, $focalX, $focalY);

        $this->confirmReviewed($request, Photo::TABLE_TR, (int) $photo['id']);

        return $this->redirectWith('/admin/photos?categorie=' . ($categoryId ?? 'sans'), 'success', 'Photo enregistrée.');
    }

    public function destroy(Request $request): Response
    {
        $key = Photo::delete($this->id($request));
        if ($key !== null) {
            $this->processor()->deleteFiles($key);
        }

        return $this->redirectWith('/admin/photos', 'success', 'Photo supprimée.');
    }

    /** Tri par glisser-déposer : reçoit l'ordre complet d'une catégorie. */
    public function order(Request $request): Response
    {
        $data = json_decode($request->body(), true);
        $ids = array_map('intval', is_array($data['ids'] ?? null) ? $data['ids'] : []);
        $category = $data['category'] ?? null;
        $categoryId = is_numeric($category) ? (int) $category : null;

        Ordering::reorder('photos', 'id', $ids, 'category_id', $categoryId);

        return $this->json(['ok' => true]);
    }

    /** Boutons « monter / descendre » (fonctionnent sans JavaScript). */
    public function move(Request $request): Response
    {
        $photo = Photo::find($this->id($request)) ?? throw new HttpException(404);
        $categoryId = $photo['category_id'] !== null ? (int) $photo['category_id'] : null;
        Ordering::move('photos', 'id', (int) $photo['id'], $this->input($request, 'dir') === 'up' ? -1 : 1, 'category_id', $categoryId);

        return Response::redirect('/admin/photos?categorie=' . ($categoryId ?? 'sans') . '#photo-' . $photo['id'], 303);
    }

    /** @return array{ok: bool, id?: int, error?: string} */
    private function importOne(ImageProcessor $processor, array $file, ?int $categoryId): array
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => match ($file['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'fichier trop lourd (limite du serveur : ' . ini_get('upload_max_filesize') . ').',
                UPLOAD_ERR_PARTIAL => 'envoi interrompu, réessayez.',
                UPLOAD_ERR_NO_FILE => 'aucun fichier.',
                default => 'erreur du serveur lors de l’envoi.',
            }];
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            return ['ok' => false, 'error' => 'fichier invalide.'];
        }

        $existing = Photo::existsBySource(hash_file('sha256', $file['tmp_name'], true));
        if ($existing !== null) {
            return ['ok' => false, 'error' => 'cette photo est déjà dans la médiathèque.'];
        }

        try {
            $data = $processor->process($file['tmp_name']);
        } catch (ImageException $e) {
            return ['ok' => false, 'error' => lcfirst($e->getMessage())];
        } catch (\Throwable $e) {
            Logger::error('Import de photo en échec', ['error' => $e->getMessage()]);

            return ['ok' => false, 'error' => 'le traitement a échoué.'];
        }

        try {
            return ['ok' => true, 'id' => Photo::create($data, $categoryId, '', Auth::id())];
        } catch (\Throwable $e) {
            $processor->deleteFiles($data['file_key']); // pas de fichiers orphelins si l'insertion échoue
            throw $e;
        }
    }

    private function processor(): ImageProcessor
    {
        $base = $this->app->basePath;

        return new ImageProcessor($base . '/public/uploads/photos', $base . '/storage/masters', $base . '/storage/tmp');
    }

    /** Refuse le 31 février et autres dates impossibles (le motif ne vérifie que la forme). */
    private static function realDate(string $value): bool
    {
        $parts = array_map('intval', explode('-', $value));

        return count($parts) < 3 || checkdate($parts[1], $parts[2], $parts[0]);
    }

    private function form(array $photo, array $translations, array $errors = [], int $status = 200): Response
    {
        $this->shareReview(Photo::TABLE_TR, $photo['id']);
        return $this->view('photos/edit', [
            'photo'        => $photo,
            'translations' => $translations,
            'fields'       => self::FIELDS,
            'categories'   => Category::options(),
            'usage'        => Photo::usage((int) $photo['id']),
            'places'       => Photo::knownPlaces(),
            'errors'       => $errors,
        ], $status);
    }
}
