<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'review')]
class Review
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $author = null;

    #[ORM\Column(type: 'text')]
    private ?string $text = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $publishedAt = null;

    #[ORM\Column(type: 'decimal', precision: 3, scale: 2)]
    private ?string $rating = null;

    #[ORM\ManyToOne(targetEntity: Episode::class, inversedBy: 'reviews', cascade: ['persist'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?Episode $episode = null;

    public function getId(): ?int { return $this->id; }
    public function getAuthor(): ?string { return $this->author; }
    public function setAuthor(string $author): static { $this->author = $author; return $this; }
    public function getText(): ?string { return $this->text; }
    public function setText(string $text): static { $this->text = $text; return $this; }
    public function getPublishedAt(): ?\DateTimeImmutable { return $this->publishedAt; }
    public function setPublishedAt(\DateTimeImmutable $publishedAt): static { $this->publishedAt = $publishedAt; return $this; }
    public function getRating(): ?string { return $this->rating; }
    public function setRating(string $rating): static { $this->rating = $rating; return $this; }
    public function getEpisode(): ?Episode { return $this->episode; }
    public function setEpisode(?Episode $episode): static { $this->episode = $episode; return $this; }
}
