<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    public function countClients(): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.roles NOT LIKE :admin')
            ->setParameter('admin', '%ROLE_ADMIN%')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return User[]
     */
    public function findRecent(int $limit = 10): array
    {
        return $this->createQueryBuilder('u')
            ->orderBy('u.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return User[]
     */
    public function searchByTerm(?string $term): array
    {
        $qb = $this->createQueryBuilder('u')->orderBy('u.createdAt', 'DESC');

        if ($term) {
            $qb->andWhere('u.name LIKE :term OR u.email LIKE :term')
                ->setParameter('term', '%' . $term . '%');
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Builds the filtered query used by the admin user list.
     *
     * Every value is bound as a parameter; the caller paginates the query.
     */
    public function createAdminFilterQueryBuilder(?string $term, ?string $role, ?string $status): QueryBuilder
    {
        $qb = $this->createQueryBuilder('u')->orderBy('u.createdAt', 'DESC');

        if (null !== $term && '' !== trim($term)) {
            $qb->andWhere('u.name LIKE :term OR u.email LIKE :term')
                ->setParameter('term', '%' . trim($term) . '%');
        }

        if ('ROLE_ADMIN' === $role) {
            $qb->andWhere('u.roles LIKE :adminRole')
                ->setParameter('adminRole', '%ROLE_ADMIN%');
        } elseif ('ROLE_USER' === $role) {
            $qb->andWhere('u.roles NOT LIKE :adminRole')
                ->setParameter('adminRole', '%ROLE_ADMIN%');
        }

        if ('active' === $status) {
            $qb->andWhere('u.isActive = :active')->setParameter('active', true);
        } elseif ('disabled' === $status) {
            $qb->andWhere('u.isActive = :active')->setParameter('active', false);
        }

        return $qb;
    }
}