<?php

namespace App\Controller;

use App\Entity\Subscription;
use App\Entity\User;
use App\Enum\SubscriptionStatus;
use App\Repository\SubscriptionRepository;
use App\Service\SubscriptionService;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/my-subscriptions')]
#[IsGranted('ROLE_USER')]
class ClientSubscriptionController extends AbstractController
{
    #[Route('', name: 'app_my_subscriptions', methods: ['GET'])]
    public function index(Request $request, SubscriptionRepository $subscriptionRepo): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('You must be logged in to view your subscriptions.');
        }

        $status = $request->query->get('status');

        $subscriptions = $subscriptionRepo->findByUser($user);

        if ($status && in_array($status, ['pending', 'active', 'expired', 'cancelled'], true)) {
            $statusValue = SubscriptionStatus::tryFrom($status);
            if ($statusValue) {
                $subscriptions = array_values(array_filter(
                    $subscriptions,
                    static fn (Subscription $s): bool => $s->getStatus() === $statusValue
                ));
            }
        }

        return $this->render('client_subscription/index.html.twig', [
            'subscriptions' => $subscriptions,
            'filters' => [
                'status' => $status,
            ],
        ]);
    }

    #[Route('/{id<\d+>}/cancel', name: 'app_my_subscriptions_cancel', methods: ['POST'])]
    public function cancel(
        #[MapEntity(id: 'id')] Subscription $subscription,
        Request $request,
        SubscriptionService $service
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('You must be logged in to cancel a subscription.');
        }

        if (!$this->isGranted('CANCEL', $subscription)) {
            throw $this->createAccessDeniedException('You cannot cancel this subscription.');
        }

        if (!$this->isCsrfTokenValid('cancel_subscription_' . $subscription->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        try {
            $service->cancel($subscription);

            $this->addFlash('success', sprintf('Subscription "%s" has been cancelled.', $subscription->getMembershipPlan()?->getName()));
        } catch (\App\Exception\SubscriptionException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_my_subscriptions');
    }
}
