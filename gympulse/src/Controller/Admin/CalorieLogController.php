<?php

namespace App\Controller\Admin;

use App\Entity\CalorieLog;
use App\Form\CalorieLogHandler;
use App\Repository\CalorieLogRepository;
use App\Service\CalorieLogService;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/calorie-logs')]
#[IsGranted('ROLE_ADMIN')]
final class CalorieLogController extends AbstractController
{
    public function __construct(private readonly CalorieLogHandler $handler)
    {
    }

    #[Route('', name: 'app_admin_calorie_logs_index', methods: ['GET'])]
    public function index(Request $request, CalorieLogRepository $logs): Response
    {
        $filters = [];
        foreach (['client', 'food', 'date', 'from', 'to'] as $key) {
            $filters[$key] = trim($request->query->getString($key));
        }
        $from = $filters['date'] ?: $filters['from'];
        $to = $filters['date'] ?: $filters['to'];
        foreach ([$from, $to] as $value) {
            if ($value !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)
                || !checkdate((int) substr($value, 5, 2), (int) substr($value, 8), (int) substr($value, 0, 4)))) {
                $this->addFlash('warning', 'Use YYYY-MM-DD for dates.');

                return $this->redirectToRoute('app_admin_calorie_logs_index');
            }
        }

        return $this->render('admin/calorie_log/index.html.twig', [
            'filters' => $filters,
            'logs' => $logs->search($filters['client'], $filters['food'], $from, $to),
        ]);
    }

    #[Route('/new', name: 'app_admin_calorie_logs_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        return $this->save($request);
    }

    #[Route('/{id<\d+>}', name: 'app_admin_calorie_logs_show', methods: ['GET'])]
    public function show(#[MapEntity(id: 'id')] CalorieLog $log): Response
    {
        return $this->render('admin/calorie_log/show.html.twig', ['log' => $log]);
    }

    #[Route('/{id<\d+>}/edit', name: 'app_admin_calorie_logs_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, #[MapEntity(id: 'id')] CalorieLog $log): Response
    {
        return $this->save($request, $log);
    }

    private function save(Request $request, ?CalorieLog $log = null): Response
    {
        $form = $this->handler->form(true, $log);
        $saved = $this->handler->submit($request, $form, $this->getUser(), $log);
        if ($saved) {
            $this->addFlash('success', 'Calorie log saved.');

            return $this->redirectToRoute('app_admin_calorie_logs_show', ['id' => $saved->getId()]);
        }

        return $this->render($log ? 'admin/calorie_log/edit.html.twig' : 'admin/calorie_log/new.html.twig', [
            'form' => $form, 'log' => $log,
        ]);
    }

    #[Route('/{id<\d+>}/delete', name: 'app_admin_calorie_logs_delete', methods: ['POST'])]
    public function delete(Request $request, #[MapEntity(id: 'id')] CalorieLog $log, CalorieLogService $service): Response
    {
        if (!$this->isCsrfTokenValid('admin_delete_calorie_'.$log->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
        $service->delete($log);
        $this->addFlash('success', 'Calorie log deleted.');

        return $this->redirectToRoute('app_admin_calorie_logs_index');
    }
}
