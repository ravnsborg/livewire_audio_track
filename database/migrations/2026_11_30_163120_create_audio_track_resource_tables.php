<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('item_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('kits', function (Blueprint $table) {
            $table->id();
            $table->string('kit_number')->unique();
            $table->enum('status', [
                'available',
                'staged',
                'in_transit',
                'delivered',
                'pending_cleaning',
            ])->default('available');
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kit_id')->nullable()->constrained('kits')->nullOnDelete();
            $table->string('sku')->unique();
            $table->string('serial_number')->nullable()->unique();
            $table->string('name');
            $table->foreignId('category_id')->constrained('item_categories');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('primary_contact_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });

        Schema::create('client_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained();
            $table->string('title');
            $table->text('address');
            $table->timestamps();
        });

        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('dispatches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained();
            $table->foreignId('client_location_id')->constrained();
            $table->foreignId('kit_id')->constrained();
            $table->enum('status', ['staged', 'in_transit', 'delivered', 'completed'])->default('staged');
            $table->unsignedInteger('queue_position')->default(0);
            $table->string('token', 64)->unique();
            $table->timestamp('delivery_datetime')->nullable();
            $table->timestamps();
            $table->index(['driver_id', 'queue_position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dispatches');
        Schema::dropIfExists('drivers');
        Schema::dropIfExists('client_locations');
        Schema::dropIfExists('clients');
        Schema::dropIfExists('items');
        Schema::dropIfExists('kits');
        Schema::dropIfExists('item_categories');
    }
};
