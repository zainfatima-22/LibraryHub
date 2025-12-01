<?php

namespace App\Enums;

enum FineStatus: string
{
    case PAID = 'paid';
    case UNPAID = 'unpaid';
}
