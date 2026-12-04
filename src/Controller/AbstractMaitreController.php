<?php
/**
 * Created by PhpStorm.
 * User: davidannebicque
 * Date: 01/03/2019
 * Time: 18:14
 */

namespace App\Controller;


use App\Entity\Equipe;
use App\Entity\Game;
use App\Repository\EquipeRepository;
use App\Repository\GameRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

abstract class AbstractMaitreController extends AbstractController
{
    /** @var Game  */
    protected $gameActif;

    /** @var Equipe[] */
    protected $equipes;

    public function __construct(EquipeRepository $equipesRepository, GameRepository $gamesRepository, SessionInterface $session)
    {
        $session->set('game', 1); //todo:  récupérer par rapport au maitre
        $this->gameActif = $gamesRepository->find($session->get('game'));

        if ($this->gameActif !== null)
        {
            $this->equipes = $equipesRepository->findBy(array('game' => $this->gameActif->getId()));
            $session->set('game', $this->gameActif->getId());
        } else {
            //redirect
        }
    }
}
