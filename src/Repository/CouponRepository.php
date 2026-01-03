<?php

namespace App\Repository;

use App\Entity\Coupon;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Coupon>
 */
class CouponRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Coupon::class);
    }

    public function findByCode(string $code): ?Coupon
    {
        return $this->createQueryBuilder('c')
            ->where('c.code = :code')
            ->setParameter('code', $code)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findCouponsValides(): array
    {
        $now = new \DateTime();
        
        return $this->createQueryBuilder('c')
            ->where('c.debutAt <= :now')
            ->andWhere('c.finAt >= :now')
            ->setParameter('now', $now)
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findCouponsExpires(): array
    {
        $now = new \DateTime();
        
        return $this->createQueryBuilder('c')
            ->where('c.finAt < :now')
            ->setParameter('now', $now)
            ->orderBy('c.finAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findCouponsAVenir(): array
    {
        $now = new \DateTime();
        
        return $this->createQueryBuilder('c')
            ->where('c.debutAt > :now')
            ->setParameter('now', $now)
            ->orderBy('c.debutAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function searchCoupons(string $searchTerm): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.code LIKE :searchTerm OR c.description LIKE :searchTerm')
            ->setParameter('searchTerm', '%' . $searchTerm . '%')
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findCouponsByType(string $type): array
    {
        $qb = $this->createQueryBuilder('c')
            ->orderBy('c.createdAt', 'DESC');

        if ($type === 'percent') {
            $qb->where('c.remisePercent IS NOT NULL');
        } elseif ($type === 'fix') {
            $qb->where('c.remiseFix IS NOT NULL');
        }

        return $qb->getQuery()->getResult();
    }

    public function getStatistiques(): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN debut_at <= NOW() AND fin_at >= NOW() THEN 1 ELSE 0 END) as valides,
                SUM(CASE WHEN fin_at < NOW() THEN 1 ELSE 0 END) as expires,
                SUM(CASE WHEN debut_at > NOW() THEN 1 ELSE 0 END) as a_venir,
                SUM(CASE WHEN remise_percent IS NOT NULL THEN 1 ELSE 0 END) as pourcentages,
                SUM(CASE WHEN remise_fix IS NOT NULL THEN 1 ELSE 0 END) as fixes
            FROM coupon
        ';

        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery();

        return $result->fetchAssociative();
    }

    public function findCouponsAvecPlafond(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.plafondUtilisation IS NOT NULL')
            ->orderBy('c.plafondUtilisation', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findCouponsSansPlafond(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.plafondUtilisation IS NULL')
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}