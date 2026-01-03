<?php

namespace App\Repository;

use App\Entity\ArticleAvis;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ArticleAvis>
 */
class ArticleAvisRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ArticleAvis::class);
    }

    public function findByArticle(int $articleId, bool $onlyPublished = true): array
    {
        $qb = $this->createQueryBuilder('a')
            ->where('a.article = :articleId')
            ->setParameter('articleId', $articleId);

        if ($onlyPublished) {
            $qb->andWhere('a.statut = :statut')
               ->setParameter('statut', 'publie');
        }

        return $qb->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByPersonne(int $personneId): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.personne = :personneId')
            ->setParameter('personneId', $personneId)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function getMoyenneNotes(int $articleId): float
    {
        $result = $this->createQueryBuilder('a')
            ->select('AVG(a.note) as moyenne')
            ->where('a.article = :articleId')
            ->andWhere('a.statut = :statut')
            ->setParameter('articleId', $articleId)
            ->setParameter('statut', 'publie')
            ->getQuery()
            ->getSingleScalarResult();

        return $result ? round((float) $result, 1) : 0;
    }

    public function getRepartitionNotes(int $articleId): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = '
            SELECT note, COUNT(*) as count
            FROM avis_produit
            WHERE article_id = :articleId AND statut = "publie"
            GROUP BY note
            ORDER BY note DESC
        ';

        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery(['articleId' => $articleId]);

        return $result->fetchAllAssociative();
    }

    public function getTotalAvis(int $articleId): int
    {
        return $this->count([
            'article' => $articleId,
            'statut' => 'publie'
        ]);
    }

    public function findAvisRecents(int $limit = 10): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.statut = :statut')
            ->setParameter('statut', 'publie')
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findAvisEnAttente(): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.statut = :statut')
            ->setParameter('statut', 'en_attente')
            ->orderBy('a.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }
}