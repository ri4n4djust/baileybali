<?php

use App\Models\Destination;
use App\Models\TourActivity;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the home page renders the catalog search modal', function () {
    $this->get(route('catalog.index'))
        ->assertOk()
        ->assertSee('Search experiences')
        ->assertSee('data-catalog-search-dialog', false)
        ->assertSee('data-open-catalog-search', false)
        ->assertSee(route('catalog.all'), false);
});

test('the complete catalog filters experiences by keyword and retains the travel date', function () {
    $ubud = Destination::query()->create([
        'name' => 'Ubud',
        'slug' => 'ubud',
        'is_active' => true,
    ]);
    $canggu = Destination::query()->create([
        'name' => 'Canggu',
        'slug' => 'canggu',
        'is_active' => true,
    ]);

    TourActivity::query()->create([
        'destination_id' => $ubud->id,
        'title' => 'Ubud Village Tour',
        'slug' => 'ubud-village-tour',
        'price' => 850000,
        'is_active' => true,
    ]);
    TourActivity::query()->create([
        'destination_id' => $canggu->id,
        'title' => 'Canggu Surf Lesson',
        'slug' => 'canggu-surf-lesson',
        'price' => 650000,
        'is_active' => true,
    ]);
    $selectedDate = now()->addWeek()->toDateString();

    $this->get(route('catalog.all', [
        'q' => 'Ubud',
        'date' => $selectedDate,
    ]))
        ->assertOk()
        ->assertSee('Ubud Village Tour')
        ->assertDontSee('/products/tour-activity/canggu-surf-lesson', false)
        ->assertSee('value="'.$selectedDate.'"', false)
        ->assertSee('date='.$selectedDate, false);
});

test('the product booking form receives the selected catalog date', function () {
    $destination = Destination::query()->create([
        'name' => 'Nusa Penida',
        'slug' => 'nusa-penida',
        'is_active' => true,
    ]);
    $product = TourActivity::query()->create([
        'destination_id' => $destination->id,
        'title' => 'West Nusa Penida',
        'slug' => 'west-nusa-penida',
        'price' => 950000,
        'is_active' => true,
    ]);
    $selectedDate = now()->addWeek()->toDateString();

    $this->get(route('products.show', [
        'type' => 'tour-activity',
        'slug' => $product->slug,
        'date' => $selectedDate,
    ]))
        ->assertOk()
        ->assertSee('value="'.$selectedDate.'"', false);
});
