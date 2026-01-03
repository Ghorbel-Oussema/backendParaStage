<?php

namespace App\Repository;

use App\Entity\Personne;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Personne>
 */
class PersonneRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Personne::class);
    }

    public function save(Personne $entity, bool $flush = false): void
    {
        $em = $this->getEntityManager(); // ✅ utilise la méthode du parent
        $em->persist($entity);

        if ($flush) {
            $em->flush();
        }
    }

    public function remove(Personne $entity, bool $flush = false): void
    {
        $em = $this->getEntityManager(); // ✅ idem
        $em->remove($entity);

        if ($flush) {
            $em->flush();
        }
    }
}
