<?php

namespace App\Entity;

use App\Repository\MemberRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MemberRepository::class)]
class Member
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $email = null;

    /**
     * @var Collection<int, Team>
     */
    #[ORM\ManyToMany(targetEntity: Team::class)]
    private Collection $teamId;

    #[ORM\ManyToMany(targetEntity: Team::class, mappedBy: 'members')]
    private Collection $teams;

    public function __construct()
    {
        $this->teamId = new ArrayCollection();
        $this->teams = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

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
        }

        return $this;
    }

    public function removeTeamId(Team $teamId): static
    {
        $this->teamId->removeElement($teamId);

        return $this;
    }
    
    public function getTeams(): Collection
    {
        return $this->teams;
    }
}
