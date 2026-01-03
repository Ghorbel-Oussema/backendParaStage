<?php

namespace App\Repository;

use App\Entity\OrderItems;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OrderItems>
 */
class OrderItemsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OrderItems::class);
    }

    public function findByCommande(int $commandeId): array
    {
        return $this->createQueryBuilder('oi')
            ->where('oi.commande = :commandeId')
            ->setParameter('commandeId', $commandeId)
            ->orderBy('oi.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByArticleDetail(int $articleDetailId): array
    {
        return $this->createQueryBuilder('oi')
            ->where('oi.articleDetail = :articleDetailId')
            ->setParameter('articleDetailId', $articleDetailId)
            ->orderBy('oi.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function getArticlesPlusVendus(int $limit = 10): array
    {
        return $this->createQueryBuilder('oi')
            ->select('oi.articleDetail, COUNT(oi.id) as nbVentes, SUM(oi.quantite) as totalQuantite')
            ->join('oi.commande', 'o')
            ->where('o.statut NOT IN (:statutsAnnules)')
            ->setParameter('statutsAnnules', ['annulee'])
            ->groupBy('oi.articleDetail')
            ->orderBy('totalQuantite', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getChiffreAffairesParArticle(): array
    {
        return $this->createQueryBuilder('oi')
            ->select('a.nom as article_nom, ad.id as article_detail_id, 
                     SUM(oi.quantite) as total_quantite, 
                     SUM(oi.quantite * oi.prixUnitaire) as chiffre_affaires')
            ->join('oi.articleDetail', 'ad')
            ->join('ad.article', 'a')
            ->join('oi.commande', 'o')
            ->where('o.statut NOT IN (:statutsAnnules)')
            ->setParameter('statutsAnnules', ['annulee'])
            ->groupBy('oi.articleDetail')
            ->orderBy('chiffre_affaires', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function getStockVendu(int $articleDetailId): int
    {
        $result = $this->createQueryBuilder('oi')
            ->select('SUM(oi.quantite) as totalVendu')
            ->join('oi.commande', 'o')
            ->where('oi.articleDetail = :articleDetailId')
            ->andWhere('o.statut NOT IN (:statutsAnnules)')
            ->setParameter('articleDetailId', $articleDetailId)
            ->setParameter('statutsAnnules', ['annulee'])
            ->getQuery()
            ->getSingleScalarResult();

        return $result ?? 0;
    }
}             