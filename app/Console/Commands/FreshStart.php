<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Clears all patients and their activity (consultations, stays, exams, cash desk, insurer invoices, pharmacy
 * bills and stock) for the go-live, keeping every setting: staff, roles, prices, insurances, products, stores,
 * beds, accounts. Without --execute it only shows what would be cleared.
 */
class FreshStart extends Command
{
    protected $signature = 'clinic:fresh-start {--execute : really clear (a database backup is taken first)} {--skip-backup : when a backup was already taken} {--keep-pharmacy : keep stock, purchases, transfers and inventories (patients\' pharmacy bills are still cleared)}';

    protected $description = 'Clear patients and all their activity for the go-live (dry run by default)';

    /** Emptied completely (ids start again at 1). */
    const WIPE = [
        // patients
        'patients', 'patient_insurances', 'patient_cases', 'patient_admissions', 'patient_opening_balances', 'patient_queues',
        'patient_diagnosis_tests', 'patient_diagnosis_properties', 'documents', 'certificates', 'odontograms', 'vaccinated_patients',
        'appointments', 'appointment_transactions', 'live_consultations', 'live_meetings', 'live_meetings_candidates', 'ambulance_calls', 'blood_issues',
        'notifications', 'mails', 'sms', 'user_google_event_schedules', 'event_google_calendars',
        // consultations
        'opd_patient_departments', 'opd_diagnoses', 'opd_timelines', 'opd_prescriptions', 'opd_prescription_items', 'prescriptions', 'prescriptions_medicines',
        // stays
        'ipd_patient_departments', 'ipd_bills', 'ipd_charges', 'ipd_payments', 'ipd_prescriptions', 'ipd_prescription_items', 'ipd_diagnoses', 'ipd_timelines',
        'ipd_consultant_registers', 'ipd_operation', 'bed_assigns', 'bill_revisions', 'nursing_notes', 'intake_outputs', 'medication_administrations', 'vital_readings',
        'operation_reports', 'operation_followups', 'death_reports', 'birth_reports', 'investigation_reports',
        // exams
        'exam_requests', 'exam_orders', 'exam_order_items', 'exam_results',
        // cash desk
        'receipts', 'receipt_lines', 'receipt_payments', 'refunds', 'cash_sessions', 'fund_transfers', 'advanced_payments',
        // old billing screens
        'bills', 'bill_items', 'bill_transactions', 'invoices', 'invoice_items', 'payments',
        // insurers, doctors' fees, referrers, accounting entries
        'claim_invoices', 'claim_lines', 'claim_payments', 'doctor_statements', 'doctor_statement_lines', 'referrer_commissions', 'referrer_payouts',
        'journal_entries', 'journal_lines',
        // pharmacy and stock
        'medicine_bills', 'sale_medicines', 'used_medicines', 'purchase_medicines', 'purchased_medicines', 'purchase_orders', 'purchase_order_items',
        'stock_batches', 'stock_movements', 'stock_transfers', 'stock_transfer_items', 'stock_counts', 'stock_count_lines',
    ];

    /** Stock kept with --keep-pharmacy (none of them holds a patient). */
    const PHARMACY = ['purchase_medicines', 'purchased_medicines', 'purchase_orders', 'purchase_order_items', 'stock_batches', 'stock_movements',
        'stock_transfers', 'stock_transfer_items', 'stock_counts', 'stock_count_lines'];

    /** Patient-linked columns: a table holding one of them must be in WIPE (or KEEP_LINKED). */
    const PATIENT_COLUMNS = ['patient_id', 'ipd_patient_department_id', 'opd_patient_department_id', 'patient_insurance_id', 'receipt_id', 'exam_order_id', 'medicine_bill_id', 'claim_invoice_id'];

    /** Tables with such a column that are settings or logs, kept on purpose. */
    const KEEP_LINKED = ['audit_logs', 'data_import_runs', 'insurance_diseases'];

    public function handle(): int
    {
        $tables = collect(DB::select('SHOW TABLES'))->map(fn ($row) => array_values((array) $row)[0]);
        $keepPharmacy = (bool) $this->option('keep-pharmacy');
        $wipe = collect(self::WIPE)->filter(fn ($t) => $tables->contains($t))
            ->reject(fn ($t) => $keepPharmacy && in_array($t, self::PHARMACY, true))->values();

        // safety net: a patient-linked table we do not know would keep orphans or lose data silently
        $unknown = $tables->diff($wipe)->diff(self::KEEP_LINKED)->diff($keepPharmacy ? self::PHARMACY : [])->filter(function ($t) {
            $columns = collect(self::PATIENT_COLUMNS)->filter(fn ($c) => Schema::hasColumn($t, $c));

            return $columns->isNotEmpty() && DB::table($t)->where(fn ($q) => $columns->each(fn ($c) => $q->orWhereNotNull($c)))->exists();
        });
        if ($unknown->isNotEmpty()) {
            $this->error('Tables with patient data not in the list: '.$unknown->implode(', ').'. Nothing done.');

            return self::FAILURE;
        }

        $patientUsers = $this->patientUserIds();
        $this->table(['Table', 'Rows to clear'], $wipe->map(fn ($t) => [$t, DB::table($t)->count()])->filter(fn ($r) => $r[1] > 0)->values()->all());
        $this->line('Patient user accounts to delete: '.$patientUsers->count());
        $this->line($keepPharmacy
            ? 'Pharmacy kept: batches '.DB::table('stock_batches')->count().', purchases '.DB::table('purchase_medicines')->count()
                .', stock movements '.DB::table('stock_movements')->count().' (of them patient sales: '.DB::table('stock_movements')->where('document_type', 'like', '%edicine%ill%')->count().')'
            : 'Products with stock to set to 0: '.DB::table('medicines')->where(fn ($q) => $q->where('quantity', '!=', 0)->orWhere('available_quantity', '!=', 0))->count());
        $this->line('Occupied beds to free: '.DB::table('beds')->where('is_available', 0)->count());
        $this->line('Kept: staff '.DB::table('users')->whereNotIn('id', $patientUsers)->count().', doctors '.DB::table('doctors')->count()
            .', products '.DB::table('medicines')->count().', acts '.DB::table('charges')->count().', insurances '.DB::table('insurances')->count()
            .', beds '.DB::table('beds')->count().', prices '.DB::table('item_prices')->count());

        if (! $this->option('execute')) {
            $this->info('Dry run: nothing changed. Run with --execute to clear.');

            return self::SUCCESS;
        }

        if (! $this->option('skip-backup') && ! $this->backup()) {
            return self::FAILURE;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($wipe as $table) {
                DB::table($table)->truncate();
            }
            foreach ($patientUsers->chunk(500) as $ids) {
                DB::table('model_has_roles')->where('model_type', 'App\\Models\\User')->whereIn('model_id', $ids)->delete();
                DB::table('model_has_permissions')->where('model_type', 'App\\Models\\User')->whereIn('model_id', $ids)->delete();
                DB::table('addresses')->where('owner_type', 'App\\Models\\User')->whereIn('owner_id', $ids)->delete();
                DB::table('media')->where('model_type', 'App\\Models\\User')->whereIn('model_id', $ids)->delete();
                DB::table('users')->whereIn('id', $ids)->delete();
            }
            // records of cleared tables
            foreach (['App\\Models\\Patient', 'App\\Models\\Document', 'App\\Models\\Certificate', 'App\\Models\\ExamResult', 'App\\Models\\IpdPatientDepartment',
                'App\\Models\\OpdPatientDepartment', 'App\\Models\\ExamOrder', 'App\\Models\\Receipt', 'App\\Models\\ClaimInvoice'] as $type) {
                DB::table('addresses')->where('owner_type', $type)->delete();
                DB::table('media')->where('model_type', $type)->delete();
            }
            if (! $keepPharmacy) {
                DB::table('medicines')->update(['quantity' => 0, 'available_quantity' => 0]);
            }
            DB::table('beds')->update(['is_available' => 1]);
            DB::table('settings')->where('key', 'receipt_start_number')->update(['value' => '1']);
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        $left = $wipe->filter(fn ($t) => DB::table($t)->exists());
        $this->info('Done. Patients left: '.DB::table('patients')->count().', tables not empty: '.($left->isEmpty() ? 'none' : $left->implode(', ')));

        return self::SUCCESS;
    }

    /** Users who are only patients (any staff role keeps the account). */
    private function patientUserIds()
    {
        $patientRole = DB::table('departments')->where('name', 'Patient')->value('id');
        $fromPatients = DB::table('patients')->pluck('user_id');
        $withRole = $patientRole ? DB::table('model_has_roles')->where('role_id', $patientRole)->where('model_type', 'App\\Models\\User')->pluck('model_id') : collect();
        $staff = DB::table('model_has_roles')->where('model_type', 'App\\Models\\User')->when($patientRole, fn ($q) => $q->where('role_id', '!=', $patientRole))->pluck('model_id');

        return $fromPatients->merge($withRole)->filter()->unique()->diff($staff)->values();
    }

    /** The app's own backup (db:backup): it must succeed and leave a complete dump. */
    private function backup(): bool
    {
        $before = glob(BackupDatabase::folder().'/*.sql.gz') ?: [];
        $code = $this->call('db:backup');
        $new = array_values(array_diff(glob(BackupDatabase::folder().'/*.sql.gz') ?: [], $before));
        $file = $new[0] ?? null;
        $complete = $file && filesize($file) > 10000 && str_contains((string) shell_exec('zcat '.escapeshellarg($file).' | tail -1'), 'Dump completed');
        if ($code !== 0 || ! $complete) {
            $this->error('Backup failed or incomplete. Nothing cleared.');

            return false;
        }
        $this->info('Backup: '.$file);

        return true;
    }
}
