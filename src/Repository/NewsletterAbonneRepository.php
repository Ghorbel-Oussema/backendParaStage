<?php

namespace App\Repository;

use App\Entity\NewsletterAbonne;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<NewsletterAbonne>
 */
class NewsletterAbonneRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, NewsletterAbonne::class);
    }

    public function findAbonnesActifs(): array
    {
        return $this->createQueryBuilder('n')
            ->where('n.actif = true')
            ->orderBy('n.dateAbonnement', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByEmail(string $email): ?NewsletterAbonne
    {
        return $this->createQueryBuilder('n')
            ->where('n.email = :email')
            ->setParameter('email', $email)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function countAbonnesActifs(): int
    {
        return $this->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->where('n.actif = true')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countTotalAbonnes(): int
    {
        return $this->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findRecentAbonnes(int $limit = 10): array
    {
        return $this->createQueryBuilder('n')
            ->where('n.actif = true')
            ->orderBy('n.dateAbonnement', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findAbonnesInactifs(): array
    {
        return $this->createQueryBuilder('n')
            ->where('n.actif = false')
            ->orderBy('n.dateAbonnement', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function searchAbonnes(string $searchTerm): array
    {
        return $this->createQueryBuilder('n')
            ->where('n.email LIKE :searchTerm OR n.nom LIKE :searchTerm')
            ->setParameter('searchTerm', '%' . $searchTerm . '%')
            ->orderBy('n.dateAbonnement', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function getStatistiquesParMois(): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT 
                DATE_FORMAT(date_abonnement, "%Y-%m") as mois,
                COUNT(*) as nouveaux_abonnes,
                SUM(CASE WHEN actif = 1 THEN 1 ELSE 0 END) as actifs,
                SUM(CASE WHEN actif = 0 THEN 1 ELSE 0 END) as desabonnes
            FROM newsletter_abonne
            GROUP BY mois
            ORDER BY mois DESC
            LIMIT 12
        ';

        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery();

        return $result->fetchAllAssociative();
    }

    public function getDomainesFrequents(): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT 
                SUBSTRING_INDEX(email, "@", -1) as domaine,
                COUNT(*) as count
            FROM newsletter_abonne
            WHERE actif = true
            GROUP BY domaine
            ORDER BY count DESC
            LIMIT 10
        ';

        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery();

        return $result->fetchAllAssociative();
    }

    public function findAbonnesSansNom(): array
    {
        return $this->createQueryBuilder('n')
            ->where('n.nom IS NULL')
            ->andWhere('n.actif = true')
            ->orderBy('n.dateAbonnement', 'DESC')
            ->getQuery()
            ->getResult();
    }
}