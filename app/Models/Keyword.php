<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;

class Keyword extends Model
{
    use BelongsToAccount;

    protected $fillable = ['user_id', 'keyword', 'type', 'group_id', 'response'];
}
