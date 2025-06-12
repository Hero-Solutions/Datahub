<?php

namespace App\Event;

use App\Document\UserInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Contracts\EventDispatcher\Event;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class FilterUserEvent extends Event
{
    private FormInterface $form;
    private Request $request;
    private ?Response $response = null;
    private ?UserInterface $user;

    public function __construct(FormInterface $form, Request $request, ?UserInterface $user = null)
    {
        $this->form = $form;
        $this->request = $request;
        $this->user = $user;
    }

    public function getForm(): FormInterface
    {
        return $this->form;
    }

    public function getRequest(): Request
    {
        return $this->request;
    }

    public function setResponse(Response $response): void
    {
        $this->response = $response;
    }

    public function getResponse(): ?Response
    {
        return $this->response;
    }

    public function getUser(): ?UserInterface
    {
        return $this->user;
    }
}
