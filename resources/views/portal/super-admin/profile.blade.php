@extends('layouts.super-admin')

@section('title', 'My Profile | SHMS Super Admin')
@section('page_title', 'My Profile')
@section('breadcrumb', 'My Profile')

@section('content')
    <div class="row g-4">
        <div class="col-lg-8">
            <section class="shms-admin-card" aria-label="Super Admin Profile Details">
                <div class="shms-admin-card-head d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h2 class="font-editorial fs-4 mb-0" style="color: var(--shms-heading);">Account Details</h2>
                        <div class="small" style="font-size: 0.78rem; color: var(--shms-muted);">Verified from your authenticated SHMS account record</div>
                    </div>
                    <span class="shms-status-badge shms-status-badge--active">
                        {{ $user->is_active ? 'Active Account' : 'Inactive Account' }}
                    </span>
                </div>

                <div class="shms-admin-card-body">
                    <div class="table-responsive mb-4">
                        <table class="table table-sm align-middle mb-0">
                            <tbody>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="width: 34%; color: var(--shms-muted);">Full Name</th>
                                    <td class="small fw-bold py-2" style="color: var(--shms-heading);">{{ $user->name }}</td>
                                </tr>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="color: var(--shms-muted);">Email Address</th>
                                    <td class="small font-mono-tabular py-2" style="color: var(--shms-primary);">{{ $user->email }}</td>
                                </tr>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="color: var(--shms-muted);">Assigned Role</th>
                                    <td class="small py-2" style="color: var(--shms-heading);">Super Admin (<code>{{ $user->role }}</code>)</td>
                                </tr>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="color: var(--shms-muted);">Hostel Scope</th>
                                    <td class="small py-2" style="color: var(--shms-heading);">{{ config('hostel.name') }} (Single Hostel)</td>
                                </tr>
                                <tr style="border-color: var(--shms-border);">
                                    <th scope="row" class="small fw-semibold py-2" style="color: var(--shms-muted);">Account Created</th>
                                    <td class="small font-mono-tabular py-2" style="color: var(--shms-heading);">
                                        {{ $user->created_at ? $user->created_at->format('d M Y, h:i A') : 'Not recorded' }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('password.change') }}" class="btn btn-shms-burgundy btn-sm">
                            <i class="bi bi-key"></i>
                            <span>Change Password</span>
                        </a>
                        <a href="{{ route('portal.super-admin.dashboard') }}" class="btn btn-shms-outline btn-sm">
                            <i class="bi bi-arrow-left"></i>
                            <span>Back to Dashboard</span>
                        </a>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
