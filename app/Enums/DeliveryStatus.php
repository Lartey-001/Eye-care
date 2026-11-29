<?php

namespace App\Enums;

/**
 * Delivery state of an outgoing notification (notification log).
 */
enum DeliveryStatus: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Failed = 'failed';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
