<?php

namespace App\Exports;

class ReportConfig
{
    public static function for(string $type): array
    {
        return match ($type) {
            'vehicle' => [
                'headings' => ['ID', 'Plate Number', 'Type', 'Model', 'Assigned To', 'Status', 'Created At'],
                'columns' => ['id', 'plate_number', 'vehicle_type', 'classification_model', 'assigned_to', 'status', 'created_at'],
            ],
            'registration' => [
                'headings' => ['ID', 'Plate Number', 'OR', 'CR', 'Issue Date', 'Expiry Date', 'Amount'],
                'columns' => ['id', 'vehicle_id', 'or_number', 'cr_number', 'issue_date', 'expiry_date', 'amount'],
            ],
            'insurance' => [
                'headings' => ['ID', 'Plate Number', 'Provider', 'Policy Number', 'Issue Date', 'Expiry Date', 'Amount'],
                'columns' => ['id', 'vehicle_id', 'provider', 'policy_number', 'issue_date', 'expiry_date', 'amount'],
            ],
            'maintenance' => [
                'headings' => ['ID', 'Plate Number', 'Description', 'Inspection Type', 'Date', 'Total Cost'],
                'columns' => ['id', 'vehicle_id', 'description', 'inspection_type', 'maintenance_date', 'total_cost'],
            ],
            'expense' => [
                'headings' => ['ID', 'Plate Number', 'Category', 'Amount', 'Expense Date', 'Remarks'],
                'columns' => ['id', 'vehicle_id', 'category', 'amount', 'expense_date', 'remarks'],
            ],
            default => throw new \InvalidArgumentException('Unknown report type.'),
        };
    }

    /** @return array<string, string> */
    public static function maintenanceInspectionTypes(): array
    {
        return [
            'pre_inspection' => 'Pre-Maintenance',
            'post_inspection' => 'Post-Maintenance',
            'waste_material' => 'Waste Material',
            'equipment_ledger' => 'Equipment Ledger',
        ];
    }

    public static function maintenanceSheetTitle(string $reportKey): string
    {
        $titles = [
            'pre_inspection' => 'Pre-Maintenance',
            'post_inspection' => 'Post-Maintenance',
            'waste_material' => 'Waste Material',
            'equipment_ledger' => 'Equipment Ledger',
        ];

        return $titles[$reportKey] ?? 'Report';
    }
}
