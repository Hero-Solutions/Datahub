<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use App\DTO\ProfileEditData;

class ProfileEditFormType extends AbstractType
{
    public function __construct(private readonly AuthorizationCheckerInterface $authChecker)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('username', null, [
                'attr' => ['class' => 'form-control'],
            ])
            ->add('firstName', null, [
                'label' => 'First name',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('lastName', null, [
                'label' => 'Last name',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('email', EmailType::class, [
                'attr' => ['class' => 'form-control'],
            ]);

        $isGranted = $this->authChecker->isGranted('ROLE_ADMIN');

        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) use ($isGranted): void {
            if (!$isGranted) {
                return;
            }

            $form = $event->getForm();

            $form->add('roles', ChoiceType::class, [
                'choices' => [
                    'Manager' => 'ROLE_MANAGER',
                    'Consumer' => 'ROLE_CONSUMER',
                ],
                'required' => false,
                'multiple' => true,
                'attr' => ['class' => 'form-control'],
            ]);

            $form->add('enabled', CheckboxType::class, [
                'label' => 'Inactive / Active account',
                'required' => false,
            ]);
        });

        $builder
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'required' => $options['create'],
                'first_options' => [
                    'label' => 'Password',
                    'attr' => ['class' => 'form-control'],
                ],
                'second_options' => [
                    'label' => 'Repeat Password',
                    'attr' => ['class' => 'form-control'],
                ],
            ])
            ->add('newUserBtn', SubmitType::class, [
                'label' => $options['submitLabel'],
                'attr' => ['class' => 'btn btn-lg btn-success btn-block'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ProfileEditData::class,
            'create' => true,
            'submitLabel' => 'Update this user',
        ]);
    }
}
