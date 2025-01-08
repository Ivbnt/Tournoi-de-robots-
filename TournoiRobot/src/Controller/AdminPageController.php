<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;


<<<<<<< HEAD
<<<<<<< HEAD
class AdminPageController extends AbstractController
{
    #[Route('/adminTeams', name: 'app_adminTeams')]
    public function indexTeams(): Response
<<<<<<< HEAD
    {
        $user = $this->getUser();
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('adminControl/adminTeams/adminTeams.html.twig', [
            'controller_name' => 'AdminPageController', 'user' => $user
        ]);
    }

    #[Route('/adminTournament', name: 'app_adminTournament')]
    public function indexTournament(): Response
    {
        $user = $this->getUser();
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('adminControl/adminTournament/adminTournament.html.twig', [
            'controller_name' => 'AdminPageController', 'user' => $user
        ]);
    }

    #[Route('/adminUsers', name: 'app_adminUsers')]
    public function indexUsers(): Response
    {
        $user = $this->getUser();
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('adminControl/adminUsers/adminUsers.html.twig', [
            'controller_name' => 'AdminPageController', 'user' => $user
=======
class HomeController extends AbstractController
=======
class AdminPageController extends AbstractController
>>>>>>> 6d10ffa (TemplateAdminv1)
{
    #[Route('/adminControl', name: 'app_admin')]
    public function index(): Response
    {
        $user = $this->getUser();
        //$error = $authenticationUtils->getLastAuthenticationError();
<<<<<<< HEAD
        return $this->render('home/index.html.twig', [
            'controller_name' => 'HomeController', 'user' => $user
>>>>>>> 5129559 (Sauvegarde1)
=======
        return $this->render('adminControl/admin.html.twig', [
            'controller_name' => 'adminControl', 'user' => $user
>>>>>>> 6d10ffa (TemplateAdminv1)
=======
    {
        $user = $this->getUser();
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('adminControl/adminTeams/adminTeams.html.twig', [
            'controller_name' => 'AdminPageController', 'user' => $user
        ]);
    }

    #[Route('/adminTournament', name: 'app_adminTournament')]
    public function indexTournament(): Response
    {
        $user = $this->getUser();
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('adminControl/adminTournament/adminTournament.html.twig', [
            'controller_name' => 'AdminPageController', 'user' => $user
        ]);
    }

    #[Route('/adminUsers', name: 'app_adminUsers')]
    public function indexUsers(): Response
    {
        $user = $this->getUser();
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('adminControl/adminUsers/adminUsers.html.twig', [
            'controller_name' => 'AdminPageController', 'user' => $user
>>>>>>> d40fdf9 (Ajout-routes-admin)
        ]);
    }
}
