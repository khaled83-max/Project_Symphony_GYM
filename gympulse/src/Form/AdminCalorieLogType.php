<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

final class AdminCalorieLogType extends ClientCalorieLogType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('user', EntityType::class, [
            'class' => User::class,
            'label' => 'Client',
            'placeholder' => 'Select a client',
            'choice_label' => static fn (User $user) => $user->getName().' · '.$user->getEmail(),
            'constraints' => [new Assert\NotNull()],
        ]);
        parent::buildForm($builder, $options);
    }
}
