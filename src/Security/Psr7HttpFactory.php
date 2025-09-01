<?php

namespace App\Security;

use Nyholm\Psr7\Factory\Psr17Factory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;

class Psr7HttpFactory extends PsrHttpFactory
{
    public function __construct()
    {
        $psr17Factory = new Psr17Factory();
        parent::__construct($psr17Factory, $psr17Factory, $psr17Factory, $psr17Factory);
    }
}
