<?php

namespace App\Filament\Resources\Applicants\Pages;

use App\Filament\Resources\Applicants\ApplicantResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditApplicant extends EditRecord
{
    protected static string $resource = ApplicantResource::class;

    public ?string $activeStep = null;

    public function getTitle(): string
    {
        return "আবেদন নং: {$this->record->application_number} — {$this->record->applicant_name}";
    }

    public function mount($record): void
    {
        parent::mount($record);
         if (request()->filled('step')) {
        return;
    }
    }
    protected function getHeaderActions(): array
    {
        return [
            // ViewAction::make(),
            // DeleteAction::make(),
            Action::make('confirm')
                ->label('আবেদন নিশ্চিত করুন')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('আবেদন নিশ্চিতকরণ')
                ->modalDescription('আপনি কি এই আবেদনটি নিশ্চিত করতে চান? নিশ্চিত করার পর আবেদনের Status confirmed হবে।')
                ->modalSubmitActionLabel('হ্যাঁ, নিশ্চিত করুন')

                ->visible(fn () =>
                    $this->record->status === 'pending'
                    &&
                    $this->record->paymentInfos()
                        ->where('type', 'payment')
                        ->where('status', 'success')
                        ->whereHas('items', function ($query) {
                            $query->where('fee_type', 'application_fee');
                        })
                        ->exists()
                )

                ->action(function () {

                    // পুনরায় যাচাই করা হচ্ছে
                    $applicationFeePaid = $this->record->paymentInfos()
                        ->where('type', 'payment')
                        ->where('status', 'success')
                        ->whereHas('items', function ($query) {
                            $query->where('fee_type', 'application_fee');
                        })
                        ->exists();

                    if ($this->record->status !== 'pending' || ! $applicationFeePaid) {
                        Notification::make()
                            ->title('আবেদন নিশ্চিত করা সম্ভব নয়')
                            ->body('আবেদনটি Pending থাকতে হবে এবং আবেদন ফি সফলভাবে পরিশোধিত হতে হবে।')
                            ->danger()
                            ->send();

                        return;
                    }

                    $this->record->update([
                        'status' => 'confirmed',
                    ]);

                    $this->record->refresh();

                    Notification::make()
                        ->title('আবেদন সফলভাবে নিশ্চিত করা হয়েছে')
                        ->success()
                        ->send();
                }),
            Action::make('Print Receipt')
                ->label('রশিদ প্রিন্ট করুন')
                ->url(fn () => route('applicant.receipt', ['app_id' => $this->record->id]))
                ->openUrlInNewTab()
                ->visible(fn () => ! in_array($this->record->status, ['pending', 'rejected'])),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->record->load('payment');   // 🟩 THIS FIXES THE ISSUE
        return $data;
    }

   public function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->record->id]);
    }
}
