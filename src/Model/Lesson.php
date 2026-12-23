<?php

declare(strict_types=1);

namespace Foxbox\Pairing\Model;

final class Lesson
{
    public function __construct(
        public readonly int $id,
        public string $title,
        public string $content,
        public string $instructorEmail,
        public ?\DateTimeImmutable $publishedAt = null,
        public ?string $summary = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'content' => $this->content,
            'published_at' => $this->publishedAt?->format(DATE_ATOM),
            'summary' => $this->summary,
        ];
    }
}
