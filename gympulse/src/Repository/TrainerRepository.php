<?php

namespace App\Repository;

use App\Entity\Trainer;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Trainer>
 */
class TrainerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Trainer::class);
    }

    /**
     * @return Trainer[]
     */
    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('t')
            ->orderBy('t.fullName', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Trainer[]
     */
    public function searchByTerm(?string $term, ?string $specialty = null): array
    {
        $qb = $this->createQueryBuilder('t')->orderBy('t.fullName', 'ASC');

        if (null !== $term && '' !== trim($term)) {
            $qb->andWhere('t.fullName LIKE :term OR t.specialty LIKE :term')
                ->setParameter('term', '%' . trim($term) . '%');
        }

        if (null !== $specialty && '' !== trim($specialty)) {
            $qb->andWhere('t.specialty = :specialty')
                ->setParameter('specialty', trim($specialty));
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Distinct specialties, used to build the front filter.
     *
     * @return string[]
     */
    public function findSpecialties(): array
    {
        $values = $this->createQueryBuilder('t')
            ->select('DISTINCT t.specialty')
            ->orderBy('t.specialty', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();

        return array_values(array_filter($values, static fn ($v) => null !== $v && '' !== $v));
    }
}