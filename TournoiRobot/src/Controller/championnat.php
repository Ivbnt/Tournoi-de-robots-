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
}
