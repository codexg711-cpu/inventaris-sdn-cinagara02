<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['return_id', 'loan_detail_id', 'condition_at_return', 'notes'])]
class ReturnDetail extends Model
{
    public function itemReturn(): BelongsTo
    {
        return $this->belongsTo(ItemReturn::class, 'return_id');
    }

    public function loanDetail(): BelongsTo
    {
        return $this->belongsTo(LoanDetail::class);
    }
}
