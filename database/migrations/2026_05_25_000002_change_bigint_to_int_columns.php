<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** @var array<int, array{table: string, column: string, referenced_table: string, referenced_column: string, on_delete: string}> */
    private array $foreignKeys = [
        ['table' => 'activity_logs', 'column' => 'user_id', 'referenced_table' => 'users', 'referenced_column' => 'user_id', 'on_delete' => 'SET NULL'],
        ['table' => 'registrations', 'column' => 'vehicle_id', 'referenced_table' => 'vehicles', 'referenced_column' => 'vehicle_id', 'on_delete' => 'CASCADE'],
        ['table' => 'insurances', 'column' => 'vehicle_id', 'referenced_table' => 'vehicles', 'referenced_column' => 'vehicle_id', 'on_delete' => 'CASCADE'],
        ['table' => 'maintenances', 'column' => 'vehicle_id', 'referenced_table' => 'vehicles', 'referenced_column' => 'vehicle_id', 'on_delete' => 'CASCADE'],
        ['table' => 'maintenances', 'column' => 'requested_by', 'referenced_table' => 'users', 'referenced_column' => 'user_id', 'on_delete' => 'SET NULL'],
        ['table' => 'maintenance_parts', 'column' => 'maintenance_id', 'referenced_table' => 'maintenances', 'referenced_column' => 'maintenance_id', 'on_delete' => 'CASCADE'],
        ['table' => 'documents', 'column' => 'maintenance_id', 'referenced_table' => 'maintenances', 'referenced_column' => 'maintenance_id', 'on_delete' => 'CASCADE'],
        ['table' => 'documents', 'column' => 'vehicle_id', 'referenced_table' => 'vehicles', 'referenced_column' => 'vehicle_id', 'on_delete' => 'CASCADE'],
        ['table' => 'expenses', 'column' => 'vehicle_id', 'referenced_table' => 'vehicles', 'referenced_column' => 'vehicle_id', 'on_delete' => 'SET NULL'],
        ['table' => 'notifications', 'column' => 'user_id', 'referenced_table' => 'users', 'referenced_column' => 'user_id', 'on_delete' => 'SET NULL'],
        ['table' => 'notifications', 'column' => 'vehicle_id', 'referenced_table' => 'vehicles', 'referenced_column' => 'vehicle_id', 'on_delete' => 'SET NULL'],
    ];

    /** @var array<string, string> */
    private array $intColumns = [
        'users.user_id' => 'INT NOT NULL AUTO_INCREMENT',
        'vehicles.vehicle_id' => 'INT NOT NULL AUTO_INCREMENT',
        'registrations.registration_id' => 'INT NOT NULL AUTO_INCREMENT',
        'registrations.vehicle_id' => 'INT NOT NULL',
        'insurances.insurance_id' => 'INT NOT NULL AUTO_INCREMENT',
        'insurances.vehicle_id' => 'INT NOT NULL',
        'maintenances.maintenance_id' => 'INT NOT NULL AUTO_INCREMENT',
        'maintenances.vehicle_id' => 'INT NOT NULL',
        'maintenances.requested_by' => 'INT NULL',
        'maintenance_parts.part_id' => 'INT NOT NULL AUTO_INCREMENT',
        'maintenance_parts.maintenance_id' => 'INT NOT NULL',
        'documents.document_id' => 'INT NOT NULL AUTO_INCREMENT',
        'documents.maintenance_id' => 'INT NULL',
        'documents.vehicle_id' => 'INT NULL',
        'expenses.expense_id' => 'INT NOT NULL AUTO_INCREMENT',
        'expenses.vehicle_id' => 'INT NULL',
        'notifications.notification_id' => 'INT NOT NULL AUTO_INCREMENT',
        'notifications.user_id' => 'INT NULL',
        'notifications.vehicle_id' => 'INT NULL',
        'activity_logs.activity_id' => 'INT NOT NULL AUTO_INCREMENT',
        'activity_logs.user_id' => 'INT NULL',
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $this->changeIdentifierTypes($this->intColumns);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $bigIntColumns = [];

        foreach ($this->intColumns as $column => $definition) {
            $bigIntColumns[$column] = str_replace('INT', 'BIGINT', $definition);
        }

        $this->changeIdentifierTypes($bigIntColumns);
    }

    /** @param array<string, string> $columns */
    private function changeIdentifierTypes(array $columns): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            foreach ($this->foreignKeys as $foreignKey) {
                $this->dropForeignKeysForColumn($foreignKey['table'], $foreignKey['column']);
            }

            foreach ($columns as $qualifiedColumn => $definition) {
                [$table, $column] = explode('.', $qualifiedColumn, 2);

                DB::statement(sprintf(
                    'ALTER TABLE %s MODIFY %s %s',
                    $this->quoteIdentifier($table),
                    $this->quoteIdentifier($column),
                    $definition
                ));
            }

            foreach ($this->foreignKeys as $foreignKey) {
                $this->addForeignKey($foreignKey);
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function dropForeignKeysForColumn(string $table, string $column): void
    {
        $constraints = DB::select(
            'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
             AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$table, $column]
        );

        foreach ($constraints as $constraint) {
            DB::statement(sprintf(
                'ALTER TABLE %s DROP FOREIGN KEY %s',
                $this->quoteIdentifier($table),
                $this->quoteIdentifier($constraint->CONSTRAINT_NAME)
            ));
        }
    }

    /** @param array{table: string, column: string, referenced_table: string, referenced_column: string, on_delete: string} $foreignKey */
    private function addForeignKey(array $foreignKey): void
    {
        $constraint = $foreignKey['table'].'_'.$foreignKey['column'].'_foreign';

        DB::statement(sprintf(
            'ALTER TABLE %s ADD CONSTRAINT %s FOREIGN KEY (%s) REFERENCES %s (%s) ON DELETE %s',
            $this->quoteIdentifier($foreignKey['table']),
            $this->quoteIdentifier($constraint),
            $this->quoteIdentifier($foreignKey['column']),
            $this->quoteIdentifier($foreignKey['referenced_table']),
            $this->quoteIdentifier($foreignKey['referenced_column']),
            $foreignKey['on_delete']
        ));
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }
};
