<?php

namespace App\Form;

use App\Entity\CalorieLog;
use App\Entity\User;
use App\Enum\MealType;
use App\Service\CalorieLogService;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfToken;

final readonly class CalorieLogHandler
{
    public function __construct(private FormFactoryInterface $forms, private CalorieLogService $service)
    {
    }

    public function form(bool $admin, ?CalorieLog $log = null, ?\DateTimeImmutable $date = null, string $action = ''): FormInterface
    {
        $food = $log?->getFood();
        $data = [
            'food' => $food,
            'servings' => $food?->getCalories() ? $log->getCalories() / $food->getCalories() : 1,
            'mealType' => $log?->getMealType() ?? MealType::SNACK,
            'loggedDate' => $log?->getLoggedDate() ?? $date ?? new \DateTimeImmutable('today'),
        ];
        if ($admin) {
            $data['user'] = $log?->getUser();
        }

        return $this->forms->create($admin ? AdminCalorieLogType::class : ClientCalorieLogType::class, $data, [
            'action' => $action,
            'csrf_token_id' => ($admin ? 'admin_' : '').'calorie_log_'.($log?->getId() ?? 'new'),
        ]);
    }

    public function submit(Request $request, FormInterface $form, User $actor, ?CalorieLog $log = null): ?CalorieLog
    {
        if (!$request->isMethod('POST')) {
            return null;
        }
        $form->submit($request->request->all($form->getName()));
        foreach ($form->getErrors() as $error) {
            if ($error->getCause() instanceof CsrfToken) {
                throw new AccessDeniedException('Invalid CSRF token.');
            }
        }
        if (!$form->isValid()) {
            return null;
        }

        $data = $form->getData();
        $originalOwner = $log?->getUser();
        $owner = $form->has('user') ? $data['user'] : ($originalOwner ?? $actor);
        $args = [$data['food']->getId(), $data['servings'], $data['mealType'], $data['loggedDate']];
        try {
            if (!$log) {
                return $this->service->log($owner, ...$args);
            }
            $log->setUser($owner);
            $this->service->update($log, ...$args);

            return $log;
        } catch (\InvalidArgumentException $e) {
            $log?->setUser($originalOwner);
            $form->addError(new FormError($e->getMessage()));

            return null;
        }
    }
}
