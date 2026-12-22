<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

// Define the initial vehicles schema.
return new class {
    // Create the vehicles table.
    public function up(Builder $schema): void
    {
        $schema->create('vehicles', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('vehicle_id', true);
            $table->string('make', 50);
            $table->string('model', 50);
            $table->integer('year');
            $table->string('plate_number', 30)->unique('plate_number');
            $table->string('car_type', 50);
            $table->decimal('price_per_day', 10, 2);
            $table->enum('status', ['Available', 'Maintenance', 'Unavailable'])->default('Available');
        });
    }
};
