<?php
namespace Models;

use Illuminate\Database\Eloquent\Model;

// Represent a user stored in the database.
class User extends Model
{
    protected $table = 'users';
    protected $primaryKey = 'user_id';
    public $timestamps = false;

    // Only administrators can assign roles explicitly.
    protected $fillable = ['name', 'email', 'phone', 'password'];
    protected $hidden = ['password'];

    // Get all reservations for this customer.
    public function reservations()
    {
        return $this->hasMany(Reservation::class, 'customer_id');
    }
}
