<?php

namespace App\Service\Implementation;

use App\Factory\PostFactory;
use App\Repository\Interface\IPostRepository;
use App\Service\Interface\IApiClient;
use App\Service\Interface\ImportPostServiceInterface;

class ImportPostService implements ImportPostServiceInterface
{
    private const FILE = __DIR__ . '/lastPage.txt';

    public function __construct(
        private readonly IApiClient      $client,
        private readonly PostFactory     $factory,
        private readonly IPostRepository $repository)
    {
    }

    public function import(): void
    {
        $page = file_exists(self::FILE) ? (int)file_get_contents(self::FILE) : 1;

        while (true) {
            $pages = range($page, $page + 9);
            $pageData = $this->client->fetchByPages($pages);
            $postsId = $this->getIdsFromPosts($pageData);
            $detailPostDto = $this->client->fetchByIds($postsId);

            $newPostsDto = [];
            foreach ($detailPostDto as $id => $postData) {
                if ($postData === null) {
                    continue;
                }
                if (!$this->repository->findById($id)) {
                    $newPostsDto[$id] = $this->factory->toDto($postData);
                }
            }

            file_put_contents(self::FILE, $page);

            $posts = $this->convertToEntity($newPostsDto);
            $this->repository->savePosts($posts);

            if (empty($newPostsDto)) {
                break;
            }

            unset($pageData, $postsId, $detailPostDto, $newPostsDto, $posts);
            gc_collect_cycles();
            gc_mem_caches();
            $page += 10;
        }
    }

    private function getIdsFromPosts(array $pageData): array
    {
        $ids = [];

        foreach ($pageData as $posts) {
            foreach ($posts as $post) {
                if (isset($post)) {
                    $ids[] = $post['id'];
                }
            }
        }

        return $ids;
    }

    private function convertToEntity(array $postsArray): array
    {
        $posts = [];

        foreach ($postsArray as $postDto) {
            $posts[] = $this->factory->toEntity($postDto);
        }

        return $posts;
    }
}
