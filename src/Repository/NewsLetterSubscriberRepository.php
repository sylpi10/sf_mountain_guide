<?php

namespace App\Repository;

use App\Entity\NewsLetterSubscriber;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method NewsLetterSubscriber|null find($id, $lockMode = null, $lockVersion = null)
 * @method NewsLetterSubscriber|null findOneBy(array $criteria, array $orderBy = null)
 * @method NewsLetterSubscriber[]    findAll()
 * @method NewsLetterSubscriber[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class NewsLetterSubscriberRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, NewsLetterSubscriber::class);
    }

    /**
     * Supprime les inscriptions jamais confirmées : souvent l'adresse d'une victime saisie par un bot.
     *
     * @return int nombre d'inscriptions supprimées
     */
    public function deleteUnconfirmedOlderThan(\DateTimeImmutable $limit): int
    {
        return $this->createQueryBuilder('n')
            ->delete()
            ->andWhere('n.confirmedAt IS NULL')
            ->andWhere('n.createdAt < :limit')
            ->setParameter('limit', $limit)
            ->getQuery()
            ->execute();
    }
}
