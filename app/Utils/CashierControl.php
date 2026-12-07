<?php

namespace App\Utils;

use App\Models\AuditLog;
use App\Models\MasterListItem;
use App\Models\OpdPatientDepartment;
use App\Models\Receipt;
use App\Models\Refund;
use App\Models\User;
use Carbon\Carbon;

/**
 * What each user did with the money over a period: receipts made, receipts cancelled (asked or done), refunds,
 * payment methods and doctors changed, discounts given at the desk. Many corrections by one person is the sign to look into.
 */
class CashierControl
{
    const COLUMNS = ['receipts', 'void_requests', 'voids', 'refunds', 'method_changes', 'doctor_changes', 'discounts'];

    /** @return array<int, array{user: string, receipts: int, receipts_amount: float, ...}> user id => counts and amounts */
    public static function summary(Carbon $from, Carbon $to): array
    {
        $rows = [];
        $add = function ($userId, string $column, float $amount = 0) use (&$rows) {
            if (! $userId) {
                return;
            }
            $rows[$userId] ??= array_fill_keys(self::COLUMNS, 0) + array_fill_keys(array_map(fn ($c) => $c.'_amount', self::COLUMNS), 0.0);
            $rows[$userId][$column]++;
            $rows[$userId][$column.'_amount'] += $amount;
        };
        foreach (Receipt::whereBetween('created_at', [$from, $to])->get(['user_id', 'amount']) as $r) {
            $add($r->user_id, 'receipts', (float) $r->amount);
        }
        foreach (Receipt::whereBetween('void_requested_at', [$from, $to])->get(['void_requested_by', 'amount']) as $r) {
            $add($r->void_requested_by, 'void_requests', (float) $r->amount);
        }
        foreach (Receipt::whereBetween('voided_at', [$from, $to])->get(['voided_by', 'amount']) as $r) {
            $add($r->voided_by, 'voids', (float) $r->amount);
        }
        foreach (Refund::whereBetween('created_at', [$from, $to])->get(['user_id', 'amount']) as $r) {
            $add($r->user_id, 'refunds', (float) $r->amount);
        }
        foreach (self::logs($from, $to) as [$log, $column]) {
            $add($log->user_id, $column);
        }
        $names = User::whereIn('id', array_keys($rows))->get()->pluck('full_name', 'id');
        foreach ($rows as $id => &$row) {
            $row['user'] = $names[$id] ?? '#'.$id;
        }
        uasort($rows, fn ($a, $b) => strcmp($a['user'], $b['user']));

        return $rows;
    }

    /** Every event of one user in the period, newest first: [date, column, receipt number or record, amount, detail]. */
    public static function details(int $userId, Carbon $from, Carbon $to): array
    {
        $events = [];
        $reason = fn ($code) => MasterListItem::label(Refund::REASON_LIST, $code);
        foreach (Receipt::where('void_requested_by', $userId)->whereBetween('void_requested_at', [$from, $to])->get() as $r) {
            $events[] = [$r->void_requested_at, 'void_requests', $r->receipt_number, (float) $r->amount, $reason($r->void_request_reason ?? $r->void_reason)];
        }
        foreach (Receipt::where('voided_by', $userId)->whereBetween('voided_at', [$from, $to])->get() as $r) {
            $events[] = [$r->voided_at, 'voids', $r->receipt_number, (float) $r->amount, $reason($r->void_reason)];
        }
        foreach (Refund::with('receipt')->where('user_id', $userId)->whereBetween('created_at', [$from, $to])->get() as $r) {
            $events[] = [$r->created_at, 'refunds', $r->receipt->receipt_number ?? null, (float) $r->amount, trim($reason($r->reason).' '.$r->notes)];
        }
        foreach (self::logs($from, $to, $userId) as [$log, $column]) {
            $values = $log->new_values ?? [];
            $detail = match ($column) {
                'method_changes' => \App\Models\PaymentMethod::label($log->old_values['payment_method'] ?? null).' → '.\App\Models\PaymentMethod::label($values['payment_method'] ?? null),
                'discounts' => formatPercent((float) ($values['percent'] ?? 0)),
                default => '',
            };
            $number = $log->auditable_type === Receipt::class ? Receipt::whereKey($log->auditable_id)->value('receipt_number') : null;
            $events[] = [$log->created_at, $column, $number, null, $detail, $log];
        }
        usort($events, fn ($a, $b) => $b[0] <=> $a[0]);

        return $events;
    }

    /** Changes written in the audit log that count here: [log, column]. */
    private static function logs(Carbon $from, Carbon $to, ?int $userId = null): array
    {
        $logs = AuditLog::whereBetween('created_at', [$from, $to])->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->where(fn ($q) => $q->where('event', 'discount')
                ->orWhere(fn ($q) => $q->where('event', 'updated')->whereIn('auditable_type', [Receipt::class, OpdPatientDepartment::class])))
            ->get();
        $out = [];
        foreach ($logs as $log) {
            $new = $log->new_values ?? [];
            $column = match (true) {
                $log->event === 'discount' => 'discounts',
                $log->auditable_type === Receipt::class && array_key_exists('payment_method', $new) => 'method_changes',
                $log->auditable_type === OpdPatientDepartment::class && array_key_exists('doctor_id', $new) => 'doctor_changes',
                default => null,
            };
            if ($column) {
                $out[] = [$log, $column];
            }
        }

        return $out;
    }
}
