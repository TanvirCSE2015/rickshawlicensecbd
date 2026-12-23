<style>
    .pay-confirm {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        width: 100%;
        margin: 0 0 14px;
        padding: 14px 16px;
        text-align: left;
        background: #FFF7ED;
        border: 2px solid #FDBA74;
        border-radius: 12px;
        cursor: pointer;
        font-size: .95rem;
        font-weight: 600;
        line-height: 1.75;
        color: #7C2D12;
        transition: border-color .15s, background-color .15s, box-shadow .15s;
    }

    .pay-confirm .form-check-input {
        flex-shrink: 0;
        width: 1.7rem;
        height: 1.7rem;
        margin: .1rem 0 0;
        border: 2px solid #C2410C;
        cursor: pointer;
    }

    .pay-confirm .form-check-input:checked {
        background-color: #16834A;
        border-color: #16834A;
    }

    /* ticked */
    .pay-confirm:has(input:checked) {
        background: #F0FDF4;
        border-color: #16834A;
        color: #14532D;
    }

    /* clicked Pay without ticking */
    .pay-confirm:has(input:user-invalid) {
        background: #FEF2F2;
        border-color: #DC2626;
        box-shadow: 0 0 0 4px rgba(220, 38, 38, .15);
        animation: payConfirmShake .35s;
    }

    @keyframes payConfirmShake {

        0%,
        100% {
            transform: translateX(0);
        }

        25% {
            transform: translateX(-6px);
        }

        75% {
            transform: translateX(6px);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .pay-confirm:has(input:user-invalid) {
            animation: none;
        }
    }
</style>
@php
    $feeLabels = ['application_fee' => 'আবেদন ফি', 'yearly_fee' => 'বার্ষিক ফি', 'security_fee' => 'জামানত', 'tax' => 'কর', 'security_refund' => 'জামানত ফেরত', 'yearly_fee_refund' => 'বার্ষিক ফি ফেরত'];
@endphp
<section class="app-card mb-4">
    <div class="card-head">
        <div class="icon-chip"><svg class="ic">
                <use href="#i-user" />
            </svg></div>
        <div>
            <h3>আবেদনকারীর তথ্য</h3><span class="en-sub">Applicant Summary</span>
        </div>
        <div class="ms-auto d-flex align-items-center gap-2 flex-wrap justify-content-end">
            <!-- <a href="{{ route('applicant.print', ['id' => $applicant->id]) }}" class="btn btn-gold btn-sm"
                target="_blank">
                প্রিন্ট করুন
            </a> -->
            @if(($applicant->status == 'pending' || $applicant->status == 'rejected') && \Carbon\Carbon::parse($settings->app_expire_date)->greaterThanOrEqualTo(today()))
                        <!-- Show this button only if the application is still editable (see canEdit in the script) -->
                        <button type="button" class="btn btn-outline-green btn-sm" id="editAppBtn"
                            data-update-url="{{ route('applicant.update', $applicant->id) }}" data-applicant="{{ json_encode($applicant->only([
                    'area_id',
                    'category_id',
                    'applicant_name',
                    'guardian_name',
                    'present_address',
                    'permanent_address',
                    'nid_no',
                    'phone',
                    'email'
                ]), JSON_UNESCAPED_UNICODE) }}"><svg class="ic">
                                <use href="#i-edit" />
                            </svg>আবেদন সম্পাদনা করুন</button>
            @endif
        </div>
    </div>
    <div class="card-pad">
        <div class="d-flex align-items-center gap-3 mb-4">
            <div class="avatar"><svg class="ic">
                    <use href="#i-user" />
                </svg></div>
            <div>
                <h4 class="mb-0 fs-5 fw-bold" id="sumName">{{ $applicant->applicant_name }}</h4><span
                    class="text-muted small en">Application Number: {{ $applicant->application_number }}</span>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-6 col-md-3 info-item">
                <p class="k">পিতা/স্বামীর নাম</p>
                <p class="v" id="sumFather">{{ $applicant->guardian_name }}</p>
            </div>
            <div class="col-6 col-md-3 info-item">
                <p class="k">বর্তমান ঠিকানা</p>
                <p class="v en">{{ $applicant->present_address }}</p>
            </div>
            <div class="col-6 col-md-3 info-item">
                <p class="k">স্থায়ী ঠিকানা</p>
                <p class="v en">{{ $applicant->permanent_address }}</p>
            </div>
            <div class="col-6 col-md-3 info-item">
                <p class="k">NID</p>
                <p class="v en">{{ $applicant->nid_no }}</p>
            </div>
            <div class="col-6 col-md-3 info-item">
                <p class="k">মোবাইল</p>
                <p class="v en">{{ $applicant->phone }}</p>
            </div>
            <div class="col-6 col-md-3 info-item">
                <p class="k">ইমেইল</p>
                <p class="v en">{{ $applicant->email ?? '—' }}</p>
            </div>
            <div class="col-12 col-md-6 info-item">
                <p class="k">রুট</p>
                <p class="v" id="sumRoute">{{ $applicant->area?->area_name }}
                </p>
            </div>
            <div class="col-12 col-md-6 info-item">
                <p class="k">ক্যাটাগরি</p>
                <p class="v" id="sumCategory">{{ $applicant->category?->category_name }}</p>
            </div>
            <div class="col-12 col-md-6 info-item">
                @php
                    $statuses = [
                        'pending' => ['text' => 'অপেক্ষমাণ', 'class' => 'badge-pending', 'icon' => 'i-hourglass'],
                        'confirmed' => ['text' => 'গৃহীত হয়েছে', 'class' => 'badge-confirmed', 'icon' => 'i-check'],
                        'approved' => ['text' => 'অনুমোদিত', 'class' => 'badge-approved', 'icon' => 'i-check-circle'],
                        'selected' => ['text' => 'নির্বাচিত', 'class' => 'badge-selected', 'icon' => 'i-badge'],
                        'rejected' => ['text' => 'বাতিল', 'class' => 'badge-rejected', 'icon' => 'i-x-circle'],
                        'expired' => ['text' => 'মেয়াদোত্তীর্ণ', 'class' => 'badge-expired', 'icon' => 'i-clock'],
                        'unselected' => ['text' => 'অনির্বাচিত', 'class' => 'badge-unselected', 'icon' => 'i-minus-circle'],
                    ];

                    $currentStatus = strtolower($applicant->status ?? 'pending');
                    $s = $statuses[$currentStatus] ?? $statuses['pending'];   // unknown status falls back to pending
                @endphp
                <p class="k">আবেদনের অবস্থা</p>
                <p class="v"><span class="{{ $s['class'] }}"><svg class="ic">
                            <use href="#{{ $s['icon'] }}" />
                        </svg>{{ $s['text'] }}</span></p>
            </div>
        </div>
    </div>
</section>
{{-- Notice from the office (applicants.note) --}}
@if (filled($applicant->note) && $applicant->status == 'pending')
    <style>
        .notice-box {
            background: #FFF7ED;
            border: 2px solid #EA580C;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 10px 28px rgba(234, 88, 12, .25);
            animation: noticeGlow 2s ease-out 3;
        }

        @keyframes noticeGlow {
            0% {
                box-shadow: 0 0 0 0 rgba(234, 88, 12, .55), 0 10px 28px rgba(234, 88, 12, .25);
            }

            70% {
                box-shadow: 0 0 0 16px rgba(234, 88, 12, 0), 0 10px 28px rgba(234, 88, 12, .25);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(234, 88, 12, 0), 0 10px 28px rgba(234, 88, 12, .25);
            }
        }

        .notice-head {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 22px;
            background: linear-gradient(90deg, #C2410C, #EA580C);
            color: #fff;
        }

        .notice-icon {
            position: relative;
            flex-shrink: 0;
            width: 46px;
            height: 46px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: rgba(255, 255, 255, .22);
            color: #fff;
        }

        .notice-icon .ic {
            width: 25px;
            height: 25px;
        }

        .notice-icon::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, .8);
            animation: noticeRing 1.8s ease-out infinite;
        }

        @keyframes noticeRing {
            0% {
                transform: scale(1);
                opacity: .9;
            }

            100% {
                transform: scale(1.7);
                opacity: 0;
            }
        }

        .notice-head h3 {
            margin: 0;
            font-size: 1.3rem;
            font-weight: 800;
            color: #fff;
            line-height: 1.3;
        }

        .notice-sub {
            display: block;
            font-size: .75rem;
            font-weight: 600;
            letter-spacing: .18em;
            color: rgba(255, 255, 255, .85);
        }

        .notice-pill {
            margin-left: auto;
            background: #fff;
            color: #C2410C;
            font-size: .85rem;
            font-weight: 800;
            padding: 6px 14px;
            border-radius: 999px;
            white-space: nowrap;
        }

        .notice-body {
            padding: 22px 26px 24px;
            font-size: 1.15rem;
            font-weight: 600;
            line-height: 1.95;
            color: #7C2D12;
            overflow-wrap: anywhere;
        }

        @media (max-width: 575px) {
            .notice-head {
                padding: 12px 16px;
                gap: 12px;
            }

            .notice-head h3 {
                font-size: 1.1rem;
            }

            .notice-pill {
                display: none;
            }

            .notice-body {
                padding: 16px 18px 18px;
                font-size: 1.02rem;
            }
        }

        @media (prefers-reduced-motion: reduce) {

            .notice-box,
            .notice-icon::after {
                animation: none;
            }
        }
    </style>

    <section class="notice-box mb-4" role="region" aria-label="নোটিশ">
        <div class="notice-head">
            <div class="notice-icon">
                <svg class="ic">
                    <use href="#i-alert" />
                </svg>
            </div>
            <div>
                <h3>গুরুত্বপূর্ণ নোটিশ</h3>
                <span class="notice-sub">NOTICE</span>
            </div>
            <span class="notice-pill">অনুগ্রহ করে পড়ুন</span>
        </div>
        <div class="notice-body">{!! nl2br(e($applicant->note)) !!}</div>
    </section>
@endif
@if (!$applicationFeePaid && $applicant->status === 'pending' && \Carbon\Carbon::parse($settings->app_expire_date)->greaterThanOrEqualTo(today()))
    <section class="app-card mb-4" id="applicationFeeBox">
        <div class="card-head">
            <div class="icon-chip gold"><svg class="ic">
                    <use href="#i-cash" />
                </svg></div>
            <div>
                <h3>আবেদন ফি প্রদান</h3><span class="en-sub">Application Fee Payment</span>
            </div>
            <div class="ms-auto d-none d-sm-block"><span class="badge-pending"><svg class="ic">
                        <use href="#i-hourglass" />
                    </svg>পরিশোধ বাকি</span></div>
        </div>
        <div class="card-pad">
            <div class="row g-4">
                <div class="col-12 col-lg-7">
                    <div class="fee-row"><span>আবেদন ফি</span><span
                            class="amt">{{ number_format($settings->application_fee ?? 0, 2) }}/-</span></div>
                    <div class="fee-total"><span class="fw-semibold">সর্বমোট প্রদেয়</span><span class="amt">৳
                            {{ number_format($settings->application_fee ?? 0, 2) }}/-</span></div>
                </div>
                <div class="col-12 col-lg-5">
                    <div class="fee-summary h-100 d-flex flex-column justify-content-center text-center">
                        <p class="mb-3 fw-semibold">আপনার আবেদনের ফি এখনো পরিশোধ হয়নি। আবেদন সম্পন্ন করতে ফি পরিশোধ করুন।
                        </p>
                        <form method="POST" action="{{ route('applicant.application-fee.payment', $applicant->id) }}"
                            data-ajax>
                            @csrf
                            <label class="pay-confirm" for="agreeApplication">
                                <input type="checkbox" class="form-check-input" id="agreeApplication" name="agree" value="1"
                                    required
                                    oninvalid="this.setCustomValidity('অনুগ্রহ করে শর্তাবলিতে সম্মতি দিয়ে বক্সটি টিক দিন।')"
                                    onchange="this.setCustomValidity('')">
                                <span>লাইসেন্স কার্ড ও নম্বর প্লেট সংগ্রহের সময় আবেদন সংক্রান্ত সকল মূল কাগজপত্র প্রদর্শন
                                    করতে হবে। প্রদর্শিত মূল কাগজপত্র যাচাইয়ে কোনো তথ্যের অসংগতি বা ভুল প্রমাণিত হলে
                                    সংশ্লিষ্ট লাইসেন্স বাতিল করা হবে। উপরোক্ত শর্তাবলিতে সম্মত না হলে কোনো অর্থ পরিশোধ না
                                    করার জন্য অনুরোধ করা হল।</span>
                            </label>
                            <button type="submit" class="btn btn-gold btn-lg-cta w-100">
                                <svg class="ic">
                                    <use href="#i-lock" />
                                </svg><span>আবেদন ফি পরিশোধ করুন</span>
                            </button>
                        </form>
                        <div class="alert alert-danger text-start mt-3 mb-0 d-none" data-form-alert role="alert"></div>
                        <p class="secure-note mt-2 mb-0"><svg class="ic text-success me-1">
                                <use href="#i-shield" />
                            </svg>জনতা পেমেন্ট গেটওয়ে</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endif
@if ($applicant->status === 'selected' && !$yearlyFeePaid && \Carbon\Carbon::parse($settings->app_expire_date)->greaterThanOrEqualTo(today()))
    <!-- Yearly fee box: enabled when confirmed -->
    <section class="app-card mb-4" id="yearlyFeeBox">
        <div class="card-head">
            <div class="icon-chip gold"><svg class="ic">
                    <use href="#i-cash" />
                </svg></div>
            <div>
                <h3>বার্ষিক ও নিরাপত্তা ফি প্রদান</h3><span class="en-sub">Yearly and Security Fee
                    Payment</span>
            </div>
            <div class="ms-auto d-none d-sm-block"><span class="badge-approved"><svg class="ic">
                        <use href="#i-unlock" />
                    </svg>পেমেন্ট উন্মুক্ত</span></div>
        </div>
        <div class="card-pad">
            <div class="row g-4">
                @php
                    $yearlyFee = $settings->yearly_fee ?? 0;
                    $securityFee = $settings->security_fee ?? 0;
                    $taxPercent = $settings->tax_percent ?? 0;

                    $subtotal = $yearlyFee + $securityFee;
                    $vatAmount = ($yearlyFee * $taxPercent) / 100;
                    $totalAmount = $subtotal + $vatAmount;
                @endphp
                <div class="col-12 col-lg-7">
                    <div class="fee-row"><span>বার্ষিক ফি</span><span
                            class="amt">{{ number_format($yearlyFee, 2) }}/-</span></div>
                    <div class="fee-row"><span>নিরাপত্তা ফি</span><span
                            class="amt">{{ number_format($securityFee, 2) }}/-</span></div>
                    <div class="fee-row"><span>{{ $taxPercent }}% ভ্যাট</span><span
                            class="amt">{{ number_format($vatAmount, 2) }}/-</span></div>
                    <div class="fee-total"><span class="fw-semibold">সর্বমোট প্রদেয়</span><span class="amt">৳
                            {{ number_format($totalAmount, 2) }}/-</span></div>
                </div>
                <div class="col-12 col-lg-5">
                    <div class="fee-summary h-100 d-flex flex-column justify-content-center text-center">
                        <p class="mb-3 fw-semibold">আপনার আবেদন অনুমোদিত হয়েছে। লাইসেন্স সক্রিয় করতে
                            বার্ষিক ও নিরাপত্তা ফি ভ্যাট সহ পরিশোধ করুন।</p>
                        <!-- <button type="button" class="btn btn-gold btn-lg-cta w-100" id="payYearlyBtn"><svg class="ic">
                                        <use href="#i-lock" />
                                    </svg>পরিশোধ করুন</button> -->
                        <form method="POST" action="{{ route('applicant.yearly-fee.payment', $applicant->id) }}" data-ajax>
                            @csrf
                            <label class="pay-confirm" for="agreeYearly">
                                <input type="checkbox" class="form-check-input" id="agreeYearly" name="agree" value="1"
                                    required
                                    oninvalid="this.setCustomValidity('অনুগ্রহ করে শর্তাবলিতে সম্মতি দিয়ে বক্সটি টিক দিন।')"
                                    onchange="this.setCustomValidity('')">
                                <span>লাইসেন্স কার্ড ও নম্বর প্লেট সংগ্রহের সময় আবেদন সংক্রান্ত সকল মূল কাগজপত্র প্রদর্শন
                                    করতে হবে। প্রদর্শিত মূল কাগজপত্র যাচাইয়ে কোনো তথ্যের অসংগতি বা ভুল প্রমাণিত হলে
                                    সংশ্লিষ্ট লাইসেন্স বাতিল করা হবে। উপরোক্ত শর্তাবলিতে সম্মত না হলে কোনো অর্থ পরিশোধ না
                                    করার জন্য অনুরোধ করা হল।</span>
                            </label>
                            <button type="submit" class="btn btn-gold btn-lg-cta w-100" id="payYearlyBtn">
                                <svg class="ic">
                                    <use href="#i-lock" />
                                </svg><span>পরিশোধ করুন</span>
                            </button>
                        </form>
                        <div class="alert alert-danger text-start mt-3 mb-0 d-none" data-form-alert role="alert"></div>
                        <p class="secure-note mt-2 mb-0"><svg class="ic text-success me-1">
                                <use href="#i-shield" />
                            </svg>জনতা পেমেন্ট গেটওয়ে</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
@elseif($applicant->status != 'approved')
    <!-- LOCKED / DISABLED STATE (use when status is Pending) -->
    <section class="app-card mb-4 fee-locked" id="yearlyFeeBox">
        <div class="card-head">
            <div class="icon-chip"><svg class="ic">
                    <use href="#i-lock" />
                </svg></div>
            <div>
                <h3>বার্ষিক লাইসেন্স ফি প্রদান</h3><span class="en-sub">Yearly License Fee Payment</span>
            </div>
            <div class="ms-auto"><span class="badge-pending"><svg class="ic">
                        <use href="#i-hourglass" />
                    </svg>অপেক্ষমান</span></div>
        </div>
        <div class="card-pad text-center">
            <svg class="ic ic-lg text-muted">
                <use href="#i-lock" />
            </svg>
            <p class="fw-semibold mt-2 mb-1">বার্ষিক ফি প্রদান এখনো সক্রিয় নয়</p>
            <p class="text-muted mb-3">আপনার আবেদন অনুমোদিত হওয়ার পর এই অপশনটি চালু হবে।</p>
            <button type="button" class="btn btn-gold btn-lg-cta" disabled aria-disabled="true"><svg class="ic">
                    <use href="#i-lock" />
                </svg>এখনই বার্ষিক লাইসেন্স ফি পরিশোধ করুন</button>
        </div>
    </section>
@endif
@php
    // $applicationFeePaid and $yearlyFeePaid come from search(); the receipt page holds all details
    $hasRefund = $paymentInfos->where('type', 'refund')->isNotEmpty();
@endphp

@if ($applicationFeePaid || $yearlyFeePaid)
    <section class="app-card mb-4">
        <div class="card-head">
            <div class="icon-chip"><svg class="ic">
                    <use href="#i-history" />
                </svg></div>
            <div>
                <h3>পেমেন্টের অবস্থা</h3><span class="en-sub">Payment Status</span>
            </div>
            <div class="ms-auto">
                <a href="{{ route('applicant.receipt', ['app_id' => $applicant->id]) }}" target="_blank"
                    class="btn btn-green btn-sm">
                    <svg class="ic">
                        <use href="#i-download" />
                    </svg>রশিদ প্রিন্ট করুন
                </a>
            </div>
        </div>
        <div class="card-pad">
            @if ($applicationFeePaid)
                <div class="fee-row">
                    <span>আবেদন ফি</span>
                    <span class="status-paid"><svg class="ic">
                            <use href="#i-check-circle" />
                        </svg>পরিশোধিত</span>
                </div>
            @endif
            @if ($yearlyFeePaid)
                <div class="fee-row">
                    <span>লাইসেন্স ফি <span class="text-muted small">(বার্ষিক ফি, নিরাপত্তা ফি ও ভ্যাট)</span></span>
                    <span class="status-paid"><svg class="ic">
                            <use href="#i-check-circle" />
                        </svg>পরিশোধিত</span>
                </div>
            @endif

            @if ($hasRefund)
                <p class="text-muted small mt-3 mb-0">
                    <svg class="ic me-1">
                        <use href="#i-info" />
                    </svg>ফেরতের তথ্য রশিদে দেখুন।
                </p>
            @endif
        </div>
    </section>
@endif