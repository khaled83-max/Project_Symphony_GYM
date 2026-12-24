<?php

namespace App\Service;

use App\Entity\MembershipPlan;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Session-backed cart storing only MembershipPlan IDs and quantities.
 * Never store or trust prices from the client/session—always recalculate
 * subtotals and grand totals live from the database.
 *
 * The service is resilient to requests without a session (CLI, tests,
 * stateless sub-requests): it simply behaves as an empty cart instead of
 * throwing a SessionNotFoundException.
 */
class CartService
{
    public const CART_KEY = 'gympulse_cart';
    public const MAX_QUANTITY = 10;

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly EntityManagerInterface $em,
    ) {
    }

    private function getSession(): ?SessionInterface
    {
        $request = $this->requestStack->getMainRequest();

        if (null === $request || !$request->hasSession()) {
            return null;
        }

        return $request->getSession();
    }

    /**
     * @return array<int, array{plan_id: int, qty: int, price: string}>
     */
    public function getCart(): array
    {
        $session = $this->getSession();
        if (null === $session) {
            return [];
        }

        $cart = $session->get(self::CART_KEY, []);
        if (!is_array($cart)) {
            return [];
        }

        return array_map(function (array $item) {
            return [
                'plan_id' => (int) $item['plan_id'],
                'qty' => self::clampQuantity((int) ($item['qty'] ?? 1)),
                'price' => (string) ($item['price'] ?? '0.00'),
            ];
        }, $cart);
    }

    private static function clampQuantity(int $qty): int
    {
        return max(1, min(self::MAX_QUANTITY, $qty));
    }

    /**
     * Add or update an item in the cart.
     *
     * @return bool false when the plan does not exist or is not for sale
     */
    public function add(int $planId, int $qty = 1): bool
    {
        $session = $this->getSession();
        if (null === $session) {
            return false;
        }

        $plan = $this->em->find(MembershipPlan::class, $planId);
        if (null === $plan || !$plan->isActive()) {
            return false;
        }

        $cart = $this->getCart();
        $price = (string) $plan->getPrice();

        if (isset($cart[$planId])) {
            $cart[$planId]['qty'] = self::clampQuantity($cart[$planId]['qty'] + max(1, $qty));
        } else {
            $cart[$planId] = [
                'plan_id' => $planId,
                'qty' => self::clampQuantity($qty),
                'price' => $price,
            ];
        }

        $session->set(self::CART_KEY, $cart);

        return true;
    }

    /**
     * Update the quantity of an existing cart item.
     */
    public function updateQuantity(int $planId, int $qty): void
    {
        $session = $this->getSession();
        if (null === $session) {
            return;
        }

        $cart = $this->getCart();
        if (!isset($cart[$planId])) {
            return;
        }

        $cart[$planId]['qty'] = self::clampQuantity($qty);
        $session->set(self::CART_KEY, $cart);
    }

    /**
     * Remove a specific item from the cart.
     */
    public function remove(int $planId): void
    {
        $session = $this->getSession();
        if (null === $session) {
            return;
        }

        $cart = $this->getCart();
        unset($cart[$planId]);
        $session->set(self::CART_KEY, $cart);
    }

    /**
     * Clear all items from the cart.
     */
    public function clear(): void
    {
        $this->getSession()?->remove(self::CART_KEY);
    }

    /**
     * Get cart item count for the navbar badge.
     */
    public function getItemCount(): int
    {
        $cart = $this->getCart();

        return (int) array_sum(array_column($cart, 'qty'));
    }

    /**
     * Get detailed items with database-level final prices.
     *
     * @return array<int, array{plan_id: int, plan: MembershipPlan|null, qty: int, unit_price: string, subtotal: string}>
     */
    public function getDetailedItems(): array
    {
        $cart = $this->getCart();

        $items = [];
        foreach ($cart as $itemId => $itemData) {
            $plan = $this->em->find(MembershipPlan::class, $itemData['plan_id']);

            if (null === $plan) {
                $items[$itemId] = [
                    'plan_id' => $itemData['plan_id'],
                    'plan' => null,
                    'qty' => $itemData['qty'],
                    'unit_price' => $itemData['price'],
                    'subtotal' => '0.00',
                ];
                continue;
            }

            $subtotal = (string) bcmul($plan->getPrice(), (string) $itemData['qty'], 2);
            $items[$itemId] = [
                'plan_id' => $itemData['plan_id'],
                'plan' => $plan,
                'qty' => $itemData['qty'],
                'unit_price' => $plan->getPrice(),
                'subtotal' => $subtotal,
            ];
        }

        return $items;
    }

    /**
     * Get grand total by summing database-calculated subtotals.
     */
    public function getTotal(): string
    {
        $items = $this->getDetailedItems();

        $total = '0.00';
        foreach ($items as $item) {
            $total = bcadd($total, $item['subtotal'], 2);
        }

        return $total;
    }
}
