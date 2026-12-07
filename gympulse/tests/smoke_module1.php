<?php

/**
 * Module 1 functional smoke test (Admin users + Trainer & Activity CRUD + front catalog).
 * Run:  php tests/smoke_module1.php
 * Uses the "test" environment (gympulse_test database).
 */

use App\Entity\Activity;
use App\Entity\Trainer;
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
    $client = new KernelBrowser(new Kernel('test', true));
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
 * Reads a CSRF token from a rendered admin page for a specific form action.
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

$pngPath = sys_get_temp_dir() . '/gympulse_module1_test.png';
file_put_contents($pngPath, base64_decode(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M8AAAMBAQDJ/pLvAAAAAElFTkSuQmCC'
));

$suffix = (string) time();

echo "=== MODULE 1 SMOKE TEST ===\n\n";

// ------------------------------------------------------------------
echo "[1] Public front pages & filters\n";
$client = newClient();
$client->request('GET', '/');
$em = getEm($client);

$firstActivity = $em->getRepository(Activity::class)->findOneBy([], ['id' => 'ASC']);
$firstTrainer = $em->getRepository(Trainer::class)->findOneBy([], ['id' => 'ASC']);
$firstTrainerByName = $em->getRepository(Trainer::class)->findOneBy([], ['fullName' => 'ASC']);

check('Seeded activity available', $firstActivity instanceof Activity);
check('Seeded trainer available', $firstTrainer instanceof Trainer);

$crawler = $client->request('GET', '/activities');
check('GET /activities returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
check('Catalog lists a seeded activity', str_contains($client->getResponse()->getContent(), (string) $firstActivity?->getTitle()));

$client->request('GET', '/activities?category=' . urlencode((string) $firstActivity?->getCategory()?->value));
check('Category filter returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
check('Category filter keeps matching activity', str_contains($client->getResponse()->getContent(), (string) $firstActivity?->getTitle()));

$keyword = substr((string) $firstActivity?->getTitle(), 0, 5);
$client->request('GET', '/activities?q=' . urlencode($keyword));
check('Keyword filter returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
check('Keyword filter keeps matching activity', str_contains($client->getResponse()->getContent(), (string) $firstActivity?->getTitle()));

$trainerId = $firstActivity?->getTrainer()?->getId() ?? $firstTrainer?->getId();
$client->request('GET', '/activities?trainer=' . $trainerId);
check('Trainer filter returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());

$client->request('GET', '/activities?maxDuration=30');
check('Max duration filter returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());

$client->request('GET', '/activities/' . $firstActivity?->getId());
check('Activity detail returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
check('Activity detail shows title', str_contains($client->getResponse()->getContent(), (string) $firstActivity?->getTitle()));

$client->request('GET', '/trainers');
check('GET /trainers returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
check('Trainer grid lists a seeded trainer', str_contains($client->getResponse()->getContent(), (string) $firstTrainer?->getFullName()));

$client->request('GET', '/trainers?specialty=' . urlencode((string) $firstTrainer?->getSpecialty()));
check('Specialty filter returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());

$client->request('GET', '/trainers/' . $firstTrainer?->getId());
check('Trainer detail returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
check('Trainer detail shows trainer name', str_contains($client->getResponse()->getContent(), (string) $firstTrainer?->getFullName()));

$client->request('GET', '/');
check('Home page returns 200', 200 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
check('Home page shows featured trainers section', str_contains($client->getResponse()->getContent(), 'Meet the'));
check('Home page shows a dynamic trainer', str_contains($client->getResponse()->getContent(), (string) $firstTrainerByName?->getFullName()));

// ------------------------------------------------------------------
echo "\n[2] RBAC: ROLE_USER is blocked from all admin module routes\n";
$client = newClient();
login($client, 'khaled@example.com', 'Client@123');
foreach (['/admin/users', '/admin/trainers', '/admin/activities'] as $url) {
    $client->request('GET', $url);
    check('ROLE_USER GET ' . $url . ' returns 403', 403 === $client->getResponse()->getStatusCode(), 'got ' . $client->getResponse()->getStatusCode());
}

// ------------------------------------------------------------------
echo "\n[3] Admin user management\n";
$admin = newClient();
login($admin, 'admin@gympulse.com', 'Admin@123');
$em = getEm($admin);

$admin->request('GET', '/admin/users');
check('GET /admin/users returns 200', 200 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

$admin->request('GET', '/admin/users?q=admin');
check('User search by email returns 200', 200 === $admin->getResponse()->getStatusCode());
check('User search finds the admin account', str_contains($admin->getResponse()->getContent(), 'admin@gympulse.com'));

$admin->request('GET', '/admin/users?role=ROLE_ADMIN');
check('Role filter returns 200', 200 === $admin->getResponse()->getStatusCode());
check('Role filter lists the admin', str_contains($admin->getResponse()->getContent(), 'admin@gympulse.com'));

$admin->request('GET', '/admin/users?status=active');
check('Status filter returns 200', 200 === $admin->getResponse()->getStatusCode());

$adminUser = $em->getRepository(User::class)->findOneBy(['email' => 'admin@gympulse.com']);
$adminId = $adminUser->getId();
$showUrl = '/admin/users/' . $adminId;

$token = tokenFromPage($admin, '/admin/users', '/admin/users/' . $adminId . '/toggle-status');
$admin->request('POST', '/admin/users/' . $adminId . '/toggle-status', ['_token' => $token]);
check('Self status toggle redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());
$admin->request('GET', $showUrl);
check('Self status toggle shows danger flash', str_contains($admin->getResponse()->getContent(), 'cannot enable or disable your own account'));
$em->clear();
$adminUser = $em->getRepository(User::class)->find($adminId);
check('Self status toggle leaves admin active', $adminUser?->isActive() === true);

$token = tokenFromPage($admin, '/admin/users', '/admin/users/' . $adminId . '/toggle-role');
$admin->request('POST', '/admin/users/' . $adminId . '/toggle-role', ['_token' => $token]);
check('Self role toggle redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());
$admin->request('GET', $showUrl);
check('Self role toggle shows danger flash', str_contains($admin->getResponse()->getContent(), 'cannot change your own administrator role'));
$em->clear();
$adminUser = $em->getRepository(User::class)->find($adminId);
check('Self role toggle keeps ROLE_ADMIN', in_array('ROLE_ADMIN', $adminUser->getRoles(), true));

$token = tokenFromPage($admin, '/admin/users', '/admin/users/' . $adminId . '/delete');
$admin->request('POST', '/admin/users/' . $adminId . '/delete', ['_token' => $token]);
check('Self delete redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());
$admin->request('GET', $showUrl);
check('Self delete shows danger flash', str_contains($admin->getResponse()->getContent(), 'cannot delete your own account'));
$em->clear();
check('Self delete keeps the admin account', $em->getRepository(User::class)->find($adminId) instanceof User);

// Throwaway user for status/role/delete actions
$victim = new User();
$victim->setName('Module One Victim');
$victim->setEmail('m1_victim_' . $suffix . '@example.com');
$victim->setPassword('not-used-for-login');
$victim->setRoles(['ROLE_USER']);
$victim->setIsActive(true);
$em->persist($victim);
$em->flush();
$victimId = $victim->getId();

$token = tokenFromPage($admin, '/admin/users', '/admin/users/' . $victimId . '/toggle-status');
$admin->request('POST', '/admin/users/' . $victimId . '/toggle-status', ['_token' => $token]);
check('Toggle other user status redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());
$em->clear();
$victim = $em->getRepository(User::class)->find($victimId);
check('Toggle other user disables account', $victim?->isActive() === false);

$token = tokenFromPage($admin, '/admin/users', '/admin/users/' . $victimId . '/toggle-status');
$admin->request('POST', '/admin/users/' . $victimId . '/toggle-status', ['_token' => $token]);
$em->clear();
$victim = $em->getRepository(User::class)->find($victimId);
check('Toggle other user re-enables account', $victim?->isActive() === true);

$token = tokenFromPage($admin, '/admin/users', '/admin/users/' . $victimId . '/toggle-role');
$admin->request('POST', '/admin/users/' . $victimId . '/toggle-role', ['_token' => $token]);
$em->clear();
$victim = $em->getRepository(User::class)->find($victimId);
check('Toggle other user promotes to admin', in_array('ROLE_ADMIN', $victim->getRoles(), true));

$token = tokenFromPage($admin, '/admin/users', '/admin/users/' . $victimId . '/toggle-role');
$admin->request('POST', '/admin/users/' . $victimId . '/toggle-role', ['_token' => $token]);
$em->clear();
$victim = $em->getRepository(User::class)->find($victimId);
check('Toggle other user demotes to member', !in_array('ROLE_ADMIN', $victim->getRoles(), true));

$admin->request('POST', '/admin/users/' . $victimId . '/toggle-status', []);
check('Status toggle without CSRF returns 403', 403 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

$token = tokenFromPage($admin, '/admin/users', '/admin/users/' . $victimId . '/delete');
$admin->request('POST', '/admin/users/' . $victimId . '/delete', ['_token' => $token]);
check('Delete other user redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());
$em->clear();
check('Delete other user removes account', null === $em->getRepository(User::class)->find($victimId));

// ------------------------------------------------------------------
echo "\n[4] Trainer admin CRUD\n";
$admin = newClient();
login($admin, 'admin@gympulse.com', 'Admin@123');
$em = getEm($admin);

$admin->request('GET', '/admin/trainers');
check('GET /admin/trainers returns 200', 200 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

$trainerName = 'Module One Coach ' . $suffix;
$crawler = $admin->request('GET', '/admin/trainers/new');
check('GET /admin/trainers/new returns 200', 200 === $admin->getResponse()->getStatusCode());
$form = $crawler->selectButton('Create trainer')->form();
$form['trainer[fullName]'] = $trainerName;
$form['trainer[specialty]'] = 'Mobility';
$form['trainer[experienceYears]'] = '7';
$form['trainer[bio]'] = 'Smoke-test trainer biography.';
$form['trainer[photoFile]']->upload($pngPath);
$admin->submit($form);
check('Trainer creation redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

$em->clear();
$trainer = $em->getRepository(Trainer::class)->findOneBy(['fullName' => $trainerName]);
check('Trainer persisted', $trainer instanceof Trainer);
check('Trainer photo stored', $trainer && !empty($trainer->getPhotoName()));
$trainerPhoto = __DIR__ . '/../public/uploads/trainers/' . ($trainer?->getPhotoName() ?? '');
check('Trainer photo exists on disk', $trainer && !empty($trainer->getPhotoName()) && file_exists($trainerPhoto));

$crawler = $admin->request('GET', '/admin/trainers/' . $trainer->getId() . '/edit');
check('GET trainer edit returns 200', 200 === $admin->getResponse()->getStatusCode());
$form = $crawler->selectButton('Save changes')->form();
$form['trainer[specialty]'] = 'Mobility & Recovery';
$admin->submit($form);
check('Trainer edit redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());
$em->clear();
$trainer = $em->getRepository(Trainer::class)->findOneBy(['fullName' => $trainerName]);
check('Trainer specialty updated', 'Mobility & Recovery' === $trainer?->getSpecialty());

// A trainer that still coaches activities must not be deletable.
$busyTrainer = null;
foreach ($em->getRepository(Trainer::class)->findAll() as $candidate) {
    if ($candidate->getActivities()->count() > 0) {
        $busyTrainer = $candidate;
        break;
    }
}
check('Found a trainer with linked activities', $busyTrainer instanceof Trainer);

if ($busyTrainer instanceof Trainer) {
    $token = tokenFromPage($admin, '/admin/trainers', '/admin/trainers/' . $busyTrainer->getId() . '/delete');
    $admin->request('POST', '/admin/trainers/' . $busyTrainer->getId() . '/delete', ['_token' => $token]);
    check('Deleting a trainer with activities redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());
    $admin->request('GET', '/admin/trainers/' . $busyTrainer->getId());
    check('Safe-delete warning is shown', str_contains($admin->getResponse()->getContent(), 'Cannot delete'));
    $em->clear();
    check('Trainer with activities still exists', $em->getRepository(Trainer::class)->find($busyTrainer->getId()) instanceof Trainer);

    $admin->request('POST', '/admin/trainers/' . $busyTrainer->getId() . '/delete', []);
    check('Trainer delete without CSRF returns 403', 403 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());
}

$createdTrainerId = $trainer->getId();
$token = tokenFromPage($admin, '/admin/trainers', '/admin/trainers/' . $createdTrainerId . '/delete');
$admin->request('POST', '/admin/trainers/' . $createdTrainerId . '/delete', ['_token' => $token]);
check('Deleting a free trainer redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());
$em->clear();
check('Free trainer deleted', null === $em->getRepository(Trainer::class)->find($createdTrainerId));
check('Trainer photo removed from disk', !file_exists($trainerPhoto));

// ------------------------------------------------------------------
echo "\n[5] Activity admin CRUD\n";
$admin = newClient();
login($admin, 'admin@gympulse.com', 'Admin@123');
$em = getEm($admin);

$admin->request('GET', '/admin/activities');
check('GET /admin/activities returns 200', 200 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

$em->clear();
$fixtureTrainer = $em->getRepository(Trainer::class)->findOneBy([], ['id' => 'ASC']);
$activityCountBefore = count($em->getRepository(Activity::class)->findAll());

$crawler = $admin->request('GET', '/admin/activities/new');
check('GET /admin/activities/new returns 200', 200 === $admin->getResponse()->getStatusCode());
$form = $crawler->selectButton('Create activity')->form([
    'activity[title]' => 'No Image Class ' . $suffix,
    'activity[category]' => 'Yoga',
    'activity[trainer]' => $fixtureTrainer->getId(),
    'activity[durationMin]' => 45,
    'activity[caloriesBurn]' => 200,
    'activity[maxSpots]' => 12,
]);
$admin->submit($form);
check('Activity without image is rejected', in_array($admin->getResponse()->getStatusCode(), [200, 422], true), 'got ' . $admin->getResponse()->getStatusCode());
check('Missing image error is shown', stripos($admin->getResponse()->getContent(), 'image is required') !== false);
$em->clear();
check('Rejected activity was not persisted', $activityCountBefore === count($em->getRepository(Activity::class)->findAll()));

$activityTitle = 'Module One HIIT ' . $suffix;
$crawler = $admin->request('GET', '/admin/activities/new');
$form = $crawler->selectButton('Create activity')->form([
    'activity[title]' => $activityTitle,
    'activity[category]' => 'Cardio',
    'activity[trainer]' => $fixtureTrainer->getId(),
    'activity[durationMin]' => 30,
    'activity[caloriesBurn]' => 350,
    'activity[maxSpots]' => 15,
    'activity[description]' => 'Smoke-test activity description.',
]);
$form['activity[imageFile]']->upload($pngPath);
$admin->submit($form);
check('Activity creation redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

$em->clear();
$activity = $em->getRepository(Activity::class)->findOneBy(['title' => $activityTitle]);
check('Activity persisted', $activity instanceof Activity);
check('Activity image stored', $activity && !empty($activity->getImageName()));
$activityImage = __DIR__ . '/../public/uploads/activities/' . ($activity?->getImageName() ?? '');
check('Activity image exists on disk', $activity && !empty($activity->getImageName()) && file_exists($activityImage));

$originalImage = $activity?->getImageName();
$crawler = $admin->request('GET', '/admin/activities/' . $activity->getId() . '/edit');
check('GET activity edit returns 200', 200 === $admin->getResponse()->getStatusCode());
$form = $crawler->selectButton('Save changes')->form([
    'activity[title]' => $activityTitle . ' Updated',
]);
$admin->submit($form);
check('Activity edit redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());
$em->clear();
$activity = $em->getRepository(Activity::class)->findOneBy(['title' => $activityTitle . ' Updated']);
check('Activity title updated', $activity instanceof Activity);
check('Existing image kept when no new file is uploaded', $activity?->getImageName() === $originalImage);

$admin->request('GET', '/admin/activities/' . $activity->getId());
check('Activity admin detail returns 200', 200 === $admin->getResponse()->getStatusCode());

$activityId = $activity->getId();
$admin->request('POST', '/admin/activities/' . $activityId . '/delete', []);
check('Activity delete without CSRF returns 403', 403 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());

$token = tokenFromPage($admin, '/admin/activities', '/admin/activities/' . $activityId . '/delete');
$admin->request('POST', '/admin/activities/' . $activityId . '/delete', ['_token' => $token]);
check('Activity delete redirects', 302 === $admin->getResponse()->getStatusCode(), 'got ' . $admin->getResponse()->getStatusCode());
$em->clear();
check('Activity deleted', null === $em->getRepository(Activity::class)->find($activityId));
check('Activity image removed from disk', !file_exists($activityImage));

// ------------------------------------------------------------------
// Cleanup the temporary upload source.
@unlink($pngPath);

echo "\n=== RESULT: {$pass} passed, {$fail} failed ===\n";
exit($fail === 0 ? 0 : 1);
