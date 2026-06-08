<?php

namespace App\Domain\Shared;

enum Role: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Staff = 'staff';
    case Viewer = 'viewer';
}
