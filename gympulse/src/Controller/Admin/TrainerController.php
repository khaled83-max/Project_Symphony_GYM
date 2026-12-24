<?php

namespace App\Controller\Admin;

use App\Entity\Trainer;
use App\Form\TrainerType;
use App\Repository\TrainerRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/trainers', name: 'app_admin_trainer_')]
#[IsGranted('ROLE_ADMIN')]
class TrainerController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, TrainerRepository $trainerRepository): Response
    {
        $term = $request->query->get('q');

        return $this->render('admin/trainer/index.html.twig', [
            'trainers' => $trainerRepository->searchByTerm($term),
            'q' => $term,
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $trainer = new Trainer();
        $form = $this->createForm(TrainerType::class, $trainer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($trainer);
            $entityManager->flush();

            $this->addFlash('success', sprintf('Trainer "%s" has been created.', $trainer->getFullName()));

            return $this->redirectToRoute('app_admin_trainer_index');
        }

        return $this->render('admin/trainer/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'show', methods: ['GET'])]
    public function show(#[MapEntity(id: 'id')] Trainer $trainer): Response
    {
        return $this->render('admin/trainer/show.html.twig', [
            'trainer' => $trainer,
        ]);
    }

    #[Route('/{id<\d+>}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        #[MapEntity(id: 'id')] Trainer $trainer,
        EntityManagerInterface $entityManager
    ): Response {
        $form = $this->createForm(TrainerType::class, $trainer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', sprintf('Trainer "%s" has been updated.', $trainer->getFullName()));

            return $this->redirectToRoute('app_admin_trainer_show', ['id' => $trainer->getId()]);
        }

        return $this->render('admin/trainer/edit.html.twig', [
            'trainer' => $trainer,
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}/delete', name: 'delete', methods: ['POST'])]
    public function delete(
        Request $request,
        #[MapEntity(id: 'id')] Trainer $trainer,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid('delete_trainer_' . $trainer->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $activityCount = $trainer->getActivities()->count();

        if ($activityCount > 0) {
            $this->addFlash(
                'warning',
                sprintf(
                    'Cannot delete "%s": %d activity(ies) are still assigned to this trainer. Reassign or delete them first.',
                    $trainer->getFullName(),
                    $activityCount
                )
            );

            return $this->redirectToRoute('app_admin_trainer_show', ['id' => $trainer->getId()]);
        }

        $name = $trainer->getFullName();
        $entityManager->remove($trainer);
        $entityManager->flush();

        $this->addFlash('success', sprintf('Trainer "%s" has been deleted.', $name));

        return $this->redirectToRoute('app_admin_trainer_index');
    }
}
