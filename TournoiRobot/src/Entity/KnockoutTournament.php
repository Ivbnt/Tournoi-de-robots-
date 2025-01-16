<?php

namespace App\Entity;

use App\Repository\KnockoutTournamentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: KnockoutTournamentRepository::class)]
class KnockoutTournament
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $depth = null;

    /**
     * @var Collection<int, Encounter>
     */
    #[ORM\OneToMany(targetEntity: Encounter::class, mappedBy: 'knockoutTournament')]
    private Collection $matches;


    #[ORM\ManyToOne(inversedBy: 'knockoutTournaments')]
    private ?Tournament $tournament = null;


    public function __construct()
    {
        $this->matches = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDepth(): ?int
    {
        return $this->depth;
    }

    public function setDepth(int $depth): static
    {
        $this->depth = $depth;

        return $this;
    }

    /**
     * @return Collection<int, Encounter>
     */
    public function getMatches(): Collection
    {
        return $this->matches;
    }

    public function addMatch(Encounter $match): static
    {
        if (!$this->matches->contains($match)) {
            $this->matches->add($match);
            $match->setKnockoutTournament($this);
        }

        return $this;
    }

    public function removeMatch(Encounter $match): static
    {
        if ($this->matches->removeElement($match)) {
            // set the owning side to null (unless already changed)
            if ($match->getKnockoutTournament() === $this) {
                $match->setKnockoutTournament(null);
            }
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


}
