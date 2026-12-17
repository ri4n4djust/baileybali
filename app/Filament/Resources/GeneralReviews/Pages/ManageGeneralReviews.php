<?php

namespace App\Filament\Resources\GeneralReviews\Pages;

use App\Filament\Resources\GeneralReviews\GeneralReviewResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;

class ManageGeneralReviews extends ManageRecords
{
    protected static string $resource = GeneralReviewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createGeneralReviewLink')
                ->label('Create General Review Link')
                ->icon('heroicon-o-link')
                ->modalHeading('General review link')
                ->modalDescription('Anyone with this link can submit a review. The link can be used multiple times.')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->modalContent(fn () => view('filament.orders.review-link', [
                    'url' => route('general-reviews.create'),
                ])),
        ];
    }
}
