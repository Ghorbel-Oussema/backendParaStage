<?php

namespace App\Repository;

use App\Entity\Category;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Category>
 */
class CategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Category::class);
    }

    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findWithImage(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.image IS NOT NULL')
            ->orderBy('c.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }
    public function findAllWithRelations(): array
{
    return $this->createQueryBuilder('c')
        ->leftJoin('c.sousCategories', 'sc')
        ->addSelect('sc')
        ->leftJoin('sc.articles', 'a')
        ->addSelect('a')
        ->leftJoin('a.articleDetails', 'ad')
        ->addSelect('ad')
        ->leftJoin('ad.images', 'i')
        ->addSelect('i')
        ->orderBy('c.nom', 'ASC')
        ->getQuery()
        ->getResult();
}


    public function searchByName(string $searchTerm): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.nom LIKE :searchTerm')
            ->setParameter('searchTerm', '%' . $searchTerm . '%')
            ->orderBy('c.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function save(Category $category): void
    {
        $this->getEntityManager()->persist($category);
        $this->getEntityManager()->flush();
    }

    public function remove(Category $category): void
    {
        $this->getEntityManager()->remove($category);
        $this->getEntityManager()->flush();
    }
}