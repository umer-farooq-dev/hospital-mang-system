<?php

namespace Tests\Feature;

use App\Utils\DepartmentStores;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DepartmentStoresTest extends TestCase
{
    public function test_each_department_store_shows_what_it_received_returned_and_holds(): void
    {
        Schema::create('stores', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->string('code')->nullable(), $t->integer('store_type')->nullable(),
            $t->unsignedBigInteger('bed_type_id')->nullable(), $t->boolean('can_sell')->default(false), $t->boolean('is_active')->default(true), $t->integer('sort_order')->default(0), $t->timestamps()]);
        Schema::create('stock_transfers', fn (Blueprint $t) => [$t->id(), $t->string('kind'), $t->string('status'), $t->unsignedBigInteger('from_store_id')->nullable(), $t->unsignedBigInteger('to_store_id')->nullable(), $t->dateTime('received_at')->nullable(), $t->timestamps()]);
        Schema::create('stock_transfer_items', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('stock_transfer_id'), $t->string('stockable_type'), $t->unsignedBigInteger('stockable_id'), $t->integer('quantity_sent')->default(0)]);
        Schema::create('stock_batches', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('store_id'), $t->string('stockable_type'), $t->unsignedBigInteger('stockable_id'), $t->integer('quantity')]);
        Schema::create('medicines', fn (Blueprint $t) => [$t->id(), $t->string('name')]);

        DB::table('stores')->insert([['id' => 1, 'name' => 'Pharmacie', 'store_type' => 2], ['id' => 2, 'name' => 'Pédiatrie', 'store_type' => 3], ['id' => 3, 'name' => 'Urgences', 'store_type' => 3]]);
        DB::table('medicines')->insert([['id' => 1, 'name' => 'Gants'], ['id' => 2, 'name' => 'Paracétamol']]);
        $med = \App\Models\Medicine::class;
        DB::table('stock_transfers')->insert([
            ['id' => 1, 'kind' => 'requisition', 'status' => 'received', 'from_store_id' => 1, 'to_store_id' => 2, 'received_at' => '2026-12-05 10:00'],
            ['id' => 2, 'kind' => 'return', 'status' => 'received', 'from_store_id' => 2, 'to_store_id' => 1, 'received_at' => '2026-12-10 10:00'],
            ['id' => 3, 'kind' => 'requisition', 'status' => 'cancelled', 'from_store_id' => 1, 'to_store_id' => 2, 'received_at' => '2026-12-06 10:00'],
            ['id' => 4, 'kind' => 'requisition', 'status' => 'received', 'from_store_id' => 1, 'to_store_id' => 2, 'received_at' => '2026-11-20 10:00'],
        ]);
        DB::table('stock_transfer_items')->insert([
            ['stock_transfer_id' => 1, 'stockable_type' => $med, 'stockable_id' => 1, 'quantity_sent' => 100],
            ['stock_transfer_id' => 1, 'stockable_type' => $med, 'stockable_id' => 2, 'quantity_sent' => 20],
            ['stock_transfer_id' => 2, 'stockable_type' => $med, 'stockable_id' => 2, 'quantity_sent' => 5],
            ['stock_transfer_id' => 3, 'stockable_type' => $med, 'stockable_id' => 1, 'quantity_sent' => 999],
            ['stock_transfer_id' => 4, 'stockable_type' => $med, 'stockable_id' => 1, 'quantity_sent' => 50],
        ]);
        DB::table('stock_batches')->insert([['store_id' => 2, 'stockable_type' => $med, 'stockable_id' => 1, 'quantity' => 60], ['store_id' => 2, 'stockable_type' => $med, 'stockable_id' => 2, 'quantity' => 15]]);

        $blocks = DepartmentStores::blocks(3, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31')->endOfDay());

        $this->assertSame(['Pédiatrie', 'Urgences'], $blocks->pluck('store.name')->all(), 'department stores only, not the pharmacy');
        $paediatrics = $blocks->first()['products']->keyBy('name');
        $this->assertSame([100, 0, 60], [$paediatrics['Gants']['received'], $paediatrics['Gants']['returned'], $paediatrics['Gants']['on_hand']], 'not the cancelled form nor last month');
        $this->assertSame([20, 5, 15], [$paediatrics['Paracétamol']['received'], $paediatrics['Paracétamol']['returned'], $paediatrics['Paracétamol']['on_hand']]);
        $this->assertTrue($blocks->last()['products']->isEmpty());
    }
}
