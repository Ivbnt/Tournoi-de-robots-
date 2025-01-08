<?php

namespace App\Controller;

use App\Entity\Team;
use App\Entity\Member;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class TeamRegistrationController extends AbstractController
{
    #[Route("/teamRegistration", name: "app_team_registration", methods: ["GET", "POST"])]
    public function register(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('L\'utilisateur connecté n\'est pas une instance valide.');
        }
        
        if (!$this->getUser()) {
            // Rediriger les utilisateurs non connectés vers la page d'accueil
            return $this->redirectToRoute('app_home');
        }

         // Vérifier si l'utilisateur a déjà une équipe
        $existingTeam = $entityManager->getRepository(Team::class)->findOneBy(['creator' => $user]);


        if ($request->isMethod('POST')) {

            // Gestion de l'enregistrement d'une nouvelle équipe
            $teamName = $request->request->get('teamName');
            $existingTeamByName = $entityManager->getRepository(Team::class)->findOneBy(['teamName' => $teamName]);

            // Vérifier que l'utilisateur connecté est bien une instance de App\Entity\User
            $creator = $this->getUser();
            if (!$creator instanceof User) {
                throw new \LogicException('L\'utilisateur connecté n\'est pas valide ou non authentifié.');
            }

            if ($existingTeamByName) {
                $this->addFlash('error', 'A team with this name already exists. Please choose another name.');
                return $this->redirectToRoute('app_team_registration');
            }

            // Récupérer les données du formulaire
            $teamName = $request->request->get('teamName');

            // Vérifier si une équipe avec le même nom existe déjà
            $existingTeam = $entityManager->getRepository(Team::class)->findOneBy(['teamName' => $teamName]);
            if ($existingTeam) {
                // Afficher un message d'erreur et retourner à la page de création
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
            $creatorMember->setEmail($creator->getEmail()); // Utiliser l'email de l'utilisateur connecté
            $creatorMember->setMemberFirstName($creator->getUserFirstName()); // Utiliser l'email de l'utilisateur connecté
            $creatorMember->setMemberLastName($creator->getUserLastName()); // Utiliser l'email de l'utilisateur connecté
            $creatorMember->addTeamId($team); // Associer le membre à l'équipe
            $entityManager->persist($creatorMember);

            // Ajouter les autres membres fournis dans le formulaire
            foreach ($request->request->all() as $key => $value) {
                if (preg_match('/^memberEmail\\d+$/', $key)) {
                    $index = preg_replace('/[^0-9]/', '', $key);
            
                    // Récupérer les prénoms et noms associés
                    $firstNameKey = "memberFirstName{$index}";
                    $lastNameKey = "memberLastName{$index}";
            
                    $firstName = $request->request->get($firstNameKey);
                    $lastName = $request->request->get($lastNameKey);
            
                    // Validation stricte : Vérifiez que tous les champs sont remplis
                    if (empty($firstName) || empty($lastName) || empty($value)) {
                        $this->addFlash('error', "Member {$index} must have a first name, last name, and email.");
                        return $this->redirectToRoute('app_team_registration');
                    }
            
                    // Créer un membre uniquement si toutes les données sont valides
                    $member = new Member();
                    $member->setEmail($value);
                    $member->setMemberFirstName($firstName);
                    $member->setMemberLastName($lastName);
                    $member->addTeamId($team);
            
                    $entityManager->persist($member);
                }
            }
            
            

            // Flusher les données dans la base de données
            $entityManager->flush();

            // Afficher un message de succès
            $this->addFlash('success', 'Team created successfully!');
            return $this->redirectToRoute('app_home');
        }

        // Afficher le formulaire
        return $this->render('team/teamRegistration.html.twig', [
            'existingTeam' => $existingTeam,
            'maxTeamsReached' => false, // L'utilisateur n'a pas encore atteint la limite
        ]);
    }

}