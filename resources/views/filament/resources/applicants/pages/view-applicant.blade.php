<x-filament-panels::page>

    @php
        $record = $this->getRecord();
    @endphp

    @include('filament.pages.application-report-details', [
        'record' => $record,
    ])

</x-filament-panels::page>