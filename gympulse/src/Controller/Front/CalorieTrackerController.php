<?php

namespace App\Controller\Front;

use App\Entity\CalorieLog;
use App\Form\CalorieLogHandler;
use App\Repository\CalorieLogRepository;
use App\Repository\FoodRepository;
use App\Security\Voter\CalorieLogVoter;
use App\Service\CalorieLogService;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\Chartjs\Builder\ChartBuilderInterface;
use Symfony\UX\Chartjs\Model\Chart;

#[IsGranted('ROLE_USER')]
final class CalorieTrackerController extends AbstractController
{
    public function __construct(
        private readonly CalorieLogHandler $handler,
        private readonly CalorieLogService $service,
        private readonly CalorieLogRepository $logs,
        private readonly FoodRepository $foods,
        private readonly ChartBuilderInterface $charts,
    ) {
    }

    #[Route('/calories', name: 'app_calories_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $value = $request->query->all()['date'] ?? date('Y-m-d');
        $date = is_string($value) && preg_match('/^[1-9]\d{3}-\d{2}-\d{2}$/D', $value)
            ? \DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        if (!$date || $date->format('Y-m-d') !== $value || $date > new \DateTimeImmutable('today')) {
            $this->addFlash('warning', 'Choose a valid date up to today. Showing today instead.');
            $date = new \DateTimeImmutable('today');
        }
        $form = $this->handler->form(false, date: $date, action: $this->generateUrl('app_calories_log'));

        return $this->tracker($date, $form, trim($request->query->getString('q')));
    }

    #[Route('/calories/log', name: 'app_calories_log', methods: ['POST'])]
    public function log(Request $request): Response
    {
        $form = $this->handler->form(false, action: $this->generateUrl('app_calories_log'));
        $log = $this->handler->submit($request, $form, $this->getUser());
        if ($log) {
            $this->addFlash('success', 'Food logged.');

            return $this->redirectToRoute('app_calories_index', ['date' => $log->getLoggedDate()->format('Y-m-d')]);
        }

        $date = $form->get('loggedDate')->isValid() ? $form->get('loggedDate')->getData() : new \DateTimeImmutable('today');

        return $this->tracker($date, $form);
    }

    private function tracker(\DateTimeImmutable $date, FormInterface $form, string $q = ''): Response
    {
        $user = $this->getUser();
        $week = $this->service->sevenDayHistory($user);
        $chart = $this->charts->createChart(Chart::TYPE_BAR);
        $chart->setData([
            'labels' => array_column($week, 'label'),
            'datasets' => [[
                'label' => 'Calories (kcal)',
                'data' => array_column($week, 'calories'),
                'backgroundColor' => '#b5fb52',
                'borderRadius' => 6,
            ]],
        ]);
        $axis = ['ticks' => ['color' => '#ced4da'], 'grid' => ['color' => '#ffffff18']];
        $chart->setOptions([
            'maintainAspectRatio' => false,
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['x' => $axis, 'y' => $axis + ['beginAtZero' => true]],
        ]);

        return $this->render('calories/index.html.twig', [
            'date' => $date->format('Y-m-d'),
            'entries' => $this->logs->findByUserAndDate($user, $date),
            'totals' => $this->service->dailyTotals($user, $date),
            'chart' => $chart,
            'form' => $form,
            'q' => $q,
            'foods' => $this->foods->searchByName($q, limit: null),
        ]);
    }

    #[Route('/calories/{id<\d+>}/edit', name: 'app_calories_edit', methods: ['GET', 'POST'])]
    #[IsGranted(CalorieLogVoter::EDIT, subject: 'log')]
    public function edit(Request $request, #[MapEntity(id: 'id')] CalorieLog $log): Response
    {
        $form = $this->handler->form(false, $log);
        if ($this->handler->submit($request, $form, $this->getUser(), $log)) {
            $this->addFlash('success', 'Entry updated.');

            return $this->redirectToRoute('app_calories_index', ['date' => $log->getLoggedDate()->format('Y-m-d')]);
        }

        return $this->render('calories/edit.html.twig', ['form' => $form, 'log' => $log]);
    }

    #[Route('/calories/{id<\d+>}/delete', name: 'app_calories_delete', methods: ['POST'])]
    #[IsGranted(CalorieLogVoter::DELETE, subject: 'log')]
    public function delete(Request $request, #[MapEntity(id: 'id')] CalorieLog $log): Response
    {
        if (!$this->isCsrfTokenValid('delete_calorie_'.$log->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
        $this->service->delete($log);
        $this->addFlash('success', 'Entry deleted.');

        return $this->redirectToRoute('app_calories_index', ['date' => $log->getLoggedDate()->format('Y-m-d')]);
    }
}
