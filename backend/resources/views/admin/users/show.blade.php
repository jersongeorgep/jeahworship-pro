@extends('layouts.admin')

@section('title', 'User Details')

@section('content')
<div style="margin-bottom: 2rem;">
    <a href="{{ route('admin.users.index') }}" style="color: var(--text-muted); text-decoration: none; font-size: 0.875rem;">
        <i class="fas fa-arrow-left"></i> Back to Users
    </a>
</div>

<div class="card" style="max-width: 800px;">
    <div class="card-header">
        <h2 style="font-size: 1.125rem; font-weight: 600;">User Profile: {{ $user->name }}</h2>
    </div>
    <div class="content-area" style="padding: 2rem;">
        <div style="display: flex; gap: 2rem; align-items: flex-start;">
            <div class="avatar" style="width: 100px; height: 100px; font-size: 2.5rem; flex-shrink: 0;">
                {{ substr($user->name, 0, 1) }}
            </div>
            <div style="flex: 1;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                    <div>
                        <label style="display: block; font-size: 0.75rem; color: var(--text-muted); margin-bottom: 0.25rem;">Full Name</label>
                        <div style="font-weight: 500;">{{ $user->name }}</div>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.75rem; color: var(--text-muted); margin-bottom: 0.25rem;">Email Address</label>
                        <div style="font-weight: 500;">{{ $user->email }}</div>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.75rem; color: var(--text-muted); margin-bottom: 0.25rem;">Mobile</label>
                        <div style="font-weight: 500;">{{ $user->mobile ?? 'Not provided' }}</div>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.75rem; color: var(--text-muted); margin-bottom: 0.25rem;">Joined Date</label>
                        <div style="font-weight: 500;">{{ $user->created_at->format('M d, Y') }}</div>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.75rem; color: var(--text-muted); margin-bottom: 0.25rem;">Vendor Status</label>
                        <div>
                            @if($user->is_vendor)
                                <span class="badge badge-pending">Active Vendor</span>
                            @else
                                <span class="badge badge-success">Regular User</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--border);">
                    <h3 style="font-size: 1rem; margin-bottom: 1rem;">Actions</h3>
                    <div style="display: flex; gap: 1rem;">
                        <button style="background: var(--primary); color: white; border: none; padding: 0.5rem 1.5rem; border-radius: 6px; cursor: pointer;">Edit User</button>
                        <button style="background: transparent; border: 1px solid #ef4444; color: #ef4444; padding: 0.5rem 1.5rem; border-radius: 6px; cursor: pointer;">Suspend User</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
