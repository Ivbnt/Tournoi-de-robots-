<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;


class HomeController extends AbstractController
{
    #[Route('', name: 'app_home_redirection')]
    public function redirectionHome(): Response
    {
        return $this->redirectToRoute('app_home');
    }

    #[Route('/home', name: 'app_home')]
    public function index(): Response
    {
        $user = $this->getUser();
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('home/index.html.twig', [
            'controller_name' => 'HomeController', 'user' => $user
        ]);
    }
}
