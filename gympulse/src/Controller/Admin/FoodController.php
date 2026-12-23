<?php

namespace App\Controller\Admin;

use App\Entity\Food;
use App\Form\FoodType;
use App\Repository\CalorieLogRepository;
use App\Repository\FoodRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/foods', name: 'app_admin_foods_')]
#[IsGranted('ROLE_ADMIN')]
final class FoodController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, FoodRepository $foods): Response
    {
        $filters = [
            'q' => trim($request->query->getString('q')),
            'category' => $request->query->getString('category'),
        ];
        foreach (['minCalories', 'maxCalories'] as $key) {
            $filters[$key] = '' === $request->query->getString($key) ? null : $request->query->getInt($key);
        }

        return $this->render('admin/food/index.html.twig', [
            'foods' => $foods->searchByName($filters['q'], $filters['category'], null, $filters['minCalories'], $filters['maxCalories']),
            'categories' => $foods->findDistinctCategories(),
            'filters' => $filters,
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        return $this->saveFood($request, new Food());
    }

    #[Route('/{id<\d+>}', name: 'show', methods: ['GET'])]
    public function show(#[MapEntity(id: 'id')] Food $food): Response
    {
        return $this->render('admin/food/show.html.twig', ['food' => $food]);
    }

    #[Route('/{id<\d+>}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, #[MapEntity(id: 'id')] Food $food): Response
    {
        return $this->saveFood($request, $food);
    }

    private function saveFood(Request $request, Food $food): Response
    {
        $new = null === $food->getId();
        $form = $this->createForm(FoodType::class, $food)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            if ($new) {
                $this->em->persist($food);
            } else {
                $food->setUpdatedAt(new \DateTimeImmutable());
            }
            $this->em->flush();
            $this->addFlash('success', $new ? 'Food created.' : 'Food updated.');

            return $this->redirectToRoute('app_admin_foods_show', ['id' => $food->getId()]);
        }

        return $this->render($new ? 'admin/food/new.html.twig' : 'admin/food/edit.html.twig', [
            'form' => $form, 'food' => $food,
        ]);
    }

    #[Route('/{id<\d+>}/delete', name: 'delete', methods: ['POST'])]
    public function delete(Request $request, #[MapEntity(id: 'id')] Food $food, CalorieLogRepository $logs): Response
    {
        if (!$this->isCsrfTokenValid('delete_food_'.$food->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $deleted = $this->em->wrapInTransaction(function () use ($food, $logs): bool {
            // Prevent new references between the check and the delete (FK uses SET NULL).
            $this->em->lock($food, LockMode::PESSIMISTIC_WRITE);
            if ($logs->count(['food' => $food]) > 0) {
                return false;
            }
            $this->em->remove($food);

            return true;
        });
        if (!$deleted) {
            $this->addFlash('warning', 'Cannot delete this food because calorie logs still reference it.');

            return $this->redirectToRoute('app_admin_foods_show', ['id' => $food->getId()]);
        }
        $this->addFlash('success', 'Food deleted.');

        return $this->redirectToRoute('app_admin_foods_index');
    }
}
