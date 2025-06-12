<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

class ProfileDeleteFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('cancelDeleteUserBtn', SubmitType::class, [
                'label' => 'Cancel action',
                'attr' => ['class' => 'btn btn-lg btn-secondary btn-block'],
            ])
            ->add('deleteUserBtn', SubmitType::class, [
                'label' => 'Delete this user',
                'attr' => ['class' => 'btn btn-lg btn-danger btn-block'],
            ]);
    }
}
