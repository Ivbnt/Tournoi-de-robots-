<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\UserRepository;
use App\Repository\EncounterRepository;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\User;
use App\Repository\TournamentRepository;
use App\Service\ScoreMatchService;
use App\Service\TournamentService;

#[Route('/admin')]
class AdminPanelController extends AbstractController
{

    private ScoreMatchService $scoreService;
    private TournamentService $tournamentService;

    public function __construct(ScoreMatchService $scoreService, TournamentService $tournamentService)
    {
        $this->scoreService = $scoreService;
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

    #[Route('/set-score', name: 'app_set_score')]
    public function setScorePost(EncounterRepository $encounterRepository, TournamentRepository $tournamentRepository): Response
    {
        $encounters = $this->scoreService->ongoingMatch($encounterRepository);
        $tournaments = $this->tournamentService->ongoingTournament($tournamentRepository);
        return $this->render('set_score/scoreIndex.html.twig', [
            'tournaments' => $tournaments,
            'encounters' => $encounters,
        ]);
    }
}