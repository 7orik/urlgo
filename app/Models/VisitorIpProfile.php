<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitorIpProfile extends Model
{
    // The read-only grid uses a text alias of the database's composite key.
    protected $primaryKey = 'profile_key';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    protected $casts = [
        'geo' => 'array',
        'asn' => 'array',
        'mobile' => 'array',
        'anonymous' => 'array',
        'place' => 'array',
        'is_place' => 'boolean',
        'is_anonymous' => 'boolean',
        'is_anycast' => 'boolean',
        'is_hosting' => 'boolean',
        'is_mobile' => 'boolean',
        'is_satellite' => 'boolean',
    ];
}
