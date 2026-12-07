<?php

namespace App\Form;

use App\Entity\Activity;
use App\Entity\Schedule;
use App\Enum\DayOfWeek;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ScheduleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('activity', EntityType::class, [
                'class' => Activity::class,
                'choice_label' => 'title',
                'placeholder' => 'Select an activity...',
                'attr' => ['class' => 'form-select'],
            ])
            ->add('dayOfWeek', EnumType::class, [
                'class' => DayOfWeek::class,
                'choice_label' => static fn (DayOfWeek $d): string => $d->value,
                'choices' => DayOfWeek::getOrderedCases(),
                'placeholder' => 'Select a day...',
                'attr' => ['class' => 'form-select'],
            ])
            ->add('startTime', TimeType::class, [
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('endTime', TimeType::class, [
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('room', TextType::class, [
                'attr' => ['class' => 'form-control', 'maxlength' => 60, 'placeholder' => 'e.g. Studio A'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Schedule::class,
        ]);
    }
}
