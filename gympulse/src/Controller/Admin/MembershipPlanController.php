<?php

namespace App\Controller\Admin;

use App\Entity\MembershipPlan;
use App\Form\MembershipPlanType;
use App\Repository\MembershipPlanRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/memberships', name: 'app_admin_membership_')]
#[IsGranted('ROLE_ADMIN')]
class MembershipPlanController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, MembershipPlanRepository $planRepository): Response
    {
        $name = $request->query->get('name');
        $activeParam = $request->query->get('active');
        $isActive = (null !== $activeParam && '' !== $activeParam)
            ? filter_var($activeParam, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
            : null;

        $plans = $planRepository->createQueryBuilder('p');

        if ($name) {
            $plans->andWhere('p.name LIKE :name')
                ->setParameter('name', '%' . $name . '%');
        }

        if (null !== $isActive) {
            $plans->andWhere('p.isActive = :active')
                ->setParameter('active', $isActive);
        }

        $plans->orderBy('p.createdAt', 'DESC');
        $plans = $plans->getQuery()->getResult();

        return $this->render('admin/membership/index.html.twig', [
            'plans' => $plans,
            'filters' => [
                'name' => $name,
                'active' => $isActive,
            ],
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $plan = new MembershipPlan();
        $form = $this->createForm(MembershipPlanType::class, $plan);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($plan);
            $entityManager->flush();

            $this->addFlash('success', sprintf('Membership plan "%s" has been created.', $plan->getName()));

            return $this->redirectToRoute('app_admin_membership_show', ['id' => $plan->getId()]);
        }

        return $this->render('admin/membership/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id<\\d+>}', name: 'show', methods: ['GET'])]
    public function show(#[MapEntity(id: 'id')] MembershipPlan $plan): Response
    {
        return $this->render('admin/membership/show.html.twig', [
            'plan' => $plan,
        ]);
    }

    #[Route('/{id<\\d+>}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, #[MapEntity(id: 'id')] MembershipPlan $plan, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(MembershipPlanType::class, $plan);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', sprintf('Membership plan "%s" has been updated.', $plan->getName()));

            return $this->redirectToRoute('app_admin_membership_show', ['id' => $plan->getId()]);
        }

        return $this->render('admin/membership/edit.html.twig', [
            'form' => $form,
            'plan' => $plan,
        ]);
    }

    #[Route('/{id<\\d+>}/delete', name: 'delete', methods: ['POST'])]
    public function delete(
        Request $request,
        #[MapEntity(id: 'id')] MembershipPlan $plan,
        EntityManagerInterface $entityManager,
        MembershipPlanRepository $planRepository
    ): Response {
        if (!$this->isCsrfTokenValid('delete_plan_' . $plan->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $subscriptionCount = $planRepository->countSubscriptions($plan);


        if ($subscriptionCount > 0) {
            $this->addFlash(
                'warning',
                sprintf(
                    'Cannot delete plan "%s": %d subscription(s) still reference this plan. Delete or update those subscriptions first.',
                    $plan->getName(),
                    $subscriptionCount
                )
            );

            return $this->redirectToRoute('app_admin_membership_show', ['id' => $plan->getId()]);
        }

        $name = $plan->getName();
        $entityManager->remove($plan);
        $entityManager->flush();

        $this->addFlash('success', sprintf('Membership plan "%s" has been deleted.', $name));

        return $this->redirectToRoute('app_admin_membership_index');
    }
}
