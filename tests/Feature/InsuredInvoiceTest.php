<?php

namespace Tests\Feature;

use App\Utils\InsuredBills;
use Tests\TestCase;

class InsuredInvoiceTest extends TestCase
{
    public function test_an_unknown_bill_type_has_no_invoice(): void
    {
        $this->assertNull(InsuredBills::invoice('nothing', 1));
    }

    public function test_the_insured_invoice_route_and_access_exist(): void
    {
        $route = app('router')->getRoutes()->getByName('insured-bills.invoice');
        $this->assertNotNull($route);
        $this->assertSame(['insured_bills', 'list'], \App\Utils\RouteAccess::permission($route));
        $this->assertSame(['cashier', 'list'], \App\Utils\RouteAccess::permission(app('router')->getRoutes()->getByName('receipts.insured-invoice')));
    }
}
