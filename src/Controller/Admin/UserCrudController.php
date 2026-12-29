<?php

namespace App\Controller\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class UserCrudController extends AbstractCrudController
{
    public function __construct(private UserPasswordHasherInterface $passwordHasher)
    {
    }

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Utilisateur')
            ->setEntityLabelInPlural('Utilisateurs');
    }

    public function configureFields(string $pageName): iterable
    {
        $isNew = Crud::PAGE_NEW === $pageName;
        // pas de « mot de passe oublié » sur le site : un admin ne doit pas pouvoir se retirer l'accès lui-même
        $isSelf = Crud::PAGE_EDIT === $pageName && $this->getContext()?->getEntity()->getInstance() === $this->getUser();

        return [
            TextField::new('username', 'Nom d\'utilisateur'),
            // non mappé : haché dans persistEntity / updateEntity, jamais renvoyé au navigateur
            TextField::new('plainPassword', $isNew ? 'Mot de passe' : 'Nouveau mot de passe')
                ->setFormType(RepeatedType::class)
                ->setFormTypeOptions([
                    'mapped' => false,
                    'type' => PasswordType::class,
                    'invalid_message' => 'Les deux mots de passe ne correspondent pas.',
                    'options' => ['attr' => ['autocomplete' => 'new-password']],
                    'first_options' => [
                        'label' => $isNew ? 'Mot de passe' : 'Nouveau mot de passe',
                        'help' => '8 caractères minimum.'.($isNew ? '' : ' Laisser vide pour garder le mot de passe actuel.'),
                    ],
                    'second_options' => ['label' => 'Confirmer le mot de passe'],
                    'constraints' => [new Length(min: 8, max: 4096), ...($isNew ? [new NotBlank()] : [])],
                ])
                ->setRequired($isNew)
                ->onlyOnForms(),
            ChoiceField::new('role', 'Rôle')
                ->setChoices(['Administrateur' => 'ROLE_ADMIN', 'Utilisateur' => 'ROLE_USER'])
                ->setRequired(true)
                ->setDisabled($isSelf)
                ->setHelp($isSelf ? 'Impossible de changer son propre rôle.' : 'Un administrateur a accès à toute l\'admin.'),
        ];
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->hashPassword($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->hashPassword($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    private function hashPassword(User $user): void
    {
        $plain = (string) ($this->getContext()->getRequest()->request->all('User')['plainPassword']['first'] ?? '');
        if ('' !== $plain) {
            $user->setPassword($this->passwordHasher->hashPassword($user, $plain));
        }
    }
}
