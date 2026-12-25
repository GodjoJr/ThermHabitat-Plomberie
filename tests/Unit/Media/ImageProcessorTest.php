<?php

namespace App\Tests\Unit\Media;

use App\Media\ImageProcessor;
use App\Media\InvalidImage;
use App\Tests\Support\Images;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ImageProcessorTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/thp-'.bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->dir.'/*') ?: []);
        is_dir($this->dir) && rmdir($this->dir);
    }

    /** @return iterable<string, array{bool}> */
    public static function drivers(): iterable
    {
        yield 'Imagick' => [true];
        yield 'GD' => [false];
    }

    #[DataProvider('drivers')]
    public function testCreatesWebpAndJpegForEachWidth(bool $imagick): void
    {
        $result = (new ImageProcessor($imagick))->process(Images::jpeg(2000, 1000), $this->dir);
        self::assertSame([480, 800, 1200, 1600], $result->widths);
        foreach ($result->widths as $w) {
            self::assertSame([$w, $w / 2, \IMAGETYPE_WEBP], \array_slice((array) getimagesize("$this->dir/$w.webp"), 0, 3));
            self::assertSame([$w, $w / 2, \IMAGETYPE_JPEG], \array_slice((array) getimagesize("$this->dir/$w.jpg"), 0, 3));
        }
    }

    #[DataProvider('drivers')]
    public function testNeverUpscales(bool $imagick): void
    {
        self::assertSame([480, 800, 1000], (new ImageProcessor($imagick))->process(Images::jpeg(1000, 500), $this->dir)->widths);
    }

    #[DataProvider('drivers')]
    public function testRotatesAndStripsExif(bool $imagick): void
    {
        $source = Images::jpeg(1200, 800, 6);
        self::assertSame('Moi', ((array) exif_read_data($source))['Artist']);
        $result = (new ImageProcessor($imagick))->process($source, $this->dir);
        self::assertSame([800, 1200], [$result->width, $result->height]);
        self::assertSame([800, 1200], \array_slice((array) getimagesize($this->dir.'/800.jpg'), 0, 2));
        self::assertStringNotContainsString('Moi', (string) file_get_contents($this->dir.'/800.jpg'));
        self::assertStringNotContainsString('Exif', (string) file_get_contents($this->dir.'/800.webp'));
    }

    public function testRejectsDisguisedFile(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'thp').'.jpg';
        file_put_contents($file, '<?php echo 1;');
        $this->expectException(InvalidImage::class);
        (new ImageProcessor())->process($file, $this->dir);
    }

    public function testRejectsAboveFiftyMegapixels(): void
    {
        // En-tête PNG seul : la taille est refusée avant tout décodage.
        $ihdr = 'IHDR'.pack('NNC5', 10000, 6000, 8, 2, 0, 0, 0);
        $file = tempnam(sys_get_temp_dir(), 'thp').'.png';
        file_put_contents($file, "\x89PNG\r\n\x1a\n".pack('N', 13).$ihdr.pack('N', crc32($ihdr)));
        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage('50 mégapixels');
        (new ImageProcessor())->process($file, $this->dir);
    }

    public function testHeicConvertedOrExplained(): void
    {
        if (!\extension_loaded('imagick') || [] === \Imagick::queryFormats('HEIC')) {
            self::markTestSkipped('Imagick sans HEIC.');
        }
        $heic = new \Imagick(Images::jpeg(900, 600));
        $heic->setImageFormat('heic');
        $file = tempnam(sys_get_temp_dir(), 'thp').'.heic';
        try {
            $heic->writeImage($file);
        } catch (\ImagickException) {
            self::markTestSkipped('Écriture HEIC impossible ici.');
        }
        self::assertSame([480, 800, 900], (new ImageProcessor(true))->process($file, $this->dir)->widths);

        $this->expectException(InvalidImage::class);
        $this->expectExceptionMessage('en JPEG');
        (new ImageProcessor(false))->process($file, $this->dir);
    }
}
