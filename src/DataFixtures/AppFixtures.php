<?php

namespace App\DataFixtures;

use App\Entity\Pin;
use App\Entity\User;
use App\Service\ImageUploader;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de démonstration : 3 comptes et une vingtaine d'épingles.
 * Les images sont générées avec GD (dégradés et formes abstraites) pour ne
 * dépendre d'aucune photo externe.
 *
 *   php bin/console doctrine:fixtures:load
 *
 * Comptes de démo (mot de passe : demo1234) : voir README.md.
 */
class AppFixtures extends Fixture
{
    private const PASSWORD = 'demo1234';

    /** Palettes [fond haut, fond bas, forme 1, forme 2] */
    private const PALETTES = [
        ['#f6d365', '#fda085', '#ffffff', '#e4572e'],
        ['#a1c4fd', '#c2e9fb', '#ffffff', '#3b6fd8'],
        ['#84fab0', '#8fd3f4', '#ffffff', '#1f7a4d'],
        ['#fbc2eb', '#a6c1ee', '#ffffff', '#7a3fb0'],
        ['#ffecd2', '#fcb69f', '#ffffff', '#b5532f'],
        ['#30cfd0', '#330867', '#ffffff', '#f6a04d'],
        ['#1f1d1a', '#4a4540', '#e4572e', '#f6d365'],
        ['#d4fc79', '#96e6a1', '#ffffff', '#2f6b3a'],
        ['#e0c3fc', '#8ec5fc', '#ffffff', '#4b3fb0'],
        ['#fdfbfb', '#ebedee', '#e4572e', '#1f1d1a'],
    ];

    /** [titre, description, ratio hauteur/largeur, index d'auteur] */
    private const PINS = [
        ['Coucher de soleil sur la côte', 'Lumière dorée, mer calme : la palette parfaite pour une affiche de salon.', 1.5, 0],
        ['Salon minimaliste', 'Murs clairs, bois naturel et une seule plante verte. Moins, mais mieux.', 1.25, 1],
        ['Bol de fruits du matin', 'Mangue, kiwi, granola maison et un filet de miel.', 1.0, 2],
        ['Palette pastel', 'Cinq teintes douces pour un projet d\'identité visuelle.', 1.7, 0],
        ['Randonnée en montagne', 'Départ à l\'aube pour profiter de la brume sur la vallée.', 1.4, 1],
        ['Typographie audacieuse', 'Des lettres très grasses et beaucoup d\'espace blanc.', 0.8, 2],
        ['Coin lecture cosy', 'Un fauteuil, une lampe chaude et une pile de livres.', 1.3, 0],
        ['Gâteau au chocolat fondant', 'Cœur coulant, 12 minutes au four.', 1.15, 1],
        ['Architecture brutaliste', 'Formes géométriques, béton brut et jeux d\'ombres.', 1.6, 2],
        ['Bureau bien rangé', 'Un plan de travail dégagé pour rester concentré.', 0.9, 0],
        ['Jardin suspendu', 'Des plantes grimpantes pour habiller un balcon.', 1.45, 1],
        ['Dégradé néon', 'Inspiration pour un fond d\'écran ou une pochette d\'album.', 1.8, 2],
        ['Céramique artisanale', 'Tasses tournées à la main, émail mat.', 1.1, 0],
        ['Road trip en van', 'Liste de vérification avant de partir sur les routes.', 1.35, 1],
        ['Illustration géométrique', 'Cercles et rectangles superposés, trois couleurs seulement.', 1.0, 2],
        ['Petit-déjeuner au lit', 'Croissants, café et soleil du dimanche.', 1.25, 0],
        ['Chambre lumineuse', 'Linge de lit en lin et voilages blancs.', 1.55, 1],
        ['Affiche rétro', 'Couleurs passées et grain léger, façon années 70.', 1.45, 2],
        ['Plage déserte', 'Sable blanc et eau turquoise : destination de rêve.', 0.85, 0],
        ['Moodboard automne', 'Ocre, rouille et vert sapin pour la saison.', 1.65, 1],
    ];

    public function __construct(
        private readonly UserPasswordHasherInterface $hasher,
        private readonly ImageUploader $uploader,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $dir = $this->uploader->getTargetDirectory();
        $fs = new Filesystem();
        $fs->remove($dir);
        $fs->mkdir($dir);

        $users = [];
        foreach (['camille', 'lucas', 'ines'] as $name) {
            $user = (new User())
                ->setUsername($name)
                ->setEmail($name.'@demo.test');
            $user->setPassword($this->hasher->hashPassword($user, self::PASSWORD));
            $manager->persist($user);
            $users[] = $user;
        }

        $now = new \DateTimeImmutable();
        foreach (self::PINS as $i => [$title, $description, $ratio, $authorIndex]) {
            $width = 600;
            $height = (int) round($width * $ratio);
            $fileName = sprintf('demo-%02d.webp', $i + 1);
            $this->generateImage($dir.'/'.$fileName, $width, $height, self::PALETTES[$i % \count(self::PALETTES)], $i);

            $pin = (new Pin())
                ->setTitle($title)
                ->setDescription($description)
                ->setImageName($fileName)
                ->setImageSize($width, $height)
                ->setAuthor($users[$authorIndex])
                ->setCreatedAt($now->modify(sprintf('-%d hours', $i * 9 + 1)));
            $manager->persist($pin);
        }

        $manager->flush();
    }

    /** @param array{0: string, 1: string, 2: string, 3: string} $palette */
    private function generateImage(string $path, int $w, int $h, array $palette, int $seed): void
    {
        mt_srand($seed + 42);
        $img = imagecreatetruecolor($w, $h);
        imagealphablending($img, true);

        // Dégradé vertical
        [$r1, $g1, $b1] = $this->rgb($palette[0]);
        [$r2, $g2, $b2] = $this->rgb($palette[1]);
        for ($y = 0; $y < $h; ++$y) {
            $t = $y / max(1, $h - 1);
            $c = imagecolorallocate($img, (int) ($r1 + ($r2 - $r1) * $t), (int) ($g1 + ($g2 - $g1) * $t), (int) ($b1 + ($b2 - $b1) * $t));
            imageline($img, 0, $y, $w, $y, $c);
        }

        // Formes abstraites semi-transparentes
        foreach ([$palette[2], $palette[3]] as $k => $hex) {
            [$r, $g, $b] = $this->rgb($hex);
            for ($n = 0; $n < 3; ++$n) {
                $color = imagecolorallocatealpha($img, $r, $g, $b, mt_rand(55, 95));
                $size = mt_rand((int) ($w * 0.25), (int) ($w * 0.8));
                $x = mt_rand(-(int) ($w * 0.1), $w);
                $y = mt_rand(0, $h);
                if (($n + $k + $seed) % 3 === 0) {
                    imagefilledrectangle($img, (int) ($x - $size / 2), (int) ($y - $size / 3), (int) ($x + $size / 2), (int) ($y + $size / 3), $color);
                } else {
                    imagefilledellipse($img, $x, $y, $size, $size, $color);
                }
            }
        }

        imagewebp($img, $path, 85);
        imagedestroy($img);
    }

    /** @return array{0: int, 1: int, 2: int} */
    private function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];
    }
}
