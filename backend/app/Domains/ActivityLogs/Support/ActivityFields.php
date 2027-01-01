<?php

namespace App\Domains\ActivityLogs\Support;

use App\Domains\ActivityLogs\Enums\ActivityModule;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Support\Str;

/**
 * The fields whose values may be in the log. For every other field it says only "Changed", so
 * a new field is hidden until somebody adds it here. Never add a detail of a patient, a medicine
 * that somebody takes, or a note.
 */
class ActivityFields
{
    private const SHOWN = [
        'account' => ['full_name' => 'Name'],
        'patients' => ['status' => 'Status', 'prescription_type' => 'Prescription type', 'linked_record' => 'Linked record'],
        'reminders' => [
            'medicine_end_date' => 'Medicine end date', 'staff_call_days' => 'Days until staff call',
            'count_from' => 'Count from', 'times' => 'Send times', 'show_website' => 'Website in the message',
            'show_bewell' => 'BeWell app in the message', 'show_gp' => 'GP surgery in the message', 'show_staff' => 'Pharmacy staff in the message',
        ],
        'gp_requests' => ['send_method' => 'Sending method'],
        'orders' => ['prescription_date' => 'Prescription date', 'prescription_type' => 'Prescription type', 'set_reminder' => 'Set reminder'],
        'medicines' => [
            'name' => 'Medicine name', 'product_name' => 'Product name', 'product_code' => 'Medicine code', 'rxweb_product_ref' => 'RXWeb product reference',
            'dmd_code' => 'dm+d code', 'strength' => 'Strength', 'dosage_form' => 'Dosage form', 'pack_size' => 'Pack size',
            'unit' => 'Unit', 'is_active' => 'Status', 'minimum_stock' => 'Minimum stock', 'reorder_level' => 'Reorder level',
        ],
        'inventory' => [
            'stock' => 'Stock', 'batch_number' => 'Batch number', 'expires_on' => 'Expiry date', 'reason' => 'Reason',
            'safety_buffer_percent' => 'Safety buffer in %',
        ],
        'deliveries' => ['delivery_type' => 'Delivery type', 'delivery_date' => 'Delivery date'],
        'delivery_lists' => ['deliveries' => 'Deliveries'],
        'schedule' => ['rider' => 'Rider', 'delivery_date' => 'Delivery date'],
        'failed_deliveries' => ['rider' => 'Rider', 'delivery_date' => 'Delivery date'],
        'riders' => ['full_name' => 'Name', 'rider_type' => 'Rider type', 'status' => 'Status'],
        'users' => ['full_name' => 'Name', 'email' => 'Email address', 'user_type' => 'Role', 'status' => 'Status'],
        'settings' => [
            'name' => 'Surgery name', 'email' => 'GP email address', 'is_active' => 'Status', 'full_name' => 'GP name', 'gp_name' => 'GP name',
            'reminder_to_order.by_email' => 'Reminder to order by email',
        ],
    ];

    /** Fields with a code from the program, not text that somebody typed. */
    private const CODES = [
        'status', 'prescription_type', 'count_from', 'send_method', 'dosage_form', 'unit', 'reason', 'delivery_type', 'rider_type', 'user_type',
    ];

    /** Columns that are no information for a person. */
    private const SKIPPED = [
        'id', 'version', 'created_at', 'updated_at', 'created_by', 'updated_by', 'unique_key',
    ];

    private const LABELS = [
        'nhs_number' => 'NHS number', 'gp' => 'GP', 'gp_id' => 'GP', 'gp_surgery' => 'GP surgery', 'gp_surgery_id' => 'GP surgery',
        'gp_email' => 'GP email address', 'patient_id' => 'Patient', 'items' => 'Medicines', 'medicines' => 'Medicines',
        'rxweb_reference' => 'RXWeb reference', 'rxweb_order_ref' => 'RXWeb order reference', 'next_gp_review' => 'Next GP review',
        'phone' => 'Contact number', 'gp_request_id' => 'GP request', 'message_to_gp' => 'Message to the GP',
    ];

    /**
     * @param  array<string, array{old?: mixed, new?: mixed}|array{0: mixed, 1: mixed}>  $changes  By field.
     * @return list<array{field: string, before: ?string, after: ?string, is_hidden: bool}>
     */
    public static function prepare(ActivityModule $module, #[\SensitiveParameter] array $changes): array
    {
        $shown = self::SHOWN[$module->value] ?? [];
        $prepared = [];

        foreach ($changes as $field => $change) {
            if (in_array($field, self::SKIPPED, true)) {
                continue;
            }

            if (! isset($shown[$field])) {
                $prepared[] = ['field' => self::LABELS[$field] ?? Str::ucfirst(str_replace('_', ' ', $field)), 'before' => null, 'after' => null, 'is_hidden' => true];

                continue;
            }

            $before = self::text($field, $change['old'] ?? $change[0] ?? null);
            $after = self::text($field, $change['new'] ?? $change[1] ?? null);

            // A new record has many empty fields.
            if ($before !== $after) {
                $prepared[] = ['field' => $shown[$field], 'before' => $before, 'after' => $after, 'is_hidden' => false];
            }
        }

        return $prepared;
    }

    private static function text(string $field, mixed $value): ?string
    {
        $value = $value instanceof BackedEnum ? $value->value : $value;

        $text = match (true) {
            $value === null, $value === '', $value === [] => null,
            $value === 'erd' => 'eRD',
            $value === 'one_off' => 'One-off',
            $field === 'is_active' => $value ? 'Active' : 'Inactive',
            is_bool($value) => $value ? 'Yes' : 'No',
            is_array($value) => implode(', ', array_filter($value, is_scalar(...))),
            $value instanceof DateTimeInterface => $value->format('d/m/Y H:i'),
            in_array($field, self::CODES, true) => Str::ucfirst(str_replace('_', ' ', (string) $value)),
            preg_match('/\A(\d{4})-(\d\d)-(\d\d)\z/', (string) $value, $date) === 1 => "{$date[3]}/{$date[2]}/{$date[1]}",
            default => (string) $value,
        };

        return $text === null ? null : Str::limit($text, 500);
    }
}
