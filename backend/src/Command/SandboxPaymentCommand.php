<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Payment;
use App\Enum\PaymentStatus;
use App\Enum\ReservationStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'baraka:payment:sandbox-confirm', description: 'Simulate a trusted sandbox webhook for a payment (development only)')]
final class SandboxPaymentCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        #[Autowire('%kernel.environment%')] private readonly string $environment,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('reference', InputArgument::REQUIRED, 'Payment reference');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if ('prod' === $this->environment) {
            $io->error('This command is disabled in production.');

            return Command::FAILURE;
        }
        $payment = $this->entityManager->getRepository(Payment::class)
            ->findOneBy(['reference' => $input->getArgument('reference')]);
        if (!$payment instanceof Payment) {
            $io->error('Payment not found.');

            return Command::FAILURE;
        }

        $payment->setStatus(PaymentStatus::Paid);
        $reservation = $payment->getReservation();
        if ($reservation->getStatus() === ReservationStatus::Pending) {
            $reservation->setStatus(ReservationStatus::Confirmed);
        }
        if ($reservation->getStatus()->canTransitionTo(ReservationStatus::Paid)) {
            $reservation->setStatus(ReservationStatus::Paid);
        }
        $this->entityManager->flush();
        $io->success('Payment marked as paid in sandbox mode. Reservation: '.$reservation->getReference());

        return Command::SUCCESS;
    }
}
