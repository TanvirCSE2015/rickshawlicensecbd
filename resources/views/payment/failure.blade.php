@extends('layouts.app')

@section('title', $pending ? 'পেমেন্ট যাচাই চলছে' : 'পেমেন্ট সম্পন্ন হয়নি')

@php
    // Passed by PaymentController: $pending (bool), $message, $refid, optional $paymentType
    $color = $pending ? '#1D4ED8' : '#B91C1C';
    $bg    = $pending ? '#E8F0FE' : '#FDECEC';
    $icon  = $pending ? 'i-info' : 'i-x-circle';
    $paymentType = $paymentType ?? null;
@endphp

@section('content')
<div class="page-banner">
    <div class="container">
        <h2>পেমেন্টের ফলাফল</h2>
        <p>Payment Result</p>
    </div>
</div>

<div class="container py-4 py-md-5">
    <section class="app-card mx-auto text-center" style="max-width:640px">
        <div class="card-pad py-5">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3"
                 style="width:84px;height:84px;background:{{ $bg }};color:{{ $color }}">
                <svg class="ic" style="width:44px;height:44px"><use href="#{{ $icon }}" /></svg>
            </div>

            <h3 class="mb-2" style="color:{{ $color }}">
                {{ $pending ? 'পেমেন্ট যাচাই চলছে' : 'পেমেন্ট সম্পন্ন হয়নি!' }}
            </h3>
            <p class="text-muted mb-3">{{ $message }}</p>

            @if (!empty($refid))
                <p class="small mb-4">Reference ID: <strong class="en">{{ $refid }}</strong></p>
            @endif

            <div class="d-flex flex-column flex-sm-row justify-content-center gap-2">
                <a href="{{ route('applicant.status') }}" class="btn btn-green">
                    <svg class="ic"><use href="#i-search" /></svg>
                    {{ !$pending && $paymentType === 'application_fee' ? 'আবেদনের অবস্থা দেখুন ও আবার পেমেন্ট করুন' : 'আবেদনের অবস্থা দেখুন' }}
                </a>
                <a href="{{ route('home') }}" class="btn btn-outline-green">
                    <svg class="ic"><use href="#i-home" /></svg>হোম পেজ
                </a>
            </div>
        </div>
    </section>
</div>
@endsection
