<?php

namespace App\Repository;

use App\Entity\PromoCampagne;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PromoCampagne>
 */
class PromoCampagneRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PromoCampagne::class);
    }

    public function save(PromoCampagne $promo): void
    {
        $em = $this->getEntityManager();
        $em->persist($promo);
        $em->flush();
    }

    public function remove(PromoCampagne $promo): void
    {
        $em = $this->getEntityManager();
        $em->remove($promo);
        $em->flush();
    }

    public function findCampagnesActives(): array
    {
        $now = new \DateTime();
        
        return $this->createQueryBuilder('p')
            ->where('p.actif = true')
            ->andWhere('p.debutAt <= :now')
            ->andWhere('p.finAt >= :now')
            ->setParameter('now', $now)
            ->orderBy('p.debutAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findCampagnesAVenir(): array
    {
        $now = new \DateTime();
        
        return $this->createQueryBuilder('p')
            ->where('p.actif = true')
            ->andWhere('p.debutAt > :now')
            ->setParameter('now', $now)
            ->orderBy('p.debutAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByType(string $type): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.type = :type')
            ->andWhere('p.actif = true')
            ->setParameter('type', $type)
            ->orderBy('p.debutAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
