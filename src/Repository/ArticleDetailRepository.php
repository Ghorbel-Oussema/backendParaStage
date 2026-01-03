<?php

namespace App\Repository;

use App\Entity\ArticleDetail;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ArticleDetail>
 */
class ArticleDetailRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ArticleDetail::class);
    }

    public function findByArticle(int $articleId): array
    {
        return $this->createQueryBuilder('ad')
            ->where('ad.article = :articleId')
            ->setParameter('articleId', $articleId)
            ->orderBy('ad.prix', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findInStock(): array
    {
        return $this->createQueryBuilder('ad')
            ->where('ad.stock > 0')
            ->getQuery()
            ->getResult();
    }

    public function findByCaracteristiques(array $filters): array
    {
        $qb = $this->createQueryBuilder('ad');
        
        if (!empty($filters['couleur'])) {
            $qb->andWhere('ad.couleur = :couleur')
               ->setParameter('couleur', $filters['couleur']);
        }
        
        if (!empty($filters['taille'])) {
            $qb->andWhere('ad.taille = :taille')
               ->setParameter('taille', $filters['taille']);
        }
        
        if (!empty($filters['sexe'])) {
            $qb->andWhere('ad.sexe = :sexe')
               ->setParameter('sexe', $filters['sexe']);
        }

        return $qb->getQuery()->getResult();
    }
    // Dans App\Repository\ArticleDetailRepository

public function save(ArticleDetail $articleDetail): void
{
    $this->getEntityManager()->persist($articleDetail);
    $this->getEntityManager()->flush();
}

public function remove(ArticleDetail $articleDetail): void
{
    $this->getEntityManager()->remove($articleDetail);
    $this->getEntityManager()->flush();
}
}