<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Fine extends Model
{
    /** @use HasFactory<\Database\Factories\FineFactory> */
    use HasFactory;
    protected $fillable = ['user_id','borrow_id','amount','reason','status'];

    public function borrow()
    {
        return $this->belongsTo(BookUser::class, 'borrow_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
    protected $casts = [
        'status' => \App\Enums\FineStatus::class,
    ];
}



