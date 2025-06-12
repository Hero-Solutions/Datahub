<?php

namespace App\Controller;

use App\Security\UserProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Environment;

class AdminController extends AbstractController
{
    private UserProvider $userProvider;
    private Environment $twig;

    public function __construct(UserProvider $userProvider, Environment $twig)
    {
        $this->userProvider = $userProvider;
        $this->twig = $twig;
    }

    #[Route('/users', name: 'datahub_user_users_index')]
    #[IsGranted('ROLE_ADMIN')]
    public function index(): Response
    {
        $users = $this->userProvider->getAll();

        return new Response(
            $this->twig->render('user/admin/index.html.twig', [
                'users' => $users,
            ])
        );
    }
}