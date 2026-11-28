<?php

namespace App\Form;

use App\Enum\teamRolesEnum;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;

/**
 * "Add a member" form of the team page. Not mapped to an entity: the controller
 * looks the user up from the nickname or e-mail and creates the BelongTo itself.
 */
class TeamMemberFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('member', TextType::class, [
                'label' => 'Pseudo ou e-mail',
                'constraints' => [
                    new NotBlank(message: 'Indiquez le pseudo ou l\'e-mail du membre à ajouter.'),
                    new Length(max: 180),
                ],
            ])
            ->add('teamRole', EnumType::class, [
                'class' => teamRolesEnum::class,
                'label' => 'Rôle',
                'choice_label' => static fn (teamRolesEnum $role): string => $role->label(),
                'data' => teamRolesEnum::ROLE_VIEWER,
                'constraints' => [
                    new NotNull(message: 'Choisissez le rôle du membre.'),
                ],
            ])
        ;
    }
}
