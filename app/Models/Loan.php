<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'loan_code',
    'borrower_id',
    'approved_by',
    'requested_at',
    'planned_loan_date',
    'planned_return_date',
    'purpose',
    'status',
    'approval_notes',
    'approved_at',
    'issued_at',
])]
class Loan extends Model
{
    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'planned_loan_date' => 'date',
            'planned_return_date' => 'date',
            'approved_at' => 'datetime',
            'issued_at' => 'datetime',
        ];
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(LoanDetail::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(ItemReturn::class);
    }
}
