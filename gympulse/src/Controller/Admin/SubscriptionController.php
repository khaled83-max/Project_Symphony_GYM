<?php

namespace App\Controller\Admin;

use App\Entity\Subscription;
use App\Form\SubscriptionType;
use App\Repository\SubscriptionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/subscriptions', name: 'app_admin_subscription_')]
class SubscriptionController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, SubscriptionRepository $subRepo): Response
    {
        $status = $request->query->get('status');
        $plan = $request->query->get('plan');
        $term = $request->query->get('user');

        $qb = $subRepo->createQueryBuilder('s')
            ->leftJoin('s.user', 'u')
            ->addSelect('u')
            ->leftJoin('s.membershipPlan', 'p')
            ->addSelect('p')
            ->orderBy('s.createdAt', 'DESC');

        if ($status && in_array($status, ['pending', 'active', 'expired', 'cancelled'], true)) {
            $statusValue = \App\Enum\SubscriptionStatus::tryFrom($status);
            if ($statusValue) {
                $qb->andWhere('s.status = :status')
                    ->setParameter('status', $statusValue);
            }
        }

        if ($plan) {
            $qb->andWhere('p.id = :plan')
                ->setParameter('plan', $plan);
        }

        if ($term) {
            $qb->andWhere('u.name LIKE :term OR u.email LIKE :term')
                ->setParameter('term', '%' . $term . '%');
        }

        $subscriptions = $qb->getQuery()->getResult();

        return $this->render('admin/subscription/index.html.twig', [
            'subscriptions' => $subscriptions,
            'filters' => [
                'status' => $status,
                'plan' => $plan,
                'user' => $term,
            ],
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $subscription = new Subscription();
        $form = $this->createForm(SubscriptionType::class, $subscription);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plan = $subscription->getMembershipPlan();
            $user = $subscription->getUser();

            if (!$plan || !$user) {
                $form->addError(new FormError('Both user and membership plan are required.'));

                return $this->render('admin/subscription/new.html.twig', [
                    'form' => $form,
                ]);
            }

            // Auto-calculate dates
            $startDate = $subscription->getStartDate() ?? new \DateTimeImmutable();
            $endDate = $subscription->getEndDate() ?? $startDate->modify(sprintf('+%d days', $plan->getDurationDays()));

            if ($endDate < $startDate) {
                $form->addError(new FormError('End date must be after start date.'));
            } else {
                $subscription->setStartDate($startDate);
                $subscription->setEndDate($endDate);

                // Server-calculate total price
                $totalPrice = bcmul($plan->getPrice(), '1', 2);
                $subscription->setTotalPrice($totalPrice);
                $discount = $subscription->getDiscount();
                if ($discount > 0) {
                    $totalPrice = bcsub($totalPrice, $discount, 2);
                }
                $subscription->setTotalPrice($totalPrice < 0 ? '0.00' : (string) $totalPrice);
            }

            if ($form->isValid()) {
                $entityManager->persist($subscription);
                $entityManager->flush();

                $this->addFlash('success', 'Subscription has been created.');

                return $this->redirectToRoute('app_admin_subscription_show', ['id' => $subscription->getId()]);
            }
        }

        return $this->render('admin/subscription/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id<\\d+>}', name: 'show', methods: ['GET'])]
    public function show(#[MapEntity(id: 'id')] Subscription $subscription): Response
    {
        return $this->render('admin/subscription/show.html.twig', [
            'subscription' => $subscription,
        ]);
    }

    #[Route('/{id<\\d+>}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, #[MapEntity(id: 'id')] Subscription $subscription, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(SubscriptionType::class, $subscription);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Subscription has been updated.');

            return $this->redirectToRoute('app_admin_subscription_show', ['id' => $subscription->getId()]);
        }

        return $this->render('admin/subscription/edit.html.twig', [
            'form' => $form,
            'subscription' => $subscription,
        ]);
    }

    #[Route('/{id<\\d+>}/delete', name: 'delete', methods: ['POST'])]
    public function delete(Request $request, #[MapEntity(id: 'id')] Subscription $subscription, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete_subscription_' . $subscription->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $name = $subscription->getMembershipPlan()?->getName() ?? 'Unknown';
        $user = $subscription->getUser()?->getName() ?? 'Unknown';

        $entityManager->remove($subscription);
        $entityManager->flush();

        $this->addFlash('success', sprintf('Subscription for %s has been deleted.', $user));

        return $this->redirectToRoute('app_admin_subscription_index');
    }
}
