<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class AppExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            // {{ pluralize(pins|length, 'épingle') }} → « 3 épingles »
            new TwigFunction('pluralize', $this->pluralize(...)),
        ];
    }

    public function getFilters(): array
    {
        return [
            // {{ pin.createdAt|ago }} → « il y a 3 jours »
            new TwigFilter('ago', $this->ago(...)),
        ];
    }

    public function pluralize(int $count, string $singular, ?string $plural = null): string
    {
        $plural ??= $singular.'s';

        return sprintf('%d %s', $count, $count > 1 ? $plural : $singular);
    }

    public function ago(\DateTimeInterface $date, ?\DateTimeInterface $now = null): string
    {
        $seconds = max(0, ($now ?? new \DateTimeImmutable())->getTimestamp() - $date->getTimestamp());

        $units = [
            [31536000, 'an', 'ans'],
            [2592000, 'mois', 'mois'],
            [604800, 'semaine', 'semaines'],
            [86400, 'jour', 'jours'],
            [3600, 'heure', 'heures'],
            [60, 'minute', 'minutes'],
        ];

        foreach ($units as [$size, $singular, $plural]) {
            if ($seconds >= $size) {
                return 'il y a '.$this->pluralize(intdiv($seconds, $size), $singular, $plural);
            }
        }

        return 'à l\'instant';
    }
}
