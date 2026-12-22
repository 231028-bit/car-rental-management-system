<?php
namespace Models;

use Illuminate\Database\Eloquent\Model;

// Represent a reservation stored in the database.
class Reservation extends Model
{
    protected $table = 'reservations';
    protected $primaryKey = 'reservation_id';
    // MySQL sets created_at and the table has no updated_at column.
    public $timestamps = false;

    protected $fillable = ['customer_id', 'vehicle_id', 'start_date', 'end_date', 'status'];

    // Get the customer who made this reservation.
    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    // Get the vehicle for this reservation.
    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }
}
