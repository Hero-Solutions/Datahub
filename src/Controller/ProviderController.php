<?php

namespace App\Controller;

use App\Repository\OAIRepository;
use Picturae\OaiPmh\Provider;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ProviderController extends AbstractController
{
    private OAIRepository $repository;

    public function __construct(OAIRepository $repository)
    {
        $this->repository = $repository;
    }

    #[Route('/oai/', name: 'datahub_oai_provider_index', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $provider = new Provider($this->repository);

        $psrRequest = (new PsrHttpFactory)->createRequest($request);
        $provider->setRequest($psrRequest);

        $psrResponse = $provider->getResponse();

        return new Response(
            $psrResponse->getBody(),
            $psrResponse->getStatusCode(),
            $psrResponse->getHeaders()
        );
    }
}
