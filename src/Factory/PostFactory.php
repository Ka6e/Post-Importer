<?php

namespace App\Factory;

use App\DTO\PostDto;
use App\Entity\Post;

class PostFactory
{
    public function toEntity(PostDto $postDto): Post
    {
        $post = new Post();
        $post->setId($postDto->id);
        $post->setTitle($postDto->title);
        $post->setDescription($postDto->description);
        $post->setBody($postDto->body);
        $post->setCreatedAt($postDto->createdAt);

        return $post;
    }

    public function toDto(array $data): PostDto
    {
        $postDto = new PostDto();

        $postDto->id = $data['id'];
        $postDto->title = $data['title'];
        $postDto->description = $data['description'];
        $postDto->body = $data['body'];
        $postDto->createdAt = new \DateTimeImmutable($data['createdAt']);
        return $postDto;
    }
}
