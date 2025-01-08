<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\UserRepository;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\User;

#[Route('/admin')]
class AdminPanelController extends AbstractController
{
    private $userRepository;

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
        $user = $this->getUser();
        if ($user == null) {
            return $this->redirectToRoute('app_home');
        } 
        return $this->render('admin/adminUsers.html.twig', [
            'users' => $userRepository->findAll(),'user' => $user
        ]);
    }

    #[Route('/add-role', name: 'app_admin_add_role', methods: ['POST'])]
    public function addRole(Request $request, UserRepository $userRepository, EntityManagerInterface $entityManager): Response
    {
        $data = json_decode($request->getContent(), true);
        $userId = $data['userId'];
        $role = $data['role'];

        
        $user = $userRepository->find($userId);
        if (!$user) {
            return $this->json(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        
        $roles = $user->getRoles();

        // Toggle the role (remove it if already present, add it if not)
        if (in_array($role, $roles)) {
            // Remove the role
            $roles = array_filter($roles, fn($r) => $r !== $role);
        } else {
            // Add the role
            $roles[] = $role;
        }

        // Set updated roles
        $user->setRoles($roles);

        // Persist the changes
        $entityManager->flush();

        return $this->json(['success' => 'Role updated successfully']);
    }


    #[Route('/del-user', name: 'app_admin_del_user', methods: ['POST'])]
    public function delUser(Request $request, UserRepository $userRepository, EntityManagerInterface $entityManager): Response
    {
        $data = json_decode($request->getContent(), true);
        $userId = $data['userId'];
    
        
        $user = $userRepository->find($userId);
        if (!$user) {
            return $this->json(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }
    
        
        $entityManager->remove($user);
        $entityManager->flush();
    
        return $this->json(['success' => 'User deleted successfully']);
    }

    #[Route('/incarner', name:'app_admin_incarner')]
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

    #[Route('/gestion-team', name: 'app_adminTeam')]
    public function indexAdminTeam(): Response
    {
        $user = $this->getUser();
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('admin/adminTeams.html.twig', [
            'controller_name' => 'AdminPanelController', 'user' => $user
        ]);
    }

    #[Route('/gestion-tournament', name: 'app_adminTournament')]
    public function indexAdminTournament(): Response
    {
        $user = $this->getUser();
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('admin/adminTournament.html.twig', [
            'controller_name' => 'AdminPanelController', 'user' => $user
        ]);
    }

    #[Route('/admin-index', name: 'app_adminIndex')]
    public function indexAdmin(): Response
    {
        $user = $this->getUser();
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('admin/adminIndex.html.twig', [
            'controller_name' => 'AdminPanelController', 'user' => $user
        ]);
    }


    #[Route('/admin-user-modif', name: 'app_adminModifUser')]
    public function indexAdminModifUser(): Response
    {
        $user = $this->getUser();
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('admin/adminModifUser.html.twig', [
            'controller_name' => 'AdminPanelController', 'user' => $user
        ]);
    }
}