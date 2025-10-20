<?php

namespace App\Repository\Implementation;

use App\Entity\Post;
use App\Repository\Interface\IPostRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use phpDocumentor\Reflection\Types\This;

/**
 * @extends ServiceEntityRepository<Post>
 */
class PostRepository extends ServiceEntityRepository implements IPostRepository
{
    public function __construct(
        ManagerRegistry                         $registry,
        private readonly EntityManagerInterface $em
    )
    {
        parent::__construct($registry, Post::class);
    }

    public function persist(Post $post): void
    {
        $this->em->persist($post);
    }

    public function saveToDatabase(): void
    {
        $this->em->flush();
    }

    public function savePosts(array $posts)
    {
        $this->em->beginTransaction();
        try {
            foreach ($posts as $i => $post) {
                $this->em->persist($post);

                if ($i % 30== 0){
                    $this->em->flush();
                    $this->em->clear();
                }
            }

            $this->em->flush();
            $this->em->commit();
        } catch (\Throwable $ex) {
            $this->em->rollback();
            throw $ex;
        }
    }

    public function findById(string $id): ?Post
    {
        return $this->em->getRepository(Post::class)->find($id);
    }
}
