<?php

namespace App\Form;

use App\Entity\Game;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class GameType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('periode')
            ->add('nbpoints')
            ->add('nbpointsmax')
            ->add('nbequipes')
            ->add('coeffChargePat')
            ->add('coeffChargeSalaire')
            ->add('tauxdecouvert')
            ->add('locationMateriel')
            ->add('montantImpot')
            ->add('tauxInteret')
            ->add('coeffElectricite')
            ->add('coeffTelephonie')
            ->add('coeffDeplacement')
            ->add('coeffAutres')
            ->add('penaliteMachine')
            ->add('penaliteSurface')
            ->add('penaliteFreelance')
            ->add('nbJourMois')
            ->add('nompartie')
            ->add('pause')
            ->add('active')
            ->add('phase')
            ->add('timenext')
            ->add('initTresorerieDecaissement')
            ->add('initActifMateriel')
            ->add('initActifDispo')
            ->add('initMateriel')
            ->add('maitre')
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Game::class,
        ]);
    }
}
