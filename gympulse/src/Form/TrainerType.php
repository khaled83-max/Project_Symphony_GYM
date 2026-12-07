<?php

namespace App\Form;

use App\Entity\Trainer;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TrainerType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('fullName', TextType::class, [
                'label' => 'Full name',
                'attr' => ['placeholder' => 'e.g. Sarah Jenkins'],
            ])
            ->add('specialty', TextType::class, [
                'label' => 'Specialty',
                'attr' => ['placeholder' => 'e.g. Strength & Conditioning'],
            ])
            ->add('experienceYears', IntegerType::class, [
                'label' => 'Years of experience',
                'attr' => ['min' => 0, 'max' => 60],
            ])
            ->add('bio', TextareaType::class, [
                'label' => 'Bio',
                'required' => false,
                'attr' => ['rows' => 4, 'placeholder' => 'Short trainer biography…'],
            ])
            ->add('photoFile', FileType::class, [
                'label' => 'Photo (JPEG, PNG or WebP, max 2MB)',
                'mapped' => true,
                'required' => false,
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Trainer::class,
        ]);
    }
}
