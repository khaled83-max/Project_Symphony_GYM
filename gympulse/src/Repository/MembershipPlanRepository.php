<?php

namespace App\Repository;

use App\Entity\MembershipPlan;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MembershipPlan>
 */
class MembershipPlanRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MembershipPlan::class);
    }

    /**
     * @return MembershipPlan[]
     */
    public function findActive(): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('p.price', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return MembershipPlan[]
     */
    public function search(?string $term = null, ?bool $activeOnly = null): array
    {
        $qb = $this->createQueryBuilder('p')->orderBy('p.price', 'ASC');

        if ($term) {
            $qb->andWhere('p.name LIKE :term OR p.description LIKE :term')
                ->setParameter('term', '%' . $term . '%');
        }

        if ($activeOnly === true) {
            $qb->andWhere('p.isActive = :active')->setParameter('active', true);
        }

        return $qb->getQuery()->getResult();
    }
}