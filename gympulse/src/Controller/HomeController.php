<?php

namespace App\Controller;

use App\Repository\ActivityRepository;
use App\Repository\TrainerRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(ActivityRepository $activityRepository, TrainerRepository $trainerRepository): Response
    {
        return $this->render('home/index.html.twig', [
            'featuredActivities' => $activityRepository->findBy([], ['createdAt' => 'DESC'], 3),
            'featuredTrainers' => $trainerRepository->findBy([], ['fullName' => 'ASC'], 4),
        ]);
    }
}
