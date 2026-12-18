<?php

namespace App\Controller;

use App\Entity\MembershipPlan;
use App\Repository\MembershipPlanRepository;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/memberships')]
class MembershipCatalogController extends AbstractController
{
    #[Route('', name: 'app_memberships', methods: ['GET'])]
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

    #[Route('/{id<\d+>}', name: 'app_membership_show', methods: ['GET'])]
    public function show(#[MapEntity(id: 'id')] MembershipPlan $plan): Response
    {
        return $this->render('membership/show.html.twig', [
            'plan' => $plan,
        ]);
    }
}
