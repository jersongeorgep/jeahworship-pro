<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Repository;

use App\Contracts\Repositories\DashboardStatsRepositoryInterface;
use App\Models\CustomNotification;
use App\Models\JeahBook;
use App\Models\JeahCategory;
use App\Models\JeahChapter;
use App\Models\OcrDocument;
use App\Models\ProductReport;
use App\Models\SongTranslation;
use App\Models\User;
use Spatie\Permission\Models\Role;

class DashboardStatsRepository implements DashboardStatsRepositoryInterface
{
    public function __construct(
        private readonly \App\Contracts\Repositories\SongRepositoryInterface $songs,
        private readonly \App\Contracts\Repositories\UserRepositoryInterface $users,
        private readonly \App\Contracts\Repositories\SongTranslationRepositoryInterface $translations,
    ) {
    }

    public function overview(): array
    {
        return [
            'totals' => $this->totals(),
            'registrations' => $this->registrationsSeries(),
            'songs_by_book' => $this->songs->countsByBook(8),
            'songs_by_category' => $this->songs->countsByCategory(),
            'translations_by_language' => $this->translations->countsByLanguage(),
            'roles' => $this->roles(),
            'recent_users' => $this->recentUsers(),
            'recent_songs' => $this->recentSongs(),
            'highlights' => $this->highlights(),
            'notifications' => $this->notifications(),
            'reports' => $this->reports(),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function totals(): array
    {
        return [
            'users' => User::query()->count(),
            'songs' => JeahChapter::query()->count(),
            'books' => JeahBook::query()->count(),
            'languages' => JeahCategory::query()->count(),
            'translations' => SongTranslation::query()->count(),
            'ocr_documents' => OcrDocument::query()->count(),
            'roles' => Role::query()->count(),
        ];
    }

    /**
     * @return array<int, array{label: string, total: int}>
     */
    private function registrationsSeries(int $months = 12): array
    {
        $start = now()->subMonths($months - 1)->startOfMonth();

        $rows = User::query()
            ->where('created_at', '>=', $start)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as total")
            ->groupBy('ym')
            ->orderBy('ym')
            ->pluck('total', 'ym');

        $series = [];
        for ($i = 0; $i < $months; $i++) {
            $month = $start->copy()->addMonths($i);
            $key = $month->format('Y-m');
            $series[] = [
                'label' => $month->format('M y'),
                'total' => (int) ($rows[$key] ?? 0),
            ];
        }

        return $series;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function roles(): array
    {
        $counts = \Illuminate\Support\Facades\DB::table(config('permission.table_names.model_has_roles'))
            ->selectRaw('role_id, COUNT(*) as total')
            ->groupBy('role_id')
            ->pluck('total', 'role_id');

        return Role::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($role) => [
                'label' => $role->name,
                'total' => (int) ($counts[$role->id] ?? 0),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentUsers(): array
    {
        return User::query()
            ->latest('id')
            ->limit(6)
            ->get(['id', 'name', 'email', 'created_at'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'created_at' => $user->created_at?->diffForHumans(),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentSongs(): array
    {
        return JeahChapter::query()
            ->with('book:id,books_name')
            ->latest('id')
            ->limit(6)
            ->get(['id', 'book_id', 'chapter_number', 'chapter_title', 'status', 'created_at'])
            ->map(fn (JeahChapter $song) => [
                'id' => $song->id,
                'title' => $song->chapter_title,
                'book' => $song->book?->books_name,
                'number' => $song->chapter_number,
                'status' => (int) $song->status,
                'created_at' => $song->created_at?->diffForHumans(),
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function notifications(): array
    {
        return [
            'totals' => [
                'total' => CustomNotification::query()->count(),
                'sent' => CustomNotification::query()->where('status', 'sent')->count(),
                'draft' => CustomNotification::query()->where('status', 'draft')->count(),
                'scheduled' => CustomNotification::query()->where('status', 'scheduled')->count(),
                'failed' => CustomNotification::query()->where('status', 'failed')->count(),
                'sent_30d' => CustomNotification::query()
                    ->where('status', 'sent')
                    ->where('sent_at', '>=', now()->subDays(30))
                    ->count(),
            ],
            'by_type' => CustomNotification::query()
                ->selectRaw('type, COUNT(*) as total')
                ->groupBy('type')
                ->orderByDesc('total')
                ->get()
                ->map(fn ($row) => [
                    'label' => ucfirst($row->type),
                    'total' => (int) $row->total,
                ])
                ->all(),
            'recent' => CustomNotification::query()
                ->with('creator:id,name')
                ->latest('id')
                ->limit(6)
                ->get(['id', 'title', 'type', 'status', 'target_audience', 'sent_at', 'created_at', 'created_by'])
                ->map(fn (CustomNotification $notification) => [
                    'id' => $notification->id,
                    'title' => $notification->title ?: ucfirst($notification->type).' notification',
                    'type' => $notification->type,
                    'status' => $notification->status,
                    'audience' => $notification->target_audience,
                    'sent_at' => $notification->sent_at?->diffForHumans(),
                    'created_at' => $notification->created_at?->diffForHumans(),
                    'creator' => $notification->creator?->name,
                ])
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function reports(): array
    {
        $counts = ProductReport::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statuses = ['open', 'reviewing', 'resolved', 'dismissed'];

        return [
            'totals' => [
                'total' => (int) $counts->sum(),
                'open' => (int) ($counts['open'] ?? 0),
                'reviewing' => (int) ($counts['reviewing'] ?? 0),
                'resolved' => (int) ($counts['resolved'] ?? 0),
                'dismissed' => (int) ($counts['dismissed'] ?? 0),
                'unresolved' => (int) ($counts['open'] ?? 0) + (int) ($counts['reviewing'] ?? 0),
            ],
            'by_status' => collect($statuses)
                ->map(fn (string $status) => [
                    'label' => ucfirst($status),
                    'total' => (int) ($counts[$status] ?? 0),
                ])
                ->all(),
            'by_reason' => ProductReport::query()
                ->selectRaw('reason, COUNT(*) as total')
                ->groupBy('reason')
                ->orderByDesc('total')
                ->limit(6)
                ->get()
                ->map(fn ($row) => [
                    'label' => ucfirst($row->reason),
                    'total' => (int) $row->total,
                ])
                ->all(),
            'recent' => ProductReport::query()
                ->with(['product:id,name', 'reporter:id,name'])
                ->latest('id')
                ->limit(6)
                ->get(['id', 'product_id', 'reported_by', 'reason', 'status', 'created_at'])
                ->map(fn (ProductReport $report) => [
                    'id' => $report->id,
                    'product_id' => $report->product_id,
                    'product_name' => $report->product?->name,
                    'reporter' => $report->reporter?->name,
                    'reason' => $report->reason,
                    'status' => $report->status,
                    'created_at' => $report->created_at?->diffForHumans(),
                ])
                ->all(),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function highlights(): array
    {
        return [
            'new_users_30d' => $this->users->countNewSince(now()->subDays(30)->toDateString()),
            'translations_30d' => SongTranslation::query()->where('created_at', '>=', now()->subDays(30))->count(),
            'ocr_completed' => OcrDocument::query()->where('status', OcrDocument::STATUS_COMPLETED)->count(),
            'songs_pending' => JeahChapter::query()->where('status', 0)->count(),
        ];
    }
}
