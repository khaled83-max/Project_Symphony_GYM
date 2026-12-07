<?php

namespace App\DataFixtures;

use App\Entity\Activity;
use App\Entity\Booking;
use App\Entity\CalorieLog;
use App\Entity\Food;
use App\Entity\MembershipPlan;
use App\Entity\Schedule;
use App\Entity\Subscription;
use App\Entity\Trainer;
use App\Entity\User;
use App\Enum\ActivityCategory;
use App\Enum\BookingStatus;
use App\Enum\DayOfWeek;
use App\Enum\MealType;
use App\Enum\SubscriptionStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // ============================================================
        // 1. USERS
        // ============================================================
        $admin = $this->createUser($manager, 'Admin', 'admin@gympulse.com', 'Admin@123', ['ROLE_ADMIN']);
        $client1 = $this->createUser($manager, 'Khaled Ben Salah', 'khaled@example.com', 'Client@123', ['ROLE_USER']);
        $client2 = $this->createUser($manager, 'Amira Trabelsi', 'amira@example.com', 'Client@123', ['ROLE_USER']);
        $client3 = $this->createUser($manager, 'Yassine Gharbi', 'yassine@example.com', 'Client@123', ['ROLE_USER']);
        $client4 = $this->createUser($manager, 'Sofia Mansouri', 'sofia@example.com', 'Client@123', ['ROLE_USER']);
        $client5 = $this->createUser($manager, 'Mehdi Bouazizi', 'mehdi@example.com', 'Client@123', ['ROLE_USER']);

        // ============================================================
        // 2. TRAINERS
        // ============================================================
        $trainersData = [
            ['Lina Moretti', 'Cardio & Cycling', 'Certified indoor cycling coach with a passion for high-energy rides.', 8],
            ['Marcus Steele', 'Olympic Weightlifting', 'Former national weightlifting champion, coaching strength athletes.', 12],
            ['Aria Sunfield', 'Yoga & Mindfulness', '500-hour certified yoga instructor focused on breath and balance.', 6],
            ['Jake Torres', 'HIIT & Functional Training', 'High-intensity specialist who loves a good sweat.', 7],
            ['Sara Kim', 'Pilates & Core', 'Clinical Pilates expert helping members build deep core strength.', 9],
            ['Dante Cruz', 'Boxing & Combat', 'Professional boxing coach with a decade of ring experience.', 10],
        ];

        $trainers = [];
        foreach ($trainersData as [$name, $specialty, $bio, $years]) {
            $trainer = new Trainer();
            $trainer->setFullName($name)
                ->setSpecialty($specialty)
                ->setBio($bio)
                ->setExperienceYears($years);
            $manager->persist($trainer);
            $trainers[$name] = $trainer;
        }

        // ============================================================
        // 3. ACTIVITIES (matching database.sql)
        // ============================================================
        $activitiesData = [
            ['Power Cycling', 'High-intensity indoor cycling to torch calories fast.', ActivityCategory::CARDIO, 45, 550, 18, 'Lina Moretti'],
            ['Olympic Lifting', 'Master the snatch and clean & jerk with expert coaching.', ActivityCategory::STRENGTH, 60, 400, 10, 'Marcus Steele'],
            ['Sunrise Yoga', 'Gentle flow to start your day with clarity and calm.', ActivityCategory::YOGA, 50, 220, 25, 'Aria Sunfield'],
            ['HIIT Blitz', 'Full-body high-intensity interval training, no rest for the wicked.', ActivityCategory::CARDIO, 30, 480, 20, 'Jake Torres'],
            ['Pilates Core', 'Deep core activation through precise Pilates movements.', ActivityCategory::PILATES, 55, 280, 16, 'Sara Kim'],
            ['Boxing Fundamentals', 'Learn jabs, crosses, and footwork in this beginner-friendly class.', ActivityCategory::COMBAT, 60, 500, 12, 'Dante Cruz'],
        ];

        $activities = [];
        foreach ($activitiesData as [$title, $desc, $category, $duration, $calories, $spots, $trainerName]) {
            $activity = new Activity();
            $activity->setTitle($title)
                ->setDescription($desc)
                ->setCategory($category)
                ->setDurationMin($duration)
                ->setCaloriesBurn($calories)
                ->setMaxSpots($spots)
                ->setTrainer($trainers[$trainerName]);
            $manager->persist($activity);
            $activities[$title] = $activity;
        }

        // ============================================================
        // 4. SCHEDULES (matching database.sql)
        // ============================================================
        $schedulesData = [
            ['Power Cycling', DayOfWeek::MONDAY, '07:00', '07:45', 'Studio A'],
            ['Power Cycling', DayOfWeek::WEDNESDAY, '18:30', '19:15', 'Studio A'],
            ['Olympic Lifting', DayOfWeek::TUESDAY, '09:00', '10:00', 'Weight Room'],
            ['Olympic Lifting', DayOfWeek::THURSDAY, '17:00', '18:00', 'Weight Room'],
            ['Sunrise Yoga', DayOfWeek::MONDAY, '06:30', '07:20', 'Studio B'],
            ['Sunrise Yoga', DayOfWeek::FRIDAY, '08:00', '08:50', 'Studio B'],
            ['HIIT Blitz', DayOfWeek::TUESDAY, '12:00', '12:30', 'Main Floor'],
            ['HIIT Blitz', DayOfWeek::THURSDAY, '12:00', '12:30', 'Main Floor'],
            ['HIIT Blitz', DayOfWeek::SATURDAY, '10:00', '10:30', 'Main Floor'],
            ['Pilates Core', DayOfWeek::WEDNESDAY, '09:30', '10:25', 'Studio B'],
            ['Pilates Core', DayOfWeek::FRIDAY, '17:00', '17:55', 'Studio B'],
            ['Boxing Fundamentals', DayOfWeek::MONDAY, '19:00', '20:00', 'Combat Zone'],
            ['Boxing Fundamentals', DayOfWeek::WEDNESDAY, '19:00', '20:00', 'Combat Zone'],
            ['Boxing Fundamentals', DayOfWeek::SATURDAY, '11:00', '12:00', 'Combat Zone'],
        ];

        $schedules = [];
        foreach ($schedulesData as [$activityTitle, $day, $start, $end, $room]) {
            $schedule = new Schedule();
            $schedule->setActivity($activities[$activityTitle])
                ->setDayOfWeek($day)
                ->setStartTime(new \DateTimeImmutable($start))
                ->setEndTime(new \DateTimeImmutable($end))
                ->setRoom($room);
            $manager->persist($schedule);
            $schedules[] = $schedule;
        }

        // ============================================================
        // 5. BOOKINGS (sample confirmed + cancelled)
        // ============================================================
        $bookingPlan = [
            [$client1, 0], [$client1, 4], [$client1, 7],
            [$client2, 1], [$client2, 6], [$client2, 10],
            [$client3, 2], [$client3, 11], [$client4, 3],
            [$client4, 5], [$client5, 8], [$client5, 12],
        ];
        foreach ($bookingPlan as [$user, $scheduleIndex]) {
            $booking = new Booking();
            $booking->setUser($user)
                ->setSchedule($schedules[$scheduleIndex])
                ->setStatus(BookingStatus::CONFIRMED)
                ->setBookedAt(new \DateTimeImmutable(sprintf('-%d days', random_int(1, 20))));
            $manager->persist($booking);
        }

        // A cancelled booking to exercise re-booking logic
        $cancelled = new Booking();
        $cancelled->setUser($client2)
            ->setSchedule($schedules[0])
            ->setStatus(BookingStatus::CANCELLED)
            ->setBookedAt(new \DateTimeImmutable('-30 days'));
        $manager->persist($cancelled);

        // ============================================================
        // 6. FOODS (matching database.sql)
        // ============================================================
        $foodsData = [
            ['Chicken Breast (grilled)', 165, 31, 0, 3.6, 100, 'Protein'],
            ['Brown Rice', 216, 5, 45, 1.8, 100, 'Carbs'],
            ['Whole Egg', 155, 13, 1.1, 11, 100, 'Protein'],
            ['Banana', 89, 1.1, 23, 0.3, 100, 'Fruit'],
            ['Oats (dry)', 389, 17, 66, 7, 100, 'Carbs'],
            ['Salmon (baked)', 208, 20, 0, 13, 100, 'Protein'],
            ['Avocado', 160, 2, 9, 15, 100, 'Fats'],
            ['Greek Yogurt (plain)', 59, 10, 3.6, 0.4, 100, 'Dairy'],
            ['Almonds', 579, 21, 22, 50, 100, 'Nuts'],
            ['Broccoli', 34, 2.8, 7, 0.4, 100, 'Vegetables'],
            ['Sweet Potato', 86, 1.6, 20, 0.1, 100, 'Carbs'],
            ['Olive Oil', 884, 0, 0, 100, 14, 'Fats'],
            ['Whey Protein Shake', 400, 80, 10, 5, 100, 'Supplements'],
            ['White Bread', 265, 9, 49, 3.2, 100, 'Carbs'],
            ['Cheddar Cheese', 403, 25, 1.3, 33, 100, 'Dairy'],
        ];

        $foods = [];
        foreach ($foodsData as [$name, $calories, $protein, $carbs, $fat, $serving, $category]) {
            $food = new Food();
            $food->setName($name)
                ->setCalories($calories)
                ->setProteinG((string) $protein)
                ->setCarbsG((string) $carbs)
                ->setFatG((string) $fat)
                ->setServingG($serving)
                ->setCategory($category);
            $manager->persist($food);
            $foods[$name] = $food;
        }

        // ============================================================
        // 7. MEMBERSHIP PLANS
        // ============================================================
        $plansData = [
            [
                'Day Pass',
                'One full day of access to all gym floors and group classes.',
                '19.99', 1,
                "Full gym floor access\nAll group classes\nLocker room access",
                true,
            ],
            [
                'Monthly Flex',
                'A flexible monthly membership you can pause anytime.',
                '49.99', 30,
                "Unlimited classes\nPersonal training discount 10%\nNutrition app access\nNo commitment",
                true,
            ],
            [
                'Quarterly Power',
                'Three months of unlimited training at a discounted rate.',
                '129.99', 90,
                "Unlimited classes\n2 personal training sessions\nBody composition analysis\nGuest passes (2/month)",
                true,
            ],
            [
                'Annual Elite',
                'Our best value: a full year of elite coaching and access.',
                '449.99', 365,
                "Unlimited classes\n12 personal training sessions\nPriority booking\nNutrition coaching\nFree gym merchandise",
                true,
            ],
            [
                'Student Monthly',
                'Discounted monthly membership for verified students.',
                '34.99', 30,
                "Unlimited classes\nStudy-break yoga sessions\nLocker room access",
                true,
            ],
            [
                'Legacy Plan (Archived)',
                'Retired plan kept for historical subscriptions.',
                '39.99', 30,
                "Unlimited classes",
                false,
            ],
        ];

        $plans = [];
        foreach ($plansData as [$name, $desc, $price, $days, $features, $active]) {
            $plan = new MembershipPlan();
            $plan->setName($name)
                ->setDescription($desc)
                ->setPrice($price)
                ->setDurationDays($days)
                ->setFeatures($features)
                ->setIsActive($active);
            $manager->persist($plan);
            $plans[$name] = $plan;
        }

        // ============================================================
        // 8. SUBSCRIPTIONS
        // ============================================================
        $subscriptionsData = [
            [$client1, 'Annual Elite', SubscriptionStatus::ACTIVE, '-60 days', 365],
            [$client2, 'Monthly Flex', SubscriptionStatus::ACTIVE, '-10 days', 30],
            [$client3, 'Quarterly Power', SubscriptionStatus::PENDING, 'today', 90],
            [$client4, 'Day Pass', SubscriptionStatus::EXPIRED, '-40 days', 1],
            [$client5, 'Student Monthly', SubscriptionStatus::ACTIVE, '-5 days', 30],
            [$client2, 'Day Pass', SubscriptionStatus::CANCELLED, '-25 days', 1],
        ];

        foreach ($subscriptionsData as [$user, $planName, $status, $start, $days]) {
            $plan = $plans[$planName];
            $startDate = new \DateTimeImmutable($start);
            $subscription = new Subscription();
            $subscription->setUser($user)
                ->setMembershipPlan($plan)
                ->setStartDate($startDate)
                ->setEndDate($startDate->modify(sprintf('+%d days', $days)))
                ->setTotalPrice($plan->getPrice())
                ->setStatus($status);
            $manager->persist($subscription);
        }

        // ============================================================
        // 9. CALORIE LOGS (last 7 days for client1)
        // ============================================================
        $calorieTemplates = [
            ['Chicken Breast (grilled)', MealType::LUNCH],
            ['Brown Rice', MealType::LUNCH],
            ['Whole Egg', MealType::BREAKFAST],
            ['Banana', MealType::SNACK],
            ['Oats (dry)', MealType::BREAKFAST],
            ['Salmon (baked)', MealType::DINNER],
            ['Greek Yogurt (plain)', MealType::SNACK],
        ];

        for ($d = 0; $d < 7; $d++) {
            $date = (new \DateTimeImmutable('today'))->modify(sprintf('-%d days', $d));
            foreach ($calorieTemplates as $i => [$foodName, $mealType]) {
                // Skip some entries to make data look organic
                if (($d + $i) % 3 === 0) {
                    continue;
                }
                $food = $foods[$foodName];
                $log = new CalorieLog();
                $log->setUser($client1)
                    ->setFood($food)
                    ->setFoodName($food->getName())
                    ->setCalories((int) $food->getCalories())
                    ->setProteinG($food->getProteinG())
                    ->setCarbsG($food->getCarbsG())
                    ->setFatG($food->getFatG())
                    ->setMealType($mealType)
                    ->setLoggedDate($date);
                $manager->persist($log);
            }
        }

        // A custom (non-Food) meal entry
        $customLog = new CalorieLog();
        $customLog->setUser($client2)
            ->setFood(null)
            ->setFoodName('Homemade Protein Smoothie')
            ->setCalories(320)
            ->setProteinG('28.00')
            ->setCarbsG('35.00')
            ->setFatG('6.00')
            ->setMealType(MealType::SNACK)
            ->setLoggedDate(new \DateTimeImmutable('today'));
        $manager->persist($customLog);

        $manager->flush();
    }

    private function createUser(
        ObjectManager $manager,
        string $name,
        string $email,
        string $plainPassword,
        array $roles
    ): User {
        $user = new User();
        $user->setName($name)
            ->setEmail($email)
            ->setRoles($roles);
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $manager->persist($user);

        return $user;
    }
}