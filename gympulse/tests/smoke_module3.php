<?php

/**
 * Module 3 functional smoke test (Membership catalog, cart/checkout, subscriptions & admin CRUDs).
 * Run:  php tests/smoke_module3.php
 * Uses the "test" environment (gympulse_test database).
 */

use App\Entity\MembershipPlan;
use App\Entity\Subscription;
use App\Entity\User;
use App\Enum\SubscriptionStatus;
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
    $kernel->boot();
    $client = new KernelBrowser($kernel);
    $client->disableReboot();

    return $client;
}

function getEm(KernelBrowser $client): EntityManagerInterface
{
    return $client->getContainer()->get('doctrine')->getManager();
}

/**
 * Fetches a CSRF token from a rendered page for the first form matching an action.
 */
function tokenFromForm(KernelBrowser $client, string $pageUrl, string $formAction): string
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
$em = getEm($client);

/** @var MembershipPlan|null $firstPlan */
$firstPlan = $em->getRepository(MembershipPlan::class)->findOneBy([], ['id' => 'ASC']);

check('Seeded membership plan available', $firstPlan instanceof MembershipPlan);

$client->request('GET', '/memberships');
check('GET /memberships returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
check('Catalog lists a seeded plan', $firstPlan && str_contains($client->getResponse()->getContent(), (string) $firstPlan->getName()));

if ($firstPlan) {
    $keyword = substr((string) $firstPlan->getName(), 0, 3);
    $client->request('GET', '/memberships?q=' . urlencode($keyword));
    check('Keyword filter returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
    check('Keyword filter keeps matching plan', str_contains($client->getResponse()->getContent(), (string) $firstPlan->getName()));

    $client->request('GET', '/memberships?max_price=9999');
    check('Max price filter returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());

    $client->request('GET', '/memberships/' . $firstPlan->getId());
    check('Anonymous membership detail returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
    check('Detail shows plan name', str_contains($client->getResponse()->getContent(), (string) $firstPlan->getName()));
}

// ------------------------------------------------------------------
echo "\n[2] Anonymous cart add/update/remove/clear & server-side totals\n";

if ($firstPlan) {
    $planId = $firstPlan->getId();
    $planPrice = (string) $firstPlan->getPrice();

    $client->request('GET', '/cart');
    check('GET /cart returns 200 for anonymous', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
    check('Empty cart shows cart message', str_contains($client->getResponse()->getContent(), 'Your cart is empty'));

    // Add via the catalog detail form (CSRF-protected)
    $addToken = tokenFromForm($client, '/memberships/' . $planId, '/cart/add/' . $planId);
    $client->request('POST', '/cart/add/' . $planId, ['_token' => $addToken]);
    check('POST /cart/add redirects', 302 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());

    $client->request('GET', '/cart');
    check('Cart shows plan name', str_contains($client->getResponse()->getContent(), $firstPlan->getName()));
    check('Cart shows unit price', str_contains($client->getResponse()->getContent(), $planPrice));

    // Update quantity to 3
    $updateToken = tokenFromForm($client, '/cart', '/cart/update/' . $planId);
    $client->request('POST', '/cart/update/' . $planId, [
        '_token' => $updateToken,
        'qty' => 3,
    ]);
    check('POST /cart/update redirects', 302 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());

    $client->request('GET', '/cart');
    $expectedSubtotal = bcmul($planPrice, '3', 2);
    check('Cart shows updated quantity 3', str_contains($client->getResponse()->getContent(), 'value="3"'));
    check('Cart shows server-calculated subtotal', str_contains($client->getResponse()->getContent(), $expectedSubtotal . ' TND'));

    // Remove via CSRF-protected form
    $removeToken = tokenFromForm($client, '/cart', '/cart/remove/' . $planId);
    $client->request('POST', '/cart/remove/' . $planId, ['_token' => $removeToken]);
    check('POST /cart/remove redirects', 302 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());

    $client->request('GET', '/cart');
    check('Cart empty after remove', str_contains($client->getResponse()->getContent(), 'Your cart is empty'));

    // Add again then clear
    $client->request('POST', '/cart/add/' . $planId, ['_token' => $addToken]);
    $clearToken = tokenFromForm($client, '/cart', '/cart/clear');
    $client->request('POST', '/cart/clear', ['_token' => $clearToken]);
    check('POST /cart/clear redirects', 302 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
    $client->request('GET', '/cart');
    check('Cart empty after clear', str_contains($client->getResponse()->getContent(), 'Your cart is empty'));

    // CSRF failure on cart update (anonymous denial redirects to login)
    $client->request('POST', '/cart/update/' . $planId, ['_token' => 'bogus', 'qty' => 2]);
    check('Cart update with invalid CSRF is denied', 302 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
}

// ------------------------------------------------------------------
echo "\n[3] Checkout requires login, creates active Subscription & clears cart\n";

$trashUser = null;
$trashUserId = null;

if ($firstPlan) {
    $planId = $firstPlan->getId();
    $planPrice = (string) $firstPlan->getPrice();

    $trashUser = new User();
    $trashUser->setName('M3 Trash User ' . $suffix);
    $trashUser->setEmail('m3_trash_' . $suffix . '@example.com');
    $trashUser->setPassword('not-used-for-login');
    $trashUser->setRoles(['ROLE_USER']);
    $trashUser->setIsActive(true);
    $em->persist($trashUser);
    $em->flush();
    $trashUserId = $trashUser->getId();

    // Anonymous checkout is blocked by security (redirect to login)
    $client->request('POST', '/cart/checkout');
    check('Anonymous checkout redirects to login', 302 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());

    // Authenticate as the throwaway user
    $trashUser = $em->getRepository(User::class)->find($trashUserId);
    $client->loginUser($trashUser);

    // Add plan to cart, then checkout
    $addToken = tokenFromForm($client, '/memberships/' . $planId, '/cart/add/' . $planId);
    $client->request('POST', '/cart/add/' . $planId, ['_token' => $addToken]);
    check('Authenticated add to cart redirects', 302 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());

    $checkoutToken = tokenFromForm($client, '/cart', '/cart/checkout');
    $client->request('POST', '/cart/checkout', ['_token' => $checkoutToken]);
    check('POST /cart/checkout redirects', 302 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
    check('Checkout redirects to my subscriptions', str_contains((string) $client->getResponse()->headers->get('Location'), '/my-subscriptions'));

    $em->clear();
    $subs = $em->getRepository(Subscription::class)->findBy(['user' => $trashUserId]);
    check('Subscription created for user', count($subs) > 0, 'found ' . count($subs));
    check('Subscription is active', ($subs[0] ?? null)?->getStatus() === SubscriptionStatus::ACTIVE);
    check('Subscription total matches plan price', ($subs[0] ?? null)?->getTotalPrice() === $planPrice);
    check('Subscription end date is after start date', $subs && $subs[0]->getEndDate() > $subs[0]->getStartDate());

    $client->request('GET', '/cart');
    check('Cart is empty after checkout', str_contains($client->getResponse()->getContent(), 'Your cart is empty'));
}

// ------------------------------------------------------------------
echo "\n[4] /my-subscriptions lists only the current user's subscriptions\n";

$otherUser = null;
$otherPlan = null;
$otherSub = null;

if ($firstPlan && $trashUserId) {
    $em->clear();
    $trashUser = $em->getRepository(User::class)->find($trashUserId);

    $client->request('GET', '/my-subscriptions');
    check('GET /my-subscriptions returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
    check('My subscriptions shows owned plan', str_contains($client->getResponse()->getContent(), (string) $firstPlan->getName()));

    // Create another user + plan + subscription to prove isolation
    $otherUser = new User();
    $otherUser->setName('M3 Other User ' . $suffix);
    $otherUser->setEmail('m3_other_' . $suffix . '@example.com');
    $otherUser->setPassword('not-used-for-login');
    $otherUser->setRoles(['ROLE_USER']);
    $otherUser->setIsActive(true);
    $em->persist($otherUser);

    $otherPlan = new MembershipPlan();
    $otherPlan->setName('M3 Other Plan ' . $suffix);
    $otherPlan->setDescription('Isolation test plan');
    $otherPlan->setPrice('55.00');
    $otherPlan->setDurationDays(15);
    $otherPlan->setIsActive(true);
    $em->persist($otherPlan);
    $em->flush();

    $otherSub = new Subscription();
    $otherSub->setUser($otherUser);
    $otherSub->setMembershipPlan($otherPlan);
    $otherSub->setStartDate(new \DateTimeImmutable());
    $otherSub->setEndDate((new \DateTimeImmutable())->modify('+15 days'));
    $otherSub->setTotalPrice('55.00');
    $otherSub->setStatus(SubscriptionStatus::ACTIVE);
    $em->persist($otherSub);
    $em->flush();

    $otherSubId = $otherSub->getId();
    $otherPlanId = $otherPlan->getId();
    $otherUserId = $otherUser->getId();

    $em->clear();
    // Re-login (fresh entity) then check isolation
    $trashUser = $em->getRepository(User::class)->find($trashUserId);
    $client->loginUser($trashUser);
    $client->request('GET', '/my-subscriptions');
    check('My subscriptions does NOT show other user plan', !str_contains($client->getResponse()->getContent(), 'M3 Other Plan ' . $suffix));

    // Status filter keeps the active subscription
    $client->request('GET', '/my-subscriptions?status=active');
    check('My subscriptions status filter returns 200', 200 === $client->getResponse()->getStatusCode());
    check('Status filter keeps active plan', str_contains($client->getResponse()->getContent(), (string) $firstPlan->getName()));

    // ----------------------------------------------------------
    echo "\n[5] IDOR on cancel returns 403\n";

    $trashUser = $em->getRepository(User::class)->find($trashUserId);
    $client->loginUser($trashUser);
    $client->request('POST', '/my-subscriptions/' . $otherSubId . '/cancel', ['_token' => 'irrelevant']);
    check('IDOR cancel on another user subscription returns 403', 403 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());

    $em->clear();
    check('Other user subscription still active', $em->getRepository(Subscription::class)->find($otherSubId)?->getStatus() === SubscriptionStatus::ACTIVE);

    // ----------------------------------------------------------
    echo "\n[6] Cancel CSRF + ownership flow\n";

    $em->clear();
    $trashSubs = $em->getRepository(Subscription::class)->findBy(['user' => $trashUserId]);
    $ownSubId = $trashSubs[0]->getId();

    $trashUser = $em->getRepository(User::class)->find($trashUserId);
    $client->loginUser($trashUser);

    // Invalid CSRF token on own subscription -> 403
    $client->request('POST', '/my-subscriptions/' . $ownSubId . '/cancel', ['_token' => 'bogus-token']);
    check('Cancel with invalid CSRF returns 403', 403 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());

    // Valid CSRF token -> redirect + status cancelled
    $cancelToken = tokenFromForm($client, '/my-subscriptions', '/my-subscriptions/' . $ownSubId . '/cancel');
    $client->request('POST', '/my-subscriptions/' . $ownSubId . '/cancel', ['_token' => $cancelToken]);
    check('Valid cancel redirects', 302 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());

    $em->clear();
    check('Own subscription status is cancelled', $em->getRepository(Subscription::class)->find($ownSubId)?->getStatus() === SubscriptionStatus::CANCELLED);
}

// ------------------------------------------------------------------
echo "\n[7] Admin membership plan CRUD (ROLE_ADMIN vs ROLE_USER)\n";

// ROLE_USER is blocked
$userClient = newClient();
loginUserByEmail($userClient, 'khaled@example.com');
$userClient->request('GET', '/admin/memberships');
check('ROLE_USER GET /admin/memberships returns 403', 403 === $userClient->getResponse()->getStatusCode(), 'got ' . $userClient->getResponse()->getStatusCode());

$admin = newClient();
loginUserByEmail($admin, 'admin@gympulse.com');
$em = getEm($admin);

$admin->request('GET', '/admin/memberships');
check('GET /admin/memberships returns 200 for admin', 200 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

$admin->request('GET', '/admin/memberships/new');
check('GET /admin/memberships/new returns 200', 200 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

$newPlanName = 'M3 Smoke Plan ' . $suffix;
$crawler = $admin->request('GET', '/admin/memberships/new');
$form = $crawler->selectButton('Create plan')->form();
$form['membership_plan[name]'] = $newPlanName;
$form['membership_plan[description]'] = 'Smoke test plan.';
$form['membership_plan[price]'] = '99.00';
$form['membership_plan[durationDays]'] = '30';
$form['membership_plan[features]'] = "Feature A\nFeature B";
$form['membership_plan[isActive]'] = true;
$admin->submit($form);
check('Admin plan creation redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

$em->clear();
$newPlan = $em->getRepository(MembershipPlan::class)->findOneBy(['name' => $newPlanName]);
check('Membership plan persisted', $newPlan instanceof MembershipPlan);
check('Membership plan price persisted correctly', '99.00' === $newPlan?->getPrice(), 'got ' . $newPlan?->getPrice());
$newPlanId = $newPlan?->getId();

if ($newPlanId) {
    // Edit
    $crawler = $admin->request('GET', '/admin/memberships/' . $newPlanId . '/edit');
    check('GET /admin/memberships/{id}/edit returns 200', 200 === $admin->getResponse()->getStatusCode());
    $form = $crawler->selectButton('Save changes')->form();
    $form['membership_plan[price]'] = '149.00';
    $admin->submit($form);
    check('Admin plan edit redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

    $em->clear();
    $reloaded = $em->getRepository(MembershipPlan::class)->find($newPlanId);
    check('Membership plan price updated', '149.00' === $reloaded?->getPrice(), 'got ' . $reloaded?->getPrice());

    // Delete without CSRF -> 403
    $admin->request('POST', '/admin/memberships/' . $newPlanId . '/delete', []);
    check('Plan delete without CSRF returns 403', 403 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

    // Safe delete: attach a subscription so delete is blocked
    $em->clear();
    $reloadedPlan = $em->getRepository(MembershipPlan::class)->find($newPlanId);
    $holder = $em->getRepository(User::class)->findOneBy(['email' => 'khaled@example.com']);
    $blockingSub = new Subscription();
    $blockingSub->setUser($holder);
    $blockingSub->setMembershipPlan($reloadedPlan);
    $blockingSub->setStartDate(new \DateTimeImmutable());
    $blockingSub->setEndDate((new \DateTimeImmutable())->modify('+30 days'));
    $blockingSub->setTotalPrice('149.00');
    $blockingSub->setStatus(SubscriptionStatus::ACTIVE);
    $em->persist($blockingSub);
    $em->flush();
    $blockingSubId = $blockingSub->getId();

    $deleteToken = tokenFromForm($admin, '/admin/memberships', '/admin/memberships/' . $newPlanId . '/delete');
    $admin->request('POST', '/admin/memberships/' . $newPlanId . '/delete', ['_token' => $deleteToken]);
    check('Safe delete with subscription redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

    $admin->request('GET', '/admin/memberships/' . $newPlanId);
    check('Safe delete warning is shown', str_contains($admin->getResponse()->getContent(), 'Cannot delete'));
    $em->clear();
    check('Plan with subscription still exists', $em->getRepository(MembershipPlan::class)->find($newPlanId) instanceof MembershipPlan);

    // Remove the blocking subscription, then delete the plan
    $em->clear();
    $blockingSub = $em->getRepository(Subscription::class)->find($blockingSubId);
    if ($blockingSub) {
        $em->remove($blockingSub);
        $em->flush();
    }

    $deleteToken = tokenFromForm($admin, '/admin/memberships', '/admin/memberships/' . $newPlanId . '/delete');
    $admin->request('POST', '/admin/memberships/' . $newPlanId . '/delete', ['_token' => $deleteToken]);
    check('Admin plan delete succeeds when free', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());
    $em->clear();
    check('Membership plan deleted', null === $em->getRepository(MembershipPlan::class)->find($newPlanId));
}

// ------------------------------------------------------------------
echo "\n[8] Admin subscription CRUD (ROLE_ADMIN vs ROLE_USER)\n";

$userClient = newClient();
loginUserByEmail($userClient, 'khaled@example.com');
$userClient->request('GET', '/admin/subscriptions');
check('ROLE_USER GET /admin/subscriptions returns 403', 403 === $userClient->getResponse()->getStatusCode(), 'got ' . $userClient->getResponse()->getStatusCode());

$admin = newClient();
loginUserByEmail($admin, 'admin@gympulse.com');
$em = getEm($admin);

$admin->request('GET', '/admin/subscriptions');
check('GET /admin/subscriptions returns 200 for admin', 200 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

$admin->request('GET', '/admin/subscriptions/new');
check('GET /admin/subscriptions/new returns 200', 200 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

$em->clear();
$fixturePlan = $em->getRepository(MembershipPlan::class)->findOneBy([], ['id' => 'ASC']);
$fixtureUser = $em->getRepository(User::class)->findOneBy(['email' => 'khaled@example.com']);

$crawler = $admin->request('GET', '/admin/subscriptions/new');
$form = $crawler->selectButton('Create subscription')->form();
$form['subscription[user]'] = $fixtureUser->getId();
$form['subscription[membershipPlan]'] = $fixturePlan->getId();
$form['subscription[startDate]'] = (new \DateTimeImmutable())->format('Y-m-d\TH:i');
$form['subscription[endDate]'] = (new \DateTimeImmutable())->modify('+30 days')->format('Y-m-d\TH:i');
$form['subscription[totalPrice]'] = $fixturePlan->getPrice();
$form['subscription[status]'] = SubscriptionStatus::ACTIVE->value;
$admin->submit($form);
check('Admin subscription creation redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

$em->clear();
/** @var Subscription|null $createdSub */
$createdSub = $em->getRepository(Subscription::class)->findOneBy(
    ['user' => $fixtureUser->getId(), 'membershipPlan' => $fixturePlan->getId()],
    ['id' => 'DESC']
);
check('Subscription persisted via admin form', $createdSub instanceof Subscription);
check('Admin-created subscription total price from plan', $createdSub && $createdSub->getTotalPrice() === $fixturePlan->getPrice());
$createdSubId = $createdSub?->getId();

if ($createdSubId) {
    $admin->request('GET', '/admin/subscriptions/' . $createdSubId);
    check('GET /admin/subscriptions/{id} returns 200', 200 === $admin->getResponse()->getStatusCode());

    $crawler = $admin->request('GET', '/admin/subscriptions/' . $createdSubId . '/edit');
    check('GET /admin/subscriptions/{id}/edit returns 200', 200 === $admin->getResponse()->getStatusCode());
    $form = $crawler->selectButton('Save changes')->form();
    $form['subscription[status]'] = SubscriptionStatus::EXPIRED->value;
    $admin->submit($form);
    check('Admin subscription edit redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

    $em->clear();
    check('Admin subscription status updated', $em->getRepository(Subscription::class)->find($createdSubId)?->getStatus() === SubscriptionStatus::EXPIRED);

    $admin->request('POST', '/admin/subscriptions/' . $createdSubId . '/delete', []);
    check('Subscription delete without CSRF returns 403', 403 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

    $deleteToken = tokenFromForm($admin, '/admin/subscriptions', '/admin/subscriptions/' . $createdSubId . '/delete');
    $admin->request('POST', '/admin/subscriptions/' . $createdSubId . '/delete', ['_token' => $deleteToken]);
    check('Admin subscription delete redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

    $em->clear();
    check('Subscription deleted', null === $em->getRepository(Subscription::class)->find($createdSubId));
}

// ------------------------------------------------------------------
echo "\n[9] Cleanup test records\n";

$em->clear();

// Delete subscriptions owned by throwaway users or the isolation plan
if (isset($trashUserId)) {
    foreach ($em->getRepository(Subscription::class)->findBy(['user' => $trashUserId]) as $s) {
        $em->remove($s);
    }
}
if (isset($otherSubId)) {
    $s = $em->getRepository(Subscription::class)->find($otherSubId);
    if ($s) {
        $em->remove($s);
    }
}
if (isset($otherPlanId)) {
    $p = $em->getRepository(MembershipPlan::class)->find($otherPlanId);
    if ($p) {
        $em->remove($p);
    }
}
$em->flush();

if (isset($otherUserId)) {
    $u = $em->getRepository(User::class)->find($otherUserId);
    if ($u) {
        $em->remove($u);
    }
}
if (isset($trashUserId)) {
    $u = $em->getRepository(User::class)->find($trashUserId);
    if ($u) {
        $em->remove($u);
    }
}
$em->flush();

check('Throwaway users removed', (!isset($trashUserId) || null === $em->getRepository(User::class)->find($trashUserId))
    && (!isset($otherUserId) || null === $em->getRepository(User::class)->find($otherUserId)));

echo "\n=== RESULT: {$pass} passed, {$fail} failed ===\n";
exit($fail === 0 ? 0 : 1);

/**
 * Authenticates a client as a seeded user looked up by email.
 */
function loginUserByEmail(KernelBrowser $client, string $email): void
{
    $em = getEm($client);
    $user = $em->getRepository(User::class)->findOneBy(['email' => $email]);
    if (!$user instanceof User) {
        throw new RuntimeException("User {$email} not found");
    }
    $client->loginUser($user);
}
