<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Backup;
use App\Core\Logger;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;

/**
 * Page « Sauvegarde » : téléchargement de la base (SQL) et des photos (.zip).
 *
 * Les fichiers contiennent des données personnelles (messages reçus, hash des mots
 * de passe) : chaque téléchargement redemande le mot de passe, passe par un POST
 * protégé par le jeton CSRF et le fichier temporaire est supprimé après l'envoi.
 */
final class BackupController extends AdminController
{
    protected string $nav = 'backup';

    public function index(Request $request): Response
    {
        return $this->page();
    }

    public function database(Request $request): Response
    {
        if (($error = $this->reauth($request)) !== null) {
            return $this->page(['db.current' => $error], 422);
        }
        @set_time_limit(300);
        $file = $this->tempFile('sql');
        try {
            Backup::sql($file);
        } catch (\Throwable $e) {
            @unlink($file);
            Logger::error('Sauvegarde SQL : ' . $e->getMessage());

            return $this->redirectWith('/admin/sauvegarde', 'error', 'La sauvegarde de la base a échoué. Le détail est dans le journal du serveur.');
        }

        return Response::download($file, 'atny-base-' . date('Y-m-d') . '.sql', 'application/sql; charset=UTF-8', true);
    }

    public function photos(Request $request): Response
    {
        if (($error = $this->reauth($request)) !== null) {
            return $this->page(['zip.current' => $error], 422);
        }
        @set_time_limit(600);
        $file = $this->tempFile('zip');
        try {
            Backup::zip($file, $this->photoDirs());
        } catch (\Throwable $e) {
            @unlink($file);
            Logger::error('Sauvegarde des photos : ' . $e->getMessage());

            return $this->redirectWith('/admin/sauvegarde', 'error', 'L’archive des photos n’a pas pu être créée. Le détail est dans le journal du serveur.');
        }

        return Response::download($file, 'atny-photos-' . date('Y-m-d') . '.zip', 'application/zip', true);
    }

    /** @param array<string, string> $errors */
    private function page(array $errors = [], int $status = 200): Response
    {
        $size = 0;
        foreach ($this->photoDirs() as $dir) {
            $size += Backup::size($dir);
        }

        return $this->view('backup', ['errors' => $errors, 'photoBytes' => $size, 'zip' => class_exists(\ZipArchive::class)], $status);
    }

    /** @return array<string, string> dossier dans l'archive => dossier sur le serveur */
    private function photoDirs(): array
    {
        return [
            'originaux' => $this->app->basePath . '/storage/masters',
            'site'      => $this->app->basePath . '/public/uploads/photos',
        ];
    }

    private function tempFile(string $ext): string
    {
        // Nom imprévisible dans storage/tmp (hors du dossier public)
        return $this->app->basePath . '/storage/tmp/sauvegarde-' . bin2hex(random_bytes(8)) . '.' . $ext;
    }

    /** Mot de passe de la personne connectée ; renvoie le message d'erreur ou null. */
    private function reauth(Request $request): ?string
    {
        if (!RateLimiter::hit('reauth', $request->ip, 10, 900)) {
            return 'Trop d’essais. Réessayez dans 15 minutes.';
        }
        $me = User::find(Auth::id());
        $current = is_string($request->post['current'] ?? null) ? $request->post['current'] : '';

        return $me !== null && password_verify($current, (string) $me['password_hash']) ? null : 'Votre mot de passe est incorrect.';
    }
}
