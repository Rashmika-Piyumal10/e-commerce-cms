<?php

namespace App\Domain\Storefront;

enum PageStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}
