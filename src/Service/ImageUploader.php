<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Enregistre les images des épingles dans public/uploads/pins.
 *
 * Les JPG, PNG et WebP sont convertis en WebP (plus léger), redimensionnés
 * si besoin et redressés selon leur orientation EXIF. Les GIF sont gardés
 * tels quels pour ne pas perdre leur animation.
 */
final class ImageUploader
{
    /** Largeur maximale enregistrée : au-delà, l'image est réduite */
    public const MAX_WIDTH = 1600;
    public const WEBP_QUALITY = 82;

    public function __construct(
        #[Autowire('%kernel.project_dir%/public/uploads/pins')]
        private readonly string $targetDirectory,
        private readonly SluggerInterface $slugger,
        private readonly Filesystem $filesystem = new Filesystem(),
    ) {
    }

    /**
     * Enregistre l'image et renvoie [nom du fichier, largeur, hauteur].
     *
     * @return array{0: string, 1: int, 2: int}
     */
    public function upload(File $file, string $title): array
    {
        $base = $this->slugger->slug($title)->lower()->truncate(60, '', false)->toString() ?: 'pin';
        $unique = sprintf('%s-%s', $base, bin2hex(random_bytes(6)));
        $this->filesystem->mkdir($this->targetDirectory);

        $converted = $this->convertToWebp($file->getPathname(), $this->targetDirectory.'/'.$unique.'.webp');
        if ($converted !== null) {
            $this->filesystem->remove($file->getPathname());

            return [$unique.'.webp', $converted[0], $converted[1]];
        }

        // Format non converti (GIF) ou WebP indisponible : on garde le fichier d'origine
        $fileName = $unique.'.'.($file->guessExtension() ?? 'jpg');
        $moved = $file->move($this->targetDirectory, $fileName);
        [$width, $height] = @getimagesize($moved->getPathname()) ?: [0, 0];

        return [$fileName, (int) $width, (int) $height];
    }

    public function remove(?string $fileName): void
    {
        if ($fileName && !str_contains($fileName, '/') && !str_contains($fileName, '\\')) {
            $this->filesystem->remove($this->targetDirectory.'/'.$fileName);
        }
    }

    public function getTargetDirectory(): string
    {
        return $this->targetDirectory;
    }

    /**
     * Convertit l'image en WebP. Renvoie [largeur, hauteur], ou null si la conversion n'est pas possible.
     *
     * @return array{0: int, 1: int}|null
     */
    private function convertToWebp(string $source, string $target): ?array
    {
        if (!\function_exists('imagewebp')) {
            return null;
        }

        $type = @getimagesize($source)[2] ?? null;
        $image = match ($type) {
            \IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            \IMAGETYPE_PNG => @imagecreatefrompng($source),
            \IMAGETYPE_WEBP => @imagecreatefromwebp($source),
            default => false,
        };
        if (!$image instanceof \GdImage) {
            return null;
        }

        if ($type === \IMAGETYPE_JPEG) {
            $image = $this->applyExifOrientation($image, $source);
        }

        // Garde la transparence des PNG et WebP
        if (!imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);

        if (imagesx($image) > self::MAX_WIDTH) {
            $resized = imagescale($image, self::MAX_WIDTH, -1, \IMG_BICUBIC);
            if ($resized instanceof \GdImage) {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                $image = $resized;
            }
        }

        $size = [imagesx($image), imagesy($image)];
        $ok = imagewebp($image, $target, self::WEBP_QUALITY);
        unset($image);

        if (!$ok) {
            $this->filesystem->remove($target);

            return null;
        }

        return $size;
    }

    /** Redresse les photos prises en portrait par les téléphones */
    private function applyExifOrientation(\GdImage $image, string $source): \GdImage
    {
        if (!\function_exists('exif_read_data')) {
            return $image;
        }
        $orientation = (int) (@exif_read_data($source)['Orientation'] ?? 1);
        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated instanceof \GdImage ? $rotated : $image;
    }
}
