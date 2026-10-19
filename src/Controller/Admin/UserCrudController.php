<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Enum\rolesEnum;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends BaseCrudController<User>
 */
#[IsGranted('ROLE_ADMIN')]
class UserCrudController extends BaseCrudController
{
    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('user_nickname', 'Pseudo'),
            TextField::new('user_first_name', 'Prénom'),
            TextField::new('user_last_name', 'Nom'),
            EmailField::new('user_email', 'Email'),
            TextField::new('password', 'Mot de passe')
                ->setFormType(PasswordType::class)
                ->onlyOnForms()
                ->setRequired(false)
                ->setFormTypeOptions([
                    'mapped' => false,
                    'empty_data' => '',
                    'attr' => ['autocomplete' => 'new-password'],
                ]),
            ChoiceField::new('role', 'Rôle')
                ->setChoices([
                    'Utilisateur' => rolesEnum::ROLE_PLAYER->value,
                    'Concepteur' => rolesEnum::ROLE_DESIGNER->value,
                    'Admin' => rolesEnum::ROLE_ADMIN->value,
                    'Suspendu' => rolesEnum::ROLE_SUSPENDED->value,
                ])
                ->renderAsBadges(),
        ];
    }
}
