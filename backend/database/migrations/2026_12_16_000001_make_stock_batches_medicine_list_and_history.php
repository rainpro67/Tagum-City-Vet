<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // stock_batches is the medicine list.
        $columns = [
            'name'     => fn (Blueprint $t) => $t->string('name', 191)->nullable(),
            'category' => fn (Blueprint $t) => $t->string('category', 30)->nullable(),
            'program'  => fn (Blueprint $t) => $t->string('program', 10)->nullable(),
            'unit'     => fn (Blueprint $t) => $t->string('unit', 30)->nullable(),
            'batch_no' => fn (Blueprint $t) => $t->string('batch_no', 100)->nullable(),
            'lot_number' => fn (Blueprint $t) => $t->string('lot_number', 100)->nullable(),
            'source' => fn (Blueprint $t) => $t->string('source', 191)->nullable(),
            'expiry_date' => fn (Blueprint $t) => $t->date('expiry_date')->nullable(),
            'vials' => fn (Blueprint $t) => $t->unsignedInteger('vials')->default(1),
            'doses_per_vial' => fn (Blueprint $t) => $t->unsignedInteger('doses_per_vial')->default(1),
            'total_units' => fn (Blueprint $t) => $t->unsignedInteger('total_units')->default(0),
            'remaining_units' => fn (Blueprint $t) => $t->unsignedInteger('remaining_units')->default(0),
            'status' => fn (Blueprint $t) => $t->string('status', 24)->default('active'),
            'disposal_reason' => fn (Blueprint $t) => $t->string('disposal_reason')->nullable(),
            'disposed_at' => fn (Blueprint $t) => $t->timestamp('disposed_at')->nullable(),
        ];

        foreach ($columns as $column => $define) {
            if (! Schema::hasColumn('stock_batches', $column)) {
                Schema::table('stock_batches', fn (Blueprint $t) => $define($t));
            }
        }

        if (Schema::getConnection()->getDriverName() !== 'sqlite'
            && Schema::hasColumn('stock_batches', 'stock_item_id')) {
            Schema::table('stock_batches', function (Blueprint $t) {
                $t->dropConstrainedForeignId('stock_item_id');
            });
        }

        // Existing history rows and tables are preserved.

        $animalNumeric = $this->isNumericId('animals');
        $userNumeric = $this->isNumericId('users');
        $animalCollation = $this->idCollation('animals');
        $userCollation = $this->idCollation('users');

        if (! Schema::hasTable('medicine_history')) {
            Schema::create('medicine_history', function (Blueprint $t) use ($animalNumeric, $userNumeric, $animalCollation, $userCollation) {
                $t->id();
                $t->unsignedBigInteger('stock_batch_id');

                if ($animalNumeric) {
                    $t->unsignedBigInteger('animal_id');
                } else {
                    $col = $t->string('animal_id', 32);
                    if ($animalCollation) {
                        $col->charset(explode('_', $animalCollation)[0])->collation($animalCollation);
                    }
                }

                if ($userNumeric) {
                    $t->unsignedBigInteger('user_id')->nullable();
                } else {
                    $col = $t->string('user_id', 32)->nullable();
                    if ($userCollation) {
                        $col->charset(explode('_', $userCollation)[0])->collation($userCollation);
                    }
                }

                $t->decimal('amount', 10, 2);
                $t->string('unit', 30)->nullable();
                $t->timestamp('given_at')->useCurrent();

                $t->index(['stock_batch_id', 'given_at']);
                $t->foreign('stock_batch_id')->references('id')->on('stock_batches');
            });
        }
    }

    public function down(): void
    {
    }

    private function isNumericId(string $table): bool
    {
        if (! Schema::hasTable($table)) {
            return true;
        }

        $type = strtolower((string) Schema::getColumnType($table, 'id'));

        return in_array($type, ['bigint', 'int', 'integer', 'smallint', 'mediumint', 'tinyint'], true);
    }

    private function idCollation(string $table): ?string
    {
        if (DB::getDriverName() !== 'mysql' || ! Schema::hasTable($table)) {
            return null;
        }

        $row = DB::selectOne(
            'SELECT COLLATION_NAME AS c FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, 'id']
        );

        return $row->c ?? null;
    }
};
