<?php

namespace App\Providers;

use App\Contracts\Repositories\CategoryRepositoryInterface;
use App\Contracts\Repositories\DashboardStatsRepositoryInterface;
use App\Contracts\Repositories\LanguageRepositoryInterface;
use App\Contracts\Repositories\MemberRepositoryInterface;
use App\Contracts\Repositories\OcrDocumentRepositoryInterface;
use App\Contracts\Repositories\PermissionRepositoryInterface;
use App\Contracts\Repositories\RoleRepositoryInterface;
use App\Contracts\Repositories\SongRepositoryInterface;
use App\Contracts\Repositories\SongbookRepositoryInterface;
use App\Contracts\Repositories\SongTranslationRepositoryInterface;
use App\Contracts\Repositories\UserRepositoryInterface;
use App\Repositories\Eloquent\CategoryRepository;
use App\Repositories\Eloquent\DashboardStatsRepository;
use App\Repositories\Eloquent\LanguageRepository;
use App\Repositories\Eloquent\MemberRepository;
use App\Repositories\Eloquent\OcrDocumentRepository;
use App\Repositories\Eloquent\PermissionRepository;
use App\Repositories\Eloquent\RoleRepository;
use App\Repositories\Eloquent\SongRepository;
use App\Repositories\Eloquent\SongbookRepository;
use App\Repositories\Eloquent\SongTranslationRepository;
use App\Repositories\Eloquent\UserRepository;
use App\Services\Ai\AiClientInterface;
use App\Services\Ai\AiClientManager;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Schema::defaultStringLength(191);

        // Repository bindings — swap any implementation here to extend the app.
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(RoleRepositoryInterface::class, RoleRepository::class);
        $this->app->bind(PermissionRepositoryInterface::class, PermissionRepository::class);
        $this->app->bind(SongRepositoryInterface::class, SongRepository::class);
        $this->app->bind(SongbookRepositoryInterface::class, SongbookRepository::class);
        $this->app->bind(CategoryRepositoryInterface::class, CategoryRepository::class);
        $this->app->bind(LanguageRepositoryInterface::class, LanguageRepository::class);
        $this->app->bind(OcrDocumentRepositoryInterface::class, OcrDocumentRepository::class);
        $this->app->bind(SongTranslationRepositoryInterface::class, SongTranslationRepository::class);
        $this->app->bind(DashboardStatsRepositoryInterface::class, DashboardStatsRepository::class);
        $this->app->bind(MemberRepositoryInterface::class, MemberRepository::class);

        // AI driver resolution (config/ai.php -> driver).
        $this->app->singleton(AiClientManager::class);
        $this->app->bind(AiClientInterface::class, fn ($app) => $app->make(AiClientManager::class)->driver());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(function ($user, $ability) {
            return $user->hasRole('super-admin') ? true : null;
        });
    }
}
