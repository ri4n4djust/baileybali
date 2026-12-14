<?php

use App\Filament\Resources\CatalogCategories\Pages\CreateCatalogCategory;
use App\Filament\Resources\CatalogCategories\Pages\EditCatalogCategory;
use App\Filament\Resources\Daytrips\Pages\CreateDaytrip;
use App\Filament\Resources\Daytrips\Pages\EditDaytrip;
use App\Filament\Resources\TourActivities\Pages\EditTourActivity;
use App\Models\CatalogCategory;
use App\Models\Daytrip;
use App\Models\Destination;
use App\Models\Region;
use App\Models\TourActivity;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('admin can create and rename catalog categories', function () {
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(CreateCatalogCategory::class)
        ->fillForm(['name' => 'Adventure', 'slug' => 'adventure', 'sort_order' => 1, 'is_active' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    $category = CatalogCategory::query()->where('slug', 'adventure')->firstOrFail();
    Livewire::test(EditCatalogCategory::class, ['record' => $category->id])
        ->fillForm(['name' => 'Outdoor'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($category->fresh()->name)->toBe('Outdoor');
});

test('admin can assign multiple categories to activities and day trips', function () {
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $categories = CatalogCategory::factory()->count(2)->create();
    $destination = Destination::query()->create(['name' => 'Ubud', 'slug' => 'ubud-categories', 'is_active' => true]);
    $activity = TourActivity::query()->create([
        'destination_id' => $destination->id,
        'title' => 'Activity',
        'slug' => 'activity-categories',
        'price' => 50,
        'is_active' => true,
    ]);
    $daytrip = Daytrip::query()->create([
        'title' => 'Day Trip',
        'slug' => 'daytrip-categories',
        'price' => 50,
        'is_active' => true,
    ]);
    $daytrip->items()->create(['title' => 'Pickup', 'sort_order' => 0]);

    Livewire::test(EditTourActivity::class, ['record' => $activity->id])
        ->fillForm(['categories' => $categories->modelKeys(), 'region_id' => Region::factory()->create()->id])
        ->call('save')
        ->assertHasNoFormErrors();
    Livewire::test(EditDaytrip::class, ['record' => $daytrip->id])
        ->fillForm(['categories' => $categories->modelKeys()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($activity->categories()->count())->toBe(2)
        ->and($daytrip->categories()->count())->toBe(2);
});

test('daytrip charter rates can be saved but overlapping ranges are rejected', function () {
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $form = [
        'title' => 'Ubud Daytrip',
        'slug' => 'ubud-charter-rates',
        'price' => '50.00',
        'is_active' => true,
        'car_charter_enabled' => true,
        'car_charter_rates' => [
            ['min_people' => 1, 'max_people' => 3, 'price' => '45.00'],
            ['min_people' => 3, 'max_people' => 5, 'price' => '70.00'],
        ],
        'items' => [['title' => 'Hotel pickup']],
    ];

    Livewire::test(CreateDaytrip::class)
        ->fillForm($form)
        ->call('create')
        ->assertHasFormErrors(['car_charter_rates']);

    $form['car_charter_rates'][1]['min_people'] = 4;
    Livewire::test(CreateDaytrip::class)
        ->fillForm($form)
        ->call('create')
        ->assertHasNoFormErrors();

    $daytrip = Daytrip::query()->where('slug', 'ubud-charter-rates')->firstOrFail();
    expect($daytrip->car_charter_enabled)->toBeTrue()
        ->and($daytrip->car_charter_rates)->toHaveCount(2);
});

test('a daytrip can contain text and linked itinerary items in order', function () {
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $destination = Destination::query()->create([
        'name' => 'Ubud Palace',
        'slug' => 'ubud-palace',
        'is_active' => true,
    ]);

    Livewire::test(CreateDaytrip::class)
        ->fillForm([
            'title' => 'Ubud Daytrip',
            'slug' => 'ubud-daytrip',
            'price' => '50.00',
            'is_active' => true,
            'description' => '<h2>Package highlights</h2><p>Visit <strong>Ubud Palace</strong>.</p>',
            'pricing_tiers' => [
                ['min_people' => 1, 'max_people' => 2, 'discount_percentage' => 5],
                ['min_people' => 3, 'max_people' => 4, 'discount_percentage' => 10],
                ['min_people' => 5, 'max_people' => 14, 'discount_percentage' => 15],
            ],
            'items' => [
                ['title' => 'Hotel pickup', 'time' => '08:00', 'notes' => 'Meet in the lobby.'],
                ['itemable_type' => Destination::class, 'itemable_id' => $destination->id, 'time' => '09:00'],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $daytrip = Daytrip::query()->where('slug', 'ubud-daytrip')->firstOrFail();
    expect($daytrip->pricing_tiers)->toBe([
        ['min_people' => 1, 'max_people' => 2, 'discount_percentage' => 5],
        ['min_people' => 3, 'max_people' => 4, 'discount_percentage' => 10],
        ['min_people' => 5, 'max_people' => 14, 'discount_percentage' => 15],
    ]);
    $this->assertDatabaseHas('daytrip_items', [
        'daytrip_id' => $daytrip->id,
        'title' => 'Hotel pickup',
        'itemable_type' => null,
        'itemable_id' => null,
        'time' => '08:00',
        'notes' => 'Meet in the lobby.',
    ]);
    $this->assertDatabaseHas('daytrip_items', [
        'daytrip_id' => $daytrip->id,
        'itemable_type' => Destination::class,
        'itemable_id' => $destination->id,
    ]);

    $this->get(route('products.show', ['type' => 'daytrip', 'slug' => $daytrip->slug]))
        ->assertOk()
        ->assertSeeInOrder(['Hotel pickup', 'Meet in the lobby.', 'Ubud Palace'])
        ->assertSee('Package highlights', false)
        ->assertSee('Ubud Palace', false)
        ->assertSee('<strong>Ubud Palace</strong>', false);
});

test('itinerary galleries use linked destination and activity photos without duplicating the thumbnail', function () {
    Storage::fake('s3');

    $daytrip = Daytrip::query()->create([
        'title' => 'Ubud Daytrip',
        'slug' => 'ubud-daytrip',
        'price' => '50.00',
        'gallery' => ['daytrips/palace.jpg', 'daytrips/palace.jpg', 'daytrips/garden.jpg'],
        'is_active' => true,
    ]);
    $destination = Destination::query()->create([
        'name' => 'Ubud Palace',
        'slug' => 'ubud-palace',
        'thumbnail' => 'destinations/palace.jpg',
        'gallery' => ['destinations/palace.jpg', 'destinations/garden.jpg'],
        'is_active' => true,
    ]);
    $activity = TourActivity::query()->create([
        'destination_id' => $destination->id,
        'title' => 'Rafting',
        'slug' => 'rafting',
        'price' => '10.00',
        'gallery' => ['activities/river.jpg'],
        'is_active' => true,
    ]);
    $daytrip->items()->create(['title' => 'Hotel pickup', 'sort_order' => 1]);
    $daytrip->items()->create(['itemable_type' => Destination::class, 'itemable_id' => $destination->id, 'sort_order' => 2]);
    $daytrip->items()->create(['itemable_type' => TourActivity::class, 'itemable_id' => $activity->id, 'sort_order' => 3]);

    $this->get(route('products.show', ['type' => 'daytrip', 'slug' => $daytrip->slug]))
        ->assertOk()
        ->assertSeeInOrder(['Hotel pickup', 'Ubud Palace', 'Rafting'])
        ->assertViewHas('product', fn (array $product): bool => array_map(
            fn (string $url): string => parse_url($url, PHP_URL_PATH),
            $product['gallery'],
        ) === [
            '/daytrips/palace.jpg',
            '/daytrips/garden.jpg',
        ]
            && $product['itinerary'][0]['images'] === []
            && array_map(
                fn (string $url): string => parse_url($url, PHP_URL_PATH),
                $product['itinerary'][1]['images'],
            ) === [
                '/destinations/palace.jpg',
                '/destinations/garden.jpg',
            ]
            && array_map(
                fn (string $url): string => parse_url($url, PHP_URL_PATH),
                $product['itinerary'][2]['images'],
            ) === ['/activities/river.jpg'])
        ->assertSee('View photo 2 of Ubud Palace')
        ->assertSee('View photo 1 of Rafting')
        ->assertSee('View gallery photo 2 of Ubud Daytrip');
});

test('daytrip photos are uploaded to the configured media disk', function () {
    Storage::fake('s3');
    Storage::fake('public');
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $thumbnail = UploadedFile::fake()->image('temple.jpg', 1200, 800);

    Livewire::test(CreateDaytrip::class)
        ->fillForm([
            'title' => 'Temple Daytrip',
            'slug' => 'temple-daytrip',
            'price' => '50.00',
            'is_active' => true,
            'thumbnail' => $thumbnail,
            'items' => [
                ['title' => 'Hotel pickup', 'time' => '08:00'],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $daytrip = Daytrip::query()->where('slug', 'temple-daytrip')->firstOrFail();

    expect($daytrip->thumbnail)->toStartWith('daytrips/thumbnails/');
    Storage::disk('s3')->assertExists($daytrip->thumbnail);
    Storage::disk('public')->assertMissing($daytrip->thumbnail);
});

test('replaced and removed daytrip photos are deleted from storage', function () {
    Storage::fake('s3');
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Storage::disk('s3')->put('daytrips/thumbnails/old-thumbnail.jpg', 'old thumbnail');
    Storage::disk('s3')->put('daytrips/gallery/old-gallery.jpg', 'old gallery');

    $daytrip = Daytrip::query()->create([
        'title' => 'Ubud Daytrip',
        'slug' => 'ubud-daytrip',
        'price' => '50.00',
        'thumbnail' => 'daytrips/thumbnails/old-thumbnail.jpg',
        'gallery' => ['daytrips/gallery/old-gallery.jpg'],
        'is_active' => true,
    ]);
    $daytrip->items()->create(['title' => 'Hotel pickup', 'sort_order' => 1]);

    Storage::disk('s3')->put('daytrips/thumbnails/new-thumbnail.jpg', 'new thumbnail');
    Storage::disk('s3')->put('daytrips/gallery/new-gallery.jpg', 'new gallery');
    $daytrip->update([
        'thumbnail' => 'daytrips/thumbnails/new-thumbnail.jpg',
        'gallery' => ['daytrips/gallery/new-gallery.jpg'],
    ]);

    expect($daytrip->thumbnail)->not->toBe('daytrips/thumbnails/old-thumbnail.jpg');
    expect($daytrip->gallery)->not->toContain('daytrips/gallery/old-gallery.jpg');
    Storage::disk('s3')->assertMissing('daytrips/thumbnails/old-thumbnail.jpg');
    Storage::disk('s3')->assertMissing('daytrips/gallery/old-gallery.jpg');
    Storage::disk('s3')->assertExists($daytrip->thumbnail);
    expect($daytrip->gallery)->not->toBeEmpty();
    Storage::disk('s3')->assertExists($daytrip->gallery[0]);

    $removedThumbnail = $daytrip->thumbnail;
    $removedGallery = $daytrip->gallery;

    Livewire::test(EditDaytrip::class, ['record' => $daytrip->id])
        ->fillForm([
            'thumbnail' => null,
            'gallery' => [],
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    Storage::disk('s3')->assertMissing($removedThumbnail);
    foreach ($removedGallery as $path) {
        Storage::disk('s3')->assertMissing($path);
    }
});

test('deleting a daytrip deletes its thumbnail and gallery from storage', function () {
    Storage::fake('s3');

    Storage::disk('s3')->put('daytrips/thumbnails/delete-thumbnail.jpg', 'thumbnail');
    Storage::disk('s3')->put('daytrips/gallery/delete-gallery.jpg', 'gallery');

    $daytrip = Daytrip::query()->create([
        'title' => 'Ubud Daytrip',
        'slug' => 'ubud-daytrip',
        'price' => '50.00',
        'thumbnail' => 'daytrips/thumbnails/delete-thumbnail.jpg',
        'gallery' => ['daytrips/gallery/delete-gallery.jpg'],
        'is_active' => true,
    ]);

    $daytrip->delete();

    Storage::disk('s3')->assertMissing('daytrips/thumbnails/delete-thumbnail.jpg');
    Storage::disk('s3')->assertMissing('daytrips/gallery/delete-gallery.jpg');
});

test('replacing or removing seo og image deletes the old file', function () {
    Storage::fake('s3');

    Storage::disk('s3')->put('seo/social-images/old-og.jpg', 'old og image');
    Storage::disk('s3')->put('seo/social-images/new-og.jpg', 'new og image');

    $daytrip = Daytrip::query()->create([
        'title' => 'SEO Daytrip',
        'slug' => 'seo-daytrip',
        'price' => '50.00',
        'is_active' => true,
    ]);

    $meta = $daytrip->seoMeta()->firstOrFail();
    $meta->update(['og_image' => 'seo/social-images/old-og.jpg']);

    $meta->update(['og_image' => 'seo/social-images/new-og.jpg']);

    Storage::disk('s3')->assertMissing('seo/social-images/old-og.jpg');
    Storage::disk('s3')->assertExists('seo/social-images/new-og.jpg');

    $meta->update(['og_image' => null]);

    Storage::disk('s3')->assertMissing('seo/social-images/new-og.jpg');
});

test('a text itinerary item can be edited', function () {
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $daytrip = Daytrip::query()->create([
        'title' => 'Ubud Daytrip',
        'slug' => 'ubud-daytrip',
        'price' => '50.00',
        'is_active' => true,
    ]);
    $item = $daytrip->items()->create(['title' => 'Hotel pickup', 'time' => '08:00']);

    Livewire::test(EditDaytrip::class, ['record' => $daytrip->id])
        ->set("data.items.record-{$item->id}.title", 'Airport pickup')
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $this->assertDatabaseHas('daytrip_items', ['id' => $item->id, 'title' => 'Airport pickup']);
});

test('a linked itinerary item can be changed to text only', function () {
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $daytrip = Daytrip::query()->create([
        'title' => 'Ubud Daytrip',
        'slug' => 'ubud-daytrip',
        'price' => '50.00',
        'is_active' => true,
    ]);
    $destination = Destination::query()->create([
        'name' => 'Ubud Palace',
        'slug' => 'ubud-palace',
        'is_active' => true,
    ]);
    $item = $daytrip->items()->create([
        'itemable_type' => Destination::class,
        'itemable_id' => $destination->id,
    ]);

    Livewire::test(EditDaytrip::class, ['record' => $daytrip->id])
        ->set("data.items.record-{$item->id}.title", 'Free time')
        ->set("data.items.record-{$item->id}.itemable_type", null)
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $this->assertDatabaseHas('daytrip_items', [
        'id' => $item->id,
        'title' => 'Free time',
        'itemable_type' => null,
        'itemable_id' => null,
    ]);
});

test('itinerary items require a title or a linked destination or activity', function () {
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(CreateDaytrip::class)
        ->fillForm([
            'title' => 'Ubud Daytrip',
            'slug' => 'ubud-daytrip',
            'price' => '50.00',
            'items' => [['time' => '08:00']],
        ])
        ->call('create')
        ->assertHasFormErrors()
        ->assertNoRedirect();

    $this->assertDatabaseCount('daytrips', 0);
});
