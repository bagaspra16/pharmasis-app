<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminAiConversationTurn extends Model
{
    public $timestamps = false;
    protected $table = 'ops.ai_conversation_turns';
    protected $fillable = ['owner_user_id','scope','question','answer','locale','source','created_at'];
    protected $hidden = ['question','answer','owner_user_id'];
    protected $casts = ['question'=>'encrypted','answer'=>'encrypted','created_at'=>'datetime'];

    public const SCOPE = 'admin_operations';
}
