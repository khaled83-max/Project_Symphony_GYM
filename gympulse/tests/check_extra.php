<?php

use App\Kernel;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

require __DIR__ . '/../vendor/autoload.php';
(new Symfony\Component\Dotenv\Dotenv())->bootEnv(__DIR__ . '/../.env');

// The prod kernel uses native PHP sessions, which refuse to start once any
// output has been sent. Buffer the script output so requests can run cleanly.
ob_start();

$pass = 0; $fail = 0;
function check(string $label, bool $cond, string $detail = ''): void {
    global $pass, $fail;
    if ($cond) { $pass++; echo "  [PASS] {$label}\n"; }
    else { $fail++; echo "  [FAIL] {$label}" . ($detail ? " — {$detail}" : '') . "\n"; }
}

echo "=== EXTRA CHECKS ===\n\n";

// Admin sees "Admin" link on the front home page (test env)
$client = new KernelBrowser(new Kernel('test', true));
$client->disableReboot();
$crawler = $client->request('GET', '/login');
$token = $crawler->filter('input[name="_csrf_token"]')->attr('value');
$client->request('POST', '/login', ['_username' => 'admin@gympulse.com', '_password' => 'Admin@123', '_csrf_token' => $token]);
$crawler = $client->request('GET', '/');
check('Admin GET / returns 200', $client->getResponse()->getStatusCode() === 200);
check('Front navbar shows Admin link for ROLE_ADMIN', $crawler->filter('a[href="/admin"]')->count() > 0);

// Prod error pages
echo "\n[Prod error pages]\n";
$prod = new KernelBrowser(new Kernel('prod', false));
$prod->catchExceptions(true);
$prod->request('GET', '/this-route-does-not-exist');
$res = $prod->getResponse();
check('Unknown route returns 404 in prod', $res->getStatusCode() === 404, 'got ' . $res->getStatusCode());
check('Custom 404 page rendered', str_contains($res->getContent(), 'Page Not Found'));

// Prod 403 for an authenticated ROLE_USER hitting /admin
$prodUser = new KernelBrowser(new Kernel('prod', false));
$prodUser->catchExceptions(true);
$crawler = $prodUser->request('GET', '/login');
$token = $crawler->filter('input[name="_csrf_token"]')->attr('value');
$prodUser->request('POST', '/login', ['_username' => 'khaled@example.com', '_password' => 'Client@123', '_csrf_token' => $token]);
$prodUser->request('GET', '/admin');
$res403 = $prodUser->getResponse();
check('ROLE_USER /admin returns 403 in prod', $res403->getStatusCode() === 403, 'got ' . $res403->getStatusCode());
check('Custom 403 page rendered', str_contains($res403->getContent(), 'Access Denied'));

echo "\n=== RESULT: {$pass} passed, {$fail} failed ===\n";
ob_end_flush();
exit($fail === 0 ? 0 : 1);