<?php

namespace App\Service;

use App\Entity\MembershipPlan;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Session-backed cart storing only MembershipPlan IDs and quantities.
 * Never store or trust prices from the client/session—always recalculate
 * subtotals and grand totals live from the database.
 */
class CartService
{
    public const CART_KEY = 'gympulse_cart';

    public function __construct(
        private readonly SessionInterface $session,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * @return array<int, array{plan_id: int, qty: int, price: string}>
     */
    public function getCart(): array
    {
        $cart = $this->session->get(self::CART_KEY, []);
        $cart = array_map(function (array $item) {
            return [
                'plan_id' => (int) $item['plan_id'],
                'qty' => (int) ($item['qty'] ?? 1),
                'price' => (string) ($item['price'] ?? '0.00'),
            ];
        }, $cart);

        return $cart;
    }

    /**
     * Add or update an item in the cart.
     */
    public function add(int $planId, int $qty = 1): void
    {
        $cart = $this->getCart();
        $plan = $this->em->find(MembershipPlan::class, $planId);

        if (null === $plan) {
            return;
        }

        $price = (string) $plan->getPrice();

        if (isset($cart[$planId])) {
            $cart[$planId]['qty'] += $qty;
        } else {
            $cart[$planId] = [
                'plan_id' => $planId,
                'qty' => max(1, $qty),
                'price' => $price,
            ];
        }

        $this->session->set(self::CART_KEY, $cart);
    }

    /**
     * Update the quantity of an existing cart item.
     */
    public function updateQuantity(int $planId, int $qty): void
    {
        $cart = $this->getCart();

        if (!isset($cart[$planId])) {
            return;
        }

        $cart[$planId]['qty'] = max(1, $qty);
        $this->session->set(self::CART_KEY, $cart);
    }

    /**
     * Remove a specific item from the cart.
     */
    public function remove(int $planId): void
    {
        $cart = $this->getCart();

        unset($cart[$planId]);
        $this->session->set(self::CART_KEY, $cart);
    }

    /**
     * Clear all items from the cart.
     */
    public function clear(): void
    {
        $this->session->remove(self::CART_KEY);
    }

    /**
     * Get cart item count for the navbar badge.
     */
    public function getItemCount(): int
    {
        $cart = $this->getCart();

        return array_sum(array_column($cart, 'qty'));
    }

    /**
     * Get detailed items with database-level final prices.
     *
     * @return array<int, array{plan: MembershipPlan, qty: int, unit_price: string, subtotal: string}>
     */
    public function getDetailedItems(): array
    {
        $cart = $this->getCart();

        $items = [];
        foreach ($cart as $itemId => $itemData) {
            $plan = $this->em->find(MembershipPlan::class, $itemData['plan_id']);

            if (null === $plan) {
                $items[$itemId] = [
                    'plan' => null,
                    'qty' => $itemData['qty'],
                    'unit_price' => $itemData['price'],
                    'subtotal' => '0.00',
                ];
                continue;
            }

            $subtotal = (string) bcmul($plan->getPrice(), $itemData['qty'], 2);
            $items[$itemId] = [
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
     *
     * @return string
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
