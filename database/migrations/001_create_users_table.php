<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

// Define the initial users schema.
return new class {
    // Create the users table.
    public function up(Builder $schema): void
    {
        $schema->create('users', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->integer('user_id', true)->startingValue(6);
            $table->string('name', 100);
            $table->string('email', 150)->unique('email');
            $table->string('password', 255);
            $table->string('phone', 20)->nullable();
            $table->enum('role', ['Customer', 'Employee', 'Administrator'])->default('Customer');
        });
    }
};
