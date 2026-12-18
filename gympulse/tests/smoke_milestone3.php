<?php

/**
 * Milestone 3 functional smoke test.
 * Run:  php tests/smoke_milestone3.php
 * Uses the "test" environment (gympulse_test database).
 */

use App\Entity\User;
use App\Kernel;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\File\UploadedFile;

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

$pngPath = sys_get_temp_dir() . '/gympulse_avatar_test.png';
file_put_contents($pngPath, base64_decode(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M8AAAMBAQDJ/pLvAAAAAElFTkSuQmCC'
));

echo "=== MILESTONE 3 SMOKE TEST ===\n\n";

// ------------------------------------------------------------------
echo "[1] Security headers on public page\n";
$client = newClient();
$client->request('GET', '/');
$res = $client->getResponse();
check('GET / returns 200', $res->getStatusCode() === 200, 'got ' . $res->getStatusCode());
check('X-Frame-Options: DENY', $res->headers->get('X-Frame-Options') === 'DENY');
check('X-Content-Type-Options: nosniff', $res->headers->get('X-Content-Type-Options') === 'nosniff');
check('Referrer-Policy set', $res->headers->get('Referrer-Policy') === 'strict-origin-when-cross-origin');

// ------------------------------------------------------------------
echo "\n[2] RBAC on /admin\n";
$client = newClient();
$client->request('GET', '/admin');
$res = $client->getResponse();
check('Anonymous /admin redirects to /login', $res->getStatusCode() === 302 && str_contains((string) $res->headers->get('Location'), '/login'),
    'status=' . $res->getStatusCode());

$client = newClient();
login($client, 'khaled@example.com', 'Client@123');
$client->request('GET', '/admin');
check('ROLE_USER /admin returns 403', $client->getResponse()->getStatusCode() === 403,
    'got ' . $client->getResponse()->getStatusCode());

$client = newClient();
login($client, 'admin@gympulse.com', 'Admin@123');
$client->request('GET', '/admin');
check('ROLE_ADMIN /admin returns 200', $client->getResponse()->getStatusCode() === 200,
    'got ' . $client->getResponse()->getStatusCode());

// ------------------------------------------------------------------
echo "\n[3] Registration\n";
$client = newClient();
$uniqueEmail = 'smoke_' . time() . '@example.com';
$crawler = $client->request('GET', '/register');
check('GET /register returns 200', $client->getResponse()->getStatusCode() === 200);
$form = $crawler->selectButton('Create Account')->form([
    'registration_form[name]' => 'Smoke Tester',
    'registration_form[email]' => $uniqueEmail,
    'registration_form[plainPassword][first]' => 'Secret123',
    'registration_form[plainPassword][second]' => 'Secret123',
    'registration_form[agreeTerms]' => '1',
]);
$client->submit($form);
$res = $client->getResponse();
check('Registration redirects to /login', $res->getStatusCode() === 302 && str_contains((string) $res->headers->get('Location'), '/login'),
    'status=' . $res->getStatusCode());

$em = getEm($client);
$newUser = $em->getRepository(User::class)->findOneBy(['email' => $uniqueEmail]);
check('New user persisted', $newUser instanceof User);
check('Password is hashed (not plaintext)', $newUser && $newUser->getPassword() !== 'Secret123' && str_starts_with($newUser->getPassword(), '$'));
check('New user has ROLE_USER', $newUser && in_array('ROLE_USER', $newUser->getRoles(), true));
check('New user is active', $newUser && $newUser->isActive());

// ------------------------------------------------------------------
echo "\n[4] Disabled user blocking\n";
$em = getEm($client);
$amira = $em->getRepository(User::class)->findOneBy(['email' => 'amira@example.com']);
$amira->setIsActive(false);
$em->flush();

$client2 = newClient();
login($client2, 'amira@example.com', 'Client@123');
check('Disabled user login does not authenticate (redirect to /login)',
    $client2->getResponse()->getStatusCode() === 302 && str_contains((string) $client2->getResponse()->headers->get('Location'), '/login'),
    'status=' . $client2->getResponse()->getStatusCode());
$client2->request('GET', '/profile');
check('Disabled user cannot reach /profile', $client2->getResponse()->getStatusCode() === 302);

// Re-enable for fixture integrity
$em = getEm($client2);
$amira = $em->getRepository(User::class)->findOneBy(['email' => 'amira@example.com']);
$amira->setIsActive(true);
$em->flush();

// ------------------------------------------------------------------
echo "\n[5] Login as newly registered user + profile view\n";
$client3 = newClient();
login($client3, $uniqueEmail, 'Secret123');
$client3->request('GET', '/profile');
check('Registered user can view /profile', $client3->getResponse()->getStatusCode() === 200,
    'got ' . $client3->getResponse()->getStatusCode());

// ------------------------------------------------------------------
echo "\n[6] Profile edit with avatar upload (session serialization safety)\n";
$crawler = $client3->request('GET', '/profile/edit');
check('GET /profile/edit returns 200', $client3->getResponse()->getStatusCode() === 200);
$form = $crawler->selectButton('Save Changes')->form();
$form['profile_form[name]'] = 'Smoke Tester Updated';
$form['profile_form[avatarFile]']->upload($pngPath);
$client3->submit($form);
$res = $client3->getResponse();
check('Profile edit redirects (no serialization error)', $res->getStatusCode() === 302,
    'status=' . $res->getStatusCode());

$em = getEm($client3);
$updated = $em->getRepository(User::class)->findOneBy(['email' => $uniqueEmail]);
check('Name updated in DB', $updated && $updated->getName() === 'Smoke Tester Updated');
check('Avatar filename stored', $updated && !empty($updated->getAvatarName()));
$avatarPath = __DIR__ . '/../public/uploads/avatars/' . ($updated?->getAvatarName() ?? '');
check('Avatar file exists on disk', $updated && !empty($updated->getAvatarName()) && file_exists($avatarPath));

$client3->request('GET', '/profile');
check('Profile page still renders after upload (token deserialized from session)', $client3->getResponse()->getStatusCode() === 200,
    'got ' . $client3->getResponse()->getStatusCode());

// ------------------------------------------------------------------
echo "\n[7] Password change flow\n";
$crawler = $client3->request('GET', '/profile/password');
check('GET /profile/password returns 200', $client3->getResponse()->getStatusCode() === 200);
$form = $crawler->selectButton('Update Password')->form([
    'change_password_form[currentPassword]' => 'Secret123',
    'change_password_form[newPassword][first]' => 'NewSecret456',
    'change_password_form[newPassword][second]' => 'NewSecret456',
]);
$client3->submit($form);
check('Password change redirects', $client3->getResponse()->getStatusCode() === 302,
    'status=' . $client3->getResponse()->getStatusCode());

// Verify old password no longer works and new one does.
$client4 = newClient();
login($client4, $uniqueEmail, 'Secret123');
$client4->request('GET', '/profile');
check('Old password no longer authenticates', $client4->getResponse()->getStatusCode() === 302);

$client5 = newClient();
login($client5, $uniqueEmail, 'NewSecret456');
$client5->request('GET', '/profile');
check('New password authenticates', $client5->getResponse()->getStatusCode() === 200,
    'got ' . $client5->getResponse()->getStatusCode());

// ------------------------------------------------------------------
echo "\n[8] CSRF logout\n";
$client5->request('GET', '/profile');
$crawler = $client5->request('GET', '/');
$logoutToken = $crawler->filter('form[action="/logout"] input[name="_csrf_token"]')->attr('value');
check('Logout CSRF token present in navbar', !empty($logoutToken));
$client5->request('POST', '/logout', ['_csrf_token' => $logoutToken]);
check('POST /logout redirects', $client5->getResponse()->getStatusCode() === 302);
$client5->request('GET', '/profile');
check('After logout /profile redirects to login', $client5->getResponse()->getStatusCode() === 302);

// ------------------------------------------------------------------
// Cleanup uploaded test avatar, temporary file and throwaway user
if ($updated && $updated->getAvatarName()) {
    $avatarPath = __DIR__ . '/../public/uploads/avatars/' . $updated->getAvatarName();
    if (file_exists($avatarPath)) {
        @unlink($avatarPath);
    }
}
$em = getEm($client5);
$cleanupUser = $em->getRepository(User::class)->findOneBy(['email' => $uniqueEmail]);
if ($cleanupUser instanceof User) {
    $em->remove($cleanupUser);
    $em->flush();
}
@unlink($pngPath);

echo "\n=== RESULT: {$pass} passed, {$fail} failed ===\n";
exit($fail === 0 ? 0 : 1);