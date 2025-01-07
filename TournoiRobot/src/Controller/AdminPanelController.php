<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\UserRepository;

#[Route('/admin')]
class AdminPanelController extends AbstractController
{

    #[Route('', name: 'app_admin_redirect')]
    public function adminRedirect(): Response
    {
        return $this->redirectToRoute('app_admin_index');
    }

    #[Route('/index', name:'app_admin_index', methods: ['GET'])]
    public function index(): Response
    {
        $user = $this->getUser();
        if ($user == null) {
            return $this->redirectToRoute('app_home');
        } 
        $roles = $user->getRoles();
        if (!in_array("ROLE_ADMIN" ,$roles)) {
            return $this->redirectToRoute('app_home');
        }


        return $this->render('admin/admin.html.twig', [
            'controller_name' => 'HomeController', 'user' => $user
        ]);
    }

    #[Route('/list-users',name: 'app_admin_list_users')]
    public function list_users(UserRepository $userRepository): Response
    {
        return $this->render('admin/users.html.twig', [
            'users' => $userRepository->findAll(),
        ]);
    }
}