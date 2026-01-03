<?php

namespace App\Repository;

use App\Entity\ArticleRetour;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ArticleRetour>
 */
class ArticleRetourRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ArticleRetour::class);
    }

    public function findRetoursEnAttente(): array
    {
        return $this->createQueryBuilder('r')
            ->where('r.statut = :statut')
            ->setParameter('statut', 'en_attente')
            ->orderBy('r.dateDemande', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findRetoursApprouves(): array
    {
        return $this->createQueryBuilder('r')
            ->where('r.statut = :statut')
            ->setParameter('statut', 'approuve')
            ->orderBy('r.dateTraitement', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findRetoursByCommande(int $commandeId): array
    {
        return $this->createQueryBuilder('r')
            ->join('r.commandeDetail', 'cd')
            ->join('cd.commande', 'c')
            ->where('c.id = :commandeId')
            ->setParameter('commandeId', $commandeId)
            ->orderBy('r.dateDemande', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findRetoursByArticle(int $articleDetailId): array
    {
        return $this->createQueryBuilder('r')
            ->join('r.commandeDetail', 'cd')
            ->where('cd.articleDetail = :articleDetailId')
            ->setParameter('articleDetailId', $articleDetailId)
            ->orderBy('r.dateDemande', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countRetoursEnAttente(): int
    {
        return $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.statut = :statut')
            ->setParameter('statut', 'en_attente')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getStatistiques(): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN statut = "en_attente" THEN 1 ELSE 0 END) as en_attente,
                SUM(CASE WHEN statut = "approuve" THEN 1 ELSE 0 END) as approuves,
                SUM(CASE WHEN statut = "refuse" THEN 1 ELSE 0 END) as refuses,
                SUM(CASE WHEN statut = "rembourse" THEN 1 ELSE 0 END) as rembourses,
                SUM(montant_rembourse) as total_rembourse
            FROM retour_produit
        ';

        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery();

        return $result->fetchAssociative();
    }

    public function getRaisonsFrequentes(): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT 
                SUBSTRING(raison, 1, 100) as raison_courte,
                COUNT(*) as count
            FROM retour_produit
            GROUP BY raison_courte
            ORDER BY count DESC
            LIMIT 10
        ';

        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery();

        return $result->fetchAllAssociative();
    }

    public function getTauxAcceptation(): float
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT 
                COUNT(*) as total_traites,
                SUM(CASE WHEN statut = "approuve" THEN 1 ELSE 0 END) as approuves
            FROM retour_produit
            WHERE statut IN ("approuve", "refuse", "rembourse")
        ';

        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery();
        $data = $result->fetchAssociative();

        if ($data['total_traites'] > 0) {
            return round(($data['approuves'] / $data['total_traites']) * 100, 2);
        }

        return 0.0;
    }

    public function findRetoursRecents(int $limit = 10): array
    {
        return $this->createQueryBuilder('r')
            ->orderBy('r.dateDemande', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getMoyenneTempsTraitement(): ?string
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT 
                AVG(TIMESTAMPDIFF(HOUR, date_demande, date_traitement)) as moyenne_heures
            FROM retour_produit
            WHERE date_traitement IS NOT NULL
        ';

        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery();
        $moyenne = $result->fetchOne();

        if ($moyenne) {
            if ($moyenne < 24) {
                return round($moyenne, 1) . ' heures';
            } else {
                return round($moyenne / 24, 1) . ' jours';
            }
        }

        return null;
    }
}