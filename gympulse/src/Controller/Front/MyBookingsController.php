<?php

namespace App\Controller\Front;

use App\Entity\User;
use App\Enum\BookingStatus;
use App\Repository\BookingRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class MyBookingsController extends AbstractController
{
    #[Route('/my-bookings', name: 'app_my_bookings', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(Request $request, BookingRepository $bookingRepository): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $statusParam = (string) $request->query->get('status', 'all');
        $status = $statusParam !== 'all' ? BookingStatus::tryFrom($statusParam) : null;

        return $this->render('front/my_bookings.html.twig', [
            'bookings' => $bookingRepository->findByUserFiltered($user, $status),
            'selectedStatus' => $status ? $status->value : 'all',
        ]);
    }
}
