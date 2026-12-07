<?php

namespace App\Form;

use App\Entity\Schedule;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AdminBookingType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('user', EntityType::class, [
                'class' => User::class,
                'choice_label' => static fn (User $u): string => sprintf('%s (%s)', $u->getName(), $u->getEmail()),
                'placeholder' => 'Select a client...',
                'attr' => ['class' => 'form-select'],
            ])
            ->add('schedule', EntityType::class, [
                'class' => Schedule::class,
                'choice_label' => static fn (Schedule $s): string => sprintf(
                    '%s — %s %s (%s)',
                    $s->getActivity()?->getTitle() ?? 'Class',
                    $s->getDayOfWeek()?->value ?? '',
                    $s->getStartTime()?->format('H:i') ?? '',
                    $s->getRoom() ?? ''
                ),
                'placeholder' => 'Select a schedule slot...',
                'attr' => ['class' => 'form-select'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([]);
    }
}
