<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Enregistre les images des épingles dans public/uploads/pins.
 */
final class ImageUploader
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/public/uploads/pins')]
        private readonly string $targetDirectory,
        private readonly SluggerInterface $slugger,
        private readonly Filesystem $filesystem = new Filesystem(),
    ) {
    }

    /**
     * Déplace le fichier et renvoie [nom du fichier, largeur, hauteur].
     *
     * @return array{0: string, 1: int, 2: int}
     */
    public function upload(File $file, string $title): array
    {
        $base = $this->slugger->slug($title)->lower()->truncate(60, '', false)->toString() ?: 'pin';
        $fileName = sprintf('%s-%s.%s', $base, bin2hex(random_bytes(6)), $file->guessExtension() ?? 'jpg');

        $this->filesystem->mkdir($this->targetDirectory);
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
}
