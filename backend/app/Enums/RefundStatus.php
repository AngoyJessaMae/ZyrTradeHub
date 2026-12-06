<?php

namespace App\Enums;

enum RefundStatus: string
{
    case Requested = 'requested';
    case Resolved = 'resolved';
    case Rejected = 'rejected';
}
