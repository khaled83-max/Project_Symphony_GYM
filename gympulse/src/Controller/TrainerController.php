<?php

namespace App\Controller;

use App\Entity\Trainer;
use App\Repository\TrainerRepository;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class TrainerController extends AbstractController
{
    #[Route('/trainers', name: 'app_trainers', methods: ['GET'])]
    public function index(Request $request, TrainerRepository $trainerRepository): Response
    {
        $term = $request->query->get('q');
        $specialty = $request->query->get('specialty');

        return $this->render('trainer/index.html.twig', [
            'trainers' => $trainerRepository->searchByTerm($term, $specialty),
            'specialties' => $trainerRepository->findSpecialties(),
            'filters' => [
                'q' => $term,
                'specialty' => $specialty,
            ],
        ]);
    }

    #[Route('/trainers/{id<\d+>}', name: 'app_trainer_show', methods: ['GET'])]
    public function show(#[MapEntity(id: 'id')] Trainer $trainer): Response
    {
        $activities = $trainer->getActivities()->toArray();
        usort($activities, static fn ($a, $b) => strcmp((string) $a->getTitle(), (string) $b->getTitle()));

        return $this->render('trainer/show.html.twig', [
            'trainer' => $trainer,
            'activities' => $activities,
        ]);
    }
}
