<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    protected $fillable = [
        'room_id',
        'sender_name',
        'sender_role',
        'body',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
