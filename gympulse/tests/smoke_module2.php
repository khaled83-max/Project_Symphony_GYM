<?php

/**
 * Module 2 functional smoke test (Weekly schedule, BookingService, BookingVoter, MyBookings, Admin Schedule & Booking CRUDs).
 * Run: php tests/smoke_module2.php
 * Uses the "test" environment (gympulse_test database).
 */

use App\Entity\Activity;
use App\Entity\Booking;
use App\Entity\Schedule;
use App\Entity\User;
use App\Enum\ActivityCategory;
use App\Enum\BookingStatus;
use App\Enum\DayOfWeek;
use App\Exception\BookingException;
use App\Kernel;
use App\Service\BookingService;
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

echo "=== MODULE 2 SMOKE TEST ===\n\n";

$client = newClient();
$em = getEm($client);

/** @var User|null $admin */
$admin = $em->getRepository(User::class)->findOneBy(['email' => 'admin@gympulse.com']);
/** @var User|null $clientA */
$clientA = $em->getRepository(User::class)->findOneBy(['email' => 'khaled@example.com']);
/** @var User|null $clientB */
$clientB = $em->getRepository(User::class)->findOneBy(['email' => 'amira@example.com']);
/** @var Activity|null $seededActivity */
$seededActivity = $em->getRepository(Activity::class)->findOneBy([]);

check('Seeded admin, clients & activity exist', $admin !== null && $clientA !== null && $clientB !== null && $seededActivity !== null);

// ------------------------------------------------------------
// 1. Public Front Office: /schedule + filters + /activities/{id}
// ------------------------------------------------------------
echo "[1] Public /schedule & /activities/{id}\n";

$crawler = $client->request('GET', '/schedule');
$status = $client->getResponse()->getStatusCode();
$detail = "HTTP {$status}";
if ($status !== 200) {
    $detail .= ' | ' . substr(strip_tags($client->getResponse()->getContent()), 0, 300);
}
check('GET /schedule returns 200', $status === 200, $detail);
check('/schedule shows Login to Book for anonymous visitor', str_contains($client->getResponse()->getContent(), 'Login to Book'));

$client->request('GET', '/schedule?category=' . urlencode(ActivityCategory::CARDIO->value));
check('GET /schedule?category=Cardio returns 200', $client->getResponse()->getStatusCode() === 200);

$client->request('GET', '/schedule?activity=' . $seededActivity->getId());
check('GET /schedule?activity={id} returns 200', $client->getResponse()->getStatusCode() === 200);

$client->request('GET', '/schedule?day=' . urlencode(DayOfWeek::MONDAY->value));
check('GET /schedule?day=Monday returns 200', $client->getResponse()->getStatusCode() === 200);

$client->request('GET', '/activities/' . $seededActivity->getId());
check('GET /activities/{id} returns 200', $client->getResponse()->getStatusCode() === 200);

// ------------------------------------------------------------
// 2. RBAC: ROLE_USER blocked from Admin Schedule & Booking CRUDs
// ------------------------------------------------------------
echo "\n[2] RBAC checks\n";

$client->loginUser($clientA);
$client->request('GET', '/admin/schedules');
check('ROLE_USER GET /admin/schedules returns 403', $client->getResponse()->getStatusCode() === 403);

$client->request('GET', '/admin/bookings');
check('ROLE_USER GET /admin/bookings returns 403', $client->getResponse()->getStatusCode() === 403);

// ------------------------------------------------------------
// 3. Create an isolated 1-spot activity & schedule for booking/capacity/re-booking tests
// ------------------------------------------------------------
echo "\n[3] BookingService, capacity, cancel, re-book & IDOR\n";

$testActivity = (new Activity())
    ->setTitle('Smoke Test 1-Spot Class')
    ->setDescription('Temporary class for Module 2 smoke test')
    ->setCategory(ActivityCategory::OTHER)
    ->setDurationMin(30)
    ->setCaloriesBurn(200)
    ->setMaxSpots(1);
$em->persist($testActivity);

$testSchedule = (new Schedule())
    ->setActivity($testActivity)
    ->setDayOfWeek(DayOfWeek::SUNDAY)
    ->setStartTime(new \DateTimeImmutable('19:30'))
    ->setEndTime(new \DateTimeImmutable('20:00'))
    ->setRoom('Test Studio');
$em->persist($testSchedule);
$em->flush();

// Client A books via HTTP POST /schedule form
$crawler = $client->request('GET', '/schedule?activity=' . $testActivity->getId());
$bookForm = $crawler->filter(sprintf('form[action="/bookings/book/%d"] button[type="submit"]', $testSchedule->getId()))->form();
$client->submit($bookForm);
$bookStatus = $client->getResponse()->getStatusCode();
$bookDetail = "HTTP {$bookStatus}";
if (!$client->getResponse()->isRedirect()) {
    $bookDetail .= ' | ' . substr(strip_tags($client->getResponse()->getContent()), 0, 300);
}
check('Client A POST /bookings/book/{id} redirects', $client->getResponse()->isRedirect(), $bookDetail);

$client->followRedirect();
check('Redirected page shows Booked badge', str_contains($client->getResponse()->getContent(), 'Booked'));

$em->clear();
$bookingA = $em->getRepository(Booking::class)->findOneBy([
    'user' => $clientA->getId(),
    'schedule' => $testSchedule->getId(),
]);
check('Booking persisted with CONFIRMED status', $bookingA !== null && $bookingA->getStatus() === BookingStatus::CONFIRMED);

// Duplicate booking blocked
/** @var BookingService $bookingService */
$bookingService = $client->getContainer()->get(BookingService::class);
$duplicateBlocked = false;
try {
    $uA = $em->find(User::class, $clientA->getId());
    $sTest = $em->find(Schedule::class, $testSchedule->getId());
    $bookingService->book($uA, $sTest);
} catch (BookingException $e) {
    $duplicateBlocked = str_contains($e->getMessage(), 'already booked');
}
check('Duplicate active booking throws BookingException', $duplicateBlocked);

// Capacity (maxSpots = 1) blocks Client B
$capacityBlocked = false;
try {
    $uB = $em->find(User::class, $clientB->getId());
    $sTest = $em->find(Schedule::class, $testSchedule->getId());
    $bookingService->book($uB, $sTest);
} catch (BookingException $e) {
    $capacityBlocked = str_contains($e->getMessage(), 'fully booked');
}
check('Capacity limit (maxSpots=1) blocks Client B', $capacityBlocked);

// IDOR: Client B cannot cancel Client A's booking
$clientB->getId();
$client->loginUser($em->find(User::class, $clientB->getId()));
$crawlerB = $client->request('GET', '/my-bookings');
check('Client B /my-bookings returns 200', $client->getResponse()->getStatusCode() === 200);
check('Client B /my-bookings does NOT show Client A test class', !str_contains($client->getResponse()->getContent(), 'Smoke Test 1-Spot Class'));

// Extract CSRF token for cancel from Client A, then submit as Client B -> 403
$client->loginUser($em->find(User::class, $clientA->getId()));
$crawlerA = $client->request('GET', '/my-bookings');
check('Client A /my-bookings shows test class', str_contains($client->getResponse()->getContent(), 'Smoke Test 1-Spot Class'));

$cancelToken = $crawlerA->filter(sprintf('form[action="/bookings/%d/cancel"] input[name="_token"]', $bookingA->getId()))->attr('value');

$client->loginUser($em->find(User::class, $clientB->getId()));
$client->request('POST', sprintf('/bookings/%d/cancel', $bookingA->getId()), [
    '_token' => $cancelToken,
    'return_to' => 'my_bookings',
]);
check('IDOR: Client B cancelling Client A booking returns 403', $client->getResponse()->getStatusCode() === 403);

// CSRF check: missing/invalid token returns 403
$client->loginUser($em->find(User::class, $clientA->getId()));
$client->request('POST', sprintf('/bookings/%d/cancel', $bookingA->getId()), [
    '_token' => 'invalid_token',
]);
check('Cancel without valid CSRF token returns 403', $client->getResponse()->getStatusCode() === 403);

// Client A cancels legitimately
$client->request('POST', sprintf('/bookings/%d/cancel', $bookingA->getId()), [
    '_token' => $cancelToken,
    'return_to' => 'my_bookings',
]);
check('Client A cancel redirects', $client->getResponse()->isRedirect());

$em->clear();
$cancelledBooking = $em->find(Booking::class, $bookingA->getId());
check('Booking status updated to CANCELLED', $cancelledBooking?->getStatus() === BookingStatus::CANCELLED);

// Re-book after cancellation: reactivates existing row (no duplicate row)
$uA = $em->find(User::class, $clientA->getId());
$sTest = $em->find(Schedule::class, $testSchedule->getId());
$reactivated = $bookingService->book($uA, $sTest);
$totalRowsForPair = $em->getRepository(Booking::class)->count([
    'user' => $uA,
    'schedule' => $sTest,
]);
check('Re-booking after cancel reactivates same Booking ID', $reactivated->getId() === $bookingA->getId() && $reactivated->getStatus() === BookingStatus::CONFIRMED);
check('No duplicate Booking row created on re-book', $totalRowsForPair === 1);

// ------------------------------------------------------------
// 4. Admin Schedule & Booking CRUDs
// ------------------------------------------------------------
echo "\n[4] Admin Schedule & Booking CRUDs\n";

$client->loginUser($em->find(User::class, $admin->getId()));

// Admin schedules index
$client->request('GET', '/admin/schedules');
check('Admin GET /admin/schedules returns 200', $client->getResponse()->getStatusCode() === 200);

// Safe-delete check on schedule with CONFIRMED booking
$crawlerSched = $client->request('GET', '/admin/schedules');
$deleteSchedToken = $crawlerSched->filter(sprintf('form[action="/admin/schedules/%d/delete"] input[name="_token"]', $testSchedule->getId()))->attr('value');
$client->request('POST', sprintf('/admin/schedules/%d/delete', $testSchedule->getId()), [
    '_token' => $deleteSchedToken,
]);
check('Safe-delete redirects when schedule has confirmed booking', $client->getResponse()->isRedirect());
$client->followRedirect();
check('Safe-delete shows warning message', str_contains($client->getResponse()->getContent(), 'active confirmed bookings'));
check('Schedule still exists after blocked safe-delete', $em->find(Schedule::class, $testSchedule->getId()) !== null);

// Admin schedule new + edit
$crawlerNewSched = $client->request('GET', '/admin/schedules/new');
check('Admin GET /admin/schedules/new returns 200', $client->getResponse()->getStatusCode() === 200);
$newSchedForm = $crawlerNewSched->selectButton('Create Schedule')->form([
    'schedule[activity]' => $testActivity->getId(),
    'schedule[dayOfWeek]' => DayOfWeek::SUNDAY->value,
    'schedule[startTime]' => '21:00',
    'schedule[endTime]' => '21:45',
    'schedule[room]' => 'Admin Room',
]);
$client->submit($newSchedForm);
check('Admin create schedule redirects', $client->getResponse()->isRedirect());

$em->clear();
$createdSched = $em->getRepository(Schedule::class)->findOneBy([
    'activity' => $testActivity->getId(),
    'room' => 'Admin Room',
]);
check('Admin created schedule persisted', $createdSched !== null);

$crawlerEditSched = $client->request('GET', sprintf('/admin/schedules/%d/edit', $createdSched->getId()));
check('Admin GET /admin/schedules/{id}/edit returns 200', $client->getResponse()->getStatusCode() === 200);
$editSchedForm = $crawlerEditSched->selectButton('Update Schedule')->form([
    'schedule[room]' => 'Updated Room',
]);
$client->submit($editSchedForm);
check('Admin edit schedule redirects', $client->getResponse()->isRedirect());
$em->clear();
$updatedSched = $em->find(Schedule::class, $createdSched->getId());
check('Admin edit updated room name', $updatedSched?->getRoom() === 'Updated Room');

// Delete the empty created schedule
$crawlerSched2 = $client->request('GET', '/admin/schedules');
$delEmptyToken = $crawlerSched2->filter(sprintf('form[action="/admin/schedules/%d/delete"] input[name="_token"]', $createdSched->getId()))->attr('value');
$client->request('POST', sprintf('/admin/schedules/%d/delete', $createdSched->getId()), [
    '_token' => $delEmptyToken,
]);
check('Admin delete empty schedule redirects', $client->getResponse()->isRedirect());
$em->clear();
check('Empty schedule deleted from DB', $em->find(Schedule::class, $createdSched->getId()) === null);

// Admin bookings index, show, edit (status toggle), delete
$client->request('GET', '/admin/bookings');
check('Admin GET /admin/bookings returns 200', $client->getResponse()->getStatusCode() === 200);

$client->request('GET', sprintf('/admin/bookings/%d', $bookingA->getId()));
check('Admin GET /admin/bookings/{id} returns 200', $client->getResponse()->getStatusCode() === 200);

$crawlerEditBook = $client->request('GET', sprintf('/admin/bookings/%d/edit', $bookingA->getId()));
check('Admin GET /admin/bookings/{id}/edit returns 200', $client->getResponse()->getStatusCode() === 200);
$editBookForm = $crawlerEditBook->selectButton('Save Status')->form([
    'admin_booking_status[status]' => BookingStatus::CANCELLED->value,
]);
$client->submit($editBookForm);
check('Admin booking status update redirects', $client->getResponse()->isRedirect());

$em->clear();
$toggledBooking = $em->find(Booking::class, $bookingA->getId());
check('Admin booking status changed to CANCELLED', $toggledBooking?->getStatus() === BookingStatus::CANCELLED);

// Admin delete booking
$crawlerBookings = $client->request('GET', '/admin/bookings');
$delBookToken = $crawlerBookings->filter(sprintf('form[action="/admin/bookings/%d/delete"] input[name="_token"]', $bookingA->getId()))->attr('value');
$client->request('POST', sprintf('/admin/bookings/%d/delete', $bookingA->getId()), [
    '_token' => $delBookToken,
]);
check('Admin delete booking redirects', $client->getResponse()->isRedirect());
$em->clear();
check('Booking deleted from DB', $em->find(Booking::class, $bookingA->getId()) === null);

// Cleanup temporary test schedule & activity
$sCleanup = $em->find(Schedule::class, $testSchedule->getId());
if ($sCleanup) {
    $em->remove($sCleanup);
}
$aCleanup = $em->find(Activity::class, $testActivity->getId());
if ($aCleanup) {
    $em->remove($aCleanup);
}
$em->flush();

echo "\n=== RESULT: {$pass} passed, {$fail} failed ===\n";
exit($fail > 0 ? 1 : 0);
