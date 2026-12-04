<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Models\ParkingTicket;
use App\Models\User;

class ParkingTicketPolicy
{
    /** Hanya Super Admin, dan hanya untuk tiket yang belum dibatalkan. */
    public function cancel(User $user, ParkingTicket $ticket): bool
    {
        return $user->isSuperAdmin() && $ticket->status !== TicketStatus::Cancelled;
    }
}
