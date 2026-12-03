<?php

namespace App\Providers;

use App\Models\User;
use App\Nova\Dashboards\Main;
use App\Nova\User as NovaUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Laravel\Fortify\Features;
use Laravel\Nova\Dashboard;
use Laravel\Nova\Menu\MenuItem;
use Laravel\Nova\Menu\MenuSection;
use Laravel\Nova\Nova;
use Laravel\Nova\NovaApplicationServiceProvider;
use Laravel\Nova\Tool;
use Wm\WmPackage\Nova\App;
use Wm\WmPackage\Nova\EcPoi;
use Wm\WmPackage\Nova\EcTrack;
use Wm\WmPackage\Nova\FeatureCollection;
use Wm\WmPackage\Nova\Layer;
use Wm\WmPackage\Nova\Media;
use Wm\WmPackage\Nova\Menu\TaxonomyTermsMenu;
use Wm\WmPackage\Nova\TaxonomyActivity;
use Wm\WmPackage\Nova\TaxonomyPoiType;
use Wm\WmPackage\Nova\TaxonomyTerm;
use Wm\WmPackage\Nova\TaxonomyTheme;
use Wm\WmPackage\Nova\TaxonomyWhere;
use Wm\WmPackage\Nova\Tile;
use Wm\WmPackage\Nova\UgcPoi;
use Wm\WmPackage\Nova\UgcTrack;

class NovaServiceProvider extends NovaApplicationServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        parent::boot();

        $this->getFooter();

        Nova::style('custom-fields-css', public_path('css/custom-nova.css'));
        Nova::style('nova-logo', asset('css/nova-logo.css'));

        Nova::mainMenu(function (Request $request) {
            return [
                MenuSection::dashboard(Main::class)->icon('chart-bar'),

                // Catasto Sentieri (oc:9100): dichiarata vuota solo per fissarne la
                // posizione, perché le voci le inietta wm-package. La chiave deve restare
                // esattamente 'Trail registry' (docs/howto/attivare-catasto-sentieri.md di
                // wm-package). A dominio spento non si dichiara: resterebbe un titolo vuoto.
                ...(config('wm-package.features.trail_registry.enabled') ? [
                    MenuSection::make(__('Trail registry'), [])
                        ->icon('map')
                        ->collapsedByDefault(),
                ] : []),

                MenuSection::make(__('Admin'), [
                    MenuItem::resource(App::class)
                        ->canSee(fn (Request $request) => $request->user()->hasRole('Administrator')),
                    MenuItem::resource(NovaUser::class)
                        ->canSee(fn (Request $request) => $request->user()->hasRole('Administrator')),
                    MenuItem::resource(Media::class)
                        ->canSee(fn (Request $request) => $request->user()->hasRole('Administrator')),
                    MenuItem::resource(Tile::class)
                        ->canSee(fn (Request $request) => $request->user()->hasRole('Administrator')),
                ])->icon('user')
                    ->canSee(fn (Request $request) => $request->user()->hasRole('Administrator'))
                    ->collapsable()
                    ->collapsedByDefault(),

                MenuSection::make('UGC', [
                    MenuItem::resource(UgcPoi::class),
                    MenuItem::resource(UgcTrack::class),
                ])->icon('document'),

                MenuSection::make('EC', [
                    MenuItem::resource(EcPoi::class),
                    MenuItem::resource(EcTrack::class),
                    MenuItem::resource(Layer::class),
                    MenuItem::resource(FeatureCollection::class),
                ])->icon('document'),

                MenuSection::make('Taxonomies', [
                    MenuItem::resource(TaxonomyPoiType::class),
                    MenuItem::resource(TaxonomyActivity::class),
                    MenuItem::resource(TaxonomyWhere::class),
                    MenuItem::resource(TaxonomyTheme::class),
                    // Le viste delle tassonomie di termini le elenca il package.
                    ...TaxonomyTermsMenu::items($request),
                    MenuItem::resource(TaxonomyTerm::class),
                ])->icon('document'),

                MenuSection::make(__('Files'), [
                    MenuItem::externalLink(__('Icons'), route('icons.upload.show'))->openInNewTab(),
                ])->icon('folder')
                    ->canSee(fn (Request $request) => $request->user()->hasRole('Administrator'))
                    ->collapsable()
                    ->collapsedByDefault(),

                MenuSection::make(__('Tools'), [
                    MenuItem::externalLink('logs', url('logs'))->openInNewTab(),
                ])->icon('briefcase')
                    ->canSee(fn (Request $request) => $request->user()->email === 'team@webmapp.it'),
            ];
        });
    }

    /**
     * Register the configurations for Laravel Fortify.
     */
    protected function fortify(): void
    {
        Nova::fortify()
            ->features([
                Features::updatePasswords(),
            ])
            ->register();
    }

    /**
     * Register the Nova routes.
     */
    protected function routes(): void
    {
        Nova::routes()
            ->withAuthenticationRoutes(default: true)
            ->withPasswordResetRoutes()
            ->withoutEmailVerificationRoutes()
            ->register();
    }

    /**
     * Register the Nova gate.
     */
    protected function gate(): void
    {
        Gate::define('viewNova', function (User $user) {
            return ! $user->hasRole('Guest');
        });
    }

    /**
     * Register the application's Nova resources.
     */
    protected function resources(): void
    {
        Nova::resourcesIn(app_path('Nova'));

        // Le Resource di wm-package si elencano a mano (oc:9100): Nova::resourcesIn() ricava
        // il nome della classe da app_path() e su una cartella fuori da app/ non registra
        // nulla, e il package non le registra da sé.
        Nova::resources([
            App::class,
            EcPoi::class,
            EcTrack::class,
            FeatureCollection::class,
            Layer::class,
            Media::class,
            TaxonomyActivity::class,
            TaxonomyPoiType::class,
            TaxonomyTerm::class,
            TaxonomyTheme::class,
            TaxonomyWhere::class,
            Tile::class,
            UgcPoi::class,
            UgcTrack::class,
        ]);
    }

    /**
     * @return array<int, Dashboard>
     */
    protected function dashboards(): array
    {
        return [
            new Main,
        ];
    }

    /**
     * @return array<int, Tool>
     */
    public function tools(): array
    {
        return [];
    }

    public function register(): void
    {
        parent::register();
    }

    private function getFooter(): void
    {
        Nova::footer(function () {
            return Blade::render('nova/footer');
        });
    }
}
