<?php

use App\Entity\Activity;
use App\Entity\Booking;
use App\Entity\CalorieLog;
use App\Entity\Food;
use App\Entity\Subscription;
use App\Entity\Trainer;
use App\Entity\User;
use App\Enum\BookingStatus;
use App\Enum\MealType;
use App\Enum\SubscriptionStatus;
use App\Kernel;
use App\Service\CalorieLogService;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

require __DIR__.'/../vendor/autoload.php';
(new Dotenv())->bootEnv(__DIR__.'/../.env');

$kernel = new Kernel('test', true);
$kernel->boot();
$client = new KernelBrowser($kernel);
$client->disableReboot();
$container = $client->getContainer();
$em = $container->get('doctrine')->getManager();
$db = $em->getConnection();
$service = new CalorieLogService($em, $em->getRepository(CalorieLog::class));
$decisions = $container->get('security.access.decision_manager');
$pass = 0;
function check(string $label, bool $ok): void
{
    global $pass;
    if (!$ok) {
        throw new RuntimeException("FAIL: $label");
    }
    ++$pass;
    echo "[PASS] $label\n";
}

$db->beginTransaction();
try {
    $users = $em->getRepository(User::class);
    $admin = $users->findOneBy(['email' => 'admin@gympulse.com']);
    $member = $users->findOneBy(['email' => 'khaled@example.com']);
    $other = $users->findOneBy(['email' => 'amira@example.com']);
    $base = '/admin/foods';
    $client->loginUser($member);
    $client->request('GET', $base);
    check('Member forbidden', $client->getResponse()->getStatusCode() === 403);

    $client->loginUser($admin);
    $page = $client->request('GET', $base);
    check('Admin index and active sidebar', $client->getResponse()->isOk() && $page->filter('a.active[href="/admin/foods"]')->count() === 1);
    $page = $client->request('GET', "$base/new");
    check('New food form', $client->getResponse()->isOk());
    $name = 'Smoke <Food> '.bin2hex(random_bytes(6));
    $data = [
        'food[name]' => $name, 'food[category]' => 'Grains', 'food[servingG]' => '80',
        'food[calories]' => '160', 'food[proteinG]' => '5.50', 'food[carbsG]' => '22', 'food[fatG]' => '3',
    ];
    $client->submit($page->selectButton('Create food')->form(array_replace($data, [
        'food[name]' => ' ', 'food[calories]' => '0', 'food[fatG]' => '-2',
    ])));
    check('Reject blank name, zero calories and negative fat', $client->getResponse()->getStatusCode() === 422
        && str_contains($client->getResponse()->getContent(), 'Food name is required')
        && str_contains($client->getResponse()->getContent(), 'Calories must be greater')
        && str_contains($client->getResponse()->getContent(), 'Fat must be zero'));

    $page = $client->request('GET', "$base/new");
    $client->submit($page->selectButton('Create food')->form($data));
    check('Create redirects', $client->getResponse()->isRedirect());
    $em->clear();
    $food = $em->getRepository(Food::class)->findOneBy(['name' => $name]);
    check('Food stored', $food?->getCalories() === 160 && $food->getProteinG() === '5.50');
    $id = $food->getId();
    $url = "$base/$id";
    $client->request('GET', $url);
    check('Show escapes name', $client->getResponse()->isOk() && str_contains($client->getResponse()->getContent(), htmlspecialchars($name)));
    $filters = ['q' => $name, 'category' => 'Grains', 'minCalories' => 160, 'maxCalories' => 160];
    $page = $client->request('GET', $base, $filters);
    check('Inclusive range and category', $page->filter('tbody tr')->count() === 1 && str_contains($page->filter('tbody')->text(), $name));
    foreach (['q' => 'missing', 'category' => 'Fruit', 'minCalories' => 161, 'maxCalories' => 159] as $key => $value) {
        $page = $client->request('GET', $base, [$key => $value] + $filters);
        check("Filter $key excludes food", !str_contains($page->filter('tbody')->text(), $name));
    }
    $page = $client->request('GET', "$url/edit");
    $client->submit($page->selectButton('Save changes')->form(['food[calories]' => '180']));
    $em->clear();
    $food = $em->find(Food::class, $id);
    check('Edit persisted', $client->getResponse()->isRedirect() && $food->getCalories() === 180);
    $client->request('POST', "$url/delete", ['_token' => 'invalid']);
    check('Invalid CSRF forbidden', $client->getResponse()->getStatusCode() === 403);

    $member = $em->find(User::class, $member->getId());
    $before = $service->dailyTotals($member);
    $food->setCalories(999);
    $log = $service->log($member, $id, 1.5, MealType::LUNCH);
    check('Snapshot uses database nutrition', $log->getCalories() === 270 && $log->getProteinG() === '8.25'
        && $log->getCarbsG() === '33.00' && $log->getFatG() === '4.50' && $log->getFoodName() === $name);
    foreach ([$member, $other, $admin] as $actor) {
        $token = new UsernamePasswordToken($actor, 'main', $actor->getRoles());
        foreach (['CALORIE_LOG_VIEW', 'CALORIE_LOG_EDIT', 'CALORIE_LOG_DELETE'] as $action) {
            check("$action for user ".$actor->getId(), $decisions->decide($token, [$action], $log) === ($actor !== $other));
        }
    }
    $service->update($log, $id, 0.5, MealType::SNACK);
    $totals = $service->dailyTotals($member);
    $history = $service->sevenDayHistory($member);
    check('Updated daily totals', $totals['calories'] === $before['calories'] + 90 && $log->getProteinG() === '2.75');
    check('Seven days ending today', count($history) === 7 && $history[6]['date'] === date('Y-m-d')
        && $history[6]['calories'] === $totals['calories']);

    $page = $client->request('GET', $url);
    $client->submit($page->selectButton('Delete')->form());
    $page = $client->followRedirect();
    check('Linked food shows warning', str_contains($page->filter('.alert-warning')->text(), 'Cannot delete'));
    $em->clear();
    $log = $em->find(CalorieLog::class, $log->getId());
    check('Food reference preserved', $log->getFood()?->getId() === $id);
    $service->delete($log);
    check('Log removed', $service->dailyTotals($member) === $before);
    $client->submit($page->selectButton('Delete')->form());
    $em->clear();
    check('Unreferenced food deleted', $client->getResponse()->isRedirect() && !$em->find(Food::class, $id));

    // 4B: tracker and admin log requests share the rollback above.
    $anonymous = new KernelBrowser(new Kernel('test', true));
    $anonymous->request('GET', '/calories');
    check('Anonymous tracker redirects to login', $anonymous->getResponse()->getStatusCode() === 302
        && parse_url($anonymous->getResponse()->headers->get('Location'), PHP_URL_PATH) === '/login');

    $client->loginUser($member);
    $food = $em->getRepository(Food::class)->findOneBy(['name' => 'Banana']);
    $logs = $em->getRepository(CalorieLog::class);
    $today = date('Y-m-d');
    $yesterday = (new DateTimeImmutable('yesterday'))->format('Y-m-d');
    $page = $client->request('GET', '/calories');
    check('Tracker renders for member', $client->getResponse()->isOk());
    $canvas = $page->filter('canvas[data-controller*="chartjs"]');
    check('UX chart and Chart.js import', $canvas->count() === 1 && str_contains($client->getResponse()->getContent(), 'chart.js'));
    $chart = json_decode($canvas->attr('data-symfony--ux-chartjs--chart-view-value'), true, flags: JSON_THROW_ON_ERROR);
    check('Seven daily calorie values', $chart['data']['datasets'][0]['data'] === array_column($service->sevenDayHistory($member), 'calories'));
    $page = $client->request('GET', '/calories?date=2026-02-31&q=Banana');
    check('Invalid date falls back to today', $page->filter('input[name="date"]')->first()->attr('value') === $today
        && $page->filter('.alert-warning')->count() === 1);
    check('Food reference search', $page->filter('#reference tbody tr')->count() === 1
        && str_contains($page->filter('#reference')->text(), 'Banana'));
    $client->request('POST', '/calories/log', ['client_calorie_log' => ['_token' => 'invalid']]);
    check('Log CSRF denied', $client->getResponse()->getStatusCode() === 403);
    $page = $client->request('GET', '/calories');
    $values = [
        'client_calorie_log[food]' => $food->getId(),
        'client_calorie_log[servings]' => '2',
        'client_calorie_log[mealType]' => 'lunch',
        'client_calorie_log[loggedDate]' => $today,
    ];
    $client->submit($page->selectButton('Log Food')->form(array_replace($values, ['client_calorie_log[servings]' => '0'])));
    check('Reject zero servings', $client->getResponse()->getStatusCode() === 422);
    $invalid = $page->selectButton('Log Food')->form($values)->getPhpValues();
    $invalid['client_calorie_log']['loggedDate'] = (new DateTimeImmutable('tomorrow'))->format('Y-m-d');
    $client->request('POST', '/calories/log', $invalid);
    check('Reject future entry date', $client->getResponse()->getStatusCode() === 422);
    $form = $page->selectButton('Log Food')->form($values);
    $client->request('POST', '/calories/log', $form->getPhpValues() + ['calories' => 99999]);
    check('Log redirects', $client->getResponse()->isRedirect());
    $em->clear();
    $own = $logs->findOneBy(['user' => $member, 'food' => $food], ['id' => 'DESC']);
    $ownId = $own->getId();
    $expected = 2 * $food->getCalories();
    check('Stored server-calculated calories', $own->getCalories() === $expected && $own->getMealType() === MealType::LUNCH);
    $page = $client->followRedirect();
    check('Tracker shows updated total', str_contains($page->filter('main')->text(), ($before['calories'] + $expected).' kcal'));
    $ownUrl = '/calories/'.$ownId;
    $client->request('POST', "$ownUrl/delete", ['_token' => 'invalid']);
    check('Client delete CSRF denied', $client->getResponse()->getStatusCode() === 403);
    $client->request('POST', "$ownUrl/edit", ['client_calorie_log' => ['_token' => 'invalid']]);
    check('Client edit CSRF denied', $client->getResponse()->getStatusCode() === 403);
    $page = $client->request('GET', "$ownUrl/edit");
    $client->submit($page->selectButton('Save changes')->form([
        'client_calorie_log[servings]' => '3',
        'client_calorie_log[loggedDate]' => $yesterday,
    ]));
    $em->clear();
    check('Edit moves and recalculates entry', $client->getResponse()->isRedirect()
        && $logs->find($ownId)->getCalories() === 3 * $food->getCalories() && $service->dailyTotals($member) === $before);
    $page = $client->followRedirect();
    $client->submit($page->filter('form[action="'.$ownUrl.'/delete"]')->form());
    $em->clear();
    check('Owner deletes entry', $client->getResponse()->isRedirect() && !$logs->find($ownId));

    $foreignId = $logs->findOneBy(['user' => $other])->getId();
    $base = '/admin/calorie-logs';
    foreach ([
        ['GET', "/calories/$foreignId/edit"], ['POST', "/calories/$foreignId/edit"], ['POST', "/calories/$foreignId/delete"],
        ['GET', $base], ['GET', "$base/new"], ['GET', "$base/$foreignId"],
        ['GET', "$base/$foreignId/edit"], ['POST', "$base/$foreignId/delete"],
    ] as [$method, $path]) {
        $client->request($method, $path);
        check("Member denied $method $path", $client->getResponse()->getStatusCode() === 403);
    }

    $client->loginUser($admin);
    $page = $client->request('GET', $base);
    check('Admin log index', $client->getResponse()->isOk() && $page->filter('a.active[href="'.$base.'"]')->count() === 1);
    $page = $client->request('GET', "$base/new");
    $client->submit($page->selectButton('Create log')->form([
        'admin_calorie_log[user]' => $other->getId(),
        'admin_calorie_log[food]' => $food->getId(),
        'admin_calorie_log[servings]' => '2',
        'admin_calorie_log[loggedDate]' => $yesterday,
    ]));
    check('Admin create redirects', $client->getResponse()->isRedirect());
    $em->clear();
    $created = $logs->findOneBy(['user' => $other, 'food' => $food], ['id' => 'DESC']);
    $createdId = $created->getId();
    $url = "$base/$createdId";
    $page = $client->followRedirect();
    check('Admin detail and calculated total', $client->getResponse()->isOk() && $created->getCalories() === $expected
        && str_contains($page->filter('.admin-content')->text(), $expected.' kcal'));
    $filters = ['client' => $other->getEmail(), 'food' => 'Banana', 'from' => $yesterday, 'to' => $yesterday];
    $page = $client->request('GET', $base, $filters);
    check('Admin email, food, inclusive range', $page->filter('tbody a[href="'.$url.'"]')->count() === 1);
    $page = $client->request('GET', $base, ['client' => $other->getName(), 'date' => $yesterday]);
    check('Admin name and exact date', $page->filter('tbody a[href="'.$url.'"]')->count() === 1);
    foreach (['client' => $member->getEmail(), 'food' => 'Oats', 'date' => $today, 'from' => $today, 'to' => '2000-01-01'] as $key => $value) {
        $page = $client->request('GET', $base, [$key => $value]);
        check("Admin filter excludes by $key", $client->getResponse()->isOk() && !$page->filter('tbody a[href="'.$url.'"]')->count());
    }
    $page = $client->request('GET', "$url/edit");
    $client->submit($page->selectButton('Save changes')->form(['admin_calorie_log[servings]' => '4']));
    $em->clear();
    check('Admin edit recalculates calories', $client->getResponse()->isRedirect() && $logs->find($createdId)->getCalories() === 4 * $food->getCalories());
    $client->request('POST', "$url/delete", ['_token' => 'invalid']);
    check('Admin log delete CSRF denied', $client->getResponse()->getStatusCode() === 403);
    $page = $client->request('GET', $url);
    $client->submit($page->selectButton('Delete')->form());
    $em->clear();
    check('Admin log deleted', $client->getResponse()->isRedirect() && !$logs->find($createdId));

    // 4C: compare the rendered dashboard with the live fixture records.
    $anonymous->request('GET', '/admin');
    check('Anonymous dashboard redirects to login', $anonymous->getResponse()->getStatusCode() === 302
        && parse_url($anonymous->getResponse()->headers->get('Location'), PHP_URL_PATH) === '/login');
    $client->loginUser($member);
    $client->request('GET', '/admin');
    check('Member dashboard forbidden', $client->getResponse()->getStatusCode() === 403);
    $client->loginUser($admin);
    $home = $client->request('GET', '/');
    check('Front navigation has no placeholders', $client->getResponse()->isOk()
        && $home->filter('nav a.active[href="/"]')->count() === 1 && !$home->filter('nav a[href="#"]')->count());
    $page = $client->request('GET', '/admin');
    check('Admin dashboard accessible', $client->getResponse()->isOk());
    check('Admin navigation has no placeholders', $page->filter('aside a.active[href="/admin"]')->count() === 1
        && !$page->filter('aside a[href="#"], header a[href="#"]')->count());

    $bookings = $em->getRepository(Booking::class);
    $subscriptions = $em->getRepository(Subscription::class);
    $revenue = 0;
    foreach ($subscriptions->findAll() as $subscription) {
        if (in_array($subscription->getStatus(), [SubscriptionStatus::ACTIVE, SubscriptionStatus::EXPIRED], true)) {
            $revenue += (float) $subscription->getTotalPrice();
        }
    }
    foreach ([
        'users' => $users->count([]),
        'activeUsers' => $users->count(['isActive' => true]),
        'activities' => $em->getRepository(Activity::class)->count([]),
        'trainers' => $em->getRepository(Trainer::class)->count([]),
        'bookings' => $bookings->count(['status' => BookingStatus::CONFIRMED]),
        'subscriptions' => $subscriptions->count(['status' => SubscriptionStatus::ACTIVE]),
        'revenue' => number_format($revenue, 2).' TND',
        'foods' => $em->getRepository(Food::class)->count([]),
        'logs' => $logs->count([]),
    ] as $key => $expected) {
        check("Dashboard KPI $key", $page->filter('[data-kpi="'.$key.'"]')->text() === (string) $expected);
    }

    $charts = $page->filter('canvas[data-controller*="chartjs"]')->each(static fn ($node) =>
        json_decode($node->attr('data-symfony--ux-chartjs--chart-view-value'), true, flags: JSON_THROW_ON_ERROR));
    check('Three UX charts', array_column($charts, 'type') === ['bar', 'doughnut', 'line']);
    check('Bookings grouped by activity', array_sum($charts[0]['data']['datasets'][0]['data']) === $bookings->count([]));
    check('Subscriptions grouped by plan', array_sum($charts[1]['data']['datasets'][0]['data']) === $subscriptions->count([]));
    $trend = $charts[2]['data'];
    check('Daily activity covers seven days', count($trend['labels']) === 7 && count($trend['datasets']) === 2
        && count($trend['datasets'][0]['data']) === 7 && count($trend['datasets'][1]['data']) === 7
        && $trend['datasets'][0]['data'][6] === $logs->count(['loggedDate' => new DateTimeImmutable('today')]));
    foreach (['bookings' => [$bookings, 'bookedAt'], 'subscriptions' => [$subscriptions, 'createdAt']] as $section => [$repo, $field]) {
        $recent = $repo->findBy([], [$field => 'DESC', 'id' => 'DESC'], 5);
        $links = $page->filter("#recent-$section table tbody a")->each(static fn ($node) => $node->attr('href'));
        check("Latest five $section linked in order", count($links) === 5
            && $links === array_map(static fn ($record) => "/admin/$section/".$record->getId(), $recent));
    }
} finally {
    $db->rollBack();
}
echo "=== RESULT: $pass passed, 0 failed ===\n";
