
@php
    use Rakibhstu\Banglanumber\NumberToBangla;

    $numto = new NumberToBangla();
    $totals = $this->getReportTotals();
@endphp

<x-filament-panels::page>

    {{ $this->form }}

    <div style="width:100%; display:flex; flex-direction:column; align-items:flex-end; gap:8px; margin-bottom:15px;">

        <span style="font-weight:bold;">
            মোট ফেরত:
            {{ $numto->bnCommaLakh($totals['total_refund']) }} /=
        </span>

        <span style="font-weight:bold;">
            আবেদন ফি:
            {{ $numto->bnCommaLakh($totals['application_fee']) }} /=
        </span>

         <!--<span style="font-weight:bold;">
            পে অর্ডার:
            {{ $numto->bnCommaLakh($totals['yearly_fee']) }} /=
        </span> -->

        <span style="font-weight:bold;">
            বার্ষিক ফি:
            {{ $numto->bnCommaLakh($totals['yearly_fee']) }} /=
        </span>

        <span style="font-weight:bold;">
            সিকিউরিটি ফি:
            {{ $numto->bnCommaLakh($totals['security_fee']) }} /=
        </span>

    </div>

    {{ $this->table }}

</x-filament-panels::page>

