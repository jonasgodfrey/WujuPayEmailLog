<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IncomingEmail extends Model
{
    protected $fillable = [
        'message_id',
        'from_email',
        'from_name',
        'to_email',
        'reply_to_email',
        'subject',
        'body',
        'attachments',
        'reference_number',
        'transfer_date',
        'amount',
        'transfer_message',
        'sender_name',
        'metadata',
    ];

    protected $casts = [
        'attachments' => 'array',
        'metadata' => 'array',
    ];
}
