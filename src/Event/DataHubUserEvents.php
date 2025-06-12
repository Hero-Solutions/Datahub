<?php

namespace App\Event;

final class DataHubUserEvents
{
    public const REGISTRATION_SUCCESS = 'datahub_user.registration.success';
    public const INSTALLATION_SUCCESS = 'datahub_user.installation.success';
    public const REGISTRATION_CONFIRMED = 'datahub_user.registration.confirmed';
    public const RESET_SUCCESS = 'datahub_user.reset.success';
    public const RESET_CONFIRMED = 'datahub_user.reset.confirmed';
}
