<?php

namespace App\Domain\Order;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Authorized = 'authorized';
    case Paid = 'paid';
    case Refunded = 'refunded';
    case Failed = 'failed';
}
