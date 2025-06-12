<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class DataHubOutputController extends AbstractController
{
    #[Route('/log', name: 'datahub_log')]
    public function dataHubOutput(Request $request): Response
    {
        $filename = $this->getParameter('pipeline_logfile');

        if (empty($filename)) {
            return new Response(
                'This Datahub is not configured to have a logfile accessible through browser.',
                Response::HTTP_NOT_FOUND
            );
        }

        if (!file_exists($filename)) {
            return new Response(
                'Sorry, this logfile does not exist.',
                Response::HTTP_NOT_FOUND
            );
        }

        $output = file_get_contents($filename);

        // Filters toepassen
        $output = str_replace("\n", "<br/>", $output);
        $output = preg_replace("/\[[0-9]+\] - Datahub::Factory::CLI::setup_logging /", "", $output);
        $output = preg_replace("/[a-zA-z0-9.\/]+Datahub\/Factory\/CLI\.pm \(98\) : Logger activated - level WARN - config loaded from string:/", "", $output);
        $output = preg_replace("/Argument \"[^\"]*\" isn't numeric in sort at [^ ]+ line 42\.[^<]*<br\/>/", "", $output);
        $output = preg_replace("/\[[0-9]{2}m/", "", $output);

        return new Response($output);
    }
}
