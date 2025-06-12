<?php

namespace App\Event;

use App\Document\UserInterface;
use Symfony\Contracts\EventDispatcher\Event;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class FilterUserResponseEvent extends Event
{
    private ?UserInterface $user;
    private Request $request;
    private Response $response;

    public function __construct(UserInterface $user, Request $request, Response $response)
    {
        $this->user = $user;
        $this->request = $request;
        $this->response = $response;
    }

    public function getUser(): ?UserInterface
    {
        return $this->user;
    }

    public function getRequest(): Request
    {
        return $this->request;
    }

    public function getResponse(): Response
    {
        return $this->response;
    }

    public function setResponse(Response $response): void
    {
        $this->response = $response;
    }
}
