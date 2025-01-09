<?php

namespace App\Controller;

use App\Entity\Team;
use App\Entity\Member;
use App\Entity\User;
use App\Repository\TeamRepository; // <-- Ajouter ce use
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
        TeamRepository $teamRepository // <-- Injecter le repository ici
    ): Response
    {
        $user = $this->getUser();
        if (!$user || !$user instanceof User) {
            // Rediriger l'utilisateur vers la page d'accueil ou la page de connexion
            return $this->redirectToRoute('app_home');
        }
        
        
        if (!$this->getUser()) {
            // Rediriger les utilisateurs non connectés vers la page d'accueil
            return $this->redirectToRoute('app_home');
        }

        // Récupérer toutes les équipes déjà créées
        $allTeams = $teamRepository->findAll();

        // Vérifier si l'utilisateur a déjà une équipe
        $existingTeam = $entityManager->getRepository(Team::class)->findOneBy(['creator' => $user]);

        if ($request->isMethod('POST')) {
            // Gestion de l'enregistrement d'une nouvelle équipe
            $teamName = $request->request->get('teamName');
            $existingTeamByName = $entityManager->getRepository(Team::class)->findOneBy(['teamName' => $teamName]);

            // Vérifier que l'utilisateur connecté est bien une instance de App\Entity\User
            $creator = $this->getUser();
            if (!$creator instanceof User) {
                throw new \LogicException("L'utilisateur connecté n'est pas valide ou non authentifié.");
            }

            if ($existingTeamByName) {
                $this->addFlash('error', 'A team with this name already exists. Please choose another name.');
                return $this->redirectToRoute('app_team_registration');
            }

            // Vérifier encore si une équipe avec le même nom existe déjà
            $existingTeam = $entityManager->getRepository(Team::class)->findOneBy(['teamName' => $teamName]);
            if ($existingTeam) {
                $this->addFlash('error', 'A team with this name already exists. Please choose another name.');
                return $this->redirectToRoute('app_team_registration');
            }

            // Créer une nouvelle équipe
            $team = new Team();
            $team->setTeamName($teamName);
            $team->setCreator($creator);

            // Sauvegarder l'équipe dans la base de données
            $entityManager->persist($team);

            // Ajouter le créateur en tant que membre de l'équipe
            $creatorMember = new Member();
            $creatorMember->setEmail($creator->getEmail());
            $creatorMember->setMemberFirstName($creator->getUserFirstName());
            $creatorMember->setMemberLastName($creator->getUserLastName());
            $creatorMember->addTeamId($team);
            $entityManager->persist($creatorMember);

            // Ajouter les autres membres du formulaire
            foreach ($request->request->all() as $key => $value) {
                if (preg_match('/^memberEmail\\d+$/', $key)) {
                    $index = preg_replace('/[^0-9]/', '', $key);
            
                    $firstNameKey = "memberFirstName{$index}";
                    $lastNameKey = "memberLastName{$index}";
            
                    $firstName = $request->request->get($firstNameKey);
                    $lastName = $request->request->get($lastNameKey);

                    // Validation stricte
                    if (empty($firstName) || empty($lastName) || empty($value)) {
                        $this->addFlash('error', "Member {$index} must have a first name, last name, and email.");
                        return $this->redirectToRoute('app_team_registration');
                    }
            
                    $member = new Member();
                    $member->setEmail($value);
                    $member->setMemberFirstName($firstName);
                    $member->setMemberLastName($lastName);
                    $member->addTeamId($team);
            
                    $entityManager->persist($member);
                }
            }

            // Sauvegarder en BDD
            $entityManager->flush();

            $this->addFlash('success', 'Team created successfully!');
            return $this->redirectToRoute('app_home');
        }

        // Rendre la vue
        return $this->render('team/teamRegistration.html.twig', [
            'existingTeam' => $existingTeam,
            'maxTeamsReached' => false,
            'teams' => $allTeams // <-- Passer toutes les équipes au template
        ]);
    }

    #[Route('/member/{id}/delete', name: 'app_member_delete', methods: ['POST'])]
    public function delete(Member $member, EntityManagerInterface $em): Response
    {

        $team = $member->getTeamId()->first(); // Récupère la première Team associée

        if ($team && $team->getCreator() && $member->getEmail() === $team->getCreator()->getEmail()) {
            $this->addFlash('error', "Impossible de supprimer le créateur de l'équipe.");
            return $this->redirectToRoute('app_team_registration');
        }

        // Vérification d'autorisation (facultatif)
        $em->remove($member);
        $em->flush();

        // Message flash + redirection
        $this->addFlash('success', 'Membre supprimé avec succès.');
        return $this->redirectToRoute('app_team_registration'); 
    }

    #[Route('/member/{id}/edit-inline', name: 'app_member_edit_inline', methods: ['POST'])]
    public function editInline(Member $member, Request $request, EntityManagerInterface $em,\App\Repository\MemberRepository $memberRepository): Response
    {

        $team = $member->getTeamId()->first();

        // Vérifier si c’est le créateur
        if ($team && $team->getCreator() && $member->getEmail() === $team->getCreator()->getEmail()) {
            // Décider si on bloque complètement ou si on autorise juste le changement de nom/prénom
            // Bloquons tout pour la démo
            $this->addFlash('error', "Impossible de modifier le créateur de l'équipe.");
            return $this->redirectToRoute('app_team_registration');
        }

        // Récupérer les données du formulaire
        $newFirstName = $request->request->get('firstName');
        $newLastName = $request->request->get('lastName');
        $newEmail = $request->request->get('email');

        // Validation simple
        if (empty($newFirstName) || empty($newLastName) || empty($newEmail)) {
            $this->addFlash('error', 'Veuillez remplir tous les champs pour modifier le membre.');
            return $this->redirectToRoute('app_team_registration');
        }

        $existingMember = $memberRepository->findOneByEmailAndTeam($newEmail, $team);

        if ($existingMember && $existingMember->getId() !== $member->getId()) {
            // Un autre Member que celui qu'on modifie possède déjà cet email
            $this->addFlash('error', "Un membre avec l'email « $newEmail » existe déjà dans cette équipe.");
            return $this->redirectToRoute('app_team_registration');
        }

        // Mettre à jour les champs du Member
        $member->setMemberFirstName($newFirstName);
        $member->setMemberLastName($newLastName);
        $member->setEmail($newEmail);

        // Enregistrer en base
        $em->flush();

        // Message flash
        $this->addFlash('success', 'Membre mis à jour avec succès !');

        // Redirection vers la liste d’équipes (ou la même page)
        return $this->redirectToRoute('app_team_registration');
    }


    
    #[Route('/team/{id}/add-member', name: 'app_team_add_member', methods: ['POST'])]
    public function addMember(Team $team, Request $request, EntityManagerInterface $em, \App\Repository\MemberRepository $memberRepository ): Response
    {
        // Récupérer les valeurs du formulaire
        $firstName = $request->request->get('firstName');
        $lastName = $request->request->get('lastName');
        $email = $request->request->get('email');

        // Validation simple
        if (empty($firstName) || empty($lastName) || empty($email)) {
            $this->addFlash('error', 'Veuillez remplir tous les champs.');
            return $this->redirectToRoute('app_team_registration');
        }

        $existingMember = $memberRepository->findOneByEmailAndTeam($email, $team);

        if ($existingMember) {
            $this->addFlash('error', "Un membre avec l'email « $email » existe déjà dans cette équipe.");
            return $this->redirectToRoute('app_team_registration');
        }

        // Créer le nouveau Member
        $member = new Member();
        $member->setMemberFirstName($firstName);
        $member->setMemberLastName($lastName);
        $member->setEmail($email);
        $member->addTeamId($team);

        // Sauvegarder
        $em->persist($member);
        $em->flush();

        $this->addFlash('success', 'Nouveau membre ajouté avec succès !');

        // Redirection
        return $this->redirectToRoute('app_team_registration');
    }

}
