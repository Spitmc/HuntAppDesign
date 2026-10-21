<?php

namespace App\Form;

use App\Entity\Hunt;
use App\Entity\Location;
use App\Enum\difficultyEnum;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;

class HuntFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('huntTitle', TextType::class, [
                'label' => 'Hunt Title',
                'required' => true,
                'attr' => ['maxlength' => 120],
            ])
            ->add('huntDescription', TextType::class, [
                'label' => 'Hunt Description',
                'required' => false,
                'attr' => ['maxlength' => 255],
            ])
            ->add('huntEstimatedMinutes', IntegerType::class, [
                'label' => 'Hunt estimated minutes',
                'required' => true,
            ])
            ->add('difficultyLevel', ChoiceType::class, [
                'label' => 'Difficulty level',
                'choices' => difficultyEnum::cases(),
                'choice_label' => fn (difficultyEnum $case) => $case->name,
                'required' => true,
            ])
            ->add('coverImage', FileType::class, [
                'required' => false,
                'mapped' => false,
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
                'constraints' => [
                    new Image(
                        maxSize: '12M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Formats acceptés : JPEG, PNG, WebP.',
                    ),
                ],
            ])
            ->add('location', EntityType::class, [
                'class' => Location::class,
                'choice_label' => 'locationLabel',
                'required' => false,
            ])
            ->add('riddles', CollectionType::class, [
                'entry_type' => RiddleFormType::class,
                'entry_options' => ['include_hunt' => false],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'prototype' => true,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Hunt::class,
        ]);
    }
}
