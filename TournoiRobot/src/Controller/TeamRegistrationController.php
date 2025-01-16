<?php

namespace App\Controller;

use App\Entity\Team;
use App\Entity\Member;
use App\Entity\User;
use App\Entity\Tournament;
use App\Repository\TournamentRepository;
use App\Repository\TeamRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class TeamRegistrationController extends AbstractController
{
    #[Route("/teamRegistration", name: "app_team_registration", methods: ["GET", "POST"])]
    public function register(
        Request $request,
        EntityManagerInterface $entityManager,
        TeamRepository $teamRepository,
        \App\Repository\MemberRepository $memberRepository,
        TournamentRepository $tournamentRepository 
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_home');
        }

        $tournaments = $tournamentRepository->findAll();// a changer evec le truc de evan
        $allTeams = $teamRepository->findBy(['creator' => $user]);
        $existingTeam = $entityManager->getRepository(Team::class)
            ->findOneBy(['creator' => $user]);

        if ($request->isMethod('POST')) {
            $teamName = $request->request->get('teamName');
            $existingTeamByName = $entityManager->getRepository(Team::class)
                ->findOneBy(['teamName' => $teamName]);
            if ($existingTeamByName) {
                $this->addFlash('error', 'A team with this name already exists.');
                return $this->redirectToRoute('app_team_registration');
            }

            $tournamentId = $request->request->get('tournamentId');
            $tournament = $entityManager->getRepository(Tournament::class)->find($tournamentId);

            if (!$tournament) {
                $this->addFlash('error', 'Tournament not found.');
                return $this->redirectToRoute('app_team_registration');
            }

            $team = new Team();
            $team->setTeamName($teamName);
            $team->setCreator($user);
            $team->setTournament($tournament);
            $team->setStatus('pending');
            $team->setTotalPoint(0);

            $entityManager->persist($team);
            $entityManager->flush();

            $creatorEmail = $user->getEmail();
            $existingMember = $memberRepository->findOneByEmailAndTeam($creatorEmail, $team);
            if ($existingMember) {
                $this->addFlash('error', "Un membre avec l'email $creatorEmail existe déjà dans l'équipe.");
                return $this->redirectToRoute('app_team_registration');
            }

            $creatorMember = new Member();
            $creatorMember->setEmail($creatorEmail);
            $creatorMember->setMemberFirstName($user->getUserFirstName());
            $creatorMember->setMemberLastName($user->getUserLastName());
            $creatorMember->addTeamId($team);

            $entityManager->persist($creatorMember);
            $entityManager->flush();

            foreach ($request->request->all() as $key => $value) {
                if (preg_match('/^memberEmail(\d+)$/', $key)) {
                    $index = preg_replace('/\D/', '', $key);
                    $firstNameKey = "memberFirstName{$index}";
                    $lastNameKey  = "memberLastName{$index}";

                    $firstName = $request->request->get($firstNameKey);
                    $lastName  = $request->request->get($lastNameKey);
                    $email     = $value;

                    if (empty($firstName) || empty($lastName) || empty($email)) {
                        $this->addFlash('error', "Member {$index} must have a first name, last name, and email.");
                        return $this->redirectToRoute('app_team_registration');
                    }

                    $existingMember = $memberRepository->findOneByEmailAndTeam($email, $team);
                    if ($existingMember) {
                        $this->addFlash('error', "Un membre avec l'email « $email » existe déjà dans cette équipe.");
                        return $this->redirectToRoute('app_team_registration');
                    }

                    $member = new Member();
                    $member->setEmail($email);
                    $member->setMemberFirstName($firstName);
                    $member->setMemberLastName($lastName);
                    $member->addTeamId($team);

                    $entityManager->persist($member);
                }
            }

            $entityManager->flush();

            $this->addFlash('success', 'Team created successfully!');
            return $this->redirectToRoute('app_home');
        }

        return $this->render('team/teamRegistration.html.twig', [
            'existingTeam' => $existingTeam,
            'maxTeamsReached' => false,
            'teams' => $allTeams,
            'tournaments' => $tournaments
        ]);
    }

    #[Route('/member/{id}/edit-inline', name: 'app_member_edit_inline', methods: ['POST'])]
    public function editInline(Member $member, Request $request, EntityManagerInterface $em, \App\Repository\MemberRepository $memberRepository): Response
    {
        $user = $this->getUser();
        $team = $member->getTeamId()->first();

        if ($team->getCreator() !== $user) {
            $this->addFlash('error', "You do not have permission to edit this member.");
            return $this->redirectToRoute('app_team_registration');
        }

        $status = $team->getStatus();
        if (in_array($status, ['accepted'])) {
            $this->addFlash('error', "Impossible de supprimer une équipe dont le statut est '{$status}'.");
            return $this->redirectToRoute('app_team_registration');
        }
        if ($team && $team->getCreator() && $member->getEmail() === $team->getCreator()->getEmail()) {
            $this->addFlash('error', "Impossible de modifier le créateur de l'équipe.");
            return $this->redirectToRoute('app_team_registration');
        }

        $newFirstName = $request->request->get('firstName');
        $newLastName = $request->request->get('lastName');
        $newEmail = $request->request->get('email');

        if (empty($newFirstName) || empty($newLastName) || empty($newEmail)) {
            $this->addFlash('error', 'Veuillez remplir tous les champs pour modifier le membre.');
            return $this->redirectToRoute('app_team_registration');
        }

        $existingMember = $memberRepository->findOneByEmailAndTeam($newEmail, $team);

        if ($existingMember && $existingMember->getId() !== $member->getId()) {
            $this->addFlash('error', "Un membre avec l'email « $newEmail » existe déjà dans cette équipe.");
            return $this->redirectToRoute('app_team_registration');
        }

        $member->setMemberFirstName($newFirstName);
        $member->setMemberLastName($newLastName);
        $member->setEmail($newEmail);

        $em->flush();

        $this->addFlash('success', 'Membre mis à jour avec succès !');

        return $this->redirectToRoute('app_team_registration');
    }

    #[Route('/team/{id}/add-member', name: 'app_team_add_member', methods: ['POST'])]
    public function addMember(Team $team, Request $request, EntityManagerInterface $em, \App\Repository\MemberRepository $memberRepository): Response
    {
        $user = $this->getUser();

        if ($team->getCreator() !== $user) {
            $this->addFlash('error', "You do not have permission to add members to this team.");
            return $this->redirectToRoute('app_team_registration');
        }

        $status = $team->getStatus();
        if (in_array($status, ['accepted'])) {
            $this->addFlash('error', "Impossible de supprimer une équipe dont le statut est '{$status}'.");
            return $this->redirectToRoute('app_team_registration');
        }
        $firstName = $request->request->get('firstName');
        $lastName = $request->request->get('lastName');
        $email = $request->request->get('email');

        if (empty($firstName) || empty($lastName) || empty($email)) {
            $this->addFlash('error', 'Veuillez remplir tous les champs.');
            return $this->redirectToRoute('app_team_registration');
        }

        $existingMember = $memberRepository->findOneByEmailAndTeam($email, $team);

        if ($existingMember) {
            $this->addFlash('error', "Un membre avec l'email « $email » existe déjà dans cette équipe.");
            return $this->redirectToRoute('app_team_registration');
        }

        $member = new Member();
        $member->setMemberFirstName($firstName);
        $member->setMemberLastName($lastName);
        $member->setEmail($email);
        $member->addTeamId($team);

        $em->persist($member);
        $em->flush();

        $this->addFlash('success', 'Nouveau membre ajouté avec succès !');

        return $this->redirectToRoute('app_team_registration');
    }

    #[Route('/{id}/delete', name: 'app_member_delete', methods: ['POST'])]
    public function delete(Member $member, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        $team = $member->getTeamId()->first();

        if ($team->getCreator() !== $user) {
            $this->addFlash('error', "You do not have permission to delete this member.");
            return $this->redirectToRoute('app_team_registration');
        }

        $em->remove($member);
        $em->flush();

        $this->addFlash('success', 'Membre supprimé avec succès.');

        return $this->redirectToRoute('app_team_registration');
    }

    #[Route('/team/{id}/delete', name: 'app_team_delete', methods: ['POST'])]
    public function deleteTeam(Team $team, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();

        if ($team->getCreator() !== $user) {
            $this->addFlash('error', "You do not have permission to delete this team.");
            return $this->redirectToRoute('app_team_registration');
        }

        $status = $team->getStatus();
        if (in_array($status, ['accepted'])) {
            $this->addFlash('error', "Impossible de supprimer une équipe dont le statut est '{$status}'.");
            return $this->redirectToRoute('app_team_registration');
        }
        $members = $team->getMembers();
        foreach ($members as $member) {
            if ($member->getTeamId()->count() === 1) {
                $em->remove($member);
            }
        }

        $em->remove($team);
        $em->flush();

        $this->addFlash('success', 'Équipe supprimée avec succès !');
        return $this->redirectToRoute('app_team_registration');
    }

    #[Route('/team/{id}/resubmit', name: 'app_team_resubmit', methods: ['POST'])]
    public function resubmitTeam(Team $team, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();

        if ($team->getCreator() !== $user) {
            $this->addFlash('error', "You do not have permission to resubmit this team.");
            return $this->redirectToRoute('app_team_registration');
        }

        if ($team->getStatus() !== 'rejected') {
            $this->addFlash('error', "Impossible de redemander la validation si l'équipe n'est pas rejetée.");
            return $this->redirectToRoute('app_team_registration');
        }

        // On remet l’équipe en "pending"
        $team->setStatus('pending');
        $em->flush();

        $this->addFlash('success', 'Vous avez redemandé la validation de votre équipe.');
        return $this->redirectToRoute('app_team_registration');
    }

}
