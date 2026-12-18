<?php

use App\Models\MasterListItem;
use Illuminate\Database\Migrations\Migration;

// Prescriptions: add "In the evening" and "Other (write it in the comment)" to the dose intervals, once.
return new class extends Migration
{
    private const ITEMS = [
        ['Le soir', 1],
        ['Autre (préciser en commentaire)', 1],
    ];

    public function up(): void
    {
        $sort = (int) MasterListItem::where('type', 'dose_interval')->max('sort_order');
        foreach (self::ITEMS as [$name, $perDay]) {
            if (MasterListItem::where('type', 'dose_interval')->where('name', $name)->exists()) {
                continue;
            }
            MasterListItem::create(['type' => 'dose_interval', 'code' => MasterListItem::nextCode('dose_interval'), 'name' => $name,
                'quantity' => $perDay, 'sort_order' => ++$sort, 'is_active' => true]);
        }
    }

    public function down(): void
    {
        // Items may already be used on prescriptions: leave them (the admin can deactivate them).
    }
};
