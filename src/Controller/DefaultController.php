<?php

namespace App\Controller;

use App\Repository\RecordRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

class DefaultController extends AbstractController
{
    #[Route('/', name: 'index', methods: ['GET'])]
    public function index(Environment $twig, RecordRepository $recordsRepository): Response
    {
        return new Response($twig->render('shared/index.html.twig', [
            'documentCount' => $recordsRepository->count(),
        ]));
    }
}
