
@php
    use App\Helpers\Helper;
    use Illuminate\Support\Facades\Storage;

    $status = $record->status ?? 'unknown';

    $statusConfig = [
        'pending' => [
            'label' => 'বিচারাধীন',
            'color' => '#d97706',
            'background' => '#fffbeb',
        ],
        'confirmed' => [
            'label' => 'গ্রহণকৃত',
            'color' => '#0284c7',
            'background' => '#f0f9ff',
        ],
        'selected' => [
            'label' => 'নির্বাচিত',
            'color' => '#4f46e5',
            'background' => '#eef2ff',
        ],
        'approved' => [
            'label' => 'অনুমোদিত',
            'color' => '#059669',
            'background' => '#ecfdf5',
        ],
        'rejected' => [
            'label' => 'বাতিল',
            'color' => '#dc2626',
            'background' => '#fef2f2',
        ],
        'expired' => [
            'label' => 'মেয়াদ উত্তীর্ণ',
            'color' => '#dc2626',
            'background' => '#fef2f2',
        ],
        'unselected' => [
            'label' => 'অনির্বাচিত',
            'color' => '#64748b',
            'background' => '#f1f5f9',
        ],
    ];

    $currentStatus = $statusConfig[$status] ?? [
        'label' => $status,
        'color' => '#64748b',
        'background' => '#f1f5f9',
    ];

    $applicationDate = $record->applicaton_date
        ? date('d-m-Y', strtotime($record->applicaton_date))
        : '-';

    $paymentInfos = $record->paymentInfos()
        ->with('items')
        ->latest()
        ->get();

    $personalFields = [
        'আবেদনকারীর নাম' => $record->applicant_name,
        'অভিভাবকের নাম' => $record->guardian_name,
        'মোবাইল নম্বর' => $record->phone,
        'ইমেইল' => $record->email,
        'জাতীয় পরিচয়পত্র নম্বর' => $record->nid_no,
        'বর্তমান ঠিকানা' => $record->present_address,
        'স্থায়ী ঠিকানা' => $record->permanent_address,
    ];

    $documents = [
        'স্বাক্ষর' => $record->signature_image,
        'জাতীয় পরিচয়পত্র' => $record->nid_image,
        'পে-অর্ডারের ছবি' => $record->py_order_image,
        'নাগরিক সনদ' => $record->citizen_certificate_image,
        'ক্যাটাগরির প্রমাণপত্র' => $record->category_proof_image,
    ];
@endphp

<div class="application-details-wrapper">

    <style>
        .application-details-wrapper {
            font-family: 'Kalpurush', sans-serif;
            color: var(--gray-950);
        }

        .app-detail-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 20px;
            border: 1px solid var(--gray-200);
            border-radius: 14px;
            background: var(--gray-50);
            margin-bottom: 20px;
        }

        .app-detail-number {
            font-size: 13px;
            color: var(--gray-500);
            margin-bottom: 5px;
        }

        .app-detail-name {
            font-size: 23px;
            font-weight: 700;
            margin: 0;
        }

        .app-status {
            padding: 7px 15px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 700;
            white-space: nowrap;
        }

        .app-detail-section {
            border: 1px solid var(--gray-200);
            border-radius: 12px;
            margin-bottom: 18px;
            overflow: hidden;
        }

        .app-detail-section-title {
            padding: 13px 17px;
            font-size: 16px;
            font-weight: 700;
            background: var(--gray-50);
            border-bottom: 1px solid var(--gray-200);
        }

        .app-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .app-detail-item {
            padding: 14px 17px;
            border-bottom: 1px solid var(--gray-100);
            min-width: 0;
        }

        .app-detail-item:nth-child(odd) {
            border-right: 1px solid var(--gray-100);
        }

        .app-detail-label {
            display: block;
            font-size: 16px;
            color: var(--gray-500);
            margin-bottom: 5px;
        }

        .app-detail-value {
            font-size: 15px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .app-document-layout {
            display: grid;
            grid-template-columns: 160px minmax(0, 1fr);
            gap: 20px;
            padding: 17px;
        }

        .applicant-photo {
            width: 140px;
            height: 160px;
            object-fit: cover;
            border: 1px solid var(--gray-200);
            border-radius: 10px;
            padding: 4px;
            background: white;
        }

        .app-document-links {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .app-document-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            width: fit-content;
            color: #2563eb;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
        }

        .app-document-link:hover {
            text-decoration: underline;
        }

        .app-payment-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .app-payment-table th,
        .app-payment-table td {
            padding: 11px 13px;
            text-align: left;
            border-bottom: 1px solid var(--gray-200);
        }

        .app-payment-table th {
            background: var(--gray-50);
            font-weight: 700;
        }

        .app-payment-empty {
            padding: 20px;
            text-align: center;
            color: var(--gray-500);
        }


        /* ==============================
           Dark Mode Support
           Existing layout and spacing remain unchanged
        ============================== */

        .dark .application-details-wrapper {
            color: #f3f4f6;
            color-scheme: dark;
        }

        .dark .app-detail-header {
            background: #1f2937;
            border-color: #374151;
        }

        .dark .app-detail-number,
        .dark .app-detail-label {
            color: #9ca3af;
        }

        .dark .app-detail-name,
        .dark .app-detail-value {
            color: #f9fafb;
        }

        .dark .app-detail-section {
            background: #1f2937;
            border-color: #374151;
        }

        .dark .app-detail-section-title {
            color: #f9fafb;
            background: #273449;
            border-color: #374151;
        }

        .dark .app-detail-item {
            border-bottom-color: #374151;
        }

        .dark .app-detail-item:nth-child(odd) {
            border-right-color: #374151;
        }

        .dark .app-document-layout {
            color: #f3f4f6;
        }

        .dark .applicant-photo {
            background: #111827;
            border-color: #4b5563;
        }

        .dark .app-document-link {
            color: #93c5fd;
        }

        .dark .app-document-link:hover {
            color: #bfdbfe;
        }

        .dark .app-payment-table {
            color: #f3f4f6;
        }

        .dark .app-payment-table th,
        .dark .app-payment-table td {
            border-bottom-color: #374151;
        }

        .dark .app-payment-table th {
            color: #f9fafb;
            background: #273449;
        }

        .dark .app-payment-table td {
            color: #e5e7eb;
        }

        .dark .app-payment-empty {
            color: #9ca3af;
        }

        /* Collapsible personal information header */
        .dark .app-detail-section-title[style*="cursor:pointer"] {
            background: #273449;
            color: #f9fafb;
        }

        /* Preserve clear status colors in both themes */
        .dark .app-status {
            border: 1px solid currentColor;
        }

        /* Mobile borders */
        @media(max-width: 640px) {
            .dark .app-detail-item:nth-child(odd) {
                border-right: none;
            }
        }

        @media(max-width: 640px) {
            .app-detail-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .app-detail-grid {
                grid-template-columns: 1fr;
            }

            .app-detail-item:nth-child(odd) {
                border-right: none;
            }

            .app-detail-name {
                font-size: 19px;
            }

            .app-document-layout {
                grid-template-columns: 1fr;
            }
        }
    </style>

    {{-- Applicant Header --}}
    <div class="app-detail-header">

        <div>
            <div class="app-detail-number">
                আবেদন নম্বর:
                {{ Helper::en2bn($record->application_number ?? '-') }}
            </div>

            <h2 class="app-detail-name">
                {{ $record->applicant_name ?? '-' }}
            </h2>
        </div>

        <span class="app-status"
            style="
                color: {{ $currentStatus['color'] }};
                background: {{ $currentStatus['background'] }};
            ">
            {{ $currentStatus['label'] }}
        </span>

    </div>

    {{-- Application Information --}}
    <div class="app-detail-section">

        <div class="app-detail-section-title">
            <x-filament::icon
                icon="heroicon-o-document-text"
                style="width:20px;height:20px;display:inline-block;vertical-align:middle;margin-right:5px;"
            />
            আবেদন সংক্রান্ত তথ্য
        </div>

        <div class="app-detail-grid">

            <div class="app-detail-item">
                <span class="app-detail-label">আবেদন নম্বর</span>
                <span class="app-detail-value">
                    {{ Helper::en2bn($record->application_number ?? '-') }}
                </span>
            </div>

            <div class="app-detail-item">
                <span class="app-detail-label">লাইসেন্স নম্বর</span>
                <span class="app-detail-value">
                    {{ $record->license_number
                        ? Helper::en2bn($record->license_number)
                        : '-' }}
                </span>
            </div>

            <div class="app-detail-item">
                <span class="app-detail-label">আবেদনের তারিখ</span>
                <span class="app-detail-value">
                    {{ Helper::en2bn($applicationDate) }}
                </span>
            </div>

            <div class="app-detail-item">
                <span class="app-detail-label">আবেদনের বছর</span>
                <span class="app-detail-value">
                    {{ Helper::en2bn($record->applicant_year ?? '-') }}
                </span>
            </div>

            <div class="app-detail-item">
                <span class="app-detail-label">এলাকা</span>
                <span class="app-detail-value">
                    {{ $record->area?->area_name ?? '-' }}
                </span>
            </div>

            <div class="app-detail-item">
                <span class="app-detail-label">ক্যাটাগরি</span>
                <span class="app-detail-value">
                    {{ $record->category?->category_name ?? '-' }}
                </span>
            </div>

        </div>
    </div>

{{-- Personal Information --}}
<div
    class="app-detail-section"
    x-data="{ open: false }"
>

    {{-- Section Header --}}
    <div
        class="app-detail-section-title"
        @click="open = !open"
        style="
            display:flex;
            justify-content:space-between;
            align-items:center;
            cursor:pointer;
        "
    >
        <span>
            <x-filament::icon
                icon="heroicon-o-user"
                style="width:20px;height:20px;display:inline-block;vertical-align:middle;margin-right:5px;"
            />
            ব্যক্তিগত তথ্য
        </span>

        <x-filament::icon
            icon="heroicon-o-chevron-down"
            x-bind:style="open ? 'width:20px;height:20px;transform:rotate(180deg);transition:transform .2s;' : 'width:20px;height:20px;transform:rotate(0deg);transition:transform .2s;'"
        />
    </div>

    {{-- Collapsible Content --}}
    <div x-show="open" x-cloak>

        <div class="app-detail-grid">

            @foreach($personalFields as $label => $value)

                <div class="app-detail-item">
                    <span class="app-detail-label">
                        {{ $label }}
                    </span>

                    <span class="app-detail-value">
                        {{ filled($value) ? $value : 'তথ্য পাওয়া যায়নি' }}
                    </span>
                </div>

            @endforeach

        </div>

        {{-- Applicant Photo & Document Links --}}
        <div class="app-document-layout">

            {{-- Applicant Photo --}}
            <div>
                <div class="app-detail-label" style="margin-bottom:10px;">
                    আবেদনকারীর ছবি
                </div>

                @if($record->applicant_image)
                    <a
                        href="{{ Storage::disk('public')->url($record->applicant_image) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <img
                            src="{{ Storage::disk('public')->url($record->applicant_image) }}"
                            alt="আবেদনকারীর ছবি"
                            class="applicant-photo"
                        >
                    </a>
                @else
                    <div style="color:var(--gray-500);font-size:13px;">
                        ছবি পাওয়া যায়নি
                    </div>
                @endif
            </div>

            {{-- Document Links --}}
            <div>
                <div class="app-detail-label" style="margin-bottom:10px;">
                    প্রয়োজনীয় ডকুমেন্ট
                </div>

                <div class="app-document-links">

                    @php
                        $hasDocuments = false;
                    @endphp

                    @foreach($documents as $label => $path)

                        @if($path)

                            @php
                                $hasDocuments = true;
                            @endphp

                            <a
                                href="{{ Storage::disk('public')->url($path) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="app-document-link"
                            >
                                <x-filament::icon
                                    icon="heroicon-o-document-text"
                                    style="width:18px;height:18px;"
                                />

                                {{ $label }}

                                <x-filament::icon
                                    icon="heroicon-o-arrow-top-right-on-square"
                                    style="width:14px;height:14px;"
                                />
                            </a>

                        @endif

                    @endforeach

                    @if(!$hasDocuments)
                        <span style="font-size:13px;color:var(--gray-500);">
                            কোনো ডকুমেন্ট পাওয়া যায়নি।
                        </span>
                    @endif

                </div>
            </div>

        </div>

    </div>

</div>

    {{-- Bank and Pay Order Information --}}
    <!-- <div class="app-detail-section">

        <div class="app-detail-section-title">
            <x-filament::icon
                icon="heroicon-o-building-library"
                style="width:20px;height:20px;display:inline-block;vertical-align:middle;margin-right:5px;"
            />
            ব্যাংক ও পে-অর্ডার তথ্য
        </div>

        <div class="app-detail-grid">

            <div class="app-detail-item">
                <span class="app-detail-label">ব্যাংকের নাম</span>
                <span class="app-detail-value">
                    {{ $record->bank_name ?? '-' }}
                </span>
            </div>

            <div class="app-detail-item">
                <span class="app-detail-label">পে-অর্ডার নম্বর</span>
                <span class="app-detail-value">
                    {{ $record->pay_order_no ?? '-' }}
                </span>
            </div>

            <div class="app-detail-item">
                <span class="app-detail-label">পে-অর্ডারের পরিমাণ</span>
                <span class="app-detail-value">
                    {{ Helper::en2bn($record->amount ?? '0') }} টাকা
                </span>
            </div>

            <div class="app-detail-item">
                <span class="app-detail-label">পে-অর্ডারের তারিখ</span>
                <span class="app-detail-value">
                    {{ $record->order_date
                        ? Helper::en2bn(date('d-m-Y', strtotime($record->order_date)))
                        : '-' }}
                </span>
            </div>

        </div>

    </div> -->

    {{-- Payment Information --}}
    <div class="app-detail-section">

        <div class="app-detail-section-title">
            <x-filament::icon
                icon="heroicon-o-banknotes"
                style="width:20px;height:20px;display:inline-block;vertical-align:middle;margin-right:5px;"
            />
            পেমেন্ট সংক্রান্ত তথ্য
        </div>

        @if($paymentInfos->isNotEmpty())

            <div style="overflow-x:auto;">

                <table class="app-payment-table">

                    <thead>
                        <tr>
                            <th>ইনভয়েস নম্বর</th>
                            <th>পেমেন্টের ধরন</th>
                            <th>পরিমাণ</th>
                            <th>অবস্থা</th>
                            <th>তারিখ</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach($paymentInfos as $payment)

                            <tr>
                                <td>
                                    {{ $payment->invoice_no ?? '-' }}
                                </td>

                                <td>
                                    {{ $payment->type ?? '-' }}
                                </td>

                                <td>
                                    {{ Helper::en2bn(
                                        number_format((float) ($payment->total_amount ?? 0), 2)
                                    ) }} টাকা
                                </td>

                                <td>
                                    {{ $payment->status ?? '-' }}
                                </td>

                                <td>
                                    {{ $payment->payment_date
                                        ? Helper::en2bn(
                                            date('d-m-Y', strtotime($payment->payment_date))
                                        )
                                        : '-' }}
                                </td>
                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @else

            <div class="app-payment-empty">
                এই আবেদনকারীর কোনো পেমেন্ট তথ্য পাওয়া যায়নি।
            </div>

        @endif

    </div>

</div>
