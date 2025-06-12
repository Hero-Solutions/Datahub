<?php

namespace App\Controller;

use App\OaiPmh\Infrastructure\Repository\Repository;
use App\Repository\OAIRepository;
use Nyholm\Psr7\Factory\Psr17Factory;
use Picturae\OaiPmh\Provider;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class OaiPmhController extends AbstractController
{
    private OAIRepository $repository;

    public function __construct(OAIRepository $repository)
    {
        $this->repository = $repository;
    }

    #[Route('/oai', name: 'oai_endpoint')]
    public function index(Request $request): Response
    {
        // Convert Symfony Request to PSR-7 Request
        $psrHttpFactory = new PsrHttpFactory(
            new Psr17Factory(),
            new Psr17Factory(),
            new Psr17Factory(),
            new Psr17Factory()
        );

        $psrRequest = $psrHttpFactory->createRequest($request);

        $provider = new Provider($this->repository);
        $provider->setRequest($psrRequest);
        $psrResponse = $provider->getResponse();

        // Convert PSR-7 Response to Symfony Response
        $httpFoundationFactory = new HttpFoundationFactory();
        return $httpFoundationFactory->createResponse($psrResponse);
    }
}
