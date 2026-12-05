<?php

namespace App\Twig;

use Symfony\Component\DependencyInjection\ContainerInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Class DAExtension
 * @package DA\KernelBundle\Twig
 */
class DAExtension extends AbstractExtension
{
    /**
     * @param ContainerInterface|null $container
     */
    public function __construct(protected ?\Symfony\Component\DependencyInjection\ContainerInterface $container = null)
    {
    }

    /**
     * @return array
     */
    public function getFilters()
    {
        return array(
            new TwigFilter('format_monetaire', array($this, 'format_monetaire'), ['is_safe' => ['html']]),
            new TwigFilter('mois', array($this, 'mois')),
        );
    }

    public function format_monetaire($montant): string
    {
        if($montant<0)
        {
            $texte = '<span style="color:red">'.number_format($montant,2,',',' ').' € </span>';
        }
        else
        {
            $texte =  '<span style="color:green">'.number_format($montant,2,',',' ').' € </span>';
        }

        return $texte;
    }

    public function heureJour(): string
    {
        $tab_jour = array('', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche');

        return $tab_jour[date('N')].' '.date('H:i');
    }

    /**
     * @param $var
     */
    public function mychr($var): string
    {
        return chr($var);
    }

    public function convertHeure($duree): string
    {
        $heure = floor($duree/60);
        $min = $duree-($heure*60);

        if ($heure < 10)
        {
            $heure = '0'.$heure;
        }

        if ($min < 10)
        {
            $min = '0'.$min;
        }

        return $heure.'h'.$min;
    }

    public function mois($mois): string
    {
        $t = array('', 'Janvier', 'Février', 'Mars','Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre');

        // Mois 13 (axe des graphiques après décembre) : on reboucle plutôt que d'échouer
        return $t[(((int) $mois - 1) % 12) + 1] ?? '';
    }

    public function getName(): string
    {
        return 'DA_extension';
    }
}
