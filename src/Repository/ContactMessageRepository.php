<?php

namespace App\Repository;

use App\Entity\ContactMessage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ContactMessage>
 */
class ContactMessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactMessage::class);
    }

    public function findMessagesRecents(): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.createdAt', 'DESC')
            ->setMaxResults(50)
            ->getQuery()
            ->getResult();
    }

    public function findMessagesNonTraites(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.statut = :statut')
            ->setParameter('statut', 'nouveau')
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findMessagesTraites(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.statut = :statut')
            ->setParameter('statut', 'traite')
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findMessagesArchives(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.statut = :statut')
            ->setParameter('statut', 'archive')
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countMessagesNonTraites(): int
    {
        return $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.statut = :statut')
            ->setParameter('statut', 'nouveau')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function searchMessages(string $searchTerm): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.nom LIKE :searchTerm OR c.email LIKE :searchTerm OR c.sujet LIKE :searchTerm OR c.message LIKE :searchTerm')
            ->setParameter('searchTerm', '%' . $searchTerm . '%')
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByEmail(string $email): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.email = :email')
            ->setParameter('email', $email)
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function getStatistiques(): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN statut = "nouveau" THEN 1 ELSE 0 END) as nouveaux,
                SUM(CASE WHEN statut = "traite" THEN 1 ELSE 0 END) as traites,
                SUM(CASE WHEN statut = "archive" THEN 1 ELSE 0 END) as archives,
                DATE(created_at) as date,
                COUNT(*) as par_date
            FROM contact_message
            GROUP BY date
            ORDER BY date DESC
            LIMIT 30
        ';

        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery();

        return $result->fetchAllAssociative();
    }

    public function getMessagesParMois(): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT 
                DATE_FORMAT(created_at, "%Y-%m") as mois,
                COUNT(*) as total,
                SUM(CASE WHEN statut = "nouveau" THEN 1 ELSE 0 END) as nouveaux,
                SUM(CASE WHEN statut = "traite" THEN 1 ELSE 0 END) as traites
            FROM contact_message
            GROUP BY mois
            ORDER BY mois DESC
            LIMIT 12
        ';

        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery();

        return $result->fetchAllAssociative();
    }

    public function getSujetsFrequents(): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT 
                COALESCE(sujet, "Sans sujet") as sujet,
                COUNT(*) as count
            FROM contact_message
            GROUP BY sujet
            ORDER BY count DESC
            LIMIT 10
        ';

        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery();

        return $result->fetchAllAssociative();
    }
}