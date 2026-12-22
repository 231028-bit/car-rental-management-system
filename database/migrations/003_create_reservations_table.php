<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

// Define the initial reservations schema.
return new class {
    // Create the reservations table.
    public function up(Builder $schema): void
    {
        $schema->create('reservations', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->integer('reservation_id', true);
            $table->integer('customer_id');
            $table->integer('vehicle_id');
            $table->date('start_date');
            $table->date('end_date');
            $table->dateTime('created_at')->useCurrent();
            $table->enum('status', ['Pending', 'Confirmed', 'Cancelled', 'Completed'])->default('Pending');

            // Index customer lookups and vehicle availability searches.
            $table->index('customer_id', 'idx_reservation_customer');
            $table->index(['vehicle_id', 'start_date', 'end_date', 'status'], 'idx_reservation_vehicle_dates');

            // Keep the original update rules and prevent deleting referenced records.
            $table->foreign('customer_id', 'fk_reservation_customer')
                ->references('user_id')->on('users')->cascadeOnUpdate();
            $table->foreign('vehicle_id', 'fk_reservation_vehicle')
                ->references('vehicle_id')->on('vehicles')->cascadeOnUpdate();
        });
    }
};
