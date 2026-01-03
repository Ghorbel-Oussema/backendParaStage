<?php

namespace App\Repository;

use App\Entity\ArticleImage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ArticleImage>
 *
 * @method ArticleImage|null find($id, $lockMode = null, $lockVersion = null)
 * @method ArticleImage|null findOneBy(array $criteria, array $orderBy = null)
 * @method ArticleImage[]    findAll()
 * @method ArticleImage[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ArticleImageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ArticleImage::class);
    }

    public function save(ArticleImage $img, bool $flush = true): void
    {
        $em = $this->getEntityManager();      // ✅ on récupère l'EntityManager proprement
        $em->persist($img);

        if ($flush) {
            $em->flush();
        }
    }

    public function remove(ArticleImage $img, bool $flush = true): void
    {
        $em = $this->getEntityManager();      // ✅ idem
        $em->remove($img);

        if ($flush) {
            $em->flush();
        }
    }
}
