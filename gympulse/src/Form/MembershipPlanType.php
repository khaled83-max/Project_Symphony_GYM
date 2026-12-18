<?php

namespace App\Form;

use App\Entity\MembershipPlan;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MembershipPlanType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Plan name',
                'attr' => ['placeholder' => 'e.g. Gold Unlimited'],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['rows' => 3, 'placeholder' => 'Short description…'],
            ])
            ->add('price', MoneyType::class, [
                'label' => 'Price',
                'currency' => 'TND',
                'attr' => ['input' => 'number', 'step' => '0.01'],
            ])
            ->add('durationDays', IntegerType::class, [
                'label' => 'Duration (days)',
                'attr' => ['min' => 1, 'max' => 3650],
            ])
            ->add('features', TextareaType::class, [
                'label' => 'Features (one per line)',
                'required' => false,
                'attr' => ['rows' => 6, 'placeholder' => "Unlimited classes\nFree locker access\nPersonal trainer (1 session/month)"],
            ])
            ->add('isActive', null, [
                'label' => 'Active',
                'help' => 'Uncheck to temporarily hide this plan from the catalog.',
            ])
            ->add('imageFile', FileType::class, [
                'label' => 'Plan image',
                'required' => false,
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
                'help' => 'JPEG, PNG or WebP — max 2MB.',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => MembershipPlan::class,
        ]);
    }
}
