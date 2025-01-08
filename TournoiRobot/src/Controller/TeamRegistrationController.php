<?php

namespace App\Controller;

use App\Entity\Team;
use App\Entity\Member;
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
        if ($request->isMethod('POST')) {
            // Récupérer les données du formulaire
            $teamName = $request->request->get('teamName');
            $members = $request->request->all();

            // Récupérer l'utilisateur connecté
            $creator = $this->getUser();
            if (!$creator) {
                throw $this->createAccessDeniedException("Vous devez être connecté pour créer une équipe.");
            }

            // Créer une nouvelle équipe
            $team = new Team();
            $team->setTeamName($teamName);
            $team->setCreator($creator); // Associer le créateur à l'équipe, mais ne pas le mettre dans la table Member

            // Sauvegarder l'équipe dans la base de données
            $entityManager->persist($team);

            // Ajouter les membres fournis dans le formulaire
            foreach ($members as $key => $value) {
                if (preg_match('/^memberName\d+$/', $key)) {
                    $memberNumber = preg_replace('/\D/', '', $key); // Récupérer le numéro du membre
                    $emailKey = "memberEmail" . $memberNumber;

                    $member = new Member();
                    $member->setEmail($members[$emailKey]); // Email fourni dans le formulaire
                    $member->addTeamId($team); // Associer le membre à l'équipe

                    $entityManager->persist($member);
                }
            }

            // Flusher les données dans la base de données
            $entityManager->flush();

            // Redirection ou affichage d'un message de succès
            return $this->redirectToRoute('app_home');
        }

        // Afficher le formulaire
        return $this->render('team/teamRegistration.html.twig');
    }
}
