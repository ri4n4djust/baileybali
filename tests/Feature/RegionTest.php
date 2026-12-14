<?php

use App\Filament\Resources\Destinations\Pages\EditDestination;
use App\Filament\Resources\Regions\Pages\CreateRegion;
use App\Filament\Resources\Regions\Pages\EditRegion;
use App\Filament\Resources\Regions\Pages\ListRegions;
use App\Filament\Resources\TourActivities\Pages\CreateTourActivity;
use App\Filament\Resources\TourActivities\Pages\EditTourActivity;
use App\Models\Daytrip;
use App\Models\Destination;
use App\Models\Region;
use App\Models\TourActivity;
use App\Models\User;
use Database\Seeders\TourismRegionSeeder;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('tourism regions can be seeded without duplicating existing names', function () {
    $existing = Region::factory()->create(['name' => 'ubud']);

    $this->seed(TourismRegionSeeder::class);
    $this->seed(TourismRegionSeeder::class);

    expect(Region::query()->count())->toBe(27)
        ->and($existing->fresh()->name)->toBe('ubud');
    $this->assertDatabaseHas('regions', ['name' => 'Kuta']);
    $this->assertDatabaseHas('regions', ['name' => 'Tanah Lot / Beraban']);
    $this->assertDatabaseHas('regions', ['name' => 'Medewi']);
});

test('admin can manage regions and assign them to destinations', function () {
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(CreateRegion::class)
        ->fillForm(['name' => 'Gianyar', 'is_popular' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    $region = Region::query()->where('name', 'Gianyar')->firstOrFail();
    expect($region->is_popular)->toBeTrue();
    $this->get(route('catalog.index'))->assertSee(route('destinations.index', ['region' => $region->id]), false);
    Livewire::test(ListRegions::class)->assertCanSeeTableRecords([$region]);

    $destination = Destination::query()->create(['name' => 'Ubud', 'slug' => 'ubud', 'is_active' => true]);
    Livewire::test(EditDestination::class, ['record' => $destination->id])
        ->fillForm(['region_id' => $region->id])
        ->call('save')
        ->assertHasNoFormErrors();

    Livewire::test(EditRegion::class, ['record' => $region->id])
        ->fillForm(['name' => 'New Gianyar', 'is_popular' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($destination->fresh()->region->name)->toBe('New Gianyar');
    expect($region->fresh()->is_popular)->toBeFalse();
    $this->get(route('catalog.index'))->assertDontSee(route('destinations.index', ['region' => $region->id]), false);

    Livewire::test(EditRegion::class, ['record' => $region->id])
        ->callAction(DeleteAction::class);

    $this->assertDatabaseMissing('regions', ['id' => $region->id]);
    expect($destination->fresh()->region_id)->toBeNull();
});

test('region names must be unique', function () {
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Region::factory()->create(['name' => 'Gianyar']);

    Livewire::test(CreateRegion::class)
        ->fillForm(['name' => 'Gianyar'])
        ->call('create')
        ->assertHasFormErrors(['name' => 'unique']);
});

test('admin can upload replace and delete region photos', function () {
    Storage::fake('s3');
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(CreateRegion::class)
        ->fillForm(['name' => 'Gianyar', 'thumbnail' => UploadedFile::fake()->image('gianyar.jpg')])
        ->call('create')
        ->assertHasNoFormErrors();

    $region = Region::query()->where('name', 'Gianyar')->firstOrFail();
    $original = $region->thumbnail;
    expect($original)->toStartWith('regions/thumbnails/');
    Storage::disk('s3')->assertExists($original);

    Livewire::test(EditRegion::class, ['record' => $region->id])
        ->fillForm(['thumbnail' => null])
        ->fillForm(['thumbnail' => [UploadedFile::fake()->image('new-gianyar.jpg')]])
        ->call('save')
        ->assertHasNoFormErrors();

    $replacement = $region->fresh()->thumbnail;
    expect($replacement)->not->toBe($original);
    Storage::disk('s3')->assertMissing($original);
    Storage::disk('s3')->assertExists($replacement);

    Livewire::test(EditRegion::class, ['record' => $region->id])
        ->callAction(DeleteAction::class);
    Storage::disk('s3')->assertMissing($replacement);
});

test('home shows region photos and a fallback for regions without photos', function () {
    Storage::fake('s3');
    $withPhoto = Region::factory()->create(['name' => 'Gianyar', 'thumbnail' => 'regions/thumbnails/gianyar.jpg', 'is_popular' => true]);
    $withoutPhoto = Region::factory()->create(['name' => 'Badung', 'is_popular' => true]);
    Storage::disk('s3')->put($withPhoto->thumbnail, 'image');

    $this->get(route('catalog.index'))
        ->assertOk()
        ->assertSee(route('destinations.index', ['region' => $withPhoto->id]), false)
        ->assertSee('regions/thumbnails/gianyar.jpg', false)
        ->assertSee(route('destinations.index', ['region' => $withoutPhoto->id]), false)
        ->assertSee('bg-gradient-to-br from-emerald-800 via-teal-700 to-amber-500', false);
});

test('home regions link to their active destinations', function () {
    $gianyar = Region::factory()->create(['name' => 'Gianyar', 'is_popular' => true]);
    $badung = Region::factory()->create(['name' => 'Badung']);
    Destination::query()->create(['name' => 'Ubud', 'slug' => 'ubud', 'region_id' => $gianyar->id, 'is_active' => true]);
    Destination::query()->create(['name' => 'Canggu', 'slug' => 'canggu', 'region_id' => $badung->id, 'is_active' => true]);
    Destination::query()->create(['name' => 'Hidden Place', 'slug' => 'hidden', 'region_id' => $gianyar->id, 'is_active' => false]);

    $this->get(route('catalog.index'))
        ->assertOk()
        ->assertSee('Gianyar')
        ->assertSee(route('destinations.index', ['region' => $gianyar->id]), false);

    $this->get(route('destinations.index', ['region' => $gianyar->id]))
        ->assertOk()
        ->assertSee('Explore destinations in Gianyar')
        ->assertSee('Ubud')
        ->assertDontSee('Canggu')
        ->assertDontSee('Hidden Place');

    $this->get(route('destinations.index', ['region' => 99999]))->assertNotFound();
});

test('home shows at most twelve popular regions in alphabetical order', function () {
    $popular = collect(range(1, 13))->map(fn (int $number): Region => Region::factory()->create([
        'name' => sprintf('Region %02d', $number),
        'is_popular' => true,
    ]));
    $notPopular = Region::factory()->create(['name' => 'A Nonpopular Region']);

    $response = $this->get(route('catalog.index'))->assertOk();

    foreach ($popular->take(12) as $region) {
        $response->assertSee(route('destinations.index', ['region' => $region->id]), false);
    }
    $response->assertDontSee(route('destinations.index', ['region' => $popular->last()->id]), false)
        ->assertDontSee(route('destinations.index', ['region' => $notPopular->id]), false);
});

test('the region section is hidden when no region is popular', function () {
    $region = Region::factory()->create(['name' => 'Gianyar']);

    $this->get(route('catalog.index'))->assertOk()
        ->assertDontSee('Explore by region')
        ->assertDontSee(route('destinations.index', ['region' => $region->id]), false);
    $this->get(route('destinations.index', ['region' => $region->id]))->assertOk();
});

test('catalog region filter follows renamed regions for activities and day trips', function () {
    $region = Region::factory()->create(['name' => 'Gianyar']);
    $destination = Destination::query()->create(['name' => 'Ubud', 'slug' => 'ubud', 'region_id' => $region->id, 'is_active' => true]);
    TourActivity::query()->create(['destination_id' => $destination->id, 'title' => 'Ubud Activity', 'slug' => 'ubud-activity', 'price' => 25, 'is_active' => true]);
    $daytrip = Daytrip::query()->create(['title' => 'Ubud Day Trip', 'slug' => 'ubud-day-trip', 'price' => 50, 'is_active' => true]);
    $daytrip->items()->create(['itemable_type' => Destination::class, 'itemable_id' => $destination->id, 'sort_order' => 0]);
    $region->update(['name' => 'Central Bali']);

    $this->get(route('catalog.all', ['region' => 'Central Bali']))
        ->assertOk()
        ->assertSee('Ubud Day Trip')
        ->assertSee('Ubud Activity')
        ->assertSee('Central Bali')
        ->assertDontSee('Gianyar');
});

test('activities can be created with a region while retaining existing destination links', function () {
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $region = Region::factory()->create(['name' => 'Gianyar']);
    $otherRegion = Region::factory()->create(['name' => 'Badung']);
    $destination = Destination::query()->create(['name' => 'Ubud', 'slug' => 'ubud', 'region_id' => $region->id, 'is_active' => true]);
    $oldActivity = TourActivity::query()->create([
        'destination_id' => $destination->id,
        'region_id' => $region->id,
        'title' => 'Existing Activity',
        'slug' => 'existing-activity',
        'price' => 25,
        'is_active' => true,
    ]);

    $form = ['title' => 'New Activity', 'slug' => 'new-activity', 'price' => 50, 'is_active' => true, 'itinerary' => []];
    Livewire::test(CreateTourActivity::class)->fillForm($form)->call('create')
        ->assertHasFormErrors(['region_id' => 'required']);
    Livewire::test(CreateTourActivity::class)->fillForm($form + ['region_id' => 99999])->call('create')
        ->assertHasFormErrors(['region_id']);
    Livewire::test(CreateTourActivity::class)->fillForm($form + ['region_id' => $region->id])->call('create')
        ->assertHasNoFormErrors();
    $newActivity = TourActivity::query()->where('slug', 'new-activity')->firstOrFail();
    expect($newActivity->region_id)->toBe($region->id)->and($newActivity->destination_id)->toBeNull();

    Livewire::test(EditTourActivity::class, ['record' => $oldActivity->id])
        ->fillForm(['region_id' => $otherRegion->id])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($oldActivity->fresh()->destination_id)->toBe($destination->id);

    $this->get(route('catalog.all', ['region' => 'Gianyar']))->assertOk()
        ->assertSee('/products/tour-activity/new-activity', false)
        ->assertDontSee('/products/tour-activity/existing-activity', false);
    $this->get(route('catalog.all', ['region' => 'Badung']))->assertOk()
        ->assertSee('/products/tour-activity/existing-activity', false)
        ->assertDontSee('/products/tour-activity/new-activity', false);
    $this->get(route('destinations.show', ['destination' => $destination->slug]))->assertOk()
        ->assertSee('Existing Activity')->assertDontSee('New Activity');

    $destination->delete();
    expect($oldActivity->fresh()->destination_id)->toBeNull()
        ->and($oldActivity->fresh()->region_id)->toBe($otherRegion->id);
});

test('activity region migration preserves legacy destinations and copies their regions', function () {
    $migration = require database_path('migrations/2026_12_13_232144_add_region_to_tour_activities_table.php');
    $migration->down();

    $region = Region::factory()->create(['name' => 'Gianyar']);
    $destination = Destination::query()->create(['name' => 'Ubud', 'slug' => 'ubud', 'region_id' => $region->id, 'is_active' => true]);
    $withoutRegion = Destination::query()->create(['name' => 'Unknown', 'slug' => 'unknown', 'is_active' => true]);
    $activity = TourActivity::query()->create(['destination_id' => $destination->id, 'title' => 'Existing', 'slug' => 'existing', 'price' => 25]);
    $unassigned = TourActivity::query()->create(['destination_id' => $withoutRegion->id, 'title' => 'Unassigned', 'slug' => 'unassigned', 'price' => 25]);

    $migration->up();
    expect($activity->fresh()->region_id)->toBe($region->id)
        ->and($activity->fresh()->destination_id)->toBe($destination->id)
        ->and($unassigned->fresh()->region_id)->toBeNull();
});

test('migration preserves existing destination regions and restores them on rollback', function () {
    $migration = require database_path('migrations/2026_12_13_115239_create_regions_table.php');
    $migration->down();

    DB::table('destinations')->insert([
        ['name' => 'Ubud', 'slug' => 'ubud', 'region' => ' Gianyar ', 'is_active' => true],
        ['name' => 'Tegallalang', 'slug' => 'tegallalang', 'region' => 'Gianyar', 'is_active' => true],
        ['name' => 'Unknown', 'slug' => 'unknown', 'region' => '  ', 'is_active' => true],
    ]);

    $migration->up();
    $region = Region::query()->where('name', 'Gianyar')->firstOrFail();
    expect(Region::query()->count())->toBe(1)
        ->and(Destination::query()->where('region_id', $region->id)->count())->toBe(2)
        ->and(Destination::query()->where('slug', 'unknown')->firstOrFail()->region_id)->toBeNull();

    $migration->down();
    expect(DB::table('destinations')->where('slug', 'ubud')->value('region'))->toBe('Gianyar');
    $migration->up();
});
