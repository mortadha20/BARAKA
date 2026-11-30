<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use App\Service\AdminProvisioner;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'baraka:create-admin',
    description: 'Provision the exclusive administrator from a verified identity (backend only)',
    aliases: ['baraka:provision-admin'],
)]
final class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly AdminProvisioner $adminProvisioner,
        private readonly AuditLogger $audit,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('email', null, InputOption::VALUE_REQUIRED, 'Must match PRIMARY_ADMIN_EMAIL exactly');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = strtolower(trim((string) ($input->getOption('email') ?? $io->ask('Administrator email', $this->adminProvisioner->primaryEmail()))));

        if (!$this->adminProvisioner->isPrimaryEmail($email)) {
            $io->error(sprintf('Only %s can receive the primary ADMIN role.', $this->adminProvisioner->primaryEmail()));

            return Command::FAILURE;
        }

        $repository = $this->entityManager->getRepository(User::class);
        $user = $repository->findOneBy(['email' => $email]);
        if (null === $user) {
            $user = new User();
            $user->setEmail($email)
                ->setFirstName('Primary')
                ->setLastName('Administrator')
                ->setPassword($this->passwordHasher->hashPassword($user, bin2hex(random_bytes(32))));
            $this->entityManager->persist($user);
            $io->note('A placeholder account was created with an unguessable password. No password is printed or stored in source.');
        }

        if (!$user->isEmailVerified()) {
            $this->entityManager->flush();
            $io->warning('The account is not verified yet. Sign in with the verified Google account for this email to complete provisioning.');

            return Command::SUCCESS;
        }

        $this->adminProvisioner->syncPrimaryRole($user);
        $this->entityManager->flush();
        $this->audit->record('admin.provisioned', 'User', (string) $user->getId());
        $io->success('Primary administrator provisioned: '.$email);

        return Command::SUCCESS;
    }
}
