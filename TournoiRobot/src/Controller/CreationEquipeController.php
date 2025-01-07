<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CreationEquipeController extends AbstractController
{
    #[Route('/creation-equipe', name: 'app_creation_equipe')]
    public function index(): Response
    {
        return $this->render('creation_equipe/index.html.twig', [
            'controller_name' => 'CreationEquipeController',
        ]);
    }
}
