<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\UserRepository;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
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
        return $this->render('admin/adminUsers.html.twig', [
            'users' => $userRepository->findAll(),
        ]);
    }

    #[Route('/admin/add-role', name: 'app_admin_add_role', methods: ['POST'])]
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


    #[Route('/admin/del-user', name: 'app_admin_del_user', methods: ['POST'])]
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
}