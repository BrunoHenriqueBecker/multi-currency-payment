<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentRequest extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'amount',
        'currency',
        'exchange_rate',
        'exchange_rate_source',
        'exchange_rate_timestamp',
        'amount_in_eur',
        'status',
        'description',
        'approved_by',
        'approved_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'exchange_rate' => 'decimal:8',
            'amount_in_eur' => 'decimal:2',
            'exchange_rate_timestamp' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * Get the user that owns the payment request.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the finance user who approved/rejected the request.
     */
    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Scope a query to filter by status.
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to only include pending requests.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope a query to only include expired candidates (pending > 48h).
     */
    public function scopeExpiredCandidates($query)
    {
        return $query->where('status', 'pending')
                     ->where('created_at', '<=', now()->subHours(48));
    }
}
