<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Photo;

/**
 * Traitement automatique des photos importées dans le BO (GD).
 *
 * 1. Type réel vérifié avec finfo (on ne croit ni l'extension ni le type envoyé par
 *    le navigateur, falsifiables) + getimagesize.
 * 2. Image décodée puis ENTIÈREMENT ré-encodée : GD n'écrit jamais de métadonnées,
 *    donc l'EXIF (GPS, appareil, date…) disparaît. Le fichier d'origine n'est jamais
 *    copié ni conservé → un fichier piégé (« polyglotte » image + script) est neutralisé.
 * 3. L'orientation EXIF est appliquée AVANT, sinon les photos de smartphone ressortent couchées.
 * 4. Variantes WebP (+ AVIF si le serveur sait l'encoder) en 640, 1280 et 2400 px de large,
 *    sans jamais agrandir une petite image.
 * 5. Couleur moyenne → placeholder affiché pendant le chargement.
 * 6. Un « master » JPEG (3200 px max, sans EXIF) est gardé hors du web pour régénérer
 *    d'autres tailles plus tard.
 *
 * Écriture atomique : tout est produit dans un dossier temporaire puis déplacé ;
 * en cas d'échec, rien n'est laissé derrière.
 *
 * Limite connue : GD ignore les profils couleur ICC. Exporter les photos en sRGB
 * (réglage par défaut de Lightroom pour le web) évite des couleurs ternes.
 */
final class ImageProcessor
{
    public const MAX_BYTES = 40 * 1024 * 1024;
    public const MAX_MEGAPIXELS = 50;
    private const MASTER_MAX = 3200;
    private const WEBP_QUALITY = 82;
    private const AVIF_QUALITY = 55;

    public function __construct(
        private readonly string $publicDir,   // public/uploads/photos
        private readonly string $mastersDir,  // storage/masters
        private readonly string $tmpDir,      // storage/tmp
    ) {
    }

    /** @return array<string, string> types MIME acceptés => extension */
    public static function allowedTypes(): array
    {
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (function_exists('imagecreatefromavif')) {
            $types['image/avif'] = 'avif';
        }

        return $types;
    }

    public static function avifSupported(): bool
    {
        return function_exists('imageavif') && !empty(gd_info()['AVIF Support']);
    }

    /**
     * @return array{file_key: string, source_sha256: string, width: int, height: int, dominant_color: string, has_avif: bool}
     */
    public function process(string $path): array
    {
        if (!is_file($path) || filesize($path) === 0) {
            throw new ImageException('Le fichier est vide ou n’a pas été reçu.');
        }
        if (filesize($path) > self::MAX_BYTES) {
            throw new ImageException('Le fichier dépasse 40 Mo.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: '';
        if (!isset(self::allowedTypes()[$mime])) {
            throw new ImageException('Ce fichier n’est pas une image JPEG, PNG ou WebP.');
        }

        $info = @getimagesize($path);
        if ($info === false || ($info['mime'] ?? '') !== $mime) {
            throw new ImageException('Image illisible ou endommagée.');
        }
        [$w, $h] = $info;
        if ($w * $h > self::MAX_MEGAPIXELS * 1_000_000) {
            throw new ImageException(sprintf('Image trop grande (%d Mpx). Réduisez-la sous %d Mpx (ex. 6000 px de large).', intdiv($w * $h, 1_000_000), self::MAX_MEGAPIXELS));
        }
        $this->ensureMemory($w, $h);

        $sha256 = hash_file('sha256', $path, true);
        $image = $this->load($path, $mime);
        $image = $this->applyOrientation($image, $path, $mime);

        // Master : plus grand côté limité, puis toutes les variantes sont calculées depuis lui.
        $master = $this->resizeToFit($image, self::MASTER_MAX);
        if ($master !== $image) {
            imagedestroy($image);
        }
        $width = imagesx($master);
        $height = imagesy($master);

        $key = bin2hex(random_bytes(16));
        $stage = $this->tmpDir . '/' . $key;
        if (!mkdir($stage, 0750, true) && !is_dir($stage)) {
            throw new \RuntimeException('Dossier temporaire impossible à créer.');
        }

        $avif = self::avifSupported();
        try {
            foreach (Photo::WIDTHS as $target) {
                $variant = $this->resizeToWidth($master, min($target, $width));
                $this->writeWebp($variant, "{$stage}/{$key}-{$target}.webp");
                if ($avif && !@imageavif($variant, "{$stage}/{$key}-{$target}.avif", self::AVIF_QUALITY, 6)) {
                    $avif = false; // encodeur AVIF capricieux : on garde le WebP seul
                }
                if ($variant !== $master) {
                    imagedestroy($variant);
                }
            }
            $this->writeJpegMaster($master, "{$stage}/{$key}.jpg");
            $color = $this->averageColor($master);
        } catch (\Throwable $e) {
            $this->removeDir($stage);
            throw $e instanceof ImageException ? $e : new ImageException('Le traitement de l’image a échoué.', 0, $e);
        } finally {
            imagedestroy($master);
        }

        $this->publish($stage, $key, $avif);

        return [
            'file_key'       => $key,
            'source_sha256'  => $sha256,
            'width'          => $width,
            'height'         => $height,
            'dominant_color' => $color,
            'has_avif'       => $avif,
        ];
    }

    /** Supprime toutes les variantes et le master d'une photo. */
    public function deleteFiles(string $key): void
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $key)) {
            return; // jamais d'effacement sur un nom inattendu
        }
        $dir = $this->publicDir . '/' . substr($key, 0, 2);
        foreach (glob("{$dir}/{$key}-*.{webp,avif}", GLOB_BRACE) ?: [] as $file) {
            @unlink($file);
        }
        @unlink("{$this->mastersDir}/{$key}.jpg");
    }

    private function ensureMemory(int $w, int $h): void
    {
        // GD garde ~5 octets par pixel en mémoire, plus les copies redimensionnées.
        $needed = (int) ($w * $h * 5 * 1.8) + 32 * 1024 * 1024;
        $limit = $this->bytes((string) ini_get('memory_limit'));
        if ($limit > 0 && $needed > $limit) {
            @ini_set('memory_limit', (string) min($needed, 1024 * 1024 * 1024));
            $limit = $this->bytes((string) ini_get('memory_limit'));
            if ($limit > 0 && $needed > $limit) {
                throw new ImageException('Image trop lourde pour le serveur. Réduisez-la (ex. 6000 px de large) puis réessayez.');
            }
        }
    }

    private function load(string $path, string $mime): \GdImage
    {
        try {
            $image = match ($mime) {
                'image/jpeg' => imagecreatefromjpeg($path),
                'image/png'  => imagecreatefrompng($path),
                'image/webp' => imagecreatefromwebp($path),
                'image/avif' => imagecreatefromavif($path),
            };
        } catch (\Throwable) {
            $image = false;
        }
        if (!$image instanceof \GdImage) {
            throw new ImageException('Image illisible ou endommagée.');
        }
        if (!imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        return $image;
    }

    /** Applique le tag EXIF Orientation (1 à 8) pour que l'image soit à l'endroit. */
    private function applyOrientation(\GdImage $image, string $path, string $mime): \GdImage
    {
        if ($mime !== 'image/jpeg' || !function_exists('exif_read_data')) {
            return $image;
        }
        try {
            $exif = @exif_read_data($path);
        } catch (\Throwable) {
            return $image; // EXIF corrompu : on garde l'image telle quelle
        }
        $orientation = (int) ($exif['Orientation'] ?? 1);

        $rotate = static function (\GdImage $img, int $angle): \GdImage {
            $rotated = imagerotate($img, $angle, 0); // angle positif = sens anti-horaire
            imagedestroy($img);

            return $rotated;
        };

        return match ($orientation) {
            2 => (imageflip($image, IMG_FLIP_HORIZONTAL) ? $image : $image),
            3 => $rotate($image, 180),
            4 => (imageflip($image, IMG_FLIP_VERTICAL) ? $image : $image),
            5 => (function () use ($image, $rotate) { $r = $rotate($image, -90); imageflip($r, IMG_FLIP_HORIZONTAL); return $r; })(),
            6 => $rotate($image, -90),
            7 => (function () use ($image, $rotate) { $r = $rotate($image, 90); imageflip($r, IMG_FLIP_HORIZONTAL); return $r; })(),
            8 => $rotate($image, 90),
            default => $image,
        };
    }

    private function resizeToFit(\GdImage $image, int $max): \GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        if (max($w, $h) <= $max) {
            return $image;
        }
        $ratio = $max / max($w, $h);

        return $this->resample($image, max(1, (int) round($w * $ratio)), max(1, (int) round($h * $ratio)));
    }

    private function resizeToWidth(\GdImage $image, int $width): \GdImage
    {
        $w = imagesx($image);
        if ($width >= $w) {
            return $image;
        }

        return $this->resample($image, $width, max(1, (int) round(imagesy($image) * $width / $w)));
    }

    private function resample(\GdImage $src, int $w, int $h): \GdImage
    {
        $dst = imagecreatetruecolor($w, $h);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, imagesx($src), imagesy($src));

        return $dst;
    }

    private function writeWebp(\GdImage $image, string $file): void
    {
        imagesavealpha($image, true);
        if (!imagewebp($image, $file, self::WEBP_QUALITY)) {
            throw new ImageException('Écriture de l’image impossible (disque plein ?).');
        }
    }

    private function writeJpegMaster(\GdImage $image, string $file): void
    {
        // Le JPEG n'a pas de transparence : on aplatit sur du blanc.
        $flat = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagefill($flat, 0, 0, (int) imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
        imageinterlace($flat, true);
        $ok = imagejpeg($flat, $file, 90);
        imagedestroy($flat);
        if (!$ok) {
            throw new ImageException('Écriture de l’image impossible (disque plein ?).');
        }
    }

    /** Moyenne des couleurs : on réduit l'image à 1 × 1 pixel et on lit ce pixel. */
    private function averageColor(\GdImage $image): string
    {
        $pixel = imagecreatetruecolor(1, 1);
        imagecopyresampled($pixel, $image, 0, 0, 0, 0, 1, 1, imagesx($image), imagesy($image));
        $rgb = imagecolorat($pixel, 0, 0);
        imagedestroy($pixel);

        return sprintf('#%02x%02x%02x', ($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF);
    }

    private function publish(string $stage, string $key, bool $avif): void
    {
        $dir = $this->publicDir . '/' . substr($key, 0, 2);
        foreach ([$dir, $this->mastersDir] as $d) {
            if (!is_dir($d) && !mkdir($d, 0755, true) && !is_dir($d)) {
                $this->removeDir($stage);
                throw new \RuntimeException("Dossier non inscriptible : {$d}");
            }
        }
        foreach (Photo::WIDTHS as $target) {
            rename("{$stage}/{$key}-{$target}.webp", "{$dir}/{$key}-{$target}.webp");
            if ($avif) {
                rename("{$stage}/{$key}-{$target}.avif", "{$dir}/{$key}-{$target}.avif");
            }
        }
        rename("{$stage}/{$key}.jpg", "{$this->mastersDir}/{$key}.jpg");
        $this->removeDir($stage);
    }

    private function removeDir(string $dir): void
    {
        foreach (glob($dir . '/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($dir);
    }

    private function bytes(string $value): int
    {
        $value = trim($value);
        if ($value === '-1') {
            return -1;
        }
        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
