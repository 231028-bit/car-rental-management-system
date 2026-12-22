<?php
namespace Models;

use Illuminate\Database\Eloquent\Model;

// Represent a vehicle stored in the database.
class Vehicle extends Model
{
    protected $table = 'vehicles';
    protected $primaryKey = 'vehicle_id';
    public $timestamps = false;

    protected $fillable = [
        'make', 'model', 'year', 'plate_number', 'car_type', 'price_per_day', 'status',
    ];

    // Get all reservations for this vehicle.
    public function reservations()
    {
        return $this->hasMany(Reservation::class, 'vehicle_id');
    }
}
