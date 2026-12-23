<?php

namespace App\Form;

use App\Entity\Food;
use App\Enum\MealType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

class ClientCalorieLogType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('food', EntityType::class, [
            'class' => Food::class,
            'choice_label' => static fn (Food $food) => sprintf('%s · %d g · %d kcal', $food->getName(), $food->getServingG(), $food->getCalories()),
            'placeholder' => 'Select a food',
            'constraints' => [new Assert\NotNull()],
        ])->add('servings', NumberType::class, [
            'html5' => true,
            'attr' => ['step' => 'any', 'min' => 0],
            'constraints' => [new Assert\NotNull(), new Assert\Positive()],
        ])->add('mealType', EnumType::class, [
            'class' => MealType::class,
            'choice_label' => 'label',
            'constraints' => [new Assert\NotNull()],
        ])->add('loggedDate', DateType::class, [
            'label' => 'Date',
            'widget' => 'single_text',
            'input' => 'datetime_immutable',
            'attr' => ['min' => '1000-01-01', 'max' => date('Y-m-d')],
            'constraints' => [new Assert\NotNull(), new Assert\Range(min: '1000-01-01', max: 'today')],
        ]);
    }
}
