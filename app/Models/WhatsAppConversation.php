<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppConversation extends Model
{
    protected $table = 'whatsapp_conversations';
    protected $fillable =
    [
        'phone',
        'champion',
        'state'
    ];
}
