<?php

namespace App\Filament\Pages;

use App\Helpers\Helper;
use App\Models\PaymentInfo;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Builder;
use pxlrbt\FilamentExcel\Actions\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;
use Rakibhstu\Banglanumber\NumberToBangla;
use UnitEnum;

class SummeryReport extends Page implements HasTable, HasForms
{
    use InteractsWithTable, InteractsWithForms;
    use HasPageShield;

    protected string $view = 'filament.pages.summery-report';

    protected static ?string $navigationLabel = 'সামারি রিপোর্ট';

    protected static string | UnitEnum | null $navigationGroup = 'রিপোর্ট সমূহ';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::BookOpen;

    public ?int $area_id = null;
    public ?int $category_id = null;
    public ?string $date = null;
    public ?string $year = null;

    public function getTitle(): string
    {
        return 'সামারি রিপোর্ট';
    }

    public function mount(): void
    {
        $this->year = now()->format('Y');
    }

    protected function getFormSchema(): array
    {
        return [
            Grid::make(4)
                ->schema([
                    Select::make('area_id')
                        ->label('এলাকা')
                        ->options(\App\Models\Area::pluck('area_name', 'id')->toArray())
                        ->placeholder('সকল এলাকা')
                        ->live(),

                    Select::make('category_id')
                        ->label('ক্যাটাগরি')
                        ->options(\App\Models\Category::pluck('category_name', 'id')->toArray())
                        ->placeholder('সকল ক্যাটাগরি')
                        ->live(),

                    DatePicker::make('date')
                        ->label('তারিখ')
                        ->live(),

                    Select::make('year')
                        ->label('বছর')
                        ->options(function () {
                            $currentYear = now()->year;
                            $years = [];

                            for ($year = $currentYear; $year >= 2025; $year--) {
                                $years[$year] = $year;
                            }

                            return $years;
                        })
                        ->placeholder('সকল বছর')
                        ->live(),
                ]),
        ];
    }

    protected function getTableQuery(): Builder
    {
        return PaymentInfo::query()
            ->where('status', 'success')
            ->whereHas('applicant', function (Builder $query) {
                $query
                    ->when(
                        $this->area_id,
                        fn (Builder $q) => $q->where('area_id', $this->area_id)
                    )
                    ->when(
                        $this->category_id,
                        fn (Builder $q) => $q->where('category_id', $this->category_id)
                    )
                    ->when(
                        $this->year,
                        fn (Builder $q) => $q->where('applicant_year', $this->year)
                    );
            })
            ->when(
                $this->date,
                fn (Builder $query) => $query->whereDate('payment_date', $this->date)
            )
            ->with([
                'applicant',
                'items',
            ])
            ->selectRaw('
                applicant_id,
                MIN(id) as id,
                SUM(CASE WHEN type = "payment" THEN 1 ELSE 0 END) as payment_count
            ')
            ->groupBy('applicant_id')
            ->orderBy('applicant_id');
    }

    protected function getTableColumns(): array
    {
        $numto = new NumberToBangla();

        return [
            TextColumn::make('applicant.application_number')
                ->label(__('forms.application_number'))
                ->formatStateUsing(fn ($state) => Helper::en2bn($state))
                ->searchable(),

            TextColumn::make('applicant.applicant_name')
                ->label(__('forms.applicant_name'))
                ->formatStateUsing(fn ($state) => Helper::en2bn($state))
                ->searchable(),

            TextColumn::make('fee')
                ->label(__('forms.fee'))
                ->state(fn ($record) => $record->applicant
                    ->paymentInfos()
                    ->where('status', 'success')
                    ->where('type', 'payment')
                    ->whereHas('items', fn ($q) => $q->where('fee_type', 'application_fee'))
                    ->with('items')
                    ->get()
                    ->sum(fn ($payment) => $payment->amountOf('application_fee'))
                )
                ->formatStateUsing(fn ($state) => $numto->bnCommaLakh($state))
                ->suffix(' ৳'),

            TextColumn::make('yearly_fee')
                ->label(__('forms.yearly_fee'))
                ->state(fn ($record) => $record->applicant
                    ->paymentInfos()
                    ->where('type', 'payment')
                    ->where('status', 'success')
                    ->with('items')
                    ->get()
                    ->sum(fn ($payment) => $payment->amountOf('yearly_fee'))
                )
                ->formatStateUsing(fn ($state) => $numto->bnCommaLakh($state))
                ->suffix(' ৳'),

            TextColumn::make('security_fee')
                ->label(__('forms.security_fee'))
                ->state(fn ($record) => $record->applicant
                    ->paymentInfos()
                    ->where('type', 'payment')
                    ->where('status', 'success')
                    ->with('items')
                    ->get()
                    ->sum(fn ($payment) => $payment->amountOf('security_fee'))
                )
                ->formatStateUsing(fn ($state) => $numto->bnCommaLakh($state))
                ->suffix(' ৳'),

            TextColumn::make('security_fee_refund')
                ->label(__('forms.security_fee_refund'))
                ->state(fn ($record) => $record->applicant
                    ->paymentInfos()
                    ->where('type', 'refund')
                    ->where('status', 'success')
                    ->with('items')
                    ->get()
                    ->sum(fn ($payment) => $payment->amountOf('security_refund'))
                )
                ->formatStateUsing(fn ($state) => $numto->bnCommaLakh($state))
                ->suffix(' ৳'),

            TextColumn::make('total_paid')
                ->label(__('forms.total_paid'))
                ->state(function ($record) {
                    $payments = $record->applicant
                        ->paymentInfos()
                        ->where('type', 'payment')
                        ->where('status', 'success')
                        ->with('items')
                        ->get();

                    $refunds = $record->applicant
                        ->paymentInfos()
                        ->where('type', 'refund')
                        ->where('status', 'success')
                        ->with('items')
                        ->get();

                    $totalPayments = $payments->sum(fn ($p) => $p->total_amount);
                    $totalRefunds = $refunds->sum(fn ($p) => $p->total_amount);

                    return $totalPayments ;
                })
                ->formatStateUsing(fn ($state) => $numto->bnCommaLakh($state))
                ->suffix(' ৳'),
        ];
    }

    protected function getTableHeaderActions(): array
    {
        return [
            ExportAction::make('ExportExcel')
                ->label('এক্সেলে ডাউনলোড')
                ->color('success')
                ->exports([
                    ExcelExport::make()
                        ->fromTable()
                        ->withFilename('সামারি রিপোর্ট_' . now()->format('Y-m-d'))
                        ->withWriterType(\Maatwebsite\Excel\Excel::XLSX),
                ]),

            Action::make('print_report')
                ->label('রিপোর্ট প্রিন্ট করুন')
                ->url(fn () => route('summery-application-report-print', [
                    'area_id' => $this->area_id,
                    'category_id' => $this->category_id,
                    'date' => $this->date,
                    'year' => $this->year,
                ]))
                ->openUrlInNewTab(),
        ];
    }

    public function getReportTotals(): array
    {
        $applicantIds = $this->getTableQuery()
            ->reorder()
            ->pluck('applicant_id');

        $payments = \App\Models\PaymentInfo::query()
            ->whereIn('applicant_id', $applicantIds)
            ->where('status', 'success')
            ->with('items')
            ->get();

        $paymentItems = $payments->flatMap(function ($payment) {
            return $payment->items->map(function ($item) use ($payment) {
                return [
                    'type' => $payment->type,
                    'fee_type' => $item->fee_type,
                    'amount' => (float) $item->amount,
                ];
            });
        });

        $sum = function (string $type, string $feeType) use ($paymentItems) {
            return $paymentItems
                ->where('type', $type)
                ->where('fee_type', $feeType)
                ->sum('amount');
        };

        $yearlyFee = $sum('payment', 'yearly_fee');
        $yearlyRefund = $sum('refund', 'yearly_fee_refund');

        $securityFee = $sum('payment', 'security_fee');
        $securityRefund = $sum('refund', 'security_fee_refund');

        return [
            'total_refund' => $yearlyRefund + $securityRefund,
            'application_fee' => $sum('payment', 'application_fee'),
            'yearly_fee' => $yearlyFee,
            'yearly_fee_paid' => $yearlyFee - $yearlyRefund,
            'security_fee' => $securityFee,
        ];
    }
}