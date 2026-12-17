@extends('layouts.app')
@section('title')
    {{ __('messages.claims.invoice') }} {{ $invoice->number }}
@endsection
@section('header_toolbar')
    <div class="container-fluid d-print-none">
        <div class="d-md-flex align-items-center justify-content-between mb-7">
            <h1 class="mb-0">@yield('title') @include('claims.status', ['status' => $invoice->status])</h1>
            <div>
                <a href="{{ route('claims.print', [$invoice->id, 'detail']) }}" target="_blank" class="btn btn-primary"><i class="fas fa-print me-1"></i>{{ __('messages.claims.print.detail') }}</a>
                <a href="{{ route('claims.print', [$invoice->id, 'summary']) }}" target="_blank" class="btn btn-outline-primary ms-2"><i class="fas fa-list me-1"></i>{{ __('messages.claims.print.summary') }}</a>
                @if ($invoice->status === 'issued' && canAccessRoute('claims.cancel'))
                    <button type="button" class="btn btn-light-danger ms-2" data-bs-toggle="modal" data-bs-target="#claimCancelModal">{{ __('messages.stock_transfer.cancel') }}</button>
                @endif
                <a href="{{ route('claims.index') }}" class="btn btn-outline-primary ms-2">{{ __('messages.common.back') }}</a>
            </div>
        </div>
    </div>
@endsection
@section('content')
    <div class="container-fluid">
        @include('flash::message')
        @if ($invoice->status === 'cancelled' && $invoice->cancel_reason)
            <div class="alert alert-danger"><b>{{ __('messages.bill_revision.reason') }} :</b> {{ $invoice->cancel_reason }}
                <span class="text-muted ms-2">{{ \App\Models\User::find($invoice->cancelled_by)?->full_name }} · {{ $invoice->cancelled_at?->format('d/m/Y H:i') }}</span></div>
        @endif
        @include('bill_revisions.modal', ['id' => 'claimCancelModal', 'action' => route('claims.cancel', $invoice->id), 'field' => 'cancel_reason',
            'title' => __('messages.bill_revision.cancel_claim_title'), 'hint' => __('messages.bill_revision.cancel_claim_hint'), 'button' => __('messages.bill_revision.cancel_claim_title'), 'ajax' => false])
        <div class="card mb-7">
            <div class="card-body">
                <div class="d-flex justify-content-between flex-wrap mb-7">
                    <div>
                        <div class="fs-3 fw-bold">{{ getAppName() }}</div>
                        <div class="text-muted">{{ $invoice->insurance?->claim_title ?: __('messages.claims.invoice') }} N° <b>{{ $invoice->number }}</b></div>
                        <div class="text-muted">{{ __('messages.claims.issued_on') }}: {{ $invoice->issued_on->format('d/m/Y') }}
                            @if ($invoice->due_on) · {{ __('messages.claims.due_on') }}: {{ $invoice->due_on->format('d/m/Y') }}@endif</div>
                        <div class="text-muted">{{ __('messages.claims.period') }}: {{ $invoice->period_from->format('d/m/Y') }} – {{ $invoice->period_to->format('d/m/Y') }}</div>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold">{{ $invoice->insurance->name ?? '' }}</div>
                        @if ($invoice->insurance?->address)<div class="text-muted" style="white-space: pre-line">{{ $invoice->insurance->address }}</div>@endif
                        @if ($invoice->insurance?->phone)<div class="text-muted">{{ $invoice->insurance->phone }}</div>@endif
                    </div>
                </div>
                @include('claims.lines_table', ['rows' => $invoice->lines, 'columns' => $invoice->insurance?->claimColumns()])
                @if ($invoice->insurance?->claim_note)
                    <div class="mt-5" style="white-space: pre-line">{{ $invoice->insurance->claim_note }}</div>
                @endif
                @if ($invoice->note)
                    <div class="mt-3 text-muted">{{ $invoice->note }}</div>
                @endif
                <div class="mt-5 text-muted fs-7 d-print-none">{{ __('messages.claims.made_by', ['name' => $invoice->author->full_name ?? '', 'date' => $invoice->created_at->format('d/m/Y H:i')]) }}</div>
            </div>
        </div>
        @include('layouts.errors')
        @include('claims.settlement')
    </div>
@endsection
