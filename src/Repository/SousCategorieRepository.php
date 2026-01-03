<?php

namespace App\Repository;

use App\Entity\SousCategorie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SousCategorie>
 */
class SousCategorieRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SousCategorie::class);
    }

    public function findAllWithCategory(): array
    {
        return $this->createQueryBuilder('sc')
            ->leftJoin('sc.categorie', 'c')
            ->addSelect('c')
            ->orderBy('sc.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }
    // src/Repository/SousCategorieRepository.php
public function findGraphById(int $id): ?SousCategorie
{
    return $this->createQueryBuilder('sc')
        ->leftJoin('sc.articles', 'a')->addSelect('a')
        ->leftJoin('a.articleDetails', 'ad')->addSelect('ad')
        ->leftJoin('ad.images', 'i')->addSelect('i')
        ->leftJoin('sc.categorie', 'c')->addSelect('c')
        ->andWhere('sc.id = :id')->setParameter('id', $id)
        ->getQuery()->getOneOrNullResult();
}


    public function findByCategory(int $categoryId): array
    {
        return $this->createQueryBuilder('sc')
            ->where('sc.categorie = :categoryId')
            ->setParameter('categoryId', $categoryId)
            ->orderBy('sc.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function save(SousCategorie $sousCategorie): void
    {
        $this->getEntityManager()->persist($sousCategorie);
        $this->getEntityManager()->flush();
    }

    public function remove(SousCategorie $sousCategorie): void
    {
        $this->getEntityManager()->remove($sousCategorie);
        $this->getEntityManager()->flush();
    }
}