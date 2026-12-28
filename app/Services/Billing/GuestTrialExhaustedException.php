<?php
namespace App\Services\Billing;
final class GuestTrialExhaustedException extends InsufficientCreditsException
{
    public function __construct(string $feature){parent::__construct($feature,1,0,'Guest trial exhausted.');}
}
