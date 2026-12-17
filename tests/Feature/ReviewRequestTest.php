<?php

use App\Filament\Resources\GeneralReviews\Pages\ManageGeneralReviews;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Daytrip;
use App\Models\Destination;
use App\Models\GeneralReview;
use App\Models\Order;
use App\Models\ReviewRequest;
use App\Models\TourActivity;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('a customer can submit a review through a valid request link', function () {
    $order = Order::factory()->create([
        'product_name' => 'Ubud Temple Tour',
        'order_status' => 'completed',
    ]);

    $reviewRequest = ReviewRequest::query()->create([
        'order_id' => $order->id,
        'token' => str_repeat('a', 64),
        'expires_at' => now()->addDays(30),
    ]);

    $this->get(route('reviews.show', ['reviewRequest' => $reviewRequest->token]))
        ->assertOk()
        ->assertSee('How was your experience?')
        ->assertSee($order->product_name)
        ->assertDontSee('Your name');

    $this->post(route('reviews.submit', ['reviewRequest' => $reviewRequest->token]), [
        'rating' => 5,
        'comment' => 'Excellent and well organized.',
    ])
        ->assertRedirect()
        ->assertSessionHas('review_submitted', true);

    $this->assertDatabaseHas('review_requests', [
        'id' => $reviewRequest->id,
        'rating' => 5,
        'comment' => 'Excellent and well organized.',
    ]);
});

test('review links use the short public route', function () {
    $order = Order::factory()->create();
    $reviewRequest = ReviewRequest::query()->create([
        'order_id' => $order->id,
        'token' => 'abc123xyz9',
        'expires_at' => now()->addDays(30),
    ]);

    $url = route('reviews.show', ['reviewRequest' => $reviewRequest->token]);

    expect($url)->toContain('/r/abc123xyz9');
    $this->get($url)
        ->assertOk();
});

test('submitted reviews are shown on daytrip and activity detail pages', function () {
    $daytrip = Daytrip::query()->create([
        'title' => 'Rated Ubud Daytrip',
        'slug' => 'rated-ubud-daytrip',
        'price' => 50,
        'is_active' => true,
    ]);

    $daytripOrder = Order::factory()->create([
        'product_type' => 'daytrip',
        'product_id' => $daytrip->id,
        'product_name' => $daytrip->title,
        'customer_name' => 'Ayu Guest',
        'order_status' => 'completed',
    ]);

    ReviewRequest::query()->create([
        'order_id' => $daytripOrder->id,
        'token' => 'daytrip123',
        'rating' => 5,
        'comment' => 'A wonderful daytrip.',
        'submitted_at' => now(),
        'expires_at' => now()->addDays(30),
    ]);

    $this->get(route('products.show', ['type' => 'daytrip', 'slug' => $daytrip->slug]))
        ->assertOk()
        ->assertSee('Customer Reviews')
        ->assertSee('Ayu Guest')
        ->assertSee('A wonderful daytrip.')
        ->assertSee('5.0');

    $destination = Destination::query()->create([
        'name' => 'Ubud',
        'slug' => 'review-test-ubud',
        'is_active' => true,
    ]);

    $activity = TourActivity::query()->create([
        'destination_id' => $destination->id,
        'title' => 'Rated Ubud Activity',
        'slug' => 'rated-ubud-activity',
        'price' => 25,
        'is_active' => true,
    ]);

    $activityOrder = Order::factory()->create([
        'product_type' => 'tour-activity',
        'product_id' => $activity->id,
        'product_name' => $activity->title,
        'customer_name' => 'Made Guest',
        'order_status' => 'completed',
    ]);

    ReviewRequest::query()->create([
        'order_id' => $activityOrder->id,
        'token' => 'activity123',
        'rating' => 4,
        'comment' => 'Great local activity.',
        'submitted_at' => now(),
        'expires_at' => now()->addDays(30),
    ]);

    $this->get(route('products.show', ['type' => 'tour-activity', 'slug' => $activity->slug]))
        ->assertOk()
        ->assertSee('Customer Reviews')
        ->assertSee('Made Guest')
        ->assertSee('Great local activity.')
        ->assertSee('4.0');
});

test('an expired or submitted review request cannot be submitted twice', function () {
    $order = Order::factory()->create();

    $reviewRequest = ReviewRequest::query()->create([
        'order_id' => $order->id,
        'token' => str_repeat('b', 64),
        'expires_at' => now()->subMinute(),
    ]);

    $this->get(route('reviews.show', ['reviewRequest' => $reviewRequest->token]))
        ->assertRedirect(route('catalog.index'));

    $reviewRequest->update([
        'expires_at' => now()->addDay(),
        'submitted_at' => now(),
        'rating' => 4,
    ]);

    $this->post(route('reviews.submit', ['reviewRequest' => $reviewRequest->token]), [
        'rating' => 1,
        'comment' => 'Should not replace the existing review.',
    ])
        ->assertRedirect()
        ->assertSessionHasErrors('review');
});

test('a public review link accepts multiple reviews without an order', function () {
    $this->get(route('general-reviews.create'))
        ->assertOk()
        ->assertSee('Your name')
        ->assertDontSee('Booking');

    foreach (['First Guest', 'Second Guest'] as $name) {
        $this->post(route('general-reviews.store'), [
            'name' => $name,
            'rating' => 5,
            'comment' => 'A great experience.',
        ])->assertRedirect(route('general-reviews.create'))
            ->assertSessionHas('review_submitted', true);
    }

    $this->assertDatabaseCount('general_reviews', 2);
    $this->assertDatabaseHas('general_reviews', ['name' => 'First Guest', 'rating' => 5]);
    $this->assertDatabaseHas('general_reviews', ['name' => 'Second Guest', 'rating' => 5]);
    $this->get(route('general-reviews.create'))->assertSee('Thank you for your review');
    $this->get(route('catalog.index'))->assertDontSee('A great experience.');
});

test('a public review requires a valid name and rating', function () {
    $this->post(route('general-reviews.store'), [])
        ->assertSessionHasErrors(['name', 'rating']);

    $this->post(route('general-reviews.store'), [
        'name' => str_repeat('a', 256),
        'rating' => 6,
        'comment' => str_repeat('a', 2001),
    ])->assertSessionHasErrors(['name', 'rating', 'comment']);

    $this->assertDatabaseCount('general_reviews', 0);
});

test('public review submissions are rate limited', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->post(route('general-reviews.store'), ['name' => 'Guest', 'rating' => 4])
            ->assertRedirect(route('general-reviews.create'));
    }

    $this->post(route('general-reviews.store'), ['name' => 'Guest', 'rating' => 4])
        ->assertTooManyRequests();
    $this->assertDatabaseCount('general_reviews', 5);
});

test('admin can view general reviews and share the public link', function () {
    $review = GeneralReview::factory()->create(['name' => '<script>alert(1)</script>', 'comment' => '<b>Nice</b>']);

    $this->get('/admin/general-reviews')->assertRedirect();
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(ManageGeneralReviews::class)
        ->assertCanSeeTableRecords([$review])
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;b&gt;Nice&lt;/b&gt;', false)
        ->assertDontSee('<b>Nice</b>', false)
        ->mountAction('createGeneralReviewLink')
        ->assertMountedActionModalSee(route('general-reviews.create'));
});

test('admin can still create an order review link', function () {
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $order = Order::factory()->create();

    $page = Livewire::test(ListOrders::class)
        ->mountAction(TestAction::make('createReviewLink')->table($order));

    $reviewRequest = $order->reviewRequests()->firstOrFail();
    $page->assertMountedActionModalSee(route('reviews.show', $reviewRequest->token))
        ->assertMountedActionModalSee($order->product_name);
});
