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
use App\Entity\User;
use App\Repository\TeamRepository;
use App\Repository\TournamentRepository;
use App\Service\ScoreMatchService;
use App\Service\TournamentService;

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

    #[Route('/set-score-tournament', name: 'app_admin_set_score_tournament')]
    public function setScoreTournament(TournamentRepository $tournamentRepository): Response
    {
        $tournaments = $this->tournamentService->ongoingTournament($tournamentRepository);
        return $this->render('set_score/scoreTournament.html.twig', [
            'tournaments' => $tournaments
        ]);
    }

    #[Route('/set-score-team', name: 'app_admin_set_score_team', methods: 'POST')]
    public function setScoreTeam(Request $request, TournamentRepository $tournamentRepository): Response
    {
        $tournamentId = $request->request->get('id');
        if (empty($tournamentId)) {
            $this->addFlash('error', 'Aucun tournoi sélectionné.');
            return $this->redirectToRoute('app_admin_set_score_tournament');
        }
        $tournament = $tournamentRepository->find($tournamentId);
        $teams = $tournament->getTeamId();
        return $this->render('set_score/scoreTeams.html.twig', [
            'teams' => $teams,
            'tournament' => $tournament
        ]);
    }
    
    #[Route('/set-score-done/{tournamentId}', name: 'app_admin_set_score_done', methods: 'POST')]
    public function setScoreDone(
        Request $request, 
        TeamRepository $teamRepository, 
        TournamentRepository $tournamentRepository,
        EncounterRepository $encounterRepository,
        EntityManagerInterface $entityManager,
        int $tournamentId
    ): Response
    {
        $equipeBleueId = $request->request->get('id1');
        $equipeVerteId = $request->request->get('id2');
        $scoreBleu = $request->request->get('scoreBleu');
        $scoreVert = $request->request->get('scoreVert');

        $tournament = $tournamentRepository->find($tournamentId);
        $equipeBleue = $teamRepository->find($equipeBleueId);
        $equipeVerte = $teamRepository->find($equipeVerteId);
        
        if (!$tournament || !$equipeBleue || !$equipeVerte) {
            $this->addFlash('error', 'Données invalides.');
            return $this->redirectToRoute('app_admin_set_score_tournament');
        }

        $encounter = $encounterRepository->findOneBy([
            'blueTeam' => $equipeBleue,
            'greenTeam' => $equipeVerte,
            'tournament' => $tournament
        ]);

        if (!$encounter) {
            $encounter = $encounterRepository->findOneBy([
                'blueTeam' => $equipeVerte,
                'greenTeam' => $equipeBleue,
                'tournament' => $tournament
            ]);
            if ($encounter) {
                $tempEquipe = $equipeBleue;
                $equipeBleue = $equipeVerte;
                $equipeVerte = $tempEquipe;
                
                $tempScore = $scoreBleu;
                $scoreBleu = $scoreVert;
                $scoreVert = $tempScore;
            }
        }

        if (!$encounter) {
            $this->addFlash('error', 'Aucune rencontre trouvée pour ces équipes.');
            return $this->redirectToRoute('app_admin_set_score_tournament');
        }

        $oldScoreBleu = $encounter->getScoreBlue();
        $oldScoreVert = $encounter->getScoreGreen();

        if ($oldScoreBleu !== null && $oldScoreVert !== null) {
            if ($oldScoreBleu === 'F') {
                $equipeBleue->setTotalPoint($equipeBleue->getTotalPoint() + 1);
                $equipeVerte->setTotalPoint($equipeVerte->getTotalPoint() - 1);
            } elseif ($oldScoreVert === 'F') {
                $equipeVerte->setTotalPoint($equipeVerte->getTotalPoint() + 1);
                $equipeBleue->setTotalPoint($equipeBleue->getTotalPoint() - 1);
            } elseif ($oldScoreBleu === $oldScoreVert) {
                $equipeBleue->setTotalPoint($equipeBleue->getTotalPoint() - 1);
                $equipeVerte->setTotalPoint($equipeVerte->getTotalPoint() - 1);
            } elseif ($oldScoreBleu > $oldScoreVert) {
                $equipeBleue->setTotalPoint($equipeBleue->getTotalPoint() - 3);
            } else {
                $equipeVerte->setTotalPoint($equipeVerte->getTotalPoint() - 3);
            }
        }

        if (strtoupper($scoreBleu) === 'F') {
            $encounter->setScoreBlue(0);
            $encounter->setScoreGreen(0);
            $encounter->setForfeitBlue(true);
            $encounter->setForfeitGreen(false);
            $equipeBleue->setTotalPoint($equipeBleue->getTotalPoint() - 1);
            $equipeVerte->setTotalPoint($equipeVerte->getTotalPoint() + 1);
        } elseif (strtoupper($scoreVert) === 'F') {
            $encounter->setScoreBlue(0);
            $encounter->setScoreGreen(0);
            $encounter->setForfeitBlue(false);
            $encounter->setForfeitGreen(true);
            $equipeVerte->setTotalPoint($equipeVerte->getTotalPoint() - 1);
            $equipeBleue->setTotalPoint($equipeBleue->getTotalPoint() + 1);

        } elseif (strtoupper($scoreBleu) === 'F' && strtoupper($scoreVert) === 'F'){
            $encounter->setScoreBlue(0);
            $encounter->setScoreGreen(0);
            $encounter->setForfeitBlue(true);
            $encounter->setForfeitGreen(true);
            $equipeBleue->setTotalPoint($equipeBleue->getTotalPoint() - 1);
            $equipeVerte->setTotalPoint($equipeVerte->getTotalPoint() - 1);
        } else {
            $encounter->setScoreBlue((int)$scoreBleu);
            $encounter->setScoreGreen((int)$scoreVert);
            $encounter->setForfeitBlue(false);
            $encounter->setForfeitGreen(false);
            if ($encounter->getScoreBlue() === $encounter->getScoreGreen()) {
                $equipeBleue->setTotalPoint($equipeBleue->getTotalPoint() + 1);
                $equipeVerte->setTotalPoint($equipeVerte->getTotalPoint() + 1);
            } elseif ($encounter->getScoreBlue() > $encounter->getScoreGreen()) {
                $equipeBleue->setTotalPoint($equipeBleue->getTotalPoint() + 3);
            } else {
                $equipeVerte->setTotalPoint($equipeVerte->getTotalPoint() + 3);
            }
        }
        $encounter->setState("Terminé");

        $entityManager->persist($encounter);
        $entityManager->persist($equipeBleue);
        $entityManager->persist($equipeVerte);
        $entityManager->flush();

        $this->addFlash('success', 'Les scores ont été mis à jour avec succès.');
        return $this->redirectToRoute('app_admin_set_score_tournament');
    }
}