<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Repository\BookingRepository;
use App\Repository\SubscriptionRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/users', name: 'app_admin_user_')]
#[IsGranted('ROLE_ADMIN')]
class UserController extends AbstractController
{
    private const PER_PAGE = 10;

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, UserRepository $userRepository): Response
    {
        $term = $request->query->get('q');
        $role = $request->query->get('role');
        $status = $request->query->get('status');
        $page = min(100_000, max(1, $request->query->getInt('page', 1)));

        $query = $userRepository
            ->createAdminFilterQueryBuilder($term, $role, $status)
            ->getQuery()
            ->setFirstResult(($page - 1) * self::PER_PAGE)
            ->setMaxResults(self::PER_PAGE);

        $paginator = new Paginator($query, false);
        $total = count($paginator);

        return $this->render('admin/user/index.html.twig', [
            'users' => $paginator,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
            'total' => $total,
            'filters' => [
                'q' => $term,
                'role' => $role,
                'status' => $status,
            ],
        ]);
    }

    #[Route('/{id<\d+>}', name: 'show', methods: ['GET'])]
    public function show(
        #[MapEntity(id: 'id')] User $user,
        BookingRepository $bookingRepository,
        SubscriptionRepository $subscriptionRepository
    ): Response {
        return $this->render('admin/user/show.html.twig', [
            'user' => $user,
            'bookings' => $bookingRepository->findByUser($user),
            'subscriptions' => $subscriptionRepository->findByUser($user),
            'isSelf' => $this->isSelf($user),
        ]);
    }

    #[Route('/{id<\d+>}/toggle-status', name: 'toggle_status', methods: ['POST'])]
    public function toggleStatus(
        Request $request,
        #[MapEntity(id: 'id')] User $user,
        EntityManagerInterface $entityManager
    ): Response {
        $this->assertCsrfToken($request, 'toggle_status_' . $user->getId());

        if ($this->isSelf($user)) {
            $this->addFlash('danger', 'You cannot enable or disable your own account.');

            return $this->redirectToRoute('app_admin_user_show', ['id' => $user->getId()]);
        }

        $user->setIsActive(!$user->isActive());
        $entityManager->flush();

        $this->addFlash(
            'success',
            sprintf('%s has been %s.', $user->getName() ?? $user->getEmail(), $user->isActive() ? 'enabled' : 'disabled')
        );

        return $this->redirectToRoute('app_admin_user_show', ['id' => $user->getId()]);
    }

    #[Route('/{id<\d+>}/toggle-role', name: 'toggle_role', methods: ['POST'])]
    public function toggleRole(
        Request $request,
        #[MapEntity(id: 'id')] User $user,
        EntityManagerInterface $entityManager
    ): Response {
        $this->assertCsrfToken($request, 'toggle_role_' . $user->getId());

        if ($this->isSelf($user)) {
            $this->addFlash('danger', 'You cannot change your own administrator role.');

            return $this->redirectToRoute('app_admin_user_show', ['id' => $user->getId()]);
        }

        $isAdmin = in_array('ROLE_ADMIN', $user->getRoles(), true);
        $user->setRoles($isAdmin ? ['ROLE_USER'] : ['ROLE_USER', 'ROLE_ADMIN']);
        $entityManager->flush();

        $this->addFlash(
            'success',
            sprintf(
                '%s is now %s.',
                $user->getName() ?? $user->getEmail(),
                $isAdmin ? 'a regular member' : 'an administrator'
            )
        );

        return $this->redirectToRoute('app_admin_user_show', ['id' => $user->getId()]);
    }

    #[Route('/{id<\d+>}/delete', name: 'delete', methods: ['POST'])]
    public function delete(
        Request $request,
        #[MapEntity(id: 'id')] User $user,
        EntityManagerInterface $entityManager
    ): Response {
        $this->assertCsrfToken($request, 'delete_user_' . $user->getId());

        if ($this->isSelf($user)) {
            $this->addFlash('danger', 'You cannot delete your own account.');

            return $this->redirectToRoute('app_admin_user_show', ['id' => $user->getId()]);
        }

        $name = $user->getName() ?? $user->getEmail();
        $entityManager->remove($user);
        $entityManager->flush();

        $this->addFlash('success', sprintf('%s has been deleted.', $name));

        return $this->redirectToRoute('app_admin_user_index');
    }

    private function isSelf(User $user): bool
    {
        $currentUser = $this->getUser();

        return $currentUser instanceof User && $currentUser->getId() === $user->getId();
    }

    private function assertCsrfToken(Request $request, string $tokenId): void
    {
        if (!$this->isCsrfTokenValid($tokenId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
    }
}
