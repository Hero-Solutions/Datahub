<?php

namespace App\Controller;

use App\Document\User;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

class ResetPasswordController extends AbstractController
{
    #[Route('/reset-password', name: 'reset_password_request')]
    public function request(Request $request, DocumentManager $documentManager, MailerInterface $mailer): Response
    {
        if ($request->isMethod('POST')) {
            $email = $request->request->get('email');
            $user = $documentManager->getRepository(User::class)->findOneBy(['email' => $email]);

            if ($user) {
                $token = Uuid::v4()->toRfc4122();
                $user->setResetToken($token);
                $documentManager->flush();

                $email = (new TemplatedEmail())
                    ->from(new Address('noreply@datahub.local', 'DataHub'))
                    ->to($user->getEmail())
                    ->subject('Reset je wachtwoord')
                    ->htmlTemplate('security/reset_email.html.twig')
                    ->context(['token' => $token]);

                $mailer->send($email);
            }

            $this->addFlash('success', 'Als je e-mail bestaat, hebben we een reset-link verzonden.');
            return $this->redirectToRoute('login');
        }

        return $this->render('user/resetting/reset_request.html.twig');
    }

    #[Route('/reset-password/{token}', name: 'reset_password')]
    public function reset(Request $request, string $token, DocumentManager $documentManager, UserPasswordHasherInterface $hasher): Response
    {
        $user = $documentManager->getRepository(User::class)->findOneBy(['resetToken' => $token]);

        if (!$user) {
            throw $this->createNotFoundException('Ongeldig of verlopen token.');
        }

        if ($request->isMethod('POST')) {
            $plainPassword = $request->request->get('password');
            $user->setPassword($hasher->hashPassword($user, $plainPassword));
            $user->setResetToken(null);
            $documentManager->persist($user);
            $documentManager->flush();

            $this->addFlash('success', 'Je wachtwoord is aangepast. Je kan nu inloggen.');
            return $this->redirectToRoute('login');
        }

        return $this->render('security/reset_password.html.twig', [
            'token' => $token
        ]);
    }
}
