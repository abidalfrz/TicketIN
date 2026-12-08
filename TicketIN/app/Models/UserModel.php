<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    public const ROLES = [
        'admin' => 'Super Admin',
        'organizer' => 'Event Organizer',
        'officer' => 'Ticket Officer',
        'customer' => 'Customer',
    ];

    protected $table = 'users';
    protected $allowedFields = ['name', 'email', 'password_hash', 'role', 'active'];
}
