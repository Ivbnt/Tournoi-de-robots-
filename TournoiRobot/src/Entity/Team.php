<?php

namespace App\Entity;

use App\Repository\TeamRepository;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity(repositoryClass: TeamRepository::class)]
class Team
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255,unique:true)]
    private ?string $teamName = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'teamCreator')]
    #[ORM\JoinColumn(nullable: false)] // une équipe doit avoir un créateur
    private ?User $creator = null;


    /**
     * @var Collection<int, Member>
     */
    #[ORM\ManyToMany(targetEntity: Member::class, mappedBy: 'teamId')]
    private Collection $members;

    #[ORM\ManyToOne(inversedBy: 'teamId')]
    private ?Tournament $tournament = null;

    #[ORM\Column(length: 255)]
    private ?string $status = null;

    #[ORM\Column]
    private ?int $totalPoint = null;

    #[ORM\OneToMany(targetEntity: Encounter::class, mappedBy: 'blueTeam', cascade: ['remove'], orphanRemoval: true)]
    private Collection $blueTeamEncounters;

    /**
     * @var Collection<int, Encounter>
     */
    #[ORM\OneToMany(targetEntity: Encounter::class, mappedBy: 'greenTeam', cascade: ['remove'], orphanRemoval: true)]
    private Collection $encounters;

    public function __construct()
    {
        $this->members = new ArrayCollection();
        $this->encounters = new ArrayCollection();
        $this->blueTeamEncounters = new ArrayCollection();
    }



    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTeamName(): ?string
    {
        return $this->teamName;
    }

    public function setTeamName(string $teamName): static
    {
        $this->teamName = $teamName;

        return $this;
    }

    public function getCreator(): ?User
    {
        return $this->creator;
    }

    public function setCreator(?User $creator): static
    {
        $this->creator = $creator;

        if ($creator && !$creator->getTeamCreator()->contains($this)) {
            $creator->addTeamCreator($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, Member>
     */
    public function getMembers(): Collection
    {
        return $this->members;
    }

    public function addMember(Member $member): static
    {
        if (!$this->members->contains($member)) {
            $this->members->add($member);
            $member->addTeamId($this);
        }

        return $this;
    }

    public function removeMember(Member $member): static
    {
        if ($this->members->removeElement($member)) {
            $member->removeTeamId($this);
        }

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

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getTotalPoint(): ?int
    {
        return $this->totalPoint;
    }

    public function setTotalPoint(int $totalPoint): static
    {
        $this->totalPoint = $totalPoint;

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
            $encounter->setGreenTeam($this);
        }

        return $this;
    }

    public function removeEncounter(Encounter $encounter): static
    {
        if ($this->encounters->removeElement($encounter)) {
            // set the owning side to null (unless already changed)
            if ($encounter->getGreenTeam() === $this) {
                $encounter->setGreenTeam(null);
            }
        }

        return $this;
    }

    public function getBlueTeamEncounters(): Collection
    {
        return $this->blueTeamEncounters;
    }

    public function addBlueTeamEncounter(Encounter $encounter): static
    {
        if (!$this->blueTeamEncounters->contains($encounter)) {
            $this->blueTeamEncounters->add($encounter);
            $encounter->setBlueTeam($this);
        }

        return $this;
    }

    public function removeBlueTeamEncounter(Encounter $encounter): static
    {
        if ($this->blueTeamEncounters->removeElement($encounter)) {
            // set the owning side to null (unless already changed)
            if ($encounter->getBlueTeam() === $this) {
                $encounter->setBlueTeam(null);
            }
        }

        return $this;
    }
}
