<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use App\Models\ReviewRequest;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_number')
                    ->label('Order Number')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->searchable()
                    ->description(fn (Order $record): string => $record->customer_phone),
                TextColumn::make('product_name')
                    ->label('Product')
                    ->description(fn (Order $record): string => $record->booking_option
                        ? (Order::BOOKING_OPTIONS[$record->booking_option] ?? $record->booking_option)
                        : (Order::PRODUCT_TYPE_LABELS[$record->product_type] ?? $record->product_type))
                    ->searchable(),
                TextColumn::make('service_date')
                    ->label('Service Date')
                    ->date()
                    ->sortable(),
                TextColumn::make('participants')
                    ->label('Participants')
                    ->numeric(),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('USD', locale: 'en', decimalPlaces: 2)
                    ->placeholder('Awaiting confirmation')
                    ->sortable(),
                TextColumn::make('order_status')
                    ->label('Order Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Order::ORDER_STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'confirmed' => 'success',
                        'completed' => 'info',
                        'cancelled' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('payment_status')
                    ->label('Payment')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Order::PAYMENT_STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'partially_paid' => 'info',
                        'refunded' => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('review_status')
                    ->label('Review')
                    ->state(function (Order $record): ?string {
                        $reviewRequest = $record->reviewRequests()->latest()->first();

                        if (! $reviewRequest) {
                            return null;
                        }

                        return $reviewRequest->isSubmitted() ? 'Submitted' : 'Link created';
                    })
                    ->placeholder('Not created')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Submitted' => 'success',
                        'Link created' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('order_status')
                    ->label('Order Status')
                    ->options(Order::ORDER_STATUSES),
                SelectFilter::make('payment_status')
                    ->label('Payment Status')
                    ->options(Order::PAYMENT_STATUSES),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('createReviewLink')
                    ->label('Create Review Link')
                    ->icon('heroicon-o-link')
                    ->color('success')
                    ->modalHeading('Customer review link')
                    ->modalDescription('Copy or share this link with the customer. The link expires after 30 days.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->modalContent(function (Order $record): View {
                        $reviewRequest = $record->reviewRequests()
                            ->whereNull('submitted_at')
                            ->where(function ($query): void {
                                $query->whereNull('expires_at')
                                    ->orWhere('expires_at', '>', now());
                            })
                            ->latest()
                            ->first();

                        if (! $reviewRequest) {
                            do {
                                $token = Str::lower(Str::random(10));
                            } while (ReviewRequest::query()->where('token', $token)->exists());

                            $reviewRequest = $record->reviewRequests()->create([
                                'token' => $token,
                                'expires_at' => now()->addDays(30),
                            ]);
                        }

                        $url = route('reviews.show', ['reviewRequest' => $reviewRequest->token]);

                        return view('filament.orders.review-link', [
                            'url' => $url,
                            'order' => $record,
                        ]);
                    }),
            ]);
    }
}
