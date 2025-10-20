<?php

namespace App\DTO;

class PostDto
{
    public ?string $id;
    public ?string $title;
    public ?string $description;
    public ?string $body;
    public ?\DateTimeImmutable $createdAt;
}
