<?php
// A different physical car must have its own identity and status.
class VehiclePrototype
{
    public $vehicle_id;
    public $make;
    public $model;
    public $year;
    public $plate_number;
    public $car_type;
    public $price_per_day;
    public $status;

    public function __construct($vehicle)
    {
        $this->vehicle_id = $vehicle['vehicle_id'];
        $this->make = $vehicle['make'];
        $this->model = $vehicle['model'];
        $this->year = $vehicle['year'];
        $this->plate_number = $vehicle['plate_number'];
        $this->car_type = $vehicle['car_type'];
        $this->price_per_day = $vehicle['price_per_day'];
        $this->status = $vehicle['status'];
    }

    public function duplicate()
    {
        $copy = clone $this;
        $copy->vehicle_id = null;
        $copy->plate_number = '';
        $copy->status = 'Available';
        return $copy;
    }
}
