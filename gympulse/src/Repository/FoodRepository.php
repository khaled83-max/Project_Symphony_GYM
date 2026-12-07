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
    public function searchByName(?string $term, ?string $category = null, int $limit = 30): array
    {
        $qb = $this->createQueryBuilder('f')
            ->orderBy('f.category', 'ASC')
            ->addOrderBy('f.name', 'ASC')
            ->setMaxResults($limit);

        if ($term) {
            $qb->andWhere('f.name LIKE :term')->setParameter('term', '%' . $term . '%');
        }

        if ($category) {
            $qb->andWhere('f.category = :category')->setParameter('category', $category);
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