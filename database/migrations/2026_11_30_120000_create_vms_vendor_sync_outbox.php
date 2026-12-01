<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::connection('mysql7')->create('vms_vendor_sync_outbox', function (Blueprint $table) { $table->id(); $table->unsignedBigInteger('vendor_id')->unique(); $table->string('actor', 100); $table->string('status', 20)->default('pending')->index(); $table->unsignedInteger('attempts')->default(0); $table->timestamp('available_at')->nullable()->index(); $table->timestamp('locked_at')->nullable(); $table->string('lock_token', 64)->nullable(); $table->text('last_error')->nullable(); $table->timestamps(); }); }
 public function down(): void { Schema::connection('mysql7')->dropIfExists('vms_vendor_sync_outbox'); }
};
