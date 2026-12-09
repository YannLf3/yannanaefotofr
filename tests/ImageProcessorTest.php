<?php

declare(strict_types=1);

namespace Tests;

use App\Core\ImageException;
use App\Core\ImageProcessor;
use PHPUnit\Framework\TestCase;

/**
 * Critères de la phase 2 : un fichier non-image est refusé ; l'EXIF (dont le GPS)
 * a disparu des fichiers produits — vérifié avec exiftool, l'outil de référence.
 */
final class ImageProcessorTest extends TestCase
{
    private string $dir;
    private ImageProcessor $processor;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/atny-img-' . bin2hex(random_bytes(4));
        mkdir($this->dir . '/public', 0777, true);
        mkdir($this->dir . '/masters', 0777, true);
        mkdir($this->dir . '/tmp', 0777, true);
        $this->processor = new ImageProcessor($this->dir . '/public', $this->dir . '/masters', $this->dir . '/tmp');
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir));
    }

    public function testRejectsAFileThatIsNotAnImage(): void
    {
        $file = $this->dir . '/faux.jpg';
        file_put_contents($file, "<?php echo 'piège'; ?>"); // extension .jpg, contenu PHP

        $this->expectException(ImageException::class);
        $this->processor->process($file);
    }

    public function testRejectsATruncatedImage(): void
    {
        $file = $this->makeJpeg(800, 600);
        file_put_contents($file, substr((string) file_get_contents($file), 0, 200));

        $this->expectException(ImageException::class);
        $this->processor->process($file);
    }

    public function testStripsExifAndGpsAndGeneratesVariants(): void
    {
        if (trim((string) shell_exec('command -v exiftool')) === '') {
            self::markTestSkipped('exiftool absent');
        }
        $file = $this->makeJpeg(3000, 2000);
        exec('exiftool -q -overwrite_original -GPSLatitude=45.05 -GPSLatitudeRef=N -GPSLongitude=5.55 -GPSLongitudeRef=E -Make=TestCam -Artist=Yann ' . escapeshellarg($file));
        self::assertStringContainsString('45', (string) shell_exec('exiftool -GPSLatitude ' . escapeshellarg($file)), 'Le fichier de test doit contenir du GPS');

        $result = $this->processor->process($file);

        self::assertSame(3000, $result['width']);
        self::assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $result['dominant_color']);
        $dir = $this->dir . '/public/' . substr($result['file_key'], 0, 2);
        $outputs = array_merge(glob("{$dir}/*") ?: [], glob($this->dir . '/masters/*') ?: []);
        self::assertGreaterThanOrEqual(4, count($outputs)); // 3 WebP (+ AVIF) + master

        foreach ($outputs as $output) {
            $meta = (string) shell_exec('exiftool -s -GPS:all -Make -Artist ' . escapeshellarg($output));
            self::assertSame('', trim($meta), basename($output) . ' contient encore des métadonnées : ' . $meta);
        }
        self::assertSame(1280, getimagesize("{$dir}/{$result['file_key']}-1280.webp")[0]);
    }

    public function testDoesNotUpscaleSmallImages(): void
    {
        $result = $this->processor->process($this->makeJpeg(500, 400));
        $dir = $this->dir . '/public/' . substr($result['file_key'], 0, 2);

        self::assertSame(500, getimagesize("{$dir}/{$result['file_key']}-2400.webp")[0]);
    }

    public function testAppliesExifOrientation(): void
    {
        if (trim((string) shell_exec('command -v exiftool')) === '') {
            self::markTestSkipped('exiftool absent');
        }
        $file = $this->makeJpeg(800, 400); // paysage stocké, orientation 6 = à afficher en portrait
        exec('exiftool -q -overwrite_original -n -Orientation=6 ' . escapeshellarg($file));

        $result = $this->processor->process($file);

        self::assertSame([400, 800], [$result['width'], $result['height']]);
    }

    private function makeJpeg(int $w, int $h): string
    {
        $image = imagecreatetruecolor($w, $h);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 70, 96, 122));
        $file = $this->dir . '/photo-' . $w . '.jpg';
        imagejpeg($image, $file, 90);
        imagedestroy($image);

        return $file;
    }
}
