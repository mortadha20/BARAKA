<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\TokenService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'baraka:tokens:cleanup', description: 'Purge expired or stale revoked authentication tokens and OAuth exchange codes')]
final class CleanupTokensCommand extends Command
{
    public function __construct(private readonly TokenService $tokenService)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = $this->tokenService->purgeExpiredTokens();
        (new SymfonyStyle($input, $output))->success($count.' token record(s) removed.');

        return Command::SUCCESS;
    }
}
