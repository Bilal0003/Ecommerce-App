<?php

namespace App\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Uid\Uuid;

#[AsCommand(
    name: 'update-users-uuids',
    description: 'Generate UUIDs for users that do not have one yet',
)]
class UpdateUsersUuidsCommand extends Command
{
    public function __construct(
        private readonly UserRepository         $userRepository,
        private readonly EntityManagerInterface $entityManager,
    )
    {
        parent::__construct();
    }

    protected function execute(
        InputInterface  $input,
        OutputInterface $output
    ): int
    {
        $updated = 0;

        foreach ($this->userRepository->findAll() as $user) {
            if ($user->getUuid() === null) {
                $user->setUuid(Uuid::v7());
                $updated++;
            }
        }

        $this->entityManager->flush();

        $output->writeln(sprintf('%d user(s) updated.', $updated));

        return Command::SUCCESS;
    }
}