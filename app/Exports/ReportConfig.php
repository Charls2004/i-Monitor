<?php

namespace App\Exports;

class ReportConfig
{
    public static function for(string $type, string $category = 'all'): array
    {
        if ($type === 'vehicle') {
            if ($category === 'motorcycle' || $category === 'four_wheels') {
                return [
                    'headings' => ['FILE NO.', 'Description / Model', 'Type of Motorcycle / Type of Vehicle', 'Plate Number', 'Registration Issue Date', 'Registration Due Date', 'Office Detailed / Assigned Personnel', 'Insurance Due Date', 'Remarks'],
                    'columns' => ['file_no', 'classification_model', 'specific_vehicle_type', 'plate_number', 'reg_issue_date', 'reg_expiry_date', 'assigned_to', 'ins_expiry_date', 'remarks'],
                    'type' => 'vehicle',
                    'category' => $category,
                ];
            } elseif ($category === 'floater') {
                return [
                    'headings' => ['FILE NO.', 'Type of Heavy Equipment', 'Model', 'Serial Number / Engine Number', 'Insurance Due Date'],
                    'columns' => ['file_no', 'specific_vehicle_type', 'classification_model', 'serial_engine', 'ins_expiry_date'],
                    'type' => 'vehicle',
                    'category' => $category,
                ];
            } else {
                return [
                    'grouped' => true,
                    'type' => 'vehicle',
                    'groups' => [
                        'motorcycle' => [
                            'title' => 'Motorcycle Vehicles',
                            'type' => 'vehicle',
                            'headings' => ['FILE NO.', 'Description / Model', 'Type of Motorcycle', 'Plate Number', 'Registration Issue Date', 'Registration Due Date', 'Office Detailed / Assigned Personnel', 'Insurance Due Date', 'Remarks'],
                            'columns' => ['file_no', 'classification_model', 'specific_vehicle_type', 'plate_number', 'reg_issue_date', 'reg_expiry_date', 'assigned_to', 'ins_expiry_date', 'remarks'],
                        ],
                        'four_wheels' => [
                            'title' => 'Four-Wheel Vehicles',
                            'type' => 'vehicle',
                            'headings' => ['FILE NO.', 'Description / Model', 'Type of Four-Wheel Vehicle', 'Plate Number', 'Registration Issue Date', 'Registration Due Date', 'Office Detailed / Assigned Personnel', 'Insurance Due Date', 'Remarks'],
                            'columns' => ['file_no', 'classification_model', 'specific_vehicle_type', 'plate_number', 'reg_issue_date', 'reg_expiry_date', 'assigned_to', 'ins_expiry_date', 'remarks'],
                        ],
                        'heavy' => [
                            'title' => 'Heavy Equipment / Floaters',
                            'type' => 'vehicle',
                            'headings' => ['FILE NO.', 'Type of Heavy Equipment', 'Model', 'Serial Number / Engine Number', 'Insurance Due Date'],
                            'columns' => ['file_no', 'specific_vehicle_type', 'classification_model', 'serial_engine', 'ins_expiry_date'],
                        ],
                    ],
                ];
            }
        }

        if ($type === 'expense') {
            return [
                'headings' => ['Vehicle', 'Plate / Serial No.', 'Maintenance Activity', 'Parts/Service Description', 'Quantity', 'Unit Cost', 'Total Cost', 'Payment Status', 'Date'],
                'columns' => ['vehicle', 'plate_or_serial', 'maintenance_activity', 'part_name', 'quantity', 'cost', 'total_cost', 'is_paid', 'maintenance_date'],
                'type' => 'expense',
            ];
        }

        return match ($type) {
            'registration' => [
                'headings' => ['ID', 'Plate Number', 'OR', 'CR', 'Issue Date', 'Expiry Date', 'Amount'],
                'columns' => ['id', 'vehicle_id', 'or_number', 'cr_number', 'issue_date', 'expiry_date', 'amount'],
                'type' => 'registration',
            ],
            'insurance' => [
                'headings' => ['ID', 'Plate Number', 'Provider', 'Policy Number', 'Issue Date', 'Expiry Date', 'Amount'],
                'columns' => ['id', 'vehicle_id', 'provider', 'policy_number', 'issue_date', 'expiry_date', 'amount'],
                'type' => 'insurance',
            ],
            'maintenance' => [
                'headings' => ['ID', 'Plate Number', 'Description', 'Date', 'Total Cost'],
                'columns' => ['id', 'vehicle_id', 'description', 'maintenance_date', 'total_cost'],
                'type' => 'maintenance',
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
