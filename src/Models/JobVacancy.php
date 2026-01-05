<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use JsonSerializable;

class JobVacancy implements JsonSerializable
{
    public function __construct(
        private ?int $id = null,
        private string $sourceUrl = '',
        private string $jobDescription = '',
        private string $status = 'error',
        private array $aiResponse = [],
        private ?string $userComment = null,
        private ?DateTimeImmutable $createdAt = null,
        private ?DateTimeImmutable $updatedAt = null
    ) {
    }

    public static function fromArray(array $data): self
    {
        $aiResponse = $data['ai_response'] ?? '{}';
        if (is_string($aiResponse)) {
            $aiResponse = json_decode($aiResponse, true) ?? [];
        }

        return new self(
            id: isset($data['id']) ? (int)$data['id'] : null,
            sourceUrl: $data['source_url'] ?? '',
            jobDescription: $data['job_description'] ?? '',
            status: $data['status'] ?? 'error',
            aiResponse: $aiResponse,
            userComment: $data['user_comment'] ?? null,
            createdAt: isset($data['created_at']) ? new DateTimeImmutable($data['created_at']) : null,
            updatedAt: isset($data['updated_at']) ? new DateTimeImmutable($data['updated_at']) : null
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'source_url' => $this->sourceUrl,
            'job_description' => $this->jobDescription,
            'status' => $this->status,
            'ai_response' => $this->aiResponse,
            'user_comment' => $this->userComment,
            'created_at' => $this->createdAt?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt?->format('Y-m-d H:i:s'),
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSourceUrl(): string
    {
        return $this->sourceUrl;
    }

    public function setSourceUrl(string $sourceUrl): self
    {
        $this->sourceUrl = $sourceUrl;
        return $this;
    }

    public function getJobDescription(): string
    {
        return $this->jobDescription;
    }

    public function setJobDescription(string $jobDescription): self
    {
        $this->jobDescription = $jobDescription;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getAiResponse(): array
    {
        return $this->aiResponse;
    }

    public function setAiResponse(array $aiResponse): self
    {
        $this->aiResponse = $aiResponse;
        return $this;
    }

    public function getUserComment(): ?string
    {
        return $this->userComment;
    }

    public function setUserComment(?string $userComment): self
    {
        $this->userComment = $userComment;
        return $this;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function isMatch(): bool
    {
        return $this->status === 'match';
    }

    public function isNoMatch(): bool
    {
        return $this->status === 'no_match';
    }

    public function isError(): bool
    {
        return $this->status === 'error';
    }

    public function getCoverLetter(): ?string
    {
        return $this->aiResponse['cover_letter'] ?? null;
    }

    public function getReason(): ?string
    {
        return $this->aiResponse['reason'] ?? null;
    }

    public function getNotes(): ?string
    {
        return $this->aiResponse['notes'] ?? null;
    }
}
