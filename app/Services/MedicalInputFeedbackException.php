<?php

namespace App\Services;

/** A recognized scope outcome, distinct from a provider outage. */
final class MedicalInputFeedbackException extends \RuntimeException
{
    public function __construct(public readonly string $feedbackCode)
    {
        parent::__construct('Medical input requires revision.');
    }
}
