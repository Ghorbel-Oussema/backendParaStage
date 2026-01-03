<?php

namespace App\Repository;

use App\Entity\Article;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Article>
 */
class ArticleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Article::class);
    }

    public function findAllPublished(): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.estPublie = true')
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    // src/Repository/ArticleRepository.php
public function findAllPublishedGraph(): array
{
    return $this->createQueryBuilder('a')
        ->andWhere('a.estPublie = :pub')->setParameter('pub', true)
        ->leftJoin('a.marque', 'm')->addSelect('m')
        ->leftJoin('a.sousCategorie', 'sc')->addSelect('sc')
        ->leftJoin('a.articleDetails', 'ad')->addSelect('ad')
        ->leftJoin('ad.images', 'i')->addSelect('i')
        ->orderBy('a.createdAt', 'DESC')
        ->getQuery()
        ->getResult(); // Doctrine déduplique les entités racines
}

public function findGraphById(int $id): ?Article
{
    return $this->createQueryBuilder('a')
        ->andWhere('a.id = :id')->setParameter('id', $id)
        ->leftJoin('a.marque', 'm')->addSelect('m')
        ->leftJoin('a.sousCategorie', 'sc')->addSelect('sc')
        ->leftJoin('a.articleDetails', 'ad')->addSelect('ad')
        ->leftJoin('ad.images', 'i')->addSelect('i')
        ->getQuery()
        ->getOneOrNullResult();
}




    public function findBySousCategorie(int $sousCategorieId): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.sousCategorie = :sousCategorieId')
            ->andWhere('a.estPublie = true')
            ->setParameter('sousCategorieId', $sousCategorieId)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByMarque(int $marqueId): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.marque = :marqueId')
            ->andWhere('a.estPublie = true')
            ->setParameter('marqueId', $marqueId)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByUgs(string $ugs): ?Article
    {
        return $this->createQueryBuilder('a')
            ->where('a.ugs = :ugs')
            ->setParameter('ugs', $ugs)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function search(string $searchTerm): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.nom LIKE :searchTerm OR a.description LIKE :searchTerm OR a.ugs LIKE :searchTerm')
            ->andWhere('a.estPublie = true')
            ->setParameter('searchTerm', '%' . $searchTerm . '%')
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findWithDefectivePackaging(): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.estEmballageDefectueux = true')
            ->andWhere('a.estPublie = true')
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function save(Article $article): void
    {
        $this->getEntityManager()->persist($article);
        $this->getEntityManager()->flush();
    }

    public function remove(Article $article): void
    {
        $this->getEntityManager()->remove($article);
        $this->getEntityManager()->flush();
    }
}
