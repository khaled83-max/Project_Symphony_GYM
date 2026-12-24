<?php

namespace App\Service;

use App\Entity\MembershipPlan;
use App\Entity\Subscription;
use App\Entity\User;
use App\Exception\SubscriptionException;
use App\Repository\MembershipPlanRepository;
use App\Repository\SubscriptionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\UnitOfWork;

class SubscriptionService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SubscriptionRepository $subscriptionRepository,
        private readonly MembershipPlanRepository $membershipPlanRepository,
    ) {
    }

    /**
     * Checkout using items from the session-based cart.
     *
     * @param User $user
     * @param array<int, array{plan_id: int, qty: int, price: string}> $cartItems
     * @return array<int, Subscription> Created subscriptions
     *
     * @throws SubscriptionException if cart is empty, user is disabled, any plan is missing or inactive, or calculation fails
     */
    public function checkout(User $user, array $cartItems): array
    {
        if (empty($cartItems)) {
            throw new SubscriptionException('Cannot checkout with an empty cart.');
        }

        if (!$user->isActive()) {
            throw new SubscriptionException('Your account is disabled. Please contact support.');
        }

        $em = $this->em;
        $userIdxCounter = 0;
        $subscriptions = [];

        foreach ($cartItems as $item) {
            $planRepo = $this->membershipPlanRepository;
            $plan = $planRepo->find($item['plan_id']);

            if (null === $plan || !$plan->isActive()) {
                throw new SubscriptionException(sprintf(
                    'Membership plan #%d is missing or not active and cannot be purchased.',
                    $item['plan_id']
                ));
            }

            if ($item['qty'] < 1 || $item['qty'] > CartService::MAX_QUANTITY) {
                throw new SubscriptionException(sprintf(
                    'Quantity must be between 1 and %d.',
                    CartService::MAX_QUANTITY
                ));
            }

            $startDate = new \DateTimeImmutable();
            $endDate = $startDate->modify(sprintf('+%d days', $plan->getDurationDays()));

            if ($endDate < $startDate) {
                throw new SubscriptionException('Invalid plan duration.');
            }

            $totalPrice = bcmul($plan->getPrice(), $item['qty'], 2);

            $subscription = new Subscription();
            $subscription->setUser($user);
            $subscription->setMembershipPlan($plan);
            $subscription->setStartDate($startDate);
            $subscription->setEndDate($endDate);
            $subscription->setTotalPrice($totalPrice);
            $subscription->setStatus(\App\Enum\SubscriptionStatus::ACTIVE);

            $em->persist($subscription);
            $subscriptions[$userIdxCounter++] = $subscription;
        }

        $em->flush();
        $em->clear();

        return $subscriptions;
    }

    /**
     * Cancel an active subscription by transitioning its status.
     *
     * @throws SubscriptionException if already cancelled/expired
     */
    public function cancel(Subscription $subscription): void
    {
        if ($subscription->getStatus() === \App\Enum\SubscriptionStatus::CANCELLED) {
            throw new SubscriptionException('This subscription has already been cancelled.');
        }

        if ($subscription->getStatus() === \App\Enum\SubscriptionStatus::EXPIRED) {
            throw new SubscriptionException('This subscription has expired; it cannot be cancelled.');
        }

        $subStatus = $subscription->getStatus();
        if ($subStatus !== \App\Enum\SubscriptionStatus::ACTIVE) {
            throw new SubscriptionException(sprintf(
                'Cannot cancel subscription in status "%s".',
                $subStatus->value
            ));
        }

        $subscription->setStatus(\App\Enum\SubscriptionStatus::CANCELLED);
        $subscription->setUpdatedAt(new \DateTimeImmutable());
        $this->em->flush();
    }
}
