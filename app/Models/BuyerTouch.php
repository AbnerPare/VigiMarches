<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BuyerTouch extends Model
{
    protected $fillable = ['buyer_id', 'kind', 'note', 'happened_on', 'owner_name'];

    protected function casts(): array
    {
        return ['happened_on' => 'date'];
    }
}
