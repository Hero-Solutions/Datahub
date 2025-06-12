<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use App\DTO\ClientEditData;

class ClientEditFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('applicationName', TextType::class, [
                'label' => 'Application name',
                'attr' => [
                    'class' => 'form-control',
                ],
            ])
            ->add('redirectUris', TextType::class, [
                'label' => 'Redirect URIs',
                'attr' => [
                    'class' => 'form-control',
                ],
                'required' => false,
                'empty_data' => '',
            ])
            ->add('allowedGrantTypes', ChoiceType::class, [
                'choices'  => [
                    'Authorization code'    => 'authorization_code',
                    'Implicit'              => 'implicit',
                    'User credentials'      => 'password',
                    'Client credentials'    => 'client_credentials',
                    'Refresh token'         => 'refresh_token',
                ],
                'required' => true,
                'empty_data' => 'ROLE_CONSUMER',
                'multiple' => true,
                'expanded' => false,
                'attr' => [
                    'class' => 'form-control',
                ],
            ])
            ->add('newClientBtn', SubmitType::class, [
                'label' => $options['submitLabel'],
                'attr' => [
                    'class' => 'btn btn-lg btn-success btn-block',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ClientEditData::class,
            'create'     => true,
            'submitLabel' => 'Update client',
        ]);
    }
}
