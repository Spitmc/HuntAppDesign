<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Enum\rolesEnum;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * @extends BaseCrudController<User>
 */
#[IsGranted('ROLE_ADMIN')]
class UserCrudController extends BaseCrudController
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureFields(string $pageName): iterable
    {
        $passwordConstraints = [new Length(min: 6, max: 4096, minMessage: 'Le mot de passe doit faire au moins {{ limit }} caractères')];
        if (Crud::PAGE_NEW === $pageName) {
            $passwordConstraints[] = new NotBlank(message: 'Veuillez entrer un mot de passe');
        }

        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('user_nickname', 'Pseudo'),
            TextField::new('user_first_name', 'Prénom'),
            TextField::new('user_last_name', 'Nom'),
            EmailField::new('user_email', 'Email'),
            TextField::new('password', 'Mot de passe')
                ->setFormType(PasswordType::class)
                ->onlyOnForms()
                ->setRequired(Crud::PAGE_NEW === $pageName)
                ->setFormTypeOptions([
                    'mapped' => false,
                    'empty_data' => null,
                    'attr' => ['autocomplete' => 'new-password'],
                    'constraints' => $passwordConstraints,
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

    public function createNewFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        return $this->addPasswordHashing(parent::createNewFormBuilder($entityDto, $formOptions, $context));
    }

    public function createEditFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        return $this->addPasswordHashing(parent::createEditFormBuilder($entityDto, $formOptions, $context));
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if (null === $entityInstance->getRegisteredAt()) {
            $entityInstance->setRegisteredAt(new \DateTimeImmutable());
        }

        parent::persistEntity($entityManager, $entityInstance);
    }

    private function addPasswordHashing(FormBuilderInterface $formBuilder): FormBuilderInterface
    {
        return $formBuilder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            $form = $event->getForm();
            $user = $form->getData();
            $plainPassword = $form->get('password')->getData();

            if (!$form->isValid() || !$user instanceof User || '' === $plainPassword || null === $plainPassword) {
                return;
            }

            $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        });
    }
}
