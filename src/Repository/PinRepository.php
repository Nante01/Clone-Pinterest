<?php

namespace App\Repository;

use App\Entity\Pin;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Pin>
 */
class PinRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Pin::class);
    }

    /**
     * Épingles les plus récentes, avec leur auteur (une seule requête),
     * éventuellement filtrées par un mot-clé dans le titre ou la description.
     *
     * @return Pin[]
     */
    public function findLatest(?string $search = null): array
    {
        $qb = $this->createQueryBuilder('p')
            ->addSelect('a')
            ->join('p.author', 'a')
            ->orderBy('p.createdAt', 'DESC');

        $search = trim((string) $search);
        if ($search !== '') {
            $qb->andWhere('p.title LIKE :q OR p.description LIKE :q')
                ->setParameter('q', '%'.addcslashes($search, '%_').'%');
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Autres épingles du même auteur, pour la page de détail.
     *
     * @return Pin[]
     */
    public function findMoreFromAuthor(Pin $pin, int $limit = 6): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.author = :author')
            ->andWhere('p != :pin')
            ->setParameter('author', $pin->getAuthor())
            ->setParameter('pin', $pin)
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
