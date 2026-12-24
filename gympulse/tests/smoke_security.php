<?php

/**
 * Security regression suite.
 *
 * Run:  php tests/smoke_security.php
 *
 * Uses the "test" environment (gympulse_test database, fixtures loaded). Every row and
 * upload it creates is removed at the end, even when a check throws, and the last
 * section proves it by comparing the database and upload folders with their initial state.
 */

use App\Entity\Activity;
use App\Entity\Booking;
use App\Entity\CalorieLog;
use App\Entity\Food;
use App\Entity\MembershipPlan;
use App\Entity\Schedule;
use App\Entity\Subscription;
use App\Entity\User;
use App\Enum\BookingStatus;
use App\Enum\DayOfWeek;
use App\Enum\MealType;
use App\Enum\SubscriptionStatus;
use App\Exception\BookingException;
use App\Exception\SubscriptionException;
use App\Kernel;
use App\Service\BookingService;
use App\Service\CartService;
use App\Service\SubscriptionService;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Form;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

require __DIR__.'/../vendor/autoload.php';
(new Dotenv())->bootEnv(__DIR__.'/../.env');

const PASSWORD = 'Client@123';

function newClient(string $env = 'test', bool $debug = true): KernelBrowser
{
    $kernel = new Kernel($env, $debug);
    $kernel->boot();
    $client = new KernelBrowser($kernel);
    $client->disableReboot();

    return $client;
}

function em(KernelBrowser $client): EntityManagerInterface
{
    return $client->getContainer()->get('doctrine')->getManager();
}

// Child process of the overbooking race: books one seat, prints the outcome and exits.
if ('--book' === ($argv[1] ?? '')) {
    $em = em(newClient());
    $user = $em->find(User::class, (int) $argv[2]);
    $schedule = $em->find(Schedule::class, (int) $argv[3]);
    while (microtime(true) < (float) $argv[4]) {
        usleep(200);
    }
    try {
        (new BookingService($em))->book($user, $schedule);
        echo 'BOOKED';
    } catch (BookingException) {
        echo 'REFUSED';
    }
    exit(0);
}

// Production requests use native sessions, which cannot start after output was sent.
ob_start();

$pass = 0;
$fail = 0;

function check(string $label, bool $condition, string $detail = ''): void
{
    global $pass, $fail;
    $condition ? $pass++ : $fail++;
    echo $condition ? "  [PASS] {$label}\n" : "  [FAIL] {$label}".('' !== $detail ? " — {$detail}" : '')."\n";
}

function section(string $title): void
{
    echo "\n{$title}\n";
}

function status(KernelBrowser $client): int
{
    return $client->getResponse()->getStatusCode();
}

function login(KernelBrowser $client, string $email, string $password = PASSWORD, array $extra = []): Response
{
    $token = $client->request('GET', '/login')->filter('input[name="_csrf_token"]')->attr('value');
    $client->request('POST', '/login', ['_username' => $email, '_password' => $password, '_csrf_token' => $token] + $extra);

    return $client->getResponse();
}

function member(string $email, string $password = PASSWORD): KernelBrowser
{
    $client = newClient();
    login($client, $email, $password);

    return $client;
}

function token(KernelBrowser $client, string $page, string $action): string
{
    $node = $client->request('GET', $page)->filter(sprintf('form[action="%s"] input[name="_token"]', $action));
    if (0 === $node->count()) {
        throw new RuntimeException("No CSRF token for {$action} on {$page} (HTTP ".status($client).')');
    }

    return (string) $node->first()->attr('value');
}

function formNamed(KernelBrowser $client, string $page, string $name): Form
{
    return $client->request('GET', $page)->filter("form[name=\"{$name}\"]")->form();
}

/** Row checksum of every application table, so changed rows are noticed as well as leftover ones. */
function databaseState(Connection $db): array
{
    $state = [];
    foreach ($db->fetchFirstColumn('SHOW TABLES') as $table) {
        $state[$table] = md5(serialize($db->fetchAllAssociative("SELECT * FROM `{$table}` ORDER BY 1")));
    }

    return $state;
}

function uploadedFiles(): array
{
    $files = glob(dirname(__DIR__).'/public/uploads/*/*') ?: [];
    sort($files);

    return $files;
}

$run = bin2hex(random_bytes(4));
$tmpDir = sys_get_temp_dir().'/gympulse_security_'.$run;
$fs = new Filesystem();
$fs->mkdir($tmpDir);

$main = newClient();
$em = em($main);
$db = $em->getConnection();
$databaseBefore = databaseState($db);
$uploadsBefore = uploadedFiles();
/** @var array<class-string, int[]> $created */
$created = [];

$persist = static function (object $entity) use ($em, &$created): object {
    $em->persist($entity);
    $em->flush();
    $created[$entity::class][] = $entity->getId();

    return $entity;
};

echo "=== SECURITY SMOKE TEST ===\n";

try {
    // Dedicated accounts and records: seeded rows are never modified.
    $hash = password_hash(PASSWORD, \PASSWORD_BCRYPT, ['cost' => 4]);
    $xss = '<script>alert("'.$run.'")</script>';
    $makeUser = static fn (string $name, array $roles = ['ROLE_USER'], string $label = ''): User => $persist(
        (new User())->setName($label ?: ucfirst($name))->setEmail("{$name}.{$run}@security.test")->setRoles($roles)->setPassword($hash)
    );
    $alice = $makeUser('alice');
    $bob = $makeUser('bob', label: $xss);
    $boss = $makeUser('boss', ['ROLE_ADMIN']);

    $template = $em->getRepository(Activity::class)->findOneBy([]);
    $activity = $persist((new Activity())->setTitle("Class {$run} {$xss}")->setDescription($xss)
        ->setCategory($template->getCategory())->setTrainer($template->getTrainer())
        ->setDurationMin(45)->setCaloriesBurn(100)->setMaxSpots(1));
    $slot = $persist((new Schedule())->setActivity($activity)->setDayOfWeek(DayOfWeek::MONDAY)
        ->setStartTime(new DateTimeImmutable('05:00'))->setEndTime(new DateTimeImmutable('05:45'))->setRoom('Lab'));
    $makePlan = static fn (string $name, string $price, bool $active): MembershipPlan => $persist(
        (new MembershipPlan())->setName("{$name} {$run}")->setPrice($price)->setDurationDays(30)->setIsActive($active)
    );
    $plan = $makePlan('Plan', '40.00', true);
    $otherPlan = $makePlan('Other', '75.50', true);
    $retired = $makePlan('Retired', '10.00', false);
    $makeSubscription = static fn (User $user): Subscription => $persist((new Subscription())->setUser($user)
        ->setMembershipPlan($plan)->setStartDate(new DateTimeImmutable('today'))
        ->setEndDate(new DateTimeImmutable('+30 days'))->setTotalPrice('40.00')->setStatus(SubscriptionStatus::ACTIVE));
    $subscription = $makeSubscription($bob);
    $food = $em->getRepository(Food::class)->findOneBy([], ['id' => 'ASC']);
    $makeLog = static fn (User $user): CalorieLog => $persist((new CalorieLog())->setUser($user)->setFood($food)
        ->setFoodName($food->getName())->setCalories(100)->setProteinG('1.00')->setCarbsG('1.00')->setFatG('1.00')
        ->setMealType(MealType::SNACK)->setLoggedDate(new DateTimeImmutable('today')));
    $calorieLog = $makeLog($bob);

    // ------------------------------------------------------------------
    section('[1] Security headers and CSP');
    $client = newClient();
    $crawler = $client->request('GET', '/');
    $headers = $client->getResponse()->headers;
    check('X-Frame-Options is DENY', 'DENY' === $headers->get('X-Frame-Options'));
    check('X-Content-Type-Options is nosniff', 'nosniff' === $headers->get('X-Content-Type-Options'));
    check('Referrer-Policy is strict-origin-when-cross-origin', 'strict-origin-when-cross-origin' === $headers->get('Referrer-Policy'));
    check('Permissions-Policy is set', str_contains((string) $headers->get('Permissions-Policy'), 'camera=()'));
    $csp = (string) $headers->get('Content-Security-Policy');
    foreach (["default-src 'self'", "object-src 'none'", "base-uri 'self'", "form-action 'self'", "frame-ancestors 'none'"] as $directive) {
        check("CSP contains {$directive}", str_contains($csp, $directive));
    }
    preg_match("/script-src ([^;]+)/", $csp, $scriptSrc);
    check('CSP script-src has no unsafe-inline or unsafe-eval', isset($scriptSrc[1]) && !str_contains($scriptSrc[1], 'unsafe'));
    preg_match("/'nonce-([^']+)'/", $csp, $nonce);
    $inline = $crawler->filter('script:not([src])');
    $matching = $inline->reduce(static fn ($node): bool => $node->attr('nonce') === ($nonce[1] ?? null));
    check('Every inline script carries the CSP nonce', isset($nonce[1]) && $inline->count() > 0 && $matching->count() === $inline->count());
    $client->request('GET', '/');
    check('The nonce changes on every request', !str_contains((string) $client->getResponse()->headers->get('Content-Security-Policy'), $nonce[1] ?? '?'));
    check('No HSTS over plain HTTP', !$client->getResponse()->headers->has('Strict-Transport-Security'));
    $client->request('GET', '/', server: ['HTTPS' => 'on']);
    check('HSTS is sent over HTTPS', $client->getResponse()->headers->has('Strict-Transport-Security'));
    $handlers = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__).'/templates', FilesystemIterator::SKIP_DOTS)) as $file) {
        if (preg_match('/\son(submit|click|change|load|error|input)\s*=|\|\s*raw\b|autoescape\s+false/', file_get_contents($file->getPathname()))) {
            $handlers[] = $file->getFilename();
        }
    }
    check('Templates have no inline handlers, |raw or disabled escaping', [] === $handlers, implode(', ', $handlers));

    // ------------------------------------------------------------------
    section('[2] Authentication, sessions and throttling');
    check('Seeded passwords are stored as strong hashes', [] === array_filter(
        $db->fetchFirstColumn('SELECT password FROM users'),
        static fn (string $stored): bool => !in_array(password_get_info($stored)['algoName'], ['bcrypt', 'argon2id', 'argon2i'], true)
    ));
    $client = newClient();
    $cookies = [];
    foreach (login($client, $alice->getEmail(), extra: ['_remember_me' => 'on'])->headers->getCookies() as $cookie) {
        $cookies[$cookie->getName()] = $cookie;
    }
    $remember = $cookies['REMEMBERME'] ?? null;
    check('Remember-me cookie is HttpOnly and SameSite=Lax', $remember?->isHttpOnly() && 'lax' === $remember->getSameSite());
    $options = $client->getContainer()->getParameter('session.storage.options');
    check('Session cookie is HttpOnly, SameSite=Lax and Secure on HTTPS',
        true === ($options['cookie_httponly'] ?? null) && 'lax' === ($options['cookie_samesite'] ?? null) && 'auto' === ($options['cookie_secure'] ?? null));
    $client->request('GET', '/profile');
    check('Active user reaches /profile', 200 === status($client));

    $db->update('users', ['is_active' => 0], ['id' => $alice->getId()]);
    em($client)->clear();
    $client->request('GET', '/profile');
    check('Disabling an account ends its open session', 302 === status($client), 'got '.status($client));
    $client = newClient();
    login($client, $alice->getEmail());
    $client->request('GET', '/profile');
    check('A disabled account cannot log in', 302 === status($client));
    $db->update('users', ['is_active' => 1], ['id' => $alice->getId()]);

    $demoted = $makeUser('demoted', ['ROLE_ADMIN']);
    $client = member($demoted->getEmail());
    $client->request('GET', '/admin');
    $before = status($client);
    $db->update('users', ['roles' => '["ROLE_USER"]'], ['id' => $demoted->getId()]);
    em($client)->clear();
    $client->request('GET', '/admin');
    check('Removing ROLE_ADMIN applies to open sessions', 200 === $before && 200 !== status($client), "{$before} then ".status($client));

    // Documentation-range IP and unknown address, so real accounts are never locked by this check.
    $client = newClient();
    $client->setServerParameter('REMOTE_ADDR', '203.0.113.'.random_int(1, 254));
    for ($i = 0; $i < 6; ++$i) {
        login($client, "nobody.{$run}@security.test", 'wrong');
    }
    $client->request('GET', '/login');
    check('Login is throttled after 5 failures', str_contains($client->getResponse()->getContent(), 'Too many failed login attempts'));

    $client = member($alice->getEmail());
    $form = $client->request('GET', '/profile/edit')->filter('main form')->form();
    $field = $form->getName();
    $form["{$field}[email]"] = $bob->getEmail();
    $client->submit($form);
    check('Taking another member\'s email is rejected', 422 === status($client), 'got '.status($client));
    em($client)->clear();
    $client->request('GET', '/profile');
    check('A rejected profile edit does not corrupt the session', 200 === status($client), 'got '.status($client));

    $client = newClient();
    $values = $client->request('GET', '/register')->filter('main form')->form()->getPhpValues();
    $root = array_key_first($values);
    $values[$root] = array_merge($values[$root], [
        'name' => 'Mallory', 'email' => "mallory.{$run}@security.test", 'agreeTerms' => '1',
        'plainPassword' => ['first' => 'Passw0rd99', 'second' => 'Passw0rd99'], 'roles' => ['ROLE_ADMIN'], 'isActive' => '1',
    ]);
    $client->request('POST', '/register', $values);
    check('Registration rejects injected "roles"', 0 === (int) $db->fetchOne('SELECT COUNT(*) FROM users WHERE email = ?', ["mallory.{$run}@security.test"]));

    // ------------------------------------------------------------------
    section('[3] RBAC on every admin route');
    $adminRoutes = [];
    $postRoutes = [];
    foreach ($main->getContainer()->get('router')->getRouteCollection() as $name => $route) {
        $url = preg_replace('/\{[^}]+\}/', '1', $route->getPath());
        foreach ($route->getMethods() ?: ['GET'] as $method) {
            if (str_starts_with($url, '/admin')) {
                $adminRoutes[] = [$method, $url];
            }
        }
        if (['POST'] === $route->getMethods() && !in_array($name, ['app_logout', 'app_calories_log'], true)) {
            $postRoutes[$name] = $route;
        }
    }
    $sweep = static function (KernelBrowser $client, int $expected, ?string $location = null) use ($adminRoutes): array {
        $client->followRedirects(false);
        $wrong = [];
        foreach ($adminRoutes as [$method, $url]) {
            $client->request($method, $url);
            $response = $client->getResponse();
            if ($expected !== $response->getStatusCode() || ($location && !str_contains((string) $response->headers->get('Location'), $location))) {
                $wrong[] = "{$method} {$url} => ".$response->getStatusCode();
            }
        }

        return $wrong;
    };
    check('Admin routes were discovered', count($adminRoutes) >= 40, (string) count($adminRoutes));
    $wrong = $sweep(newClient(), 302, '/login');
    check('Anonymous: all '.count($adminRoutes).' admin endpoints redirect to login', [] === $wrong, implode('; ', $wrong));
    $wrong = $sweep(member($alice->getEmail()), 403);
    check('Member: all '.count($adminRoutes).' admin endpoints return 403', [] === $wrong, implode('; ', $wrong));
    $unguarded = [];
    foreach (glob(dirname(__DIR__).'/src/Controller/Admin/*.php') as $file) {
        $class = new ReflectionClass('App\\Controller\\Admin\\'.basename($file, '.php'));
        if (!$class->getAttributes(Symfony\Component\Security\Http\Attribute\IsGranted::class)) {
            $unguarded[] = $class->getShortName();
        }
    }
    check('Every admin controller also declares #[IsGranted]', [] === $unguarded, implode(', ', $unguarded));
    $client = newClient();
    foreach (['/profile', '/my-bookings', '/my-subscriptions', '/calories'] as $url) {
        $client->request('GET', $url);
        check("Anonymous {$url} redirects to login", 302 === status($client) && str_contains((string) $client->getResponse()->headers->get('Location'), '/login'));
    }

    // ------------------------------------------------------------------
    section('[4] IDOR: records of another member');
    $em->clear();
    $aliceClient = member($alice->getEmail());
    $bobRef = $em->find(User::class, $bob->getId());
    $booking = $persist((new Booking())->setUser($bobRef)->setSchedule($em->find(Schedule::class, $slot->getId()))
        ->setStatus(BookingStatus::CONFIRMED)->setBookedAt(new DateTimeImmutable()));
    // The owner's page supplies a session-valid token for each id, so only the voter can refuse.
    $csrf = static function (KernelBrowser $client, string $id): string {
        $session = $client->getRequest()->getSession();
        $value = 'known-token-'.$id;
        $session->set('_csrf/'.$id, $value);
        $session->save();

        return $value;
    };
    $aliceClient->request('GET', '/my-bookings');
    check('Member does not see another member\'s bookings', !str_contains($aliceClient->getResponse()->getContent(), $run));
    foreach ([
        ['cancel a booking', 'POST', "/bookings/{$booking->getId()}/cancel", 'cancel_booking_'.$booking->getId()],
        ['cancel a subscription', 'POST', "/my-subscriptions/{$subscription->getId()}/cancel", 'cancel_subscription_'.$subscription->getId()],
        ['delete a calorie entry', 'POST', "/calories/{$calorieLog->getId()}/delete", 'delete_calorie_'.$calorieLog->getId()],
        ['open a calorie entry', 'GET', "/calories/{$calorieLog->getId()}/edit", null],
    ] as [$label, $method, $url, $tokenId]) {
        $aliceClient->request('GET', '/profile');
        $aliceClient->request($method, $url, $tokenId ? ['_token' => $csrf($aliceClient, $tokenId)] : []);
        check("Cannot {$label} of another member (403)", 403 === status($aliceClient), 'got '.status($aliceClient));
    }
    check('Targeted records are unchanged',
        'confirmed' === $db->fetchOne('SELECT status FROM bookings WHERE id = ?', [$booking->getId()])
        && 'active' === $db->fetchOne('SELECT status FROM subscriptions WHERE id = ?', [$subscription->getId()])
        && 1 === (int) $db->fetchOne('SELECT COUNT(*) FROM calorie_log WHERE id = ?', [$calorieLog->getId()]));
    // Positive control: the same planted token works for the owner, so the 403s above come from the voters.
    $bobClient = member($bob->getEmail());
    $bobClient->request('GET', '/profile');
    $bobClient->request('POST', "/bookings/{$booking->getId()}/cancel", ['_token' => $csrf($bobClient, 'cancel_booking_'.$booking->getId())]);
    check('The owner can cancel the same booking', 'cancelled' === $db->fetchOne('SELECT status FROM bookings WHERE id = ?', [$booking->getId()]));

    // ------------------------------------------------------------------
    section('[5] CSRF on every state-changing route');
    $ids = [
        'app_admin_activity_' => $activity, 'app_admin_membership_' => $plan, 'app_admin_subscription_' => $subscription,
        'app_admin_user_' => $alice, 'admin_schedule_' => $slot, 'admin_booking_' => $booking, 'app_admin_calorie_logs_' => $calorieLog,
        'app_admin_foods_' => $food, 'app_admin_trainer_' => $template->getTrainer(), 'app_cart_' => $plan,
        'app_booking_book' => $slot, 'app_booking_cancel' => $booking, 'app_my_subscriptions_' => $subscription, 'app_calories_' => $calorieLog,
    ];
    $adminClient = member($boss->getEmail());
    $stateBefore = databaseState($db);
    $wrong = [];
    foreach ($postRoutes as $name => $route) {
        $entity = null;
        foreach ($ids as $prefix => $candidate) {
            if (str_starts_with($name, $prefix)) {
                $entity = $candidate;
            }
        }
        $url = preg_replace('/\{[^}]+\}/', (string) $entity?->getId(), $route->getPath());
        foreach ([[], ['_token' => 'forged']] as $payload) {
            $adminClient->request('POST', $url, $payload);
            if (403 !== status($adminClient)) {
                $wrong[] = "{$name} => ".status($adminClient);
            }
        }
    }
    check(count($postRoutes).' POST-only routes refuse a missing or forged token', count($postRoutes) >= 15 && [] === $wrong, implode('; ', $wrong));
    $adminClient->request('POST', '/calories/log', ['client_calorie_log' => ['servings' => 1, '_token' => 'forged']]);
    check('Calorie form refuses a forged token', 403 === status($adminClient), 'got '.status($adminClient));
    $adminClient->request('POST', '/logout', ['_csrf_token' => 'forged']);
    $adminClient->request('GET', '/admin');
    check('Forged logout is ignored', 200 === status($adminClient), 'got '.status($adminClient));
    $adminClient->request('POST', '/admin/memberships/new', ['membership_plan' => ['name' => "Forged {$run}", 'price' => '1', 'durationDays' => '1', '_token' => 'forged']]);
    check('Symfony forms refuse a forged token', 422 === status($adminClient), 'got '.status($adminClient));
    check('Forged requests changed nothing in the database', $stateBefore === databaseState($db));

    // ------------------------------------------------------------------
    section('[6] XSS and SQL injection');
    $escaped = htmlspecialchars($xss, \ENT_QUOTES | \ENT_SUBSTITUTE);
    foreach ([
        ['activity page', $aliceClient, "/activities/{$activity->getId()}"],
        ['admin activity page', $adminClient, "/admin/activities/{$activity->getId()}"],
        ['admin user page', $adminClient, "/admin/users/{$bob->getId()}"],
        ['member profile', $bobClient, '/profile'],
        ['search box', $aliceClient, '/activities?q='.urlencode($xss)],
    ] as [$label, $viewer, $url]) {
        $viewer->request('GET', $url);
        $html = $viewer->getResponse()->getContent();
        check("Script payload is escaped: {$label}", 200 === status($viewer) && !str_contains($html, $xss) && str_contains($html, $escaped));
    }
    $adminClient->request('GET', '/admin');
    check('Script payload never reaches the dashboard unescaped', !str_contains($adminClient->getResponse()->getContent(), $xss));
    $client = newClient();
    $results = 'main a[href^="/activities/"], main a[href^="/memberships/"]';
    check('Search pages list results without a filter', $client->request('GET', '/activities')->filter($results)->count() > 0
        && $client->request('GET', '/memberships')->filter($results)->count() > 0);
    foreach (["/activities?q=%25' OR '1'='1", "/memberships?q=zz' OR 1=1 -- ", "/memberships?q=zz') UNION SELECT password FROM users -- "] as $url) {
        $crawler = $client->request('GET', str_replace(' ', '%20', $url));
        check('SQL payload is treated as text: '.substr($url, 0, 38), 200 === status($client)
            && 0 === $crawler->filter($results)->count());
    }

    // ------------------------------------------------------------------
    section('[7] Upload validation');
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M8AAAMBAQDJ/pLvAAAAAElFTkSuQmCC');
    $upload = static function (string $clientName, string $content, string $claimedType = 'image/png') use ($aliceClient, $tmpDir, $db, $alice): array {
        $path = $tmpDir.'/'.bin2hex(random_bytes(4));
        file_put_contents($path, $content);
        $form = $aliceClient->request('GET', '/profile/edit')->filter('main form')->form();
        $root = $form->getName();
        $aliceClient->request('POST', '/profile/edit', $form->getPhpValues(), [$root => ['avatarFile' => new UploadedFile($path, $clientName, $claimedType, null, true)]]);

        return [status($aliceClient), $db->fetchOne('SELECT avatar_name FROM users WHERE id = ?', [$alice->getId()])];
    };
    foreach ([
        ['PHP script with an image MIME type', 'shell.php', '<?php echo 1;'],
        ['PHP script renamed to .png', 'shell.png', '<?php echo 1;'],
        ['SVG with script', 'x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
        ['HTML page renamed to .jpg', 'x.jpg', '<!DOCTYPE html><html><script>alert(1)</script></html>'],
        ['File larger than 2 MB', 'big.png', $png.str_repeat("\0", 2 * 1024 * 1024 + 1)],
    ] as [$label, $clientName, $content]) {
        [$code, $stored] = $upload($clientName, $content);
        check("Rejected: {$label}", 422 === $code && !$stored, "HTTP {$code}, stored ".var_export($stored, true));
    }
    [$code, $stored] = $upload('../../shell.php', $png.'<?php echo 1;');
    check('Image named shell.php is stored with a safe .png name', 302 === $code && is_string($stored)
        && str_ends_with($stored, '.png') && !str_contains($stored, '/') && is_file(dirname(__DIR__).'/public/uploads/avatars/'.$stored), "HTTP {$code}, stored ".var_export($stored, true));

    // ------------------------------------------------------------------
    section('[8] Prices and quantities');
    $planId = $plan->getId();
    $client = member($alice->getEmail());
    $client->request('POST', "/cart/add/{$planId}", ['_token' => token($client, "/memberships/{$planId}", "/cart/add/{$planId}"), 'price' => '0.01', 'qty' => '-5']);
    $qty = static fn (): int => (int) $client->request('GET', '/cart')->filter('input[name="qty"]')->attr('value');
    check('Extra "price" and "qty" fields are ignored when adding', 1 === $qty() && str_contains($client->getResponse()->getContent(), '40.00 TND'));
    foreach (['-5' => 1, '0' => 1, 'abc' => 1, '1.9' => 1, '11' => CartService::MAX_QUANTITY, '99999999999999999999' => CartService::MAX_QUANTITY] as $sent => $expected) {
        $client->request('POST', "/cart/update/{$planId}", ['_token' => token($client, '/cart', "/cart/update/{$planId}"), 'qty' => (string) $sent, 'price' => '0']);
        $got = $qty();
        check("Quantity {$sent} becomes {$expected}", $expected === $got, "got {$got}");
    }
    $client->request('POST', "/cart/update/{$planId}", ['_token' => token($client, '/cart', "/cart/update/{$planId}"), 'qty' => '3']);
    $client->request('POST', '/cart/checkout', ['_token' => token($client, '/cart', '/cart/checkout'), 'total' => '0.01', 'price' => '0.01', 'total_price' => '0.01']);
    $rows = $db->fetchFirstColumn('SELECT total_price FROM subscriptions WHERE user_id = ?', [$alice->getId()]);
    check('Checkout stores 3 x 40.00 = 120.00 whatever total was posted', ['120.00'] === $rows, json_encode($rows));

    $retiredId = $retired->getId();
    $client->request('GET', "/memberships/{$retiredId}");
    check('A retired plan is hidden from members', 404 === status($client), 'got '.status($client));
    $client->request('GET', '/memberships?active=0');
    check('?active=0 does not list retired plans', !str_contains($client->getResponse()->getContent(), $retired->getName()));
    $client->request('GET', '/cart');
    $client->request('POST', "/cart/add/{$retiredId}", ['_token' => $csrf($client, 'cart_add_'.$retiredId)]);
    $client->request('GET', '/cart');
    check('A retired plan cannot be added to the cart', !str_contains($client->getResponse()->getContent(), $retired->getName()));
    $service = new SubscriptionService($em, $em->getRepository(Subscription::class), $em->getRepository(MembershipPlan::class));
    foreach ([[$retiredId, 1, 'retired plan'], [$planId, -1, 'negative quantity'], [$planId, 0, 'zero quantity'], [$planId, 11, 'quantity above the limit']] as [$id, $quantity, $label]) {
        $refused = false;
        try {
            $service->checkout($em->find(User::class, $alice->getId()), [['plan_id' => $id, 'qty' => $quantity, 'price' => '0.01']]);
        } catch (SubscriptionException) {
            $refused = true;
        }
        check("Checkout service refuses a {$label}", $refused);
    }
    $temporary = $makePlan('Temporary', '5.00', true);
    $client->request('POST', "/cart/add/{$temporary->getId()}", ['_token' => token($client, "/memberships/{$temporary->getId()}", "/cart/add/{$temporary->getId()}")]);
    $db->delete('membership_plans', ['id' => $temporary->getId()]);
    em($client)->clear();
    $client->request('GET', '/cart');
    check('The cart survives a plan deleted in the meantime', 200 === status($client), 'got '.status($client));

    $subscriptionId = $subscription->getId();
    $editUrl = "/admin/subscriptions/{$subscriptionId}/edit";
    $storedPrice = static fn (): string => (string) $db->fetchOne('SELECT total_price FROM subscriptions WHERE id = ?', [$subscriptionId]);
    $values = formNamed($adminClient, $editUrl, 'subscription')->getPhpValues();
    $values['subscription']['totalPrice'] = '0.01';
    $adminClient->request('POST', $editUrl, $values);
    check('Admin edit ignores a posted total price', 302 === status($adminClient) && '40.00' === $storedPrice(), 'HTTP '.status($adminClient).', '.$storedPrice());
    $values = formNamed($adminClient, $editUrl, 'subscription')->getPhpValues();
    $values['subscription']['membershipPlan'] = (string) $otherPlan->getId();
    $adminClient->request('POST', $editUrl, $values);
    check('Changing the plan recalculates the price', '75.50' === $storedPrice(), $storedPrice());

    foreach (['-3', '0', '1e9', 'INF', 'NAN'] as $servings) {
        $form = $client->request('GET', '/calories')->filter('form[action$="/calories/log"]')->form();
        $values = $form->getPhpValues();
        $values[$form->getName()] = ['food' => (string) $food->getId(), 'servings' => $servings] + $values[$form->getName()];
        $client->request('POST', '/calories/log', $values);
        check("Calorie tracker refuses {$servings} servings", 422 === status($client), 'got '.status($client));
    }
    $values[$form->getName()]['servings'] = '2';
    $client->request('POST', '/calories/log', $values);
    $honest = (int) $db->fetchOne('SELECT calories FROM calorie_log WHERE user_id = ?', [$alice->getId()]);
    check('Calories are calculated from the food record', $honest === (int) round($food->getCalories() * 2), "got {$honest}");
    $values[$form->getName()]['calories'] = '1';
    $client->request('POST', '/calories/log', $values);
    check('A posted calorie total is refused', 422 === status($client), 'got '.status($client));

    foreach ([
        ['plan price', "/admin/memberships/{$planId}/edit", 'membership_plan', 'price', '99999999999'],
        ['negative plan price', "/admin/memberships/{$planId}/edit", 'membership_plan', 'price', '-1'],
        ['activity calories', "/admin/activities/{$activity->getId()}/edit", 'activity', 'caloriesBurn', '99999999999'],
        ['empty subscription date', $editUrl, 'subscription', 'startDate', ''],
    ] as [$label, $url, $name, $input, $value]) {
        $values = formNamed($adminClient, $url, $name)->getPhpValues();
        $values[$name][$input] = $value;
        $adminClient->request('POST', $url, $values);
        check("Out-of-range value is a validation error: {$label}", 422 === status($adminClient), 'got '.status($adminClient));
        em($adminClient)->clear();
    }
    $adminClient->request('GET', '/admin/users?page='.\PHP_INT_MAX);
    check('A huge page number does not crash the user list', 200 === status($adminClient), 'got '.status($adminClient));

    // ------------------------------------------------------------------
    section('[9] Class capacity');
    $racers = [];
    for ($i = 1; $i <= 6; ++$i) {
        $racers[] = $makeUser('racer'.$i)->getId();
    }
    $race = static function (array $userIds) use ($slot): array {
        $start = (string) (microtime(true) + 2.5);
        $processes = [];
        foreach ($userIds as $id) {
            $process = proc_open([\PHP_BINARY, __FILE__, '--book', (string) $id, (string) $slot->getId(), $start], [1 => ['pipe', 'w'], 2 => ['file', '\\' === \DIRECTORY_SEPARATOR ? 'NUL' : '/dev/null', 'a']], $pipes);
            $processes[] = [$process, $pipes[1]];
        }
        $outcomes = [];
        foreach ($processes as [$process, $pipe]) {
            $outcomes[] = stream_get_contents($pipe);
            fclose($pipe);
            proc_close($process);
        }

        return array_count_values($outcomes) + ['BOOKED' => 0, 'REFUSED' => 0];
    };
    $confirmed = static fn (): int => (int) $db->fetchOne("SELECT COUNT(*) FROM bookings WHERE schedule_id = ? AND status = 'confirmed'", [$slot->getId()]);
    $result = $race($racers);
    check('6 simultaneous members, 1 seat: exactly 1 booking', 1 === $result['BOOKED'] && 5 === $result['REFUSED'] && 1 === $confirmed(), json_encode($result));
    $db->delete('bookings', ['schedule_id' => $slot->getId()]);
    $db->update('activities', ['max_spots' => 10], ['id' => $activity->getId()]);
    $result = $race(array_fill(0, 5, $racers[0]));
    check('1 member clicking 5 times at once: exactly 1 booking', 1 === $result['BOOKED'] && 1 === $confirmed(), json_encode($result));

    foreach (array_slice($racers, 1, 2) as $id) {
        $db->insert('bookings', ['user_id' => $id, 'schedule_id' => $slot->getId(), 'status' => 'confirmed', 'booked_at' => date('Y-m-d H:i:s')]);
    }
    em($adminClient)->clear();
    $setCapacity = static function (string $spots) use ($adminClient, $activity): int {
        $values = formNamed($adminClient, "/admin/activities/{$activity->getId()}/edit", 'activity')->getPhpValues();
        $values['activity']['maxSpots'] = $spots;
        $adminClient->request('POST', "/admin/activities/{$activity->getId()}/edit", $values);
        em($adminClient)->clear();

        return status($adminClient);
    };
    check('Capacity cannot drop below confirmed bookings', 422 === $setCapacity('2'));
    check('Capacity can equal confirmed bookings', 302 === $setCapacity('3'));

    // ------------------------------------------------------------------
    section('[10] Production error pages');
    $fs->remove(dirname(__DIR__).'/var/cache/prod'); // the prod container is never rebuilt automatically
    // Only the test environment adds the "_test" suffix: keep this kernel off the main database too.
    $_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = preg_replace('~(/[^/?]+)(\?|$)~', '$1_test$2', $_SERVER['DATABASE_URL'], 1);
    $prod = newClient('prod', false);
    $prod->catchExceptions(true);
    $leaks = static fn (Response $response): bool => 1 === preg_match('~vendor/symfony|Stack ?Trace|\.php\b|Exception|SENSITIVE~i', $response->getContent())
        || $response->headers->has('X-Debug-Exception');
    $prod->request('GET', '/missing-'.$run);
    check('404 uses the custom page without internals', 404 === status($prod) && str_contains($prod->getResponse()->getContent(), 'Page Not Found') && !$leaks($prod->getResponse()));
    check('Error pages carry the security headers', $prod->getResponse()->headers->has('Content-Security-Policy') && 'DENY' === $prod->getResponse()->headers->get('X-Frame-Options'));
    $prod->request('POST', "/cart/add/{$planId}", ['_token' => 'forged']);
    // An anonymous 403 is turned into a login redirect by the firewall.
    check('Anonymous denied request redirects to login', 302 === status($prod));
    login($prod, $alice->getEmail());
    $prod->request('GET', '/admin');
    check('403 uses the custom page without internals', 403 === status($prod) && str_contains($prod->getResponse()->getContent(), 'Access Denied') && !$leaks($prod->getResponse()), 'got '.status($prod));
    $prod->getContainer()->get('event_dispatcher')->addListener('kernel.controller', static function ($event): void {
        if ($event->isMainRequest() && '/trainers' === $event->getRequest()->getPathInfo()) {
            throw new RuntimeException('SENSITIVE database password');
        }
    });
    $prod->request('GET', '/trainers');
    check('500 uses the custom page without internals', 500 === status($prod) && str_contains($prod->getResponse()->getContent(), 'Something Went Wrong') && !$leaks($prod->getResponse()));
    check('No application secret is committed in .env', 1 === preg_match('/^APP_SECRET=$/m', file_get_contents(dirname(__DIR__).'/.env')));
} catch (Throwable $e) {
    check('Suite ran to the end', false, $e::class.': '.$e->getMessage().' at '.basename($e->getFile()).':'.$e->getLine());
} finally {
    section('[11] Cleanup');
    $userIds = $created[User::class] ?? [];
    if ($userIds) {
        // Bookings, subscriptions and calorie logs of these users go with them (ON DELETE CASCADE).
        $db->executeStatement('DELETE FROM users WHERE id IN (?)', [$userIds], [Doctrine\DBAL\ArrayParameterType::INTEGER]);
    }
    foreach ([Subscription::class, CalorieLog::class, Booking::class, Schedule::class, Activity::class, MembershipPlan::class] as $class) {
        foreach ($created[$class] ?? [] as $id) {
            $db->delete($em->getClassMetadata($class)->getTableName(), ['id' => $id]);
        }
    }
    $fs->remove(array_diff(uploadedFiles(), $uploadsBefore));
    $fs->remove($tmpDir);
    $databaseAfter = databaseState($db);
    $dirty = array_keys(array_diff_assoc($databaseAfter, $databaseBefore));
    check('Database is identical to its initial state', [] === $dirty, implode(', ', $dirty));
    check('No upload was left behind', $uploadsBefore === uploadedFiles());
}

echo "\n=== RESULT: {$pass} passed, {$fail} failed ===\n";
ob_end_flush();
exit(0 === $fail ? 0 : 1);
