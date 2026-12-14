<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    public function rosterLabel(): ?string
    {
        $capacity = $this->gameSession->capacity;
        $key = $capacity < Roster::PLATOON_SIZE
            ? preg_replace('/^(bravo|charlie)-/', 'alpha-', $this->roster_position ?? '')
            : $this->roster_position;
        $position = Roster::positions($capacity)[$key]
            ?? Roster::positions(Roster::PLATOON_SIZE)[$this->roster_position]
            ?? null;

        return $position ? $position['team'].' · '.$position['role'] : null;
    }

    public function gameSession(): BelongsTo
    {
        return $this->belongsTo(GameSession::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
