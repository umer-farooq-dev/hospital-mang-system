@extends('layouts.app')
@section('title')
    {{ __('messages.credentials.title') }}
@endsection
@section('header_toolbar')
    <div class="container-fluid">
        <div class="mb-7">
            <h1 class="mb-2">@yield('title')</h1>
            <div class="text-muted">{{ __('messages.credentials.intro') }}</div>
        </div>
    </div>
@endsection
@section('content')
    <div class="container-fluid">
        @include('flash::message')
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        <div class="card">
            <div class="card-body">
                <form method="GET" action="{{ route('user-credentials.index') }}" class="row g-3 align-items-end mb-6">
                    <div class="col-md-4"><label class="form-label">{{ __('messages.credentials.role') }}</label>
                        <select name="role" class="form-select">
                            <option value="">{{ __('messages.credentials.all_roles') }}</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" {{ $roleId === $role->id ? 'selected' : '' }}>{{ $role->display_name }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-4"><label class="form-label">{{ __('messages.credentials.search') }}</label>
                        <input type="text" name="search" class="form-control" value="{{ $search }}"></div>
                    <div class="col-md-2"><button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>{{ __('messages.common.filter') }}</button></div>
                </form>

                <form method="POST" action="{{ route('user-credentials.generate') }}" target="_blank" id="credentialsForm">
                    @csrf
                    <div class="d-flex flex-wrap align-items-center gap-6 mb-5 p-4 rounded bg-light">
                        <div class="d-flex align-items-center gap-2">
                            <label class="form-label mb-0 text-nowrap fw-bold" for="credentialsFormat">{{ __('messages.credentials.format') }}</label>
                            <select name="format" id="credentialsFormat" class="form-select form-select-sm w-auto">
                                @foreach (\App\Http\Controllers\UserCredentialController::FORMATS as $format)
                                    <option value="{{ $format }}">{{ __('messages.credentials.formats.' . $format) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <label class="form-check form-check-custom mb-0">
                            <input type="checkbox" name="must_change" value="1" class="form-check-input">
                            <span class="form-check-label">{{ __('messages.credentials.must_change_option') }}</span>
                        </label>
                    </div>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                        <label class="form-check form-check-custom mb-0">
                            <input type="checkbox" class="form-check-input" id="credentialsAll">
                            <span class="form-check-label">{{ __('messages.credentials.select_all') }}</span>
                        </label>
                        <div class="d-flex align-items-center gap-4">
                            <span class="text-muted"><b class="text-dark" id="credentialsCount">0</b> {{ __('messages.credentials.selected') }}</span>
                            <button type="submit" class="btn btn-primary" id="credentialsSubmit" disabled>
                                <i class="fas fa-print me-1"></i>{{ __('messages.credentials.generate') }}</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-row-bordered align-middle">
                            <thead>
                                <tr class="text-start text-muted fw-bolder fs-7 text-uppercase">
                                    <th style="width:48px"></th>
                                    <th>{{ __('messages.credentials.name') }}</th>
                                    <th>{{ __('messages.credentials.role') }}</th>
                                    <th>{{ __('messages.credentials.email') }}</th>
                                    <th>{{ __('messages.credentials.status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($users as $user)
                                    <tr>
                                        <td><input type="checkbox" class="form-check-input credentials-user" name="users[]" value="{{ $user->id }}"></td>
                                        <td class="fw-bold text-dark">{{ $user->first_name }} {{ $user->last_name }}</td>
                                        <td>{{ $user->department->display_name ?? '' }}</td>
                                        <td>{{ $user->email }}</td>
                                        <td>
                                            @if ($user->must_change_password)
                                                <span class="badge bg-light-warning text-warning">{{ __('messages.credentials.pending') }}</span>
                                            @else
                                                <span class="badge bg-light-success text-success">{{ __('messages.credentials.own') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted">{{ __('messages.credentials.none') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const boxes = () => document.querySelectorAll('.credentials-user');
            const refresh = () => {
                const n = [...boxes()].filter(b => b.checked).length;
                document.getElementById('credentialsCount').textContent = n;
                document.getElementById('credentialsSubmit').disabled = n === 0;
            };
            document.getElementById('credentialsAll').addEventListener('change', e => { boxes().forEach(b => b.checked = e.target.checked); refresh(); });
            boxes().forEach(b => b.addEventListener('change', refresh));
            document.getElementById('credentialsForm').addEventListener('submit', e => {
                if (!confirm(@json(__('messages.credentials.confirm')))) { e.preventDefault(); return; }
                setTimeout(() => window.location.reload(), 1500);
            });
        });
    </script>
@endsection
