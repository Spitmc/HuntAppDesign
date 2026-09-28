<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class UserFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isNew = false;
        // Validation to ensure that the email field is only required on the registration form
        if (null === $options['data']?->getUserEmail()) {
            $builder->add('userEmail', EmailType::class, [
                'required' => true,
                'label' => 'Email',
            ]);
            $isNew = true;
        }
        $builder
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'required' => $isNew,
                'first_options' => ['label' => 'Password'],
                'second_options' => ['label' => 'Confirm password'],
                'invalid_message' => 'Les mots de passe doivent être identiques.',
                'constraints' => $isNew
                    ? [new NotBlank(), new Length(min: 8, max: 4096)]
                    : [new Length(min: 8, max: 4096)],
            ])
            ->add('userLastName', TextType::class, [
                'required' => true,
                'label' => 'Last Name',
                'attr' => ['maxlength' => 80],
            ])
            ->add('userFirstName', TextType::class, [
                'required' => true,
                'label' => 'First Name',
                'attr' => ['maxlength' => 80],
            ])
            ->add('userNickname', TextType::class, [
                'required' => true,
                'label' => 'Nickname',
                'attr' => ['maxlength' => 180],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
