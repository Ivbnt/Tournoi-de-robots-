<?php

namespace App\Entity;

use App\Repository\TournamentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TournamentRepository::class)]
class Tournament
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $tournamentName = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $startDate = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $endDate = null;

    #[ORM\Column(length: 255)]
    private ?string $place = null;

    #[ORM\Column(length: 255)]
    private ?string $description = null;


    /**
     * @var Collection<int, Encounter>
     */
    #[ORM\OneToMany(targetEntity: Encounter::class, mappedBy: 'tournament')]
    private Collection $encounters;

    /**
     * @var Collection<int, Team>
     */
    #[ORM\OneToMany(targetEntity: Team::class, mappedBy: 'tournament')]
    private Collection $teamId;

    #[ORM\ManyToOne(inversedBy: 'tournaments')]
    private ?User $tournamentCreatorId = null;

    /**
     * @var Collection<int, KnockoutTournament>
     */
    #[ORM\OneToMany(targetEntity: KnockoutTournament::class, mappedBy: 'tournament')]
    private Collection $knockoutTournaments;

    public function __construct()
    {
        $this->encounters = new ArrayCollection();
        $this->teamId = new ArrayCollection();
        $this->knockoutTournaments = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTournamentName(): ?string
    {
        return $this->tournamentName;
    }

    public function setTournamentName(string $tournamentName): static
    {
        $this->tournamentName = $tournamentName;

        return $this;
    }

    public function getStartDate(): ?\DateTimeInterface
    {
        return $this->startDate;
    }

    public function setStartDate(\DateTimeInterface $startDate): static
    {
        $this->startDate = $startDate;

        return $this;
    }

    public function getEndDate(): ?\DateTimeInterface
    {
        return $this->endDate;
    }

    public function setEndDate(\DateTimeInterface $endDate): static
    {
        $this->endDate = $endDate;

        return $this;
    }

    public function getPlace(): ?string
    {
        return $this->place;
    }

    public function setPlace(string $place): static
    {
        $this->place = $place;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    /**
     * @return Collection<int, Encounter>
     */
    public function getEncounters(): Collection
    {
        return $this->encounters;
    }

    public function addEncounter(Encounter $encounter): static
    {
        if (!$this->encounters->contains($encounter)) {
            $this->encounters->add($encounter);
            $encounter->setTournament($this);
        }

        return $this;
    }

    public function removeEncounter(Encounter $encounter): static
    {
        if ($this->encounters->removeElement($encounter)) {
            // set the owning side to null (unless already changed)
            if ($encounter->getTournament() === $this) {
                $encounter->setTournament(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Team>
     */
    public function getTeamId(): Collection
    {
        return $this->teamId;
    }

    public function addTeamId(Team $teamId): static
    {
        if (!$this->teamId->contains($teamId)) {
            $this->teamId->add($teamId);
            $teamId->setTournament($this);
        }

        return $this;
    }

    public function removeTeamId(Team $teamId): static
    {
        if ($this->teamId->removeElement($teamId)) {
            // set the owning side to null (unless already changed)
            if ($teamId->getTournament() === $this) {
                $teamId->setTournament(null);
            }
        }

        return $this;
    }

    public function getTournamentCreatorId(): ?User
    {
        return $this->tournamentCreatorId;
    }

    public function setTournamentCreatorId(?User $tournamentCreatorId): static
    {
        $this->tournamentCreatorId = $tournamentCreatorId;

        return $this;
    }

    /**
     * @return Collection<int, KnockoutTournament>
     */
    public function getKnockoutTournaments(): Collection
    {
        return $this->knockoutTournaments;
    }

    public function addKnockoutTournament(KnockoutTournament $knockoutTournament): static
    {
        if (!$this->knockoutTournaments->contains($knockoutTournament)) {
            $this->knockoutTournaments->add($knockoutTournament);
            $knockoutTournament->setTournament($this);
        }

        return $this;
    }

    public function removeKnockoutTournament(KnockoutTournament $knockoutTournament): static
    {
        if ($this->knockoutTournaments->removeElement($knockoutTournament)) {
            // set the owning side to null (unless already changed)
            if ($knockoutTournament->getTournament() === $this) {
                $knockoutTournament->setTournament(null);
            }
        }

        return $this;
    }
}
