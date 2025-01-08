<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AdminController extends AbstractController
{
    private $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

<<<<<<< HEAD
    #[Route('/admin', name: 'app_admin')]
    public function index(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        return $this->render('admin/admin.html.twig', [
            'controller_name' => 'AdminController',
        ]);
    }
=======
>>>>>>> team

    #[Route('/admin/incarner', name:'app_incarner')]
    public function incarner(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $user = $this->userIncarner();
        if ($user) {
            return $this->redirectToRoute('app_home', ['_switch_user' => $user->getEmail()]);
        }
        
        return new Response('Utilisateur non trouvé', Response::HTTP_NOT_FOUND);
    }

    private function userIncarner(): ?User
    {
        return $this->userRepository->findOneBy(['email' => 'user@user.com']);
    }
}
