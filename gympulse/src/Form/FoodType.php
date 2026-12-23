<?php

namespace App\Form;

use App\Entity\Food;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class FoodType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Food already validates required text, lengths, uniqueness and positive integers.
        $builder->add('name', TextType::class, ['empty_data' => ''])
            ->add('category', TextType::class, ['empty_data' => '']);

        foreach (['servingG' => 'Serving size (g)', 'calories' => 'Calories (kcal)'] as $field => $label) {
            $builder->add($field, IntegerType::class, [
                'label' => $label,
                'empty_data' => '0',
                'attr' => ['min' => 1],
                'constraints' => [new Assert\LessThanOrEqual(2147483647)],
            ]);
        }

        foreach (['proteinG' => 'Protein', 'carbsG' => 'Carbs', 'fatG' => 'Fat'] as $field => $label) {
            $builder->add($field, TextType::class, [
                'label' => $label . ' (g)',
                'empty_data' => '',
                'attr' => ['inputmode' => 'decimal'],
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Regex('/^\d{1,4}(?:\.\d{1,2})?$/D', message: 'Use up to four digits and two decimal places.'),
                    new Assert\Positive(),
                ],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Food::class]);
    }
}
