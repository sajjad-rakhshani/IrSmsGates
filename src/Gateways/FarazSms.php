<?php

namespace SajjadRakhshani\IrSmsGates\Gateways;

use SajjadRakhshani\IrSmsGates\Classes\GateWayInterface;
use SajjadRakhshani\IrSmsGates\Sms;

class FarazSms extends Sms
{
    public function __construct(protected string $api_key, protected string $base_url = 'https://api.farazsms.com')
    {
    }

    public function GateWayClass() : GateWayInterface
    {
        return new \SajjadRakhshani\IrSmsGates\Classes\FarazSms($this->api_key, $this->base_url);
    }
}
