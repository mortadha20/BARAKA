<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\ReservationService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'baraka:reservations:expire', description: 'Expire reservations whose pickup window has passed')]
final class ExpireReservationsCommand extends Command
{
    public function __construct(private readonly ReservationService $reservationService)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = $this->reservationService->expireOldReservations();
        (new SymfonyStyle($input, $output))->success($count.' reservation(s) expired.');

        return Command::SUCCESS;
    }
}
