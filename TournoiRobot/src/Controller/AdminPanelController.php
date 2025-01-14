<?php

namespace App\Controller;

use App\Entity\Encounter;
use App\Entity\Tournament;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\UserRepository;
use App\Repository\EncounterRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Doctrine\ORM\EntityManagerInterface;
use App\Form\NewTournamentFormType;

use App\Repository\TeamRepository;
use App\Repository\TournamentRepository;
use App\Service\ScoreMatchService;
use App\Service\TournamentService;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Psr\Log\LoggerInterface;

#[Route('/admin')]
class AdminPanelController extends AbstractController
{

    private TournamentService $tournamentService;

    public function __construct(TournamentService $tournamentService)
    {
        $this->tournamentService = $tournamentService;
    }

    #[Route('', name: 'app_admin_redirect')]
    public function adminRedirect(): Response
    {
        return $this->redirectToRoute('app_admin_index');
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

    #[Route('/incarner', name: 'app_admin_incarner', methods: ['POST'])]
    public function incarner(Request $request, UserRepository $userRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $data = json_decode($request->getContent(), true);
        if (!isset($data['userId'])) {
            return $this->json(['error' => 'userId is required'], Response::HTTP_BAD_REQUEST);
        }
        
        $userId = $data['userId'];
        $user = $userRepository->find($userId);
        
        if (!$user) {
            return $this->json(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }
        
        return $this->redirectToRoute('app_home', ['_switch_user' => $user->getUserIdentifier()]);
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


    #[Route('/admin-index', name: 'app_adminIndex')]
    public function indexAdmin(): Response
    {
        $user = $this->getUser();
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('admin/adminIndex.html.twig', [
            'controller_name' => 'AdminPanelController', 'user' => $user
        ]);
    }


    #[Route('/admin-user-modif', name: 'app_admin_modif_user', methods: ['POST'])]
    public function indexAdminModifUser(Request $request,UserRepository $userRepository): Response
    {
        $data = json_decode($request->getContent(), true);
        $userId = $data['userId'];
        $user = $userRepository->find($userId);

        if (!$user) {
            return new JsonResponse(['error' => 'User not found'], 404);
        }
        
        return new JsonResponse(['redirect' => $this->generateUrl('app_admin_view_user', ['id' => $user->getId()])]);
    
    }

    #[Route('/admin-user/{id}', name: 'app_admin_view_user')]
    public function viewUser($id, UserRepository $userRepository): Response
    {
        $user = $userRepository->find($id);
        $admin = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute('app_home');  // or show an error
        }

        return $this->render('admin/adminModifUser.html.twig', [
            'user' => $user,'admin' => $admin
        ]);
    }

    #[Route('/admin-update-user', name: 'app_admin_update_user', methods: ['POST'])]
    public function adminUpdateUser(Request $request,UserRepository $userRepository, EntityManagerInterface $entityManager): Response
    {
        $data = json_decode($request->getContent(), true);
        $userId = $data['userId'];
        $userFirstName = $data['userFirstName'];
        $userLastName = $data['userLastName'];
        $userEmail = $data['userEmail'];
        if ($userId == null || $userFirstName == null || $userLastName == null || $userEmail == null ) {
            return new JsonResponse(['error' => 'Missing data'], 403);
        }

        $user = $userRepository->find($userId);

        if (!$user) {
            return new JsonResponse(['error' => 'User not found'], 404);
        }
        
        $user->setUserFirstName($userFirstName);
        $user->setUserLastName($userLastName);
        $user->setEmail($userEmail);

        $entityManager->persist($user);
        $entityManager->flush();
    

        return new JsonResponse(['success' => true]);
    }

    #[Route('/admin-update-password',name: 'app_admin_update_password', methods: ['POST'])]
    public function adminUpdatePassword(Request $request,UserRepository $userRepository, EntityManagerInterface $entityManager,UserPasswordHasherInterface $userPasswordHasher,LoggerInterface $logger): Response
    {
        try {

            $rawContent = $request->getContent();
            $logger->debug('Raw request content: ' . $rawContent);
            

            $data = json_decode($rawContent, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $logger->error('JSON decode error: ' . json_last_error_msg());
                return new JsonResponse(['error' => 'Invalid JSON data'], 400);
            }
            
            $logger->debug('Decoded data: ' . print_r($data, true));

            if (!isset($data['userId'])) {
                $logger->error('Missing userId in request');
                return new JsonResponse(['error' => 'Missing userId'], 400);
            }

            $user = $userRepository->find($data['userId']);
            if (!$user) {
                $logger->error('User not found with ID: ' . $data['userId']);
                return new JsonResponse(['error' => 'User not found'], 404);
            }
            

            if (isset($data['password']) && $data['password'] !== '') {
                try {
                    $hashedPassword = $userPasswordHasher->hashPassword($user, $data['password']);
                    $user->setPassword($hashedPassword);
                    $entityManager->persist($user);
                    $entityManager->flush();
                    $logger->info('Password updated successfully for user ID: ' . $data['userId']);
                    return new JsonResponse(['success' => true, 'message' => 'Password updated successfully']);
                } catch (\Exception $e) {
                    $logger->error('Error hashing/saving password: ' . $e->getMessage());
                    throw $e;
                }
            }
            
            $logger->info('No password update required for user ID: ' . $data['userId']);
            return new JsonResponse(['success' => true, 'message' => 'No password update required']);
            
        } catch (\Exception $e) {
            $logger->error('Error in adminUpdatePassword: ' . $e->getMessage());
            $logger->error('Stack trace: ' . $e->getTraceAsString());
            
            return new JsonResponse([
                'error' => 'Failed to update password',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    #[Route('/gestion-tournament',name: 'app_adminTournament')]
    public function create(Request $request, EntityManagerInterface $entityManager): Response
    {
        $tournament = new Tournament();
        
        $form = $this->createForm(NewTournamentFormType::class, $tournament);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $tournament->setTournamentCreatorId($this->getUser());
            $entityManager->persist($tournament);
            $entityManager->flush();

            return $this->redirectToRoute('app_home'); // or another route
        }
        
        return $this->render('admin/adminTournament.html.twig', [
            'form' => $form,
        ]);
    }
    
}