<?php

namespace App\Command;

use App\Service\Interface\ImportPostServiceInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'import-posts',
    description: 'Import posts (with body field) from API into local DB',
)]
class ImportPostCommand extends Command
{
    public function __construct(private readonly ImportPostServiceInterface $service)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->service->import();
        return Command::SUCCESS;
    }
}
