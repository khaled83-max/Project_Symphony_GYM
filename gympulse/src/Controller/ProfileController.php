<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ChangePasswordFormType;
use App\Form\ProfileFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/profile', name: 'app_profile_')]
class ProfileController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('profile/index.html.twig');
    }

    #[Route('/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getManagedUser($entityManager);

        $form = $this->createForm(ProfileFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Your profile has been updated.');

            return $this->redirectToRoute('app_profile_index');
        }

        if ($form->isSubmitted()) {
            // The form wrote the rejected values onto the user held by the security token.
            // Restore them, otherwise they are saved in the session and log the user out.
            $entityManager->refresh($user);
        }

        return $this->render('profile/edit.html.twig', [
            'profileForm' => $form,
        ]);
    }

    #[Route('/password', name: 'password', methods: ['GET', 'POST'])]
    public function changePassword(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $user = $this->getManagedUser($entityManager);

        $form = $this->createForm(ChangePasswordFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $newPassword = (string) $form->get('newPassword')->getData();
            $user->setPassword($passwordHasher->hashPassword($user, $newPassword));

            $entityManager->flush();

            $this->addFlash('success', 'Your password has been changed.');

            return $this->redirectToRoute('app_profile_index');
        }

        return $this->render('profile/change_password.html.twig', [
            'passwordForm' => $form,
        ]);
    }

    /**
     * Returns a Doctrine-managed User instance.
     *
     * The security token holds a detached copy (unserialized from the session),
     * so we re-fetch by id before mutating/persisting it.
     */
    private function getManagedUser(EntityManagerInterface $entityManager): User
    {
        /** @var User $tokenUser */
        $tokenUser = $this->getUser();

        $user = $entityManager->getRepository(User::class)->find($tokenUser->getId());

        if (!$user instanceof User) {
            throw $this->createNotFoundException('User account not found.');
        }

        return $user;
    }
}