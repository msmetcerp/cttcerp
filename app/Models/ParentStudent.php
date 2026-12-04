<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParentStudent extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_user_id',
        'student_id',
        'relationship',
        'is_primary_contact',
        'emergency_phone',
        'is_verified',
    ];

    protected $casts = [
        'is_primary_contact' => 'boolean',
        'is_verified' => 'boolean',
    ];

    public function parentUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_user_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
