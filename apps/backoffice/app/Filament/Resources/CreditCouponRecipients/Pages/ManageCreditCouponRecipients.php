<?php

namespace App\Filament\Resources\CreditCouponRecipients\Pages;

use App\Filament\ManageDomainRecords;
use App\Filament\Resources\CreditCouponRecipients\CreditCouponRecipientsResource;
use App\Filament\Resources\CreditCoupons\CreditCouponsResource;
use App\Grpc\PaymentsWriteGateway;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManageCreditCouponRecipients extends ManageDomainRecords
{
    protected static string $resource = CreditCouponRecipientsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_template')
                ->label(__('admin.actions.download_csv_template'))
                ->icon('heroicon-o-arrow-down-tray')
                ->action(fn (): StreamedResponse => response()->streamDownload(function (): void {
                    echo "email,phone,credits\ncustomer@example.com,,50\n,0501234567,\n";
                }, 'credit-coupon-recipients-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8'])),
            Action::make('import_csv')
                ->label(__('admin.actions.import_csv'))
                ->icon('heroicon-o-arrow-up-tray')
                ->visible(fn (): bool => CreditCouponRecipientsResource::canCreate())
                ->schema([
                    Select::make('credit_coupon_id')->label(__('admin.resources.credit_coupon.singular'))->options(fn (): array => CreditCouponsResource::options())->searchable()->required(),
                    FileUpload::make('csv')->label(__('admin.fields.csv_file'))->acceptedFileTypes(['text/csv', 'text/plain'])->storeFiles(false)->required(),
                ])
                ->action(function (array $data, Action $action): void {
                    $file = is_array($data['csv']) ? reset($data['csv']) : $data['csv'];
                    $result = CreditCouponRecipientsResource::guard($action, fn (): array => app(PaymentsWriteGateway::class)->importCouponRecipients(
                        (string) $data['credit_coupon_id'],
                        $file instanceof TemporaryUploadedFile ? $file->get() : '',
                    ));

                    Notification::make()
                        ->success()
                        ->title(__('admin.messages.credit_coupon_recipient_import_finished'))
                        ->body(__('admin.messages.credit_coupon_recipient_import_summary', ['created' => $result['created'] + $result['updated'], 'failed' => $result['failed']]))
                        ->send();
                }),
            ...parent::getHeaderActions(),
        ];
    }
}
