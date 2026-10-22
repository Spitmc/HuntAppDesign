<?php

namespace App\Form;

use App\Entity\Choice;
use App\Entity\Hunt;
use App\Entity\Location;
use App\Entity\Riddle;
use App\Enum\riddleTypeEnum;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;

class RiddleFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('riddleTitle', TextType::class, [
                'label' => 'Riddle Title',
                'required' => true,
                'attr' => ['maxlength' => 120],
            ])
            ->add('riddleStatement', TextType::class, [
                'label' => 'Riddle Statement',
                'attr' => ['maxlength' => 255],
                'required' => true,
            ])
            ->add('riddleHint', TextType::class, [
                'label' => 'Riddle Hint',
                'attr' => ['maxlength' => 255],
                'required' => false,
            ])
            ->add('riddlePoints', IntegerType::class, [
                'label' => 'Riddle Points',
                'required' => true,
            ])
            ->add('riddleImage', FileType::class, [
                'required' => false,
                'mapped' => false,
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
                'constraints' => [
                    new Image(
                        maxSize: '8M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Formats acceptés : JPEG, PNG, WebP.',
                    ),
                ],
            ])
            ->add('expectedAnswer', TextType::class, [
                'label' => 'Expected Answer',
                'attr' => ['maxlength' => 255],
                'required' => false,
                'empty_data' => '',
            ])
            ->add('toleranceRadiusMeters', IntegerType::class, [
                'label' => 'Tolerance Radius (meters)',
                'required' => false,
            ])
            ->add('riddleEstimatedMinutes', IntegerType::class, [
                'label' => 'Riddle Estimated Minutes',
                'required' => true,
            ])
            ->add('riddleType', ChoiceType::class, [
                'label' => 'Riddle Type',
                'choices' => riddleTypeEnum::cases(),
                'choice_label' => fn (riddleTypeEnum $case) => $case->name,
                'required' => true,
            ])
            ->add('location', EntityType::class, [
                'class' => Location::class,
                'choice_label' => 'locationLabel',
                'choice_attr' => fn (Location $location) => [
                    'data-lat' => $location->getLatitude(),
                    'data-lng' => $location->getLongitude(),
                ],
                'required' => false,
            ])
            ->add('choices', CollectionType::class, [
                'entry_type' => ChoiceFormType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'delete_empty' => static fn (?Choice $choice): bool => null === $choice || '' === trim((string) $choice->getChoiceLabel()),
                'by_reference' => false,
                'prototype' => true,
                'prototype_name' => '__choice__',
                'required' => false,
                'label' => false,
            ])
        ;

        if ($options['include_hunt']) {
            $builder->add('hunt', EntityType::class, [
                'class' => Hunt::class,
                'choice_label' => 'huntTitle',
                'required' => false,
            ]);
        } else {
            $builder->add('riddlePosition', HiddenType::class, [
                'mapped' => false,
                'required' => false,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Riddle::class,
            'include_hunt' => true,
        ]);
    }
}
