<?php

namespace App\Controller;

use App\Entity\MembershipPlan;
use App\Repository\MembershipPlanRepository;
use App\Repository\UserRepository;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/memberships', name: 'app_memberships', methods: ['GET'])]
class MembershipCatalogController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, MembershipPlanRepository $planRepository): Response
    {
        $term = $request->query->get('q');
        $price = $request->query->get('max_price');
        $active = $request->query->getBoolean('active', true);

        $plans = $planRepository->searchFront($term, $price ? (float) $price : null);
        if ($active) {
            $plans = array_filter($plans, fn ($p) => $p->isActive());
        }

        return $this->render('membership/index.html.twig', [
            'plans' => $plans,
            'filters' => [
                'q' => $term,
                'max_price' => $price,
                'active' => $active,
            ],
        ]);
    }

    #[Route('/{id}', name: 'app_membership_show', methods: ['GET'])]
    #[IsGranted('VIEW', subject: 'plan')]
    public function show(
        #[MapEntity(id: 'id')] MembershipPlan $plan,
        UserRepository $userRepository
    ): Response {
        return $this->render('membership/show.html.twig', [
            'plan' => $plan,
            'users' => $userRepository->searchByTerm(null),
        ]);
    }
}
