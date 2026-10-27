<?php

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\MemberRepositoryInterface;
use App\Models\User;
use App\Repositories\Repository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class MemberRepository extends Repository implements MemberRepositoryInterface
{
    protected function modelClass(): string
    {
        return User::class;
    }

    /**
     * Paginate app members for the admin panel.
     *
     * Only rows flagged with registration_source = "app" are returned so the
     * Members module never mixes back-office staff into member reporting.
     */
    public function paginateMembers(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $sort = in_array($filters['sort'] ?? null, ['id', 'name', 'email', 'created_at', 'last_login_at'], true)
            ? $filters['sort']
            : 'id';

        return $this->newQuery()
            ->members()
            ->with('roles:id,name')
            ->when($filters['search'] ?? '', function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? '', fn ($query, $status) => $query->where('member_status', $status))
            ->when($filters['verification'] ?? '', function ($query, $verification) {
                if ($verification === 'email_verified') {
                    $query->whereNotNull('email_verified_at');
                } elseif ($verification === 'email_unverified') {
                    $query->whereNull('email_verified_at');
                } elseif ($verification === 'mobile_verified') {
                    $query->whereNotNull('mobile_verified_at');
                } elseif ($verification === 'mobile_unverified') {
                    $query->whereNull('mobile_verified_at');
                } elseif ($verification === 'fully_verified') {
                    $query->whereNotNull('email_verified_at')->whereNotNull('mobile_verified_at');
                }
            })
            ->when($filters['marketing_opt_in'] ?? '', fn ($query, $value) => $query->where('marketing_opt_in', filter_var($value, FILTER_VALIDATE_BOOLEAN)))
            ->when($filters['from'] ?? '', fn ($query, $from) => $query->where('created_at', '>=', $from))
            ->when($filters['to'] ?? '', fn ($query, $to) => $query->where('created_at', '<=', $to))
            ->orderBy($sort, $filters['direction'] ?? 'desc')
            ->paginate($perPage);
    }

    /**
     * Headline counters for the members dashboard.
     *
     * @return array<string, int>
     */
    public function stats(): array
    {
        $base = $this->newQuery()->members();

        $statuses = $base->clone()
            ->selectRaw('member_status, COUNT(*) as total')
            ->groupBy('member_status')
            ->pluck('total', 'member_status');

        $since = now()->subDays(30);

        return [
            'total' => (int) $statuses->sum(),
            'pending' => (int) ($statuses['pending'] ?? 0),
            'active' => (int) ($statuses['active'] ?? 0),
            'inactive' => (int) ($statuses['inactive'] ?? 0),
            'deleted' => (int) ($statuses['deleted'] ?? 0),
            'email_verified' => (int) $base->clone()->whereNotNull('email_verified_at')->count(),
            'mobile_verified' => (int) $base->clone()->whereNotNull('mobile_verified_at')->count(),
            'fully_verified' => (int) $base->clone()->whereNotNull('email_verified_at')->whereNotNull('mobile_verified_at')->count(),
            'marketing_opt_in' => (int) $base->clone()->where('marketing_opt_in', true)->count(),
            'new_last_30_days' => (int) $base->clone()->where('created_at', '>=', $since)->count(),
            'active_last_30_days' => (int) $base->clone()->where('last_login_at', '>=', $since)->count(),
        ];
    }

    /**
     * Daily registrations for the trend chart.
     *
     * @return array<int, array{date: string, total: int}>
     */
    public function registrationsTrend(int $days = 30): array
    {
        $rows = $this->newQuery()
            ->members()
            ->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('total', 'day');

        $series = [];

        for ($offset = $days - 1; $offset >= 0; $offset--) {
            $day = now()->subDays($offset)->toDateString();
            $series[] = ['date' => $day, 'total' => (int) ($rows[$day] ?? 0)];
        }

        return $series;
    }

    public function findMember(int $id): User
    {
        return $this->newQuery()
            ->members()
            ->with(['roles:id,name', 'profile'])
            ->findOrFail($id);
    }

    /**
     * Members who have not logged in for the retention window.
     */
    public function dormantSince(\DateTimeInterface $date): LengthAwarePaginator
    {
        return $this->newQuery()
            ->members()
            ->where('member_status', User::STATUS_ACTIVE)
            ->where(function ($query) use ($date) {
                $query->where('last_login_at', '<', $date)
                    ->orWhere(function ($q) use ($date) {
                        $q->whereNull('last_login_at')
                            ->where('created_at', '<', $date);
                    });
            })
            ->orderBy('last_login_at')
            ->paginate(50);
    }

    /**
     * Aggregate the verification funnel for monitoring.
     *
     * @return array<int, array{stage: string, total: int}>
     */
    public function verificationFunnel(): array
    {
        $base = $this->newQuery()->members();

        return [
            ['stage' => 'Registered', 'total' => (int) $base->clone()->count()],
            ['stage' => 'Email verified', 'total' => (int) $base->clone()->whereNotNull('email_verified_at')->count()],
            ['stage' => 'Mobile verified', 'total' => (int) $base->clone()->whereNotNull('mobile_verified_at')->count()],
            ['stage' => 'Activated', 'total' => (int) $base->clone()->where('member_status', User::STATUS_ACTIVE)->count()],
        ];
    }

    /**
     * Members grouped by the state they were in when they stopped using the app.
     *
     * @return array<int, array{status: string, total: int}>
     */
    public function statusBreakdown(): array
    {
        return $this->newQuery()
            ->members()
            ->selectRaw('member_status as status, COUNT(*) as total')
            ->groupBy('member_status')
            ->orderBy('total', 'desc')
            ->get()
            ->map(fn ($row) => ['status' => (string) $row->status, 'total' => (int) $row->total])
            ->all();
    }

    /**
     * Count members created per month for the last n months.
     *
     * @return array<int, array{month: string, total: int}>
     */
    public function monthlyGrowth(int $months = 12): array
    {
        $monthExpression = match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', created_at)",
            'pgsql' => "to_char(created_at, 'YYYY-MM')",
            default => "DATE_FORMAT(created_at, '%Y-%m')",
        };

        $rows = DB::table('users')
            ->where('registration_source', config('member.source', 'app'))
            ->where('created_at', '>=', now()->startOfMonth()->subMonths($months - 1))
            ->selectRaw("{$monthExpression} as month, COUNT(*) as total")
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month');

        $series = [];

        for ($offset = $months - 1; $offset >= 0; $offset--) {
            $month = now()->subMonths($offset)->format('Y-m');
            $series[] = ['month' => $month, 'total' => (int) ($rows[$month] ?? 0)];
        }

        return $series;
    }
}
