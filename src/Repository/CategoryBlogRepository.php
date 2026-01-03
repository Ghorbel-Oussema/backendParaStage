<?php

namespace App\Repository;

use App\Entity\CategoryBlog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CategoryBlog>
 */
class CategoryBlogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CategoryBlog::class);
    }

    public function findAllOrderedByName(): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findWithArticleCount(): array
    {
        return $this->createQueryBuilder('c')
            ->select('c, COUNT(a.id) as articleCount')
            ->leftJoin('c.articles', 'a')
            ->where('a.publieAt IS NOT NULL')
            ->andWhere('a.publieAt <= :now')
            ->setParameter('now', new \DateTime())
            ->groupBy('c.id')
            ->orderBy('c.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findBySlug(string $slug): ?CategoryBlog
    {
        return $this->createQueryBuilder('c')
            ->where('c.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult();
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

    public function getMostUsedCategories(int $limit = 5): array
    {
        return $this->createQueryBuilder('c')
            ->select('c, COUNT(a.id) as articleCount')
            ->leftJoin('c.articles', 'a')
            ->where('a.publieAt IS NOT NULL')
            ->andWhere('a.publieAt <= :now')
            ->setParameter('now', new \DateTime())
            ->groupBy('c.id')
            ->orderBy('articleCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getTotalCategories(): int
    {
        return $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }
}