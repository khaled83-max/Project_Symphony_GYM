<?php

namespace App\Form;

use App\Entity\MembershipPlan;
use App\Entity\Subscription;
use App\Entity\User;
use App\Enum\SubscriptionStatus;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SubscriptionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('user', EntityType::class, [
                'class' => User::class,
                'choice_label' => static fn (User $u): string => trim(($u->getName() ?? '') . ' (' . $u->getEmail() . ')'),
                'placeholder' => 'Select a user',
            ])
            ->add('membershipPlan', EntityType::class, [
                'class' => MembershipPlan::class,
                'choice_label' => 'name',
                'placeholder' => 'Select a plan',
            ])
            ->add('startDate', DateTimeType::class, [
                'label' => 'Start date',
                'widget' => 'single_text',
                'html5' => false,
                'attr' => ['class' => 'flatpickr input-bordered'],
            ])
            ->add('endDate', DateTimeType::class, [
                'label' => 'End date',
                'widget' => 'single_text',
                'html5' => false,
                'attr' => ['class' => 'flatpickr input-bordered'],
            ])
            ->add('totalPrice', null, [
                'label' => 'Total price',
                'attr' => ['input' => 'number', 'step' => '0.01'],
            ])
            ->add('status', null, [
                'label' => 'Status',
                'choice_label' => static fn (SubscriptionStatus $s): string => $s->getLabel(),
                'expanded' => false,
                'multiple' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Subscription::class,
        ]);
    }
}
