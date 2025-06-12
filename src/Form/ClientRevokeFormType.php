<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

class ClientRevokeFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('cancelRevokeTokensBtn', SubmitType::class, [
                'label' => 'Cancel action',
                'attr' => ['class' => 'btn btn-lg btn-default btn-block'],
            ])
            ->add('revokeTokensBtn', SubmitType::class, [
                'label' => 'Revoke all tokens',
                'attr' => ['class' => 'btn btn-lg btn-danger btn-block'],
            ]);
    }
}
