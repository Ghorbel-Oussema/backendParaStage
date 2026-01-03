<?php

namespace App\Repository;

use App\Entity\Paiement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Paiement>
 */
class PaiementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Paiement::class);
    }

    public function save(Paiement $paiement): void
    {
        $em = $this->getEntityManager();
        $em->persist($paiement);
        $em->flush();
    }

    public function findByCommande(int $commandeId): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.commande = :commandeId')
            ->setParameter('commandeId', $commandeId)
            ->orderBy('p.datePaiement', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findPaiementsValides(): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.statut = :statut')
            ->setParameter('statut', 'valide')
            ->orderBy('p.datePaiement', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findPaiementsEnAttente(): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.statut = :statut')
            ->setParameter('statut', 'en_attente')
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByReference(string $reference): ?Paiement
    {
        return $this->createQueryBuilder('p')
            ->where('p.referenceTransaction = :reference')
            ->setParameter('reference', $reference)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findByMethode(string $methode): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.methode = :methode')
            ->setParameter('methode', $methode)
            ->orderBy('p.datePaiement', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function getChiffreAffairesParMethode(): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT 
                methode,
                COUNT(*) as nombre_paiements,
                SUM(montant) as total_encaissement
            FROM paiement
            WHERE statut = "valide"
            GROUP BY methode
            ORDER BY total_encaissement DESC
        ';

        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery();

        return $result->fetchAllAssociative();
    }

    public function getStatistiquesMensuelles(): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT 
                DATE_FORMAT(date_paiement, "%Y-%m") as mois,
                COUNT(*) as total_paiements,
                SUM(CASE WHEN statut = "valide" THEN montant ELSE 0 END) as chiffre_affaires,
                SUM(CASE WHEN statut = "valide" THEN 1 ELSE 0 END) as paiements_valides,
                SUM(CASE WHEN statut = "echoue" THEN 1 ELSE 0 END) as paiements_echoues,
                SUM(CASE WHEN statut = "rembourse" THEN montant ELSE 0 END) as montant_rembourse
            FROM paiement
            GROUP BY mois
            ORDER BY mois DESC
            LIMIT 12
        ';

        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery();

        return $result->fetchAllAssociative();
    }

    public function getTauxReussite(): float
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN statut = "valide" THEN 1 ELSE 0 END) as reussis
            FROM paiement
            WHERE statut IN ("valide", "echoue")
        ';

        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery();
        $data = $result->fetchAssociative();

        if ($data['total'] > 0) {
            return round(($data['reussis'] / $data['total']) * 100, 2);
        }

        return 0.0;
    }

    public function findPaiementsRecents(int $limit = 10): array
    {
        return $this->createQueryBuilder('p')
            ->orderBy('p.datePaiement', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getTotalEncaissements(): float
    {
        $result = $this->createQueryBuilder('p')
            ->select('SUM(p.montant)')
            ->where('p.statut = :statut')
            ->setParameter('statut', 'valide')
            ->getQuery()
            ->getSingleScalarResult();

        return $result ? (float) $result : 0.0;
    }
}