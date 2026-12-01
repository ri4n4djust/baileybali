<?php

use App\Filament\Resources\Daytrips\Pages\CreateDaytrip;
use App\Filament\Resources\Daytrips\Pages\EditDaytrip;
use App\Models\Daytrip;
use App\Models\Destination;
use App\Models\TourActivity;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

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
            'items' => [
                ['title' => 'Hotel pickup', 'time' => '08:00', 'notes' => 'Meet in the lobby.'],
                ['itemable_type' => Destination::class, 'itemable_id' => $destination->id, 'time' => '09:00'],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $daytrip = Daytrip::query()->where('slug', 'ubud-daytrip')->firstOrFail();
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
        ->assertSeeInOrder(['Hotel pickup', 'Meet in the lobby.', 'Ubud Palace']);
});

test('itinerary galleries use linked destination and activity photos without duplicating the thumbnail', function () {
    $daytrip = Daytrip::query()->create([
        'title' => 'Ubud Daytrip',
        'slug' => 'ubud-daytrip',
        'price' => '50.00',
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
        ->assertViewHas('product', fn (array $product): bool => $product['itinerary'][0]['images'] === []
            && $product['itinerary'][1]['images'] === [
                Storage::disk('public')->url('destinations/palace.jpg'),
                Storage::disk('public')->url('destinations/garden.jpg'),
            ]
            && $product['itinerary'][2]['images'] === [
                Storage::disk('public')->url('activities/river.jpg'),
            ])
        ->assertSee('View photo 2 of Ubud Palace')
        ->assertSee('View photo 1 of Rafting');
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
