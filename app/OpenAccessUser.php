<?php

namespace App;

class OpenAccessUser extends User{

    protected $table = 'users';

    protected $casts = [
        'metadata' => 'array',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token', 'created_at', 'updated_at', 'deleted_at', 'metadata', 'login_attempts', 'accesspoints',
    ];
}
