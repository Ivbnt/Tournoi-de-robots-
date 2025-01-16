<?php

namespace App\Entity;

use App\Repository\EncounterRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EncounterRepository::class)]
class Encounter
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $state = null;

    #[ORM\Column(nullable: true)]
    private ?int $scoreGreen = null;

    #[ORM\Column(nullable: true)]
    private ?int $scoreBlue = null;

    #[ORM\ManyToOne(inversedBy: 'encounters')]
    private ?Tournament $tournament = null;

    #[ORM\ManyToOne(inversedBy: 'matches')]
    private ?KnockoutTournament $knockoutTournament = null;

    #[ORM\Column(nullable: true)]
    private ?int $roundNumber = null;

    #[ORM\ManyToOne(inversedBy: 'encounters')]
    private ?Team $greenTeam = null;

    #[ORM\ManyToOne(inversedBy: 'encounters')]
    private ?Team $blueTeam = null;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private ?bool $isForfeitBlue = null;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private ?bool $isForfeitGreen = null;

    #[ORM\Column]
    private ?bool $isKnockout = false;

    #[ORM\Column]
    private bool $isThirdPlace = false;

    public function getIsThirdPlace(): bool
    {
        return $this->isThirdPlace;
    }

    public function setIsThirdPlace(bool $isThirdPlace): self
    {
        $this->isThirdPlace = $isThirdPlace;
        return $this;
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getState(): ?string
    {
        return $this->state;
    }

    public function setState(string $state): static
    {
        $this->state = $state;

        return $this;
    }

    public function getScoreGreen(): ?int
    {
        return $this->scoreGreen;
    }

    public function setScoreGreen(?int $scoreGreen): static
    {
        $this->scoreGreen = $scoreGreen;

        return $this;
    }

    public function getScoreBlue(): ?int
    {
        return $this->scoreBlue;
    }

    public function setScoreBlue(?int $scoreBlue): static
    {
        $this->scoreBlue = $scoreBlue;

        return $this;
    }

    public function getTournament(): ?Tournament
    {
        return $this->tournament;
    }

    public function setTournament(?Tournament $tournament): static
    {
        $this->tournament = $tournament;

        return $this;
    }

    public function getKnockoutTournament(): ?KnockoutTournament
    {
        return $this->knockoutTournament;
    }

    public function setKnockoutTournament(?KnockoutTournament $knockoutTournament): static
    {
        $this->knockoutTournament = $knockoutTournament;

        return $this;
    }

    public function getRoundNumber(): ?int
    {
        return $this->roundNumber;
    }

    public function setRoundNumber(?int $roundNumber): static
    {
        $this->roundNumber = $roundNumber;

        return $this;
    }

    public function getGreenTeam(): ?Team
    {
        return $this->greenTeam;
    }

    public function setGreenTeam(?Team $greenTeam): static
    {
        $this->greenTeam = $greenTeam;

        return $this;
    }

    public function getBlueTeam(): ?Team
    {
        return $this->blueTeam;
    }

    public function setBlueTeam(?Team $blueTeam): static
    {
        $this->blueTeam = $blueTeam;

        return $this;
    }



    public function isForfeitBlue(): ?bool
    {
        return $this->isForfeitBlue;
    }

    public function setForfeitBlue(?bool $isForfeitBlue): static
    {
        $this->isForfeitBlue = $isForfeitBlue;

        return $this;
    }

    public function isForfeitGreen(): ?bool
    {
        return $this->isForfeitGreen;
    }

    public function setForfeitGreen(?bool $isForfeitGreen): static
    {
        $this->isForfeitGreen = $isForfeitGreen;

        return $this;
    }

    public function isKnockout(): ?bool
    {
        return $this->isKnockout;
    }

    public function setKnockout(bool $isKnockout): static
    {
        $this->isKnockout = $isKnockout;

        return $this;
    }

}
