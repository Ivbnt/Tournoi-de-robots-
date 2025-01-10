<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;


class championnat extends AbstractController
{
    #[Route('/championnat', name: 'app_championnat')]
    public function index(): Response
    {
        $user = $this->getUser();
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('championnats/championnat.html.twig', [
            'controller_name' => 'ChampionnatController', 'user' => $user
        ]);
    }

    #[Route('/tournois-dashboard', name: 'app_tournoisDashboard')]
    public function indexTournois(): Response
    {
        $user = $this->getUser();
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('championnats/tournoisDashBoard.html.twig', [
            'controller_name' => 'TournoisController', 'user' => $user
        ]);
    }

    #[Route('/tournois-nomtournois', name: 'app_tournois')]
    public function indexTournoisDetails(): Response
    {
        $user = $this->getUser();
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('championnats/tournoiDetails.html.twig', [
            'controller_name' => 'TournoisController', 'user' => $user
        ]);
    }

        

}
