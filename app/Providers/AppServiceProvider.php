<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Native\Mobile\Edge\Components\Navigation\BottomNav;
use Native\Mobile\Edge\Components\Navigation\BottomNavItem;
use Native\Mobile\Edge\Components\Navigation\Fab;
use Native\Mobile\Edge\Components\Navigation\HorizontalDivider;
use Native\Mobile\Edge\Components\Navigation\SideNav;
use Native\Mobile\Edge\Components\Navigation\SideNavGroup;
use Native\Mobile\Edge\Components\Navigation\SideNavHeader;
use Native\Mobile\Edge\Components\Navigation\SideNavItem;
use Native\Mobile\Edge\Components\Navigation\TopBar;
use Native\Mobile\Edge\Components\Navigation\TopBarAction;
use Native\Mobile\Edge\NativeTagPrecompiler;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        URL::forceHttps();

        $blade = app('blade.compiler');

        // Workaround: NativeServiceProvider::registerNativeComponents() uses '/' as the
        // path separator in str_replace(), which silently fails on Windows, so native
        // components are never registered. We register them manually here.
        $blade->component('native-bottom-nav', BottomNav::class);
        $blade->component('native-bottom-nav-item', BottomNavItem::class);
        $blade->component('native-fab', Fab::class);
        $blade->component('native-horizontal-divider', HorizontalDivider::class);
        $blade->component('native-side-nav', SideNav::class);
        $blade->component('native-side-nav-group', SideNavGroup::class);
        $blade->component('native-side-nav-header', SideNavHeader::class);
        $blade->component('native-side-nav-item', SideNavItem::class);
        $blade->component('native-top-bar', TopBar::class);
        $blade->component('native-top-bar-action', TopBarAction::class);

        // NativeTagPrecompiler snapshots $blade->getClassComponentAliases() at construction
        // time (inside NativeServiceProvider::packageBooted()). If NativeServiceProvider
        // booted before us, the snapshot is stale. Patch it via reflection so view
        // compilation finds the components we just registered.
        $precompilersRef = new \ReflectionProperty($blade, 'precompilers');
        foreach ($precompilersRef->getValue($blade) as $precompiler) {
            if ($precompiler instanceof NativeTagPrecompiler) {
                $aliasesRef = new \ReflectionProperty($precompiler, 'aliases');
                $aliasesRef->setValue($precompiler, $blade->getClassComponentAliases());
                break;
            }
        }
    }
}
