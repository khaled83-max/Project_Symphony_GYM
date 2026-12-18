<?php

/**
 * Module 3 functional smoke test (Membership catalog, cart/checkout, subscriptions & admin CRUDs).
 * Run:  php tests/smoke_module3.php
 * Uses the "test" environment (gympulse_test database).
 */

use App\Entity\MembershipPlan;
use App\Entity\Subscription;
use App\Entity\User;
use App\Kernel;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

require __DIR__ . '/../vendor/autoload.php';

(new Symfony\Component\Dotenv\Dotenv())->bootEnv(__DIR__ . '/../.env');

$pass = 0;
$fail = 0;

function check(string $label, bool $condition, string $detail = ''): void
{
    global $pass, $fail;
    if ($condition) {
        $pass++;
        echo "  [PASS] {$label}\n";
    } else {
        $fail++;
        echo "  [FAIL] {$label}" . ($detail ? " — {$detail}" : '') . "\n";
    }
}

function newClient(): KernelBrowser
{
    $kernel = new Kernel('test', true);
    $client = new KernelBrowser($kernel);
    $client->disableReboot();

    return $client;
}

function getEm(KernelBrowser $client): EntityManagerInterface
{
    return $client->getContainer()->get('doctrine')->getManager();
}

function login(KernelBrowser $client, string $email, string $password): void
{
    $crawler = $client->request('GET', '/login');
    $token = $crawler->filter('input[name="_csrf_token"]')->attr('value');
    $client->request('POST', '/login', [
        '_username' => $email,
        '_password' => $password,
        '_csrf_token' => $token,
    ]);
}

/**
 * Reads a CSRF token from a rendered page for a specific form action.
 */
function tokenFromPage(KernelBrowser $client, string $pageUrl, string $formAction): string
{
    $crawler = $client->request('GET', $pageUrl);
    $node = $crawler->filter(sprintf('form[action="%s"] input[name="_token"]', $formAction));

    if (0 === $node->count()) {
        throw new RuntimeException("No CSRF input found for form {$formAction} on {$pageUrl}");
    }

    return $node->first()->attr('value');
}

$suffix = (string) time();

echo "=== MODULE 3 SMOKE TEST ===\n\n";

// ------------------------------------------------------------------
echo "[1] Public front pages & filters\n";
$client = newClient();
$client->request('GET', '/memberships');
$em = getEm($client);

$firstPlan = $em->getRepository(MembershipPlan::class)->findOneBy([], ['id' => 'ASC']);

check('Seeded membership plan available', $firstPlan instanceof MembershipPlan);
check('GET /memberships returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
if ($firstPlan) {
    check('Catalog lists a seeded plan', str_contains($client->getResponse()->getContent(), (string) $firstPlan->getName()));

    // Filter by keyword
    $keyword = substr((string) $firstPlan->getName(), 0, 3);
    $client->request('GET', '/memberships?q=' . urlencode($keyword));
    check('Keyword filter returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
    check('Keyword filter keeps matching plan', str_contains($client->getResponse()->getContent(), (string) $firstPlan->getName()));

    // Filter by max price
    $client->request('GET', '/memberships?max_price=9999');
    check('Max price filter returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());

    // Plan detail
    $client->request('GET', '/memberships/' . $firstPlan->getId());
    check('Membership detail returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
    check('Detail shows plan name', str_contains($client->getResponse()->getContent(), (string) $firstPlan->getName()));
}

// ------------------------------------------------------------------
echo "\n[2] Cart add/update/remove/clear & server-side totals\n";
$client = newClient();
$client->request('GET', '/cart');
$em = getEm($client);

if ($firstPlan instanceof MembershipPlan) {
    $planId = $firstPlan->getId();
    $planPrice = (string) $firstPlan->getPrice();

    check('GET /cart returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
    check('Empty cart shows cart message', str_contains($client->getResponse()->getContent(), 'Your cart is empty'));

    // Add plan to cart
    $client->request('POST', '/cart/add/' . $planId);
    check('POST /cart/add redirects', 302 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());

    $client->request('GET', '/cart');
    check('Cart shows plan name', str_contains($client->getResponse()->getContent(), $firstPlan->getName()));
    check('Cart shows unit price', str_contains($client->getResponse()->getContent(), $planPrice));

    // Update quantity via CSRF-protected form
    $crawler = $client->request('GET', '/cart');
    $updateToken = $crawler->filter(sprintf('form[action="/cart/update/%d"] input[name="_token"]', $planId))->first()->attr('value');
    $client->request('POST', '/cart/update/' . $planId, [
        '_token' => $updateToken,
        'id' => $planId,
        'qty' => 3,
    ]);
    check('POST /cart/update redirects', 302 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());

    $client->request('GET', '/cart');
    check('Cart shows updated quantity 3', str_contains($client->getResponse()->getContent(), '3'));

    // Remove plan
    $crawler = $client->request('GET', '/cart');
    $removeToken = $crawler->filter(sprintf('form[action="/cart/remove/%d"] input[name="_token"]', $planId))->first()->attr('value');
    $client->request('POST', '/cart/remove/' . $planId, [
        '_token' => $removeToken,
        'id' => $planId,
    ]);
    check('POST /cart/remove redirects', 302 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());

    $client->request('GET', '/cart');
    check('Empty cart view (after remove)', str_contains($client->getResponse()->getContent(), 'Your cart is empty'));
}

// ------------------------------------------------------------------
echo "\n[3] Checkout requires ROLE_USER, creates Subscriptions\n";
$trashClient = newClient();

if ($firstPlan instanceof MembershipPlan) {
    // Create a throwaway user
    $em = getEm($trashClient);
    $trashUser = new User();
    $trashUser->setName('M3 Trash User ' . $suffix);
    $trashUser->setEmail('m3_trash_' . $suffix . '@example.com');
    $trashUser->setPassword('not-used');
    $trashUser->setRoles(['ROLE_USER']);
    $trashUser->setIsActive(true);
    $em->persist($trashUser);
    $em->flush();
    $trashUserId = $trashUser->getId();

    // Try checkout without login
    $trashClient->request('POST', '/cart/checkout');
    check('Checkout without auth returns 403', 403 === $trashClient->getResponse()->getStatusCode(), 'got ' . $trashClient->getResponse()->getStatusCode());

    // Login as the trash user
    login($trashClient, $trashUser->getEmail(), 'Password123');

    // Add plan to cart via service
    $cartService = $trashClient->getContainer()->get('App\\Service\\CartService');
    $cartService->add($firstPlan->getId(), 2);

    // Checkout
    $trashClient->request('POST', '/cart/checkout', ['_token' => csrfTokenForCheckout($trashClient)]);
    check('POST /cart/checkout redirects', 302 === $trashClient->getResponse()->getStatusCode(), 'got ' . $trashClient->getResponse()->getStatusCode());

    // Verify subscriptions were created for this user only
    $em->clear();
    $subs = $em->getRepository(Subscription::class)->findBy(['user' => $trashUserId]);
    check('Subscription created for user', count($subs) > 0, 'found ' . count($subs));
    check('Subscription is active', $subs[0]?->getStatus()?->value === 'active');

    // Cart should be empty after checkout
    $trashClient->request('GET', '/cart');
    check('Cart is empty after checkout', str_contains($trashClient->getResponse()->getContent(), 'Your cart is empty'));
}

// ------------------------------------------------------------------
echo "\n[4] My Subscriptions lists only user's subs\n";
if (isset($trashUserId)) {
    $client = newClient();
    login($client, $trashUser->getEmail(), 'Password123');
    $client->request('GET', '/my-subscriptions');
    check('GET /my-subscriptions returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
    check('My subscriptions page shows plan name', str_contains($client->getResponse()->getContent(), $firstPlan->getName()));
}

// ------------------------------------------------------------------
echo "\n[5] IDOR on cancel returns 403\n";
if (isset($trashUserId)) {
    // Create another user and a subscription for them
    $em = getEm(newClient());
    $otherUser = new User();
    $otherUser->setName('M3 Other User ' . $suffix);
    $otherUser->setEmail('m3_other_' . $suffix . '@example.com');
    $otherUser->setPassword('not-used');
    $otherUser->setRoles(['ROLE_USER']);
    $otherUser->setIsActive(true);
    $em->persist($otherUser);
    $em->flush();
    $otherUserId = $otherUser->getId();

    $otherPlan = $em->getRepository(MembershipPlan::class)->findOneBy([], ['id' => 'ASC']);
    $sub = new Subscription();
    $sub->setUser($otherUser);
    $sub->setMembershipPlan($otherPlan);
    $sub->setStartDate(new \DateTimeImmutable());
    $sub->setEndDate((new \DateTimeImmutable())->modify('+30 days'));
    $sub->setTotalPrice('100.00');
    $sub->setStatus(\App\Enum\SubscriptionStatus::ACTIVE);
    $em->persist($sub);
    $em->flush();
    $otherSubId = $sub->getId();
    $em->clear();

    // Try to cancel other user's subscription
    $client = newClient();
    login($client, $trashUser->getEmail(), 'Password123');
    $client->request('POST', '/my-subscriptions/' . $otherSubId . '/cancel', [
        '_token' => 'invalid',
    ]);
    check('IDOR cancel returns 403', 403 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());

    // Cleanup
    $em = getEm(newClient());
    $em->getRepository(Subscription::class)->find($otherSubId) && $em->remove($em->getRepository(Subscription::class)->find($otherSubId));
    $em->flush();
    $em->remove($otherUser);
    $em->flush();
}

// ------------------------------------------------------------------
echo "\n[6] CSRF failure on cancel returns 403\n";
if (isset($trashUserId)) {
    $em = getEm(newClient());
    $subs = $em->getRepository(Subscription::class)->findBy(['user' => $trashUserId]);
    $ownSubId = $subs[0]?->getId();
    $em->clear();

    if ($ownSubId) {
        $client = newClient();
        login($client, $trashUser->getEmail(), 'Password123');
        $client->request('POST', '/my-subscriptions/' . $ownSubId . '/cancel', [
            '_token' => 'invalid-token',
        ]);
        check('Invalid CSRF token on cancel returns 403', 403 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
    }
}

// ------------------------------------------------------------------
echo "\n[7] Admin membership CRUD (ROLE_ADMIN vs ROLE_USER)\n";
$admin = newClient();
login($admin, 'admin@gympulse.com', 'Admin@123');
$em = getEm($admin);

$admin->request('GET', '/admin/memberships');
check('GET /admin/memberships returns 200 for admin', 200 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

// ROLE_USER blocked from admin membership
$userClient = newClient();
login($userClient, 'khaled@example.com', 'Client@123');
$userClient->request('GET', '/admin/memberships');
check('GET /admin/memberships returns 403 for user', 403 === $userClient->getResponse()->getStatusCode(), 'got ' . $userClient->getResponse()->getStatusCode());

// Create a plan via admin
$admin->request('GET', '/admin/memberships/new');
$crawler = $admin->request('GET', '/admin/memberships/new');
$form = $crawler->selectButton('Create plan')->form();
$form['membership_plan[name]'] = 'M3 Smoke Plan ' . $suffix;
$form['membership_plan[price]'] = '99.00';
$form['membership_plan[durationDays]'] = '30';
$form['membership_plan[isActive]'] = true;
$form['membership_plan[description]'] = 'Smoke test plan.';
$admin->submit($form);
check('Admin plan creation redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

$em->clear();
$newPlan = $em->getRepository(MembershipPlan::class)->findOneBy(['name' => 'M3 Smoke Plan ' . $suffix]);
check('Membership plan persisted', $newPlan instanceof MembershipPlan);

// Edit the plan
$admin->request('GET', '/admin/memberships/' . $newPlan->getId() . '/edit');
$crawler = $admin->request('GET', '/admin/memberships/' . $newPlan->getId() . '/edit');
$form = $crawler->selectButton('Save changes')->form();
$form['membership_plan[price]'] = '149.00';
$admin->submit($form);
check('Admin plan edit redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

$em->clear();
$newPlan = $em->getRepository(MembershipPlan::class)->find($newPlan->getId());
check('Membership plan price updated', '149.00' === $newPlan?->getPrice());

// Safe delete: plan with subscriptions cannot be deleted
$token = tokenFromPage($admin, '/admin/memberships', '/admin/memberships/' . $newPlan->getId() . '/delete');
$admin->request('POST', '/admin/memberships/' . $newPlan->getId() . '/delete', ['_token' => $token]);
check('Admin plan delete redirects (safe delete warning)', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());
$admin->request('GET', '/admin/memberships/' . $newPlan->getId());
check('Safe delete warning shown', str_contains($admin->getResponse()->getContent(), 'Cannot delete'));

// Delete without CSRF returns 403
$admin->request('POST', '/admin/memberships/' . $newPlan->getId() . '/delete', []);
check('Plan delete without CSRF returns 403', 403 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

// Delete the plan (no subscriptions yet since we haven't subscribed)
$token = tokenFromPage($admin, '/admin/memberships', '/admin/memberships/' . $newPlan->getId() . '/delete');
$admin->request('POST', '/admin/memberships/' . $newPlan->getId() . '/delete', ['_token' => $token]);
check('Admin plan delete succeeds', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());
$em->clear();
check('Membership plan deleted', null === $em->getRepository(MembershipPlan::class)->find($newPlan->getId()));

// ------------------------------------------------------------------
echo "\n[8] Admin subscription CRUD (ROLE_ADMIN vs ROLE_USER)\n";
$admin = newClient();
login($admin, 'admin@gympulse.com', 'Admin@123');
$em = getEm($admin);

$admin->request('GET', '/admin/subscriptions');
check('GET /admin/subscriptions returns 200 for admin', 200 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

// ROLE_USER blocked from admin subscriptions
$userClient = newClient();
login($userClient, 'khaled@example.com', 'Client@123');
$userClient->request('GET', '/admin/subscriptions');
check('GET /admin/subscriptions returns 403 for user', 403 === $userClient->getResponse()->getStatusCode(), 'got ' . $userClient->getResponse()->getStatusCode());

// Create a subscription via admin
$admin->request('GET', '/admin/subscriptions/new');
$crawler = $admin->request('GET', '/admin/subscriptions/new');
$form = $crawler->selectButton('Create subscription')->form();
$plan = $em->getRepository(MembershipPlan::class)->findOneBy([], ['id' => 'ASC']);
$adminUser = $em->getRepository(User::class)->findOneBy(['email' => 'admin@gympulse.com']);
$form['subscription[user]'] = $adminUser->getId();
$form['subscription[membershipPlan]'] = $plan->getId();
$form['subscription[startDate]'] = (new \DateTimeImmutable())->format('Y-m-d');
$form['subscription[endDate]'] = (new \DateTimeImmutable())->modify('+30 days')->format('Y-m-d');
$form['subscription[totalPrice]'] = $plan->getPrice();
$form['subscription[status]'] = 'active';
$admin->submit($form);
check('Admin subscription creation redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

$em->clear();
$newSub = $em->getRepository(Subscription::class)->findOneBy(['user' => $adminUser->getId()], ['id' => 'DESC']);
check('Subscription persisted', $newSub instanceof Subscription);

// Edit the subscription
$admin->request('GET', '/admin/subscriptions/' . $newSub->getId() . '/edit');
$crawler = $admin->request('GET', '/admin/subscriptions/' . $newSub->getId() . '/edit');
$form = $crawler->selectButton('Save changes')->form();
$form['subscription[status]'] = 'expired';
$admin->submit($form);
check('Admin subscription edit redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

// Delete the subscription
$token = tokenFromPage($admin, '/admin/subscriptions', '/admin/subscriptions/' . $newSub->getId() . '/delete');
$admin->request('POST', '/admin/subscriptions/' . $newSub->getId() . '/delete', ['_token' => $token]);
check('Admin subscription delete redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());
$em->clear();
check('Subscription deleted', null === $em->getRepository(Subscription::class)->find($newSub->getId()));

// ------------------------------------------------------------------
echo "\n=== RESULT: {$pass} passed, {$fail} failed ===\n";
exit($fail === 0 ? 0 : 1);

/**
 * Helper to get a CSRF token for the checkout form.
 */
function csrfTokenForCheckout(KernelBrowser $client): string
{
    $crawler = $client->request('GET', '/cart');
    $node = $crawler->filter('form[action="/cart/checkout"] input[name="_token"]');
    if (0 === $node->count()) {
        return '';
    }

    return $node->first()->attr('value');
}
