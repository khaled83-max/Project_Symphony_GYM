<?php

namespace App\Repository;

use App\Entity\Food;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Food>
 */
class FoodRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Food::class);
    }

    /**
     * @return Food[]
     */
    public function searchByName(?string $term, ?string $category = null, ?int $limit = 30, ?int $minCalories = null, ?int $maxCalories = null): array
    {
        $qb = $this->createQueryBuilder('f')
            ->orderBy('f.category', 'ASC')
            ->addOrderBy('f.name', 'ASC')
            ->setMaxResults($limit);

        if (null !== $term && '' !== $term) {
            $qb->andWhere('f.name LIKE :term')->setParameter('term', '%' . $term . '%');
        }

        if (null !== $category && '' !== $category) {
            $qb->andWhere('f.category = :category')->setParameter('category', $category);
        }
        if (null !== $minCalories) {
            $qb->andWhere('f.calories >= :min')->setParameter('min', $minCalories);
        }
        if (null !== $maxCalories) {
            $qb->andWhere('f.calories <= :max')->setParameter('max', $maxCalories);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return string[]
     */
    public function findDistinctCategories(): array
    {
        return $this->createQueryBuilder('f')
            ->select('DISTINCT f.category')
            ->orderBy('f.category', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();
    }
}
