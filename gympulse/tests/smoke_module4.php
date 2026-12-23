<?php

use App\Entity\CalorieLog;
use App\Entity\Food;
use App\Entity\User;
use App\Enum\MealType;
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
} finally {
    $db->rollBack();
}
echo "=== RESULT: $pass passed, 0 failed ===\n";
