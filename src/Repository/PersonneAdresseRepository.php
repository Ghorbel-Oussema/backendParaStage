<?php

namespace App\Repository;

use App\Entity\PersonneAdresse;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PersonneAdresse>
 */
class PersonneAdresseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PersonneAdresse::class);
    }

    public function findByPersonne(int $personneId): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.personne = :personneId')
            ->setParameter('personneId', $personneId)
            ->orderBy('a.estPrincipale', 'DESC')
            ->addOrderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findAdressePrincipale(int $personneId): ?PersonneAdresse
    {
        return $this->createQueryBuilder('a')
            ->where('a.personne = :personneId')
            ->andWhere('a.estPrincipale = true')
            ->setParameter('personneId', $personneId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function countAdressesPersonne(int $personneId): int
    {
        return $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.personne = :personneId')
            ->setParameter('personneId', $personneId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findByVille(string $ville): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.ville = :ville')
            ->setParameter('ville', $ville)
            ->orderBy('a.nomComplet', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByGouvernorat(string $gouvernorat): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.gouvernorat = :gouvernorat')
            ->setParameter('gouvernorat', $gouvernorat)
            ->orderBy('a.ville', 'ASC')
            ->addOrderBy('a.nomComplet', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findAdressesRecentess(int $limit = 10): array
    {
        return $this->createQueryBuilder('a')
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getVillesFrequentes(): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT ville, COUNT(*) as count
            FROM adresse
            GROUP BY ville
            ORDER BY count DESC, ville ASC
            LIMIT 10
        ';

        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery();

        return $result->fetchAllAssociative();
    }

    public function getGouvernoratsFrequents(): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT gouvernorat, COUNT(*) as count
            FROM adresse
            WHERE gouvernorat IS NOT NULL
            GROUP BY gouvernorat
            ORDER BY count DESC, gouvernorat ASC
        ';

        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery();

        return $result->fetchAllAssociative();
    }
}