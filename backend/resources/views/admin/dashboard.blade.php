@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="dashboard-welcome" style="margin-bottom: 2rem;">
    <h1 style="font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem;">Welcome back, {{ Auth::user()->name ?? 'Admin' }}!</h1>
    <p style="color: var(--text-muted);">Here's what's happening with JeahWorship today.</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-label">Total Users</span>
            <div class="stat-icon icon-blue">
                <i class="fas fa-users"></i>
            </div>
        </div>
        <div class="stat-value">{{ $stats['users'] ?? '1,284' }}</div>
        <div class="stat-trend" style="color: #10b981; font-size: 0.75rem;">
            <i class="fas fa-arrow-up"></i> 12% increase
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-label">Total Songs</span>
            <div class="stat-icon icon-purple">
                <i class="fas fa-music"></i>
            </div>
        </div>
        <div class="stat-value">{{ $stats['songs'] ?? '452' }}</div>
        <div class="stat-trend" style="color: #10b981; font-size: 0.75rem;">
            <i class="fas fa-plus"></i> 5 new this week
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-label">Daily Revenue</span>
            <div class="stat-icon icon-green">
                <i class="fas fa-dollar-sign"></i>
            </div>
        </div>
        <div class="stat-value">${{ $stats['revenue'] ?? '1,420' }}</div>
        <div class="stat-trend" style="color: #f59e0b; font-size: 0.75rem;">
            <i class="fas fa-arrow-right"></i> Stable
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-label">Active Subs</span>
            <div class="stat-icon icon-orange">
                <i class="fas fa-heart"></i>
            </div>
        </div>
        <div class="stat-value">{{ $stats['subscriptions'] ?? '89' }}</div>
        <div class="stat-trend" style="color: #10b981; font-size: 0.75rem;">
            <i class="fas fa-arrow-up"></i> 4% growth
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 style="font-size: 1.125rem; font-weight: 600;">Recent Orders</h2>
        <a href="#" style="color: var(--primary); text-decoration: none; font-size: 0.875rem;">View All</a>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentOrders ?? [] as $order)
                <tr>
                    <td>#{{ $order->id }}</td>
                    <td>{{ $order->user->name }}</td>
                    <td>{{ $order->created_at->format('M d, Y') }}</td>
                    <td>${{ number_format($order->total_amount, 2) }}</td>
                    <td><span class="badge badge-success">Completed</span></td>
                </tr>
                @empty
                <tr>
                    <td>#ORD-7392</td>
                    <td>John Doe</td>
                    <td>Apr 10, 2026</td>
                    <td>$49.99</td>
                    <td><span class="badge badge-success">Completed</span></td>
                </tr>
                <tr>
                    <td>#ORD-7391</td>
                    <td>Sarah Smith</td>
                    <td>Apr 09, 2026</td>
                    <td>$24.50</td>
                    <td><span class="badge badge-pending">Pending</span></td>
                </tr>
                <tr>
                    <td>#ORD-7390</td>
                    <td>Michael Chen</td>
                    <td>Apr 08, 2026</td>
                    <td>$120.00</td>
                    <td><span class="badge badge-success">Completed</span></td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
