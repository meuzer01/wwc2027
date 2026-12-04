<?php

namespace App\Form;

use App\Entity\Offre;
use App\Entity\TypeProjet;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OffreType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class)
            ->add('descriptioncourte', TextareaType::class)
            ->add('descriptionlongue', TextareaType::class)
            ->add('prixmin', TextType::class)
            ->add('prixmax', TextType::class)
            ->add('visible')
            ->add('deadline')
            ->add('fichier', FileType::class)
            ->add('typeprojet', EntityType::class, ['class' => TypeProjet::class, 'choice_label' => 'libelle'])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Offre::class,
        ]);
    }
}
