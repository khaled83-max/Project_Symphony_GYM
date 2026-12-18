<?php

namespace App\Twig;

use App\Service\CartService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Exposes the session cart item count to Twig without requiring the
 * template to reach into the private service container.
 *
 * The function never throws: if there is no active session (CLI, tests,
 * stateless requests) it returns 0 so the navbar badge renders safely.
 */
class CartExtension extends AbstractExtension
{
    public function __construct(private readonly CartService $cartService)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('cart_item_count', [$this, 'getItemCount']),
        ];
    }

    public function getItemCount(): int
    {
        try {
            return $this->cartService->getItemCount();
        } catch (\Throwable) {
            return 0;
        }
    }
}
