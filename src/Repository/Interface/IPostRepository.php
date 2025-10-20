<?php

namespace App\Repository\Interface;

use App\Entity\Post;

interface IPostRepository
{

    public function persist(Post $post): void;

    public function savePosts(array $posts);

    public function saveToDatabase(): void;

    public function findById(string $id): ?Post;
}
