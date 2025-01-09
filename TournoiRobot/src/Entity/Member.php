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

    #[ORM\Column(length: 255)]
    private ?string $memberFirstName = null;

    #[ORM\Column(length: 255)]
    private ?string $memberLastName = null;

    #[ORM\ManyToOne(inversedBy: 'members')]
    private ?User $userId = null;

    /**
     * @var Collection<int, Team>
     */
    #[ORM\ManyToMany(targetEntity: Team::class, inversedBy: 'members')]
    private Collection $teamId;

    public function __construct()
    {
        $this->teamId = new ArrayCollection();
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
    

    public function getMemberFirstName(): ?string
    {
        return $this->memberFirstName;
    }

    public function setMemberFirstName(string $memberFirstName): static
    {
        $this->memberFirstName = $memberFirstName;

        return $this;
    }

    public function getMemberLastName(): ?string
    {
        return $this->memberLastName;
    }

    public function setMemberLastName(string $memberLastName): static
    {
        $this->memberLastName = $memberLastName;

        return $this;
    }

    public function getUserId(): ?User
    {
        return $this->userId;
    }

    public function setUserId(?User $userId): static
    {
        $this->userId = $userId;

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
}
