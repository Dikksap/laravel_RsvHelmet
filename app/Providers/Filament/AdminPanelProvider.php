<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Profile;
use App\Filament\Widgets\DashboardStatsOverview;
use App\Filament\Widgets\OutOfStockItemsTable;
use App\Filament\Widgets\RecentMovementsTable;
use App\Filament\Widgets\StockFlowChart;
use App\Http\Controllers\DeliveryPdfController;
use App\Http\Controllers\ProductionOutputReportExcelController;
use App\Http\Controllers\ProductionOutputReportPdfController;
use App\Http\Controllers\StockTransactionReportExcelController;
use App\Http\Controllers\StockTransactionReportPdfController;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->profile(Profile::class, isSimple: false)
            ->colors([
                'primary' => Color::Amber,
            ])
            ->brandName('RSV Core System')
            ->brandLogo(fn (): View => view('filament.partials.brand-logo'))
            ->brandLogoHeight('1.75rem')
            ->favicon(asset('images/brand/favicon.svg'))
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->spa()
            ->sidebarFullyCollapsibleOnDesktop()
            ->sidebarWidth('16rem')
            ->readOnlyRelationManagersOnResourceViewPagesByDefault(false)
            ->navigationGroups([
                NavigationGroup::make('Gudang')
                    ->collapsible(),
                NavigationGroup::make('Permintaan Barang')
                    ->collapsible(),
                NavigationGroup::make('Pengiriman')
                    ->collapsible(),
                NavigationGroup::make('Produksi')
                    ->collapsible(),
                NavigationGroup::make('Integrasi Eksternal')
                    ->collapsible(),
                NavigationGroup::make('Data Master')
                    ->collapsible(),
            ])
            ->navigationItems([
                NavigationItem::make('Halaman Utama')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (): string => url('/'))
                    ->sort(-1),
            ])
            ->authenticatedRoutes(function (): void {
                Route::get('pengiriman/{delivery}/surat-jalan', DeliveryPdfController::class)
                    ->name('deliveries.pdf');
                Route::get('laporan/hasil-produksi', ProductionOutputReportPdfController::class)
                    ->name('production-output.report');
                Route::get('laporan/hasil-produksi/excel', ProductionOutputReportExcelController::class)
                    ->name('production-output.excel');
                Route::get('laporan/transaksi-stok', StockTransactionReportPdfController::class)
                    ->name('stock-transactions.report');
                Route::get('laporan/transaksi-stok/excel', StockTransactionReportExcelController::class)
                    ->name('stock-transactions.excel');
            })
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                DashboardStatsOverview::class,
                StockFlowChart::class,
                RecentMovementsTable::class,
                OutOfStockItemsTable::class,
            ])
            ->renderHook(
                PanelsRenderHook::SIMPLE_LAYOUT_START,
                fn (): View => view('filament.partials.auth-brand-panel'),
            )
            ->renderHook(
                PanelsRenderHook::SIMPLE_PAGE_START,
                fn (): View => view('filament.partials.auth-lockup'),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): View => view('filament.partials.infinite-scroll-spa-fix'),
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
