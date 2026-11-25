<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const IDR_PER_USD = 18000;

    /**
     * @return array<string, array<int, string>>
     */
    private function priceColumns(): array
    {
        $columns = [
            'tour_activities' => ['price', 'discount_price'],
            'daytrips' => ['price', 'discount_price'],
            'airport_transfers' => ['one_way_price', 'return_price'],
            'transfer_area_rates' => ['one_way_price', 'return_price'],
            'hotels' => ['starting_price'],
            'orders' => ['unit_price', 'total_amount', 'deposit_amount'],
            'airport_transfer_bookings' => ['unit_price'],
        ];

        if (Schema::hasColumn('airport_transfers', 'price')) {
            $columns['airport_transfers'][] = 'price';
        }

        return $columns;
    }

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->priceColumns() as $tableName => $columns) {
            Schema::table($tableName, function (Blueprint $table) use ($columns, $tableName): void {
                foreach ($columns as $column) {
                    $definition = $table->decimal($column, 12, 2)->unsigned();

                    if ($column === 'discount_price') {
                        $definition->nullable();
                    }

                    if ($tableName === 'airport_transfers' && in_array($column, ['one_way_price', 'return_price'], true)) {
                        $definition->default(0);
                    }

                    $definition->change();
                }
            });

            DB::table($tableName)->update(
                collect($columns)
                    ->mapWithKeys(fn (string $column): array => [
                        $column => DB::raw($this->toUsdExpression($column)),
                    ])
                    ->all(),
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->priceColumns() as $tableName => $columns) {
            DB::table($tableName)->update(
                collect($columns)
                    ->mapWithKeys(fn (string $column): array => [
                        $column => DB::raw("ROUND({$column} * ".self::IDR_PER_USD.')'),
                    ])
                    ->all(),
            );

            Schema::table($tableName, function (Blueprint $table) use ($columns, $tableName): void {
                foreach ($columns as $column) {
                    $definition = $table->unsignedBigInteger($column);

                    if ($column === 'discount_price') {
                        $definition->nullable();
                    }

                    if ($tableName === 'airport_transfers' && in_array($column, ['one_way_price', 'return_price'], true)) {
                        $definition->default(0);
                    }

                    $definition->change();
                }
            });
        }
    }

    private function toUsdExpression(string $column): string
    {
        if (DB::getDriverName() === 'sqlite') {
            return "CAST({$column} * 100.0 / ".self::IDR_PER_USD.' AS INTEGER) / 100.0';
        }

        return "FLOOR({$column} * 100 / ".self::IDR_PER_USD.') / 100';
    }
};
