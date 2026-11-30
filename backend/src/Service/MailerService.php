<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Merchant;
use App\Entity\Reservation;
use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

final class MailerService
{
    public function __construct(
        private readonly MailerInterface $mailer,
        #[Autowire('%env(MAIL_FROM_ADDRESS)%')] private readonly string $fromAddress,
        #[Autowire('%env(MAIL_FROM_NAME)%')] private readonly string $fromName,
        #[Autowire('%env(PUBLIC_APP_URL)%')] private readonly string $appUrl,
    ) {
    }

    public function sendVerification(User $user, string $token): void
    {
        $url = rtrim($this->appUrl, '/').'/verify-email?token='.rawurlencode($token);
        $this->send(
            $user->getEmail(),
            'Confirmez votre adresse e-mail — BARAKA',
            sprintf(
                '<p>Bonjour %s,</p><p>Merci de confirmer votre adresse e-mail pour activer votre compte BARAKA.</p>'
                .'<p><a href="%s">Confirmer mon adresse e-mail</a></p><p>Ce lien expire dans 24 heures.</p>'
                .'<p>L’équipe BARAKA</p>',
                htmlspecialchars($user->getFirstName(), \ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($url, \ENT_QUOTES, 'UTF-8'),
            ),
        );
    }

    public function sendPasswordReset(User $user, string $token): void
    {
        $url = rtrim($this->appUrl, '/').'/reset-password?token='.rawurlencode($token);
        $this->send(
            $user->getEmail(),
            'Réinitialiser votre mot de passe — BARAKA',
            sprintf(
                '<p>Bonjour %s,</p><p>Utilisez ce lien pour choisir un nouveau mot de passe.</p>'
                .'<p><a href="%s">Réinitialiser mon mot de passe</a></p><p>Ce lien expire dans une heure.</p>'
                .'<p>Si vous n’êtes pas à l’origine de cette demande, ignorez cet e-mail.</p>',
                htmlspecialchars($user->getFirstName(), \ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($url, \ENT_QUOTES, 'UTF-8'),
            ),
        );
    }

    public function sendMerchantRequestReceived(User $user, Merchant $merchant): void
    {
        $this->send(
            $user->getEmail(),
            'Votre demande partenaire est reçue — BARAKA',
            sprintf(
                '<p>Bonjour %s,</p><p>Nous avons bien reçu la demande partenaire pour « %s ».</p>'
                .'<p>Notre équipe la examine et vous informera dès qu’une décision sera prise.</p>'
                .'<p>L’équipe BARAKA</p>',
                htmlspecialchars($user->getFirstName(), \ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($merchant->getCompanyName(), \ENT_QUOTES, 'UTF-8'),
            ),
        );
    }

    public function sendReservationConfirmed(Reservation $reservation): void
    {
        $user = $reservation->getUser();
        $amount = number_format($reservation->getTotalAmount() / 100, 3, '.', ' ');
        $this->send(
            $user->getEmail(),
            'Votre réservation BARAKA est confirmée',
            sprintf(
                '<p>Bonjour %s,</p><p>Votre réservation <strong>%s</strong> est confirmée.</p>'
                .'<p>Panier : %s — Quantité : %d — Total : %s TND</p>'
                .'<p>Retrait : %s à %s</p><p>Code de retrait : <strong>%s</strong></p>'
                .'<p>Présentez ce code au commerçant lors du retrait.</p><p>L’équipe BARAKA</p>',
                htmlspecialchars($user->getFirstName(), \ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($reservation->getReference(), \ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($reservation->getBasket()->getTitle(), \ENT_QUOTES, 'UTF-8'),
                $reservation->getQuantity(),
                $amount,
                $reservation->getPickupStart()->format('d/m/Y'),
                $reservation->getPickupStart()->format('H:i'),
                htmlspecialchars($reservation->getPickupCode(), \ENT_QUOTES, 'UTF-8'),
            ),
        );
    }

    private function send(string $to, string $subject, string $html): void
    {
        $email = (new Email())
            ->from(new Address($this->fromAddress, $this->fromName))
            ->to($to)
            ->subject($subject)
            ->html($html);
        $this->mailer->send($email);
    }
}
