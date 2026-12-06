<?php

namespace App\Filament\Pages;

use App\Exports\ApplicationReportExport;
use App\Helpers\Helper;
use App\Models\Applicant;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Maatwebsite\Excel\Facades\Excel;
use pxlrbt\FilamentExcel\Actions\ExportAction;
use pxlrbt\FilamentExcel\Columns\Column;
use pxlrbt\FilamentExcel\Exports\ExcelExport;
use UnitEnum;

class ApplicationReport extends Page implements HasTable, HasForms
{
    use InteractsWithTable, InteractsWithForms;
    use HasPageShield;

    protected string $view = 'filament.pages.application-report';

    protected static ?string $navigationLabel = 'আবেদন রিপোর্ট';

    protected static string | UnitEnum | null $navigationGroup = 'রিপোর্ট সমূহ';

    protected static string | \BackedEnum | null $navigationIcon =
        Heroicon::ClipboardDocumentList;

    public ?int $area_id = null;
    public ?int $category_id = null;
    public ?string $application_status = null;
    public ?string $year = null;

    public function getTitle(): string
    {
        return 'আবেদন রিপোর্ট';
    }

    public function mount(): void
    {
        $this->year = now()->format('Y');
    }

    protected function getFormSchema(): array
    {
        return [
            Grid::make(4)->schema([

                Select::make('area_id')
                    ->label('এলাকা')
                    ->options(
                        \App\Models\Area::all()
                            ->pluck('area_name', 'id')
                            ->toArray()
                    )
                    ->placeholder('সকল এলাকা')
                    ->reactive()
                     ->afterStateUpdated(function () {
                        $this->resetTable();
                    }),

                Select::make('category_id')
                    ->label('ক্যাটাগরি')
                    ->options(
                        \App\Models\Category::all()
                            ->pluck('category_name', 'id')
                            ->toArray()
                    )
                    ->placeholder('সকল ক্যাটাগরি')
                    ->reactive()
                     ->afterStateUpdated(function () {
                        $this->resetTable();
                    }),

                Select::make('application_status')
                    ->label('আবেদনের অবস্থা')
                    ->options([
                        'pending' => 'বিচারাধীন',
                        'confirmed' => 'গ্রহণকৃত',
                        'selected' => 'নির্বাচিত',
                        'approved' => 'অনুমোদিত',
                        'rejected' => 'বাতিল',
                        'expired' => 'মেয়াদ উত্তীর্ণ',
                    ])
                    ->placeholder('সকল অবস্থা')
                    ->reactive()
                    ->afterStateUpdated(function () {
                        $this->resetTable();
                    }),

                Select::make('year')
                    ->label('বছর')
                    ->options(function () {
                        $currentYear = date('Y');
                        $years = [];

                        for ($year = $currentYear; $year >= 2025; $year--) {
                            $years[$year] = $year;
                        }

                        return $years;
                    })
                    ->placeholder('সকল বছর')
                    ->reactive()
                     ->afterStateUpdated(function () {
                        $this->resetTable();
                    }),
            ]),
        ];
    }

    protected function getTableQuery()
    {
        return Applicant::query()
            ->with(['area', 'category'])
            ->when(
                $this->area_id,
                fn ($query) => $query->where('area_id', $this->area_id)
            )
            ->when(
                $this->category_id,
                fn ($query) => $query->where('category_id', $this->category_id)
            )
            ->when(
                $this->application_status,
                fn ($query) => $query->where('status', $this->application_status)
            )
            ->when(
                $this->year,
                fn ($query) => $query->where('applicant_year', $this->year)
            );
    }

    protected function getTableColumns(): array
    {
        return [

            TextColumn::make('application_number')
                ->label('আবেদন নং')
                ->formatStateUsing(
                    fn ($state) => $state
                        ? Helper::en2bn($state)
                        : '-'
                )
                ->sortable()
                ->searchable(),

            TextColumn::make('license_number')
                ->label('লাইসেন্স নাম্বার')
                ->formatStateUsing(
                    fn ($state) => $state
                        ? Helper::en2bn($state)
                        : '-'
                )
                ->sortable()
                ->searchable(),

            TextColumn::make('applicant_name')
                ->label('নাম')
                ->sortable()
                ->searchable(),

            TextColumn::make('area.area_name')
                ->label('এলাকা')
                ->wrap()
                ->sortable(),

            TextColumn::make('category.category_name')
                ->label('ক্যাটাগরি')
                ->wrap()
                ->sortable(),

            TextColumn::make('status')
                ->label('অবস্থা')
                ->sortable()
                ->badge()
                ->formatStateUsing(fn (string $state): string => match ($state) {
                    'confirmed' => 'গ্রহণকৃত',
                    'pending' => 'বিচারাধীন',
                    'approved' => 'অনুমোদিত',
                    'rejected' => 'বাতিল',
                    'selected' => 'নির্বাচিত',
                    'unselected' => 'অনির্বাচিত',
                    'expired' => 'মেয়াদ উত্তীর্ণ',
                    default => $state,
                })
                ->color(fn (string $state): string => match ($state) {
                    'confirmed' => 'info',
                    'pending' => 'warning',
                    'approved' => 'success',
                    'rejected' => 'danger',
                    'selected' => 'primary',
                    'unselected' => 'gray',
                    'expired' => 'danger',
                    default => 'gray',
                }),

            TextColumn::make('applicaton_date')
                ->label('আবেদনের তারিখ')
                ->formatStateUsing(
                    fn ($state) => $state
                        ? Helper::en2bn(date('d-m-Y', strtotime($state)))
                        : '-'
                )
                ->sortable(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Table Configuration
    |--------------------------------------------------------------------------
    */

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns($this->getTableColumns())

            // Row URL বন্ধ রাখা
            ->recordUrl(null)

            // Row-তে ক্লিক করলে এই Action চালু হবে
            ->recordAction('viewDetails')

            // Details Modal Action
            ->recordActions([
                Action::make('viewDetails')
                    ->label('বিস্তারিত')
                    ->icon('heroicon-o-eye')
                    ->color('info')

                    ->modalHeading('আবেদনকারীর বিস্তারিত তথ্য')

                    ->modalDescription(
                        fn (?Applicant $record) =>
                            $record
                                ? 'আবেদন নং: ' . ($record->application_number ?? '-')
                                : ''
                    )

                    ->modalWidth('5xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('বন্ধ করুন')

                    ->modalContent(
                        fn (?Applicant $record) => $record
                            ? view(
                                'filament.pages.application-report-details',
                                ['record' => $record]
                            )
                            : null
                    ),
            ])

            // আগের Export এবং Print Actions
            ->headerActions($this->getTableHeaderActions());
    }

    /*
    |--------------------------------------------------------------------------
    | Table Header Actions
    |--------------------------------------------------------------------------
    */

    protected function getTableHeaderActions(): array
    {
        return [

            ExportAction::make('ExportExcel')
                ->label('এক্সেল ডাউনলোড হিসাব শাখা')
                ->color('success')
                ->exports([

                    ExcelExport::make('excel_accounce')
                        ->withFilename(
                            'রিক্সার আবেদন হিসাব শাখা_' . now()->format('Y-m-d')
                        )
                        ->withWriterType(\Maatwebsite\Excel\Excel::XLSX)
                        ->useTableQuery()
                        ->withColumns([

                            Column::make('serial')
                                ->heading('ক্রমিক নং')
                                ->getStateUsing(function () {
                                    static $i = 0;

                                    return Helper::en2bn(++$i);
                                }),

                            Column::make('applicant_name')
                                ->heading('আবেদনকারীর নাম'),

                            Column::make('pay_order_no')
                                ->heading('পে অর্ডার')
                                ->formatStateUsing(
                                    fn ($state) => $state
                                        ? Helper::en2bn($state)
                                        : '-'
                                ),

                            Column::make('amount')
                                ->heading('টাকার পরিমান')
                                ->formatStateUsing(
                                    fn ($state) => $state
                                        ? Helper::en2bn($state) . '/='
                                        : '-'
                                ),
                        ]),
                ])
                ->visible(
                    fn () => $this->application_status === 'approved'
                ),

            Action::make('export_excel')
                ->label('এক্সেলে ডাউনলোড')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function () {

                    return Excel::download(
                        new ApplicationReportExport(
                            $this->area_id,
                            $this->category_id,
                            $this->application_status,
                            $this->year
                        ),
                        'আবেদন_রিপোর্ট_' . now()->format('Y-m-d') . '.xlsx'
                    );
                }),

            Action::make('print_report')
                ->label('রিপোর্ট প্রিন্ট করুন')
                ->icon('heroicon-o-printer')
                ->url(
                    fn () => route('application-report-print', [
                        'area_id' => $this->area_id,
                        'category_id' => $this->category_id,
                        'application_status' => $this->application_status,
                        'year' => $this->year,
                    ])
                )
                ->openUrlInNewTab(),
        ];
    }
}
