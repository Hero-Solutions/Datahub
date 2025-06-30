<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\RouterInterface;

class LegacyOAuthTokenController extends AbstractController
{
    #[Route('/oauth/v2/token', name: 'legacy_oauth_token_get', methods: ['GET'])]
    public function getToPostProxy(
        Request $request,
        HttpKernelInterface $httpKernel,
        RouterInterface $router
    ): Response {
        $url = $router->generate('league_oauth2_server_token');
        $subRequest = Request::create(
            $url,
            'GET',
            $request->query->all(),
            $request->cookies->all(),
            [],
            $request->server->all(),
            $request->getContent()
        );

        return $httpKernel->handle($subRequest, HttpKernelInterface::SUB_REQUEST);
    }
}
