<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'store_inventory' => ['quantity'],
            'order_lines' => ['quantity', 'unit_price'],
            'products' => ['price'],
        ] as $table => $columns) {
            foreach ($columns as $column) {
                DB::table($table)->where($column, '<', 0)->update([$column => 0]);
            }
        }

        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $connection = DB::connection();
        $grammar = $connection->getQueryGrammar();

        foreach ($this->constraints() as [$table, $name, $expression]) {
            $name = $this->constraintName($name);
            if (! $this->constraintExists($table, $name)) {
                DB::statement('ALTER TABLE '.$grammar->wrapTable($table).' ADD CONSTRAINT '.$grammar->wrap($name).' CHECK ('.$expression.')');
            }
        }
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return;
        }

        $grammar = DB::connection()->getQueryGrammar();
        $drop = $driver === 'mariadb' ? 'DROP CONSTRAINT' : 'DROP CHECK';

        foreach (array_reverse($this->constraints()) as [$table, $name]) {
            $name = $this->constraintName($name);
            if ($this->constraintExists($table, $name)) {
                DB::statement('ALTER TABLE '.$grammar->wrapTable($table).' '.$drop.' '.$grammar->wrap($name));
            }
        }
    }

    private function constraints(): array
    {
        return [
            ['store_inventory', 'store_inventory_quantity_nonnegative', 'quantity >= 0'],
            ['order_lines', 'order_lines_quantity_nonnegative', 'quantity >= 0'],
            ['order_lines', 'order_lines_unit_price_nonnegative', 'unit_price IS NULL OR unit_price >= 0'],
            ['products', 'products_price_nonnegative', 'price >= 0'],
        ];
    }

    private function constraintName(string $name): string
    {
        $prefix = DB::connection()->getTablePrefix();

        return $prefix === '' ? $name : substr(hash('sha256', $prefix), 0, 12).'_'.$name;
    }

    private function constraintExists(string $table, string $name): bool
    {
        return DB::selectOne(
            "SELECT 1 AS found FROM information_schema.table_constraints WHERE constraint_schema = ? AND table_name = ? AND constraint_name = ? AND constraint_type = 'CHECK'",
            [DB::connection()->getDatabaseName(), DB::connection()->getTablePrefix().$table, $name],
        ) !== null;
    }
};
