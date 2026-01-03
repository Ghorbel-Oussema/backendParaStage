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

    public function findActiveFaq(): array
    {
        return $this->createQueryBuilder('f')
            ->where('f.actif = true')
            ->orderBy('f.ordreAffichage', 'ASC')
            ->addOrderBy('f.categorie', 'ASC')
            ->addOrderBy('f.question', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByCategorie(string $categorie): array
    {
        return $this->createQueryBuilder('f')
            ->where('f.categorie = :categorie')
            ->andWhere('f.actif = true')
            ->setParameter('categorie', $categorie)
            ->orderBy('f.ordreAffichage', 'ASC')
            ->addOrderBy('f.question', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findAllCategories(): array
    {
        return $this->createQueryBuilder('f')
            ->select('DISTINCT f.categorie')
            ->where('f.categorie IS NOT NULL')
            ->andWhere('f.actif = true')
            ->orderBy('f.categorie', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();
    }

    public function searchFaq(string $searchTerm): array
    {
        return $this->createQueryBuilder('f')
            ->where('f.question LIKE :searchTerm OR f.reponse LIKE :searchTerm')
            ->andWhere('f.actif = true')
            ->setParameter('searchTerm', '%' . $searchTerm . '%')
            ->orderBy('f.ordreAffichage', 'ASC')
            ->addOrderBy('f.categorie', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findFaqByOrderRange(int $minOrder, int $maxOrder): array
    {
        return $this->createQueryBuilder('f')
            ->where('f.ordreAffichage BETWEEN :minOrder AND :maxOrder')
            ->andWhere('f.actif = true')
            ->setParameter('minOrder', $minOrder)
            ->setParameter('maxOrder', $maxOrder)
            ->orderBy('f.ordreAffichage', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function getNextOrderValue(): int
    {
        $result = $this->createQueryBuilder('f')
            ->select('MAX(f.ordreAffichage) as maxOrder')
            ->getQuery()
            ->getSingleScalarResult();

        return $result ? (int) $result + 1 : 1;
    }

    public function findRecentFaq(int $limit = 5): array
    {
        return $this->createQueryBuilder('f')
            ->where('f.actif = true')
            ->orderBy('f.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getFaqStats(): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN actif = 1 THEN 1 ELSE 0 END) as actifs,
                SUM(CASE WHEN actif = 0 THEN 1 ELSE 0 END) as inactifs,
                COUNT(DISTINCT categorie) as categories_count
            FROM faq
        ';

        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery();

        return $result->fetchAssociative();
    }
}