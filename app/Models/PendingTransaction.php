<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PendingTransaction extends Model
{
    use HasFactory;

    protected $table = 'pending_transactions';

    protected $fillable = [
        'user_id',
        'dr_party',
        'cr_party',
        'currency',
        'tr_amount',
        'status',
        'timest',
        'note',
        'long_note',
        'attachment',
        'include_attachment',
        'p_tran_id',
        'map',
        'actual_rate',
        'info',
        'tran_type'
    ];
}
