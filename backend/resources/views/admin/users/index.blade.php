@extends('layouts.admin')

@section('title', 'Users Management')

@section('content')
<div class="card">
    <div class="card-header">
        <h2 style="font-size: 1.125rem; font-weight: 600;">All Users</h2>
        <div class="card-actions">
            <!-- Could add an "Add User" button here -->
        </div>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Mobile</th>
                    <th>Role</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $user)
                <tr>
                    <td>#{{ $user->id }}</td>
                    <td>
                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                            <div class="avatar" style="width: 32px; height: 32px; font-size: 0.75rem;">
                                {{ substr($user->name, 0, 1) }}
                            </div>
                            {{ $user->name }}
                        </div>
                    </td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->mobile ?? 'N/A' }}</td>
                    <td>
                        @if($user->is_vendor)
                            <span class="badge badge-pending">Vendor</span>
                        @else
                            <span class="badge badge-success">User</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('admin.users.show', $user->id) }}" style="color: var(--primary); text-decoration: none; margin-right: 1rem;">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="#" style="color: var(--text-muted); text-decoration: none;">
                            <i class="fas fa-edit"></i>
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer" style="padding: 1rem 1.5rem; border-top: 1px solid var(--border);">
        {{ $users->links() }}
    </div>
</div>
@endsection
