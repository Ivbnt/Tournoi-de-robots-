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
use App\Entity\Team;
use App\Entity\Member;

use App\Repository\TeamRepository;
use App\Repository\MemberRepository;
use App\Repository\TournamentRepository;
use App\Service\ScoreMatchService;
use App\Service\TournamentService;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN', statusCode: 403)]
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
        return $this->redirectToRoute('app_adminIndex');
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
            if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_home');
        }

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
    public function indexAdminTeam(EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        // Fetch all tournaments from the database
        $tournaments = $em->getRepository(Tournament::class)->findAll();
        
        // Fetch all teams with their tournament and members relationships
        $teams = $em->getRepository(Team::class)->createQueryBuilder('t')
            ->leftJoin('t.tournament', 'tournament')
            ->leftJoin('t.members', 'members') // Add this line to join members
            ->addSelect('tournament')
            ->addSelect('members')    // Add this line to select members
            ->getQuery()
            ->getResult();
    
        // Manually serialize the teams data
        $teamsData = [];
        foreach ($teams as $team) {
            $membersData = [];
            foreach ($team->getMembers() as $member) {
                $membersData[] = [
                    'id' => $member->getId(),
                    'memberFirstName' => $member->getMemberFirstName(),
                    'memberLastName' => $member->getMemberLastName(),
                    'email' => $member->getEmail()
                ];
            }
    
            $teamsData[] = [
                'id' => $team->getId(),
                'teamName' => $team->getTeamName(),
                'tournament' => [
                    'id' => $team->getTournament()->getId(),
                    'tournamentName' => $team->getTournament()->getTournamentName(),
                ],
                'members' => $membersData,
            ];
        }
    
        return $this->render('admin/adminTeams.html.twig', [
            'controller_name' => 'AdminPanelController',
            'user' => $user,
            'tournaments' => $tournaments,
            'teams' => $teamsData,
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

    #[Route('/update-team', name: 'app_update_team', methods: ['POST'])]
    public function updateTeam(Request $request, EntityManagerInterface $entityManager, TeamRepository $teamRepository, TournamentRepository $tournamentRepository): JsonResponse
    {
        $data = $request->request->all();

        $teamId = $data['teamId'];
        $teamName = $data['teamName'];
        $tournamentId = $data['tournamentId'];

        $team = $teamRepository->find($teamId);
        if (!$team) {
            return new JsonResponse(['error' => 'Team not found'], 404);
        }

        $tournament = $tournamentRepository->find($tournamentId);
        if (!$tournament) {
            return new JsonResponse(['error' => 'Tournament not found'], 404);
        }

        // Update team details
        $team->setTeamName($teamName);
        $team->setTournament($tournament);

        $entityManager->persist($team);
        $entityManager->flush();

        return new JsonResponse(['success' => 'Team updated successfully']);
    }

    #[Route('/add-player', name: 'app_add_player', methods: ['POST'])]
    public function addPlayer(Request $request, EntityManagerInterface $entityManager, TeamRepository $teamRepository): JsonResponse
    {
        $data = $request->request->all();

        $teamId = $data['teamId'];
        $firstName = $data['firstName'];
        $lastName = $data['lastName'];
        $email = $data['email'];

        $team = $teamRepository->find($teamId);
        if (!$team) {
            return new JsonResponse(['error' => 'Team not found'], 404);
        }

        // Create a new player
        $player = new Member();
        $player->setMemberFirstName($firstName);
        $player->setMemberLastName($lastName);
        $player->setEmail($email);
        $player->setUserId($this->getUser()); // Assuming the logged-in user is the creator

        // Add the player to the team
        $team->addMember($player);

        $entityManager->persist($player);
        $entityManager->persist($team);
        $entityManager->flush();

        return new JsonResponse(['success' => 'Player added successfully']);
    }

    #[Route('/remove-player', name: 'app_remove_player', methods: ['POST'])]
    public function removePlayer(Request $request, EntityManagerInterface $entityManager, TeamRepository $teamRepository, MemberRepository $memberRepository): JsonResponse
    {
        $data = $request->request->all();

        $teamId = $data['teamId'];
        $playerId = $data['playerId'];

        $team = $teamRepository->find($teamId);
        if (!$team) {
            return new JsonResponse(['error' => 'Team not found'], 404);
        }

        $player = $memberRepository->find($playerId);
        if (!$player) {
            return new JsonResponse(['error' => 'Player not found'], 404);
        }

        // Remove the player from the team
        $team->removeMember($player);

        $entityManager->persist($team);
        $entityManager->flush();

        return new JsonResponse(['success' => 'Player removed successfully']);
    }

    #[Route('/get-team/{id}', name: 'app_get_team', methods: ['GET'])]
    public function getTeam(int $id, TeamRepository $teamRepository): JsonResponse
    {
        $team = $teamRepository->find($id);

        if (!$team) {
            return new JsonResponse(['error' => 'Team not found'], 404);
        }

        // Create array of member data
        $members = $team->getMembers()->map(function($member) {
            return [
                'id' => $member->getId(),
                'memberFirstName' => $member->getMemberFirstName(),
                'memberLastName' => $member->getMemberLastName(),
                'email' => $member->getEmail()
            ];
        })->toArray();

        // Create team data array
        $teamData = [
            'id' => $team->getId(),
            'teamName' => $team->getTeamName(),
            'tournament' => [
                'id' => $team->getTournament()->getId(),
                'tournamentName' => $team->getTournament()->getTournamentName()
            ],
            'members' => $members
        ];

        return new JsonResponse($teamData);
    }

    #[Route('/edit-player', name: 'app_edit_player', methods: ['POST'])]
    public function editPlayer(Request $request, EntityManagerInterface $entityManager, MemberRepository $memberRepository): JsonResponse
    {
        $data = $request->request->all();
        $playerId = $data['playerId'];
        $firstName = $data['firstName'];
        $lastName = $data['lastName'];
        $email = $data['email'];

        $player = $memberRepository->find($playerId);
        if (!$player) {
            return new JsonResponse(['error' => 'Player not found'], 404);
        }

        // Update player details
        $player->setMemberFirstName($firstName);
        $player->setMemberLastName($lastName);
        $player->setEmail($email);

        $entityManager->persist($player);
        $entityManager->flush();

        return new JsonResponse(['success' => 'Player updated successfully']);
    }
    
    #[Route('/del-team', name: 'app_admin_del_team', methods: ['POST'])]
    public function delTeam(Request $request, TeamRepository $teamRepository, EntityManagerInterface $entityManager): Response
    {
        $data = json_decode($request->getContent(), true);

        if (!$data || !isset($data['teamId'])) {
            return $this->json(['error' => 'Invalid input'], Response::HTTP_BAD_REQUEST);
        }

        $teamId = $data['teamId'];
    
        
        $team = $teamRepository->find($teamId);
        if (!$team) {
            return $this->json(['error' => 'Team not found'], Response::HTTP_NOT_FOUND);
        }
        
        $entityManager->remove($team);
        $entityManager->flush();
    
        return $this->redirectToRoute('app_adminTeam');
    }

}