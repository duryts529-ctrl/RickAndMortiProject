<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity]
#[ORM\Table(name: 'episode')]
class Episode
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $airDate = null;

    #[ORM\Column]
    private ?int $season = null;

    #[ORM\Column]
    private ?int $episodeNumber = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $url = null;

    #[ORM\ManyToMany(targetEntity: Character::class, inversedBy: 'episodes')]
    #[ORM\JoinTable(name: 'episode_characters')]
    #[ORM\JoinColumn(name: 'episode_id', referencedColumnName: 'id')]
    #[ORM\InverseJoinColumn(name: 'character_id', referencedColumnName: 'id')]
    private Collection $characters;

    #[ORM\OneToMany(targetEntity: Review::class, mappedBy: 'episode', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $reviews;

    public function __construct()
    {
        $this->characters = new ArrayCollection();
        $this->reviews = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getName(): ?string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }
    public function getAirDate(): ?\DateTimeImmutable { return $this->airDate; }
    public function setAirDate(\DateTimeImmutable $airDate): static { $this->airDate = $airDate; return $this; }
    public function getSeason(): ?int { return $this->season; }
    public function setSeason(int $season): static { $this->season = $season; return $this; }
    public function getEpisodeNumber(): ?int { return $this->episodeNumber; }
    public function setEpisodeNumber(int $episodeNumber): static { $this->episodeNumber = $episodeNumber; return $this; }
    public function getUrl(): ?string { return $this->url; }
    public function setUrl(string $url): static { $this->url = $url; return $this; }
    public function getCharacters(): Collection { return $this->characters; }
    public function addCharacter(Character $character): static {
        if (!$this->characters->contains($character)) { $this->characters[] = $character; }
        return $this;
    }
    public function removeCharacter(Character $character): static {
        $this->characters->removeElement($character); return $this;
    }
    public function getReviews(): Collection { return $this->reviews; }
    public function addReview(Review $review): static {
        if (!$this->reviews->contains($review)) {
            $this->reviews[] = $review;
            $review->setEpisode($this);
        }
        return $this;
    }
    public function removeReview(Review $review): static {
        if ($this->reviews->removeElement($review)) {
            if ($review->getEpisode() === $this) { $review->setEpisode(null); }
        }
        return $this;
    }
}
