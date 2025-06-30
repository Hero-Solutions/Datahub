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
        $server = $request->server->all();
        $server['REQUEST_METHOD'] = 'POST';
        $params = $request->query->all();

        $url = $router->generate('oauth2_token');
        $subRequest = Request::create(
            $url,
            'POST',
            $params,
            $request->cookies->all(),
            [],
            $server,
            $request->getContent()
        );

        return $httpKernel->handle($subRequest, HttpKernelInterface::SUB_REQUEST);
    }
}
