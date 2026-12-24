<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\CartService;
use App\Service\SubscriptionService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/cart')]
class CartController extends AbstractController
{
    #[Route('', name: 'app_cart_index', methods: ['GET'])]
    public function index(CartService $cartService): Response
    {
        $items = $cartService->getDetailedItems();
        $total = $cartService->getTotal();
        $itemCount = $cartService->getItemCount();

        return $this->render('cart/index.html.twig', [
            'items' => $items,
            'total' => $total,
            'itemCount' => $itemCount,
        ]);
    }

    #[Route('/add/{id<\d+>}', name: 'app_cart_add', methods: ['POST'])]
    public function add(Request $request, int $id, CartService $cartService): Response
    {
        if (!$this->isCsrfTokenValid('cart_add_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        if ($cartService->add($id)) {
            $this->addFlash('success', 'Item added to cart.');
        } else {
            $this->addFlash('danger', 'This membership plan is not available.');
        }

        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/update/{id<\d+>}', name: 'app_cart_update', methods: ['POST'])]
    public function update(Request $request, int $id, CartService $cartService): Response
    {
        if (!$this->isCsrfTokenValid('cart_update_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        // CartService clamps the value to 1..MAX_QUANTITY.
        $cartService->updateQuantity($id, (int) $request->request->get('qty', 1));

        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/remove/{id<\d+>}', name: 'app_cart_remove', methods: ['POST'])]
    public function remove(Request $request, int $id, CartService $cartService): Response
    {
        if (!$this->isCsrfTokenValid('cart_remove_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $cartService->remove($id);

        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/clear', name: 'app_cart_clear', methods: ['POST'])]
    public function clear(Request $request, CartService $cartService): Response
    {
        if (!$this->isCsrfTokenValid('cart_clear', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $cartService->clear();

        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/checkout', name: 'app_cart_checkout', methods: ['POST'])]
    public function checkout(Request $request, CartService $cartService, SubscriptionService $subscriptionService): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('You must be logged in to checkout.');
        }

        if (!$this->isCsrfTokenValid('cart_checkout', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $cart = $cartService->getCart();

        if (empty($cart)) {
            $this->addFlash('danger', 'Your cart is empty.');

            return $this->redirectToRoute('app_memberships');
        }

        try {
            $subscriptions = $subscriptionService->checkout($user, $cart);
            $cartService->clear();

            $this->addFlash('success', sprintf(
                'Successfully purchased %d membership plan(s).',
                count($subscriptions)
            ));

            return $this->redirectToRoute('app_my_subscriptions');

        } catch (\App\Exception\SubscriptionException $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirectToRoute('app_cart_index');
        }
    }
}
