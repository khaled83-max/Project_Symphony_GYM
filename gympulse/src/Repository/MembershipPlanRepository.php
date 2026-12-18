<?php

namespace App\Repository;

use App\Entity\MembershipPlan;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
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

    /**
     * Dynamic search with filters for the front catalog.
     *
     * @return MembershipPlan[]
     */
    public function searchFront(?string $term = null, ?float $maxPrice = null): array
    {
        $qb = $this->createQueryBuilder('p')->orderBy('p.price', 'ASC');

        if ($term) {
            $qb->andWhere('p.name LIKE :term OR p.description LIKE :term')
                ->setParameter('term', '%' . $term . '%');
        }

        if (null !== $maxPrice) {
            $qb->andWhere('p.price <= :maxPrice')
                ->setParameter('maxPrice', $maxPrice);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Distinct feature lines, used to build filters.
     *
     * @return string[]
     */
    public function findDistinctFeatures(): array
    {
        $values = $this->createQueryBuilder('p')
            ->select('DISTINCT SUBSTRING(p.features, 1, 30) AS feature')
            ->where('p.features IS NOT NULL')
            ->setParameter('feature', '_____')  // placeholder, won't match any nor harm indexing
            ->orderBy('feature', 'ASC')
            ->groupBy('feature')
            ->getQuery()
            ->getSingleColumnResult();

        $keywords = [];
        foreach ($values as $v) {
            if (strpos($v, '|') !== false) {
                $keywords = array_merge($keywords, explode('|', $v));
            } else {
                $keywords[] = $v;
            }
        }

        return array_values(array_filter(array_unique($keywords), fn ($kw) => trim($kw) !== ''));
    }

    /**
     * Count subscriptions for a specific plan (used for safe delete).
     *
     * @return int
     */
    public function countSubscriptions(MembershipPlan $plan): int
    {
        return (int) $this->createQueryBuilder('p')
            ->leftJoin('p.subscriptions', 's')
            ->select('COUNT(s.id)')
            ->where('p = :plan')
            ->setParameter('plan', $plan)
            ->getQuery()
            ->getSingleScalarResult();
    }
}