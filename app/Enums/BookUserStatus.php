<?php

namespace App\Enums;

enum BookUserStatus: string
{
    case Borrowed = 'borrowed';
    case Returned = 'returned';
    case Overdue = 'overdue';
}
