<?php

namespace App\Tests\Support;

final class Images
{
    public static function jpeg(int $width, int $height, ?int $orientation = null): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefilledrectangle($image, 0, 0, $width, $height, (int) imagecolorallocate($image, 35, 114, 217));
        $path = tempnam(sys_get_temp_dir(), 'thp').'.jpg';
        imagejpeg($image, $path, 80);
        if (null !== $orientation) {
            // Bloc EXIF minimal : orientation et nom d'auteur
            $tiff = "MM\0*\0\0\0\x08"."\0\x02"
                ."\x01\x12\0\x03\0\0\0\x01".pack('n', $orientation)."\0\0"
                ."\x01\x3B\0\x02\0\0\0\x04"."Moi\0"
                ."\0\0\0\0";
            $app1 = "Exif\0\0".$tiff;
            $data = (string) file_get_contents($path);
            file_put_contents($path, "\xFF\xD8\xFF\xE1".pack('n', \strlen($app1) + 2).$app1.substr($data, 2));
        }

        return $path;
    }
}
