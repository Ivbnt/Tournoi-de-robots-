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


    #[Route('/admin-user-modif', name: 'app_adminModifUser')]
    public function indexAdminModifUser(): Response
    {
        $user = $this->getUser();
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('admin/adminModifUser.html.twig', [
            'controller_name' => 'AdminPanelController', 'user' => $user
        ]);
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
    public function setScoreDone(Request $request, TeamRepository $teamRepository, TeamRepository $tournamentRepository,EncounterRepository $encounterRepository, int $tournamentId): Response
    {

        $equipeBleueId = $request->request->get('id1');
        $equipeVerteId = $request->request->get('id2');
        $scoreBleu = $request->request->get('scoreBleu');
        $scoreVert = $request->request->get('scoreVert');
        
        if (empty($equipeBleueId) || empty($equipeVerteId) || empty($scoreBleu) || empty($scoreVert)) {
            $this->addFlash('error', 'Veuillez remplir tous les champs du formulaire.');
            return $this->redirectToRoute('app_admin_set_score_tournament');
        }

        $tournament = $tournamentRepository->find($tournamentId);
        if (!$tournament) {
            $this->addFlash('error', 'Tournoi introuvable.');
            return $this->redirectToRoute('app_admin_set_score_tournament');
        }

        $equipeBleue = $teamRepository->find($equipeBleueId);
        $equipeVerte = $teamRepository->find($equipeVerteId);
        
        if (!$equipeBleue || !$equipeVerte) {
            $this->addFlash('error', 'Une ou plusieurs équipes sont introuvables.');
            return $this->redirectToRoute('app_admin_set_score_tournament');
        }

        $encounter = $encounterRepository->findOneBy([
            'blueTeam' => $equipeBleue,
            'greenTeam' => $equipeVerte,
            'tournament' => $tournament
        ]);

        if($encounter){
            $encounter->setScoreBlue($scoreBleu);
            $encounter->setScoreGreen($scoreVert);
            $encounter->setState("Terminé");
            if ($scoreBleu == $scoreVert){
                $equipeBleue->setTotalPoint() = $equipeBleue->getTotalPoint() + 1;
                $equipeVerte->setTotalPoint() = $equipeVerte->getTotalPoint() + 1;
            }
            else if ($scoreBleu > $scoreVert){
                $equipeBleue->setTotalPoint() = $equipeBleue->getTotalPoint() + 3;
            }
            else {
                $equipeVerte->setTotalPoint() = $equipeVerte->getTotalPoint() + 3;
            }
        }

        $equipeTemp = $equipeBleue;
        $equipeBleue = $equipeVerte;
        $equipeVerte = $equipeTemp;


        if(!$encounter){
            $encounter = $encounterRepository->findOneBy([
                'blueTeam' => $equipeBleue,
                'greenTeam' => $equipeVerte,
                'tournament' => $tournament
            ]);
            $encounter->setScoreBlue($scoreBleu);
            $encounter->setScoreGreen($scoreVert);
            $encounter->setState("Terminé");
            if ($scoreBleu == $scoreVert){
                $equipeBleue->setTotalPoint() = $equipeBleue->getTotalPoint() + 1;
                $equipeVerte->setTotalPoint() = $equipeVerte->getTotalPoint() + 1;
            }
            else if ($scoreBleu > $scoreVert){
                $equipeBleue->setTotalPoint() = $equipeBleue->getTotalPoint() + 3;
            }
            else {
                $equipeVerte->setTotalPoint() = $equipeVerte->getTotalPoint() + 3;
            }
        }

        if (!$encounter) {
            $this->addFlash('error', 'Aucune rencontre trouvée pour ces équipes.');
            return $this->redirectToRoute('app_home_set_score_team');
        }
        

        $encounterRepository->save($encounter, true);

        $this->addFlash('success', 'Les scores ont été mis à jour avec succès.');

        return $this->redirectToRoute('app_admin_set_score_tournament');
    }
}