<?php

namespace App\Models;

use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['ticket_number', 'customer_id', 'job_id', 'subject', 'description', 'priority', 'status'])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    /** @var list<string> */
    public const PRIORITIES = ['low', 'medium', 'high'];

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        'open' => 'Open',
        'in_progress' => 'In Progress',
        'resolved' => 'Resolved',
        'closed' => 'Closed',
    ];

    /**
     * Get the customer who submitted the ticket.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * Get the optional service job linked to the ticket.
     */
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'job_id');
    }

    /**
     * Generate a unique ticket number like TKT-1042.
     */
    public static function generateTicketNumber(): string
    {
        do {
            $ticketNumber = 'TKT-'.random_int(1000, 9999);
        } while (self::where('ticket_number', $ticketNumber)->exists());

        return $ticketNumber;
    }

    /**
     * Get a readable label for the current ticket status.
     */
    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    /**
     * Determine whether the ticket is closed.
     */
    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }
}
