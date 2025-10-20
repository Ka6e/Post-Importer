<?php

namespace App\Repository\Interface;

use App\Entity\Post;

interface IPostRepository
{

    public function savePosts(array $posts);

    public function findById(string $id): ?Post;
}
