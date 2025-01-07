<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;


class AdminPageController extends AbstractController
{
    #[Route('/adminControl', name: 'app_admin')]
    public function index(): Response
    {
        $user = $this->getUser();
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('adminControl/admin.html.twig', [
            'controller_name' => 'adminControl', 'user' => $user
        ]);
    }
}
