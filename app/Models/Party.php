<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Party extends Authenticatable
{
    use HasFactory;

    protected $table = 'party';
    protected $primaryKey = 'srn';

    public $incrementing = true;
    protected $keyType = 'int';

    public $timestamps = false;
}
