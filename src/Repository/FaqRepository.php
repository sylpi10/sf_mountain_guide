<?php

namespace App\Repository;

use App\Entity\Faq;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Faq>
 */
class FaqRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Faq::class);
    }

    /**
     * Questions publiées avec leur rubrique, en une requête, dans l'ordre d'affichage.
     *
     * @return Faq[]
     */
    public function findPublished(): array
    {
        return $this->createQueryBuilder('f')
            ->innerJoin('f.category', 'c')->addSelect('c')
            ->andWhere('f.isPublished = true')
            ->orderBy('c.position', \SortDirection::Ascending)->addOrderBy('c.id', \SortDirection::Ascending)
            ->addOrderBy('f.position', \SortDirection::Ascending)->addOrderBy('f.id', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    public function hasPublished(): bool
    {
        return null !== $this->findOneBy(['isPublished' => true]);
    }
}
