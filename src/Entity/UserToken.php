<?php

namespace App\Entity;

use App\Repository\UserTokenRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserTokenRepository::class)]
class UserToken
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'userTokens')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\Column(length: 255)]
    private ?string $type = null;

    #[ORM\Column(length: 255)]
    private ?string $token_hash = null;

    #[ORM\Column(nullable: true)]
    private ?array $payload = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $expires_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $used_at = null;

    #[ORM\Column(nullable: true)]
    private ?int $attempts = null;

    public function decrementAttempts(): static
    {
        if ($this->getAttempts() >= 1)
            $this->setAttempts($this->getAttempts() - 1);
        return $this;
    }

    public function getAttempts(): ?int
    {
        return $this->attempts;
    }

    public function setAttempts(?int $attempts): static
    {
        $this->attempts = $attempts;
        if (($this->attempts) == 0) $this->setUsedAt(new \DateTimeImmutable());

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $User): static
    {
        $this->user = $User;

        return $this;
    }

    public function getTokenHash(): ?string
    {
        return $this->token_hash;
    }

    public function setTokenHash(string $token_hash): static
    {
        $this->token_hash = $token_hash;

        return $this;
    }

    public function getPayload(): ?array
    {
        return $this->payload;
    }

    public function setPayload(?array $payload): static
    {
        $this->payload = $payload;

        return $this;
    }

    public function getExpiresAt(): ?\DateTimeImmutable
    {
        return $this->expires_at;
    }

    public function setExpiresAt(\DateTimeImmutable $expires_at): static
    {
        $this->expires_at = $expires_at;

        return $this;
    }

    public function toString(): string
    {
        return $this->token_hash;
    }

    public function isValid(): bool
    {
        return match ($this->getType()) {

            '2fa_email' => $this->expires_at > new \DateTimeImmutable('now')
                && (null === $this->getUsedAt())
                && $this->getAttempts() > 0,

            'activation' => $this->expires_at > new \DateTimeImmutable('now')
                && (null === $this->getUsedAt()),

            default => false,
        };

    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getUsedAt(): ?\DateTimeImmutable
    {
        return $this->used_at;
    }

    public function setUsedAt(?\DateTimeImmutable $used_at): static
    {
        $this->used_at = $used_at;

        return $this;
    }

//    public function getUsersMostRecentToken(): static{
//
//    }
}
