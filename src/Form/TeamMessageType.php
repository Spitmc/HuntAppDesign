<?php

namespace App\Form;

use App\Entity\Message;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Only the content is filled by the user: sender, team and date are set by the controller.
 */
class TeamMessageType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('messageContent', TextareaType::class, [
            'label' => 'Votre message',
            'empty_data' => '',
            'attr' => [
                'rows' => 3,
                'maxlength' => 2000,
                'placeholder' => 'Écrire un message à l\'équipe…',
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Message::class,
        ]);
    }
}
