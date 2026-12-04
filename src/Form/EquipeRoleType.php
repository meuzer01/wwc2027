<?php

namespace App\Form;

use App\Entity\EquipeRole;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EquipeRoleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nbCDD')
            ->add('nbEmbaucheFreelance')
            ->add('nbEmbaucheCDD')
            ->add('nbFreelance')
            ->add('equipe')
            ->add('role')
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => EquipeRole::class,
        ]);
    }
}
