<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stock_logs')) {
            $this->createStockLogsTable();

            return;
        }

        if (! Schema::hasColumn('stock_logs', 'user_id')) {
            Schema::table('stock_logs', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            });
        }

        $this->dropLegacyNameColumns();
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_logs');
    }

    private function createStockLogsTable(): void
    {
        Schema::create('stock_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_item_id')->constrained('stock_items');
            $table->foreignId('stock_batch_id')->nullable()->constrained('stock_batches')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 20);
            $table->integer('quantity_change');
            $table->string('reason')->nullable();
            $table->timestamp('logged_at')->useCurrent();
            $table->timestamps();
        });
    }

    private function dropLegacyNameColumns(): void
    {
        $legacyColumns = array_values(array_intersect(
            ['animal_details', 'owner_name', 'given_by'],
            Schema::getColumnListing('stock_logs')
        ));

        if ($legacyColumns) {
            Schema::table('stock_logs', function (Blueprint $table) use ($legacyColumns) {
                $table->dropColumn($legacyColumns);
            });
        }
    }
};
