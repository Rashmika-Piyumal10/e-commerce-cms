<?php

namespace App\Domain\Store;

enum StoreStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Deleted = 'deleted';
}
