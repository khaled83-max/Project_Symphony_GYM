<?php

namespace App\Form;

use App\Entity\Activity;
use App\Entity\Trainer;
use App\Enum\ActivityCategory;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ActivityType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isEdit = (bool) $options['is_edit'];

        $builder
            ->add('title', TextType::class, [
                'label' => 'Title',
                'attr' => ['placeholder' => 'e.g. Sunrise Yoga'],
            ])
            ->add('category', EnumType::class, [
                'class' => ActivityCategory::class,
                'label' => 'Category',
                'choice_label' => static fn (ActivityCategory $category): string => $category->value,
                'placeholder' => 'Select a category',
            ])
            ->add('trainer', EntityType::class, [
                'class' => Trainer::class,
                'label' => 'Trainer',
                'choice_label' => 'fullName',
                'placeholder' => 'Select a trainer',
            ])
            ->add('durationMin', IntegerType::class, [
                'label' => 'Duration (minutes)',
                'attr' => ['min' => 10, 'max' => 180],
            ])
            ->add('caloriesBurn', IntegerType::class, [
                'label' => 'Calories burned',
                'attr' => ['min' => 0],
            ])
            ->add('maxSpots', IntegerType::class, [
                'label' => 'Maximum spots',
                'attr' => ['min' => 1, 'max' => 200],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['rows' => 4, 'placeholder' => 'What makes this class special?'],
            ])
            ->add('imageFile', FileType::class, [
                'label' => $isEdit
                    ? 'Replace image (JPEG, PNG or WebP, max 2MB)'
                    : 'Image (JPEG, PNG or WebP, max 2MB)',
                'mapped' => true,
                'required' => !$isEdit,
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
                'help' => $isEdit
                    ? 'Leave empty to keep the current image.'
                    : 'An image is required for every activity.',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Activity::class,
            'is_edit' => false,
        ]);

        $resolver->setAllowedTypes('is_edit', 'bool');
    }
}
