<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IncomingEmail extends Model
{
     protected $fillable = [
        'message_id',
        'from',
        'to',
        'subject',
        'body',
        'attachments',
    ];

    protected $casts = [
        'attachments' => 'array',
    ];
}
