@extends('layouts.app')

@section('title', 'পেমেন্ট বাতিল')

@php
    // Passed by PaymentController: $refid, optional $paymentType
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
                 style="width:84px;height:84px;background:#FEF3E2;color:#B45309">
                <svg class="ic" style="width:44px;height:44px"><use href="#i-alert" /></svg>
            </div>

            <h3 class="mb-2" style="color:#B45309">পেমেন্ট বাতিল করা হয়েছে!</h3>

           @if ($paymentType === 'license_fee')
                <p class="text-muted mb-3">আপনি পেমেন্ট বাতিল করেছেন। কোনো টাকা কাটা হয়নি। আপনার আবেদন অপরিবর্তিত আছে, প্রয়োজনে আবার পরিশোধ করতে পারেন।</p>
            @else
                <p class="text-muted mb-3">আপনি পেমেন্ট বাতিল করেছেন। কোনো টাকা কাটা হয়নি। আপনার আবেদনটি সংরক্ষিত আছে। "আবেদনের অবস্থা" পেজ থেকে এনআইডি বা মোবাইল নম্বর দিয়ে অনুসন্ধান করে আবেদন ফি পরিশোধ করুন।</p>
            @endif

            @if (!empty($refid))
                <p class="small mb-4">Reference ID: <strong class="en">{{ $refid }}</strong></p>
            @endif

            <div class="d-flex flex-column flex-sm-row justify-content-center gap-2">
                <a href="{{ route('applicant.status') }}" class="btn btn-green">
                    <svg class="ic"><use href="#i-search" /></svg>আবেদনের অবস্থা দেখুন
                </a>
                <a href="{{ route('home') }}" class="btn btn-outline-green">
                    <svg class="ic"><use href="#i-home" /></svg>হোম পেজ
                </a>
            </div>
        </div>
    </section>
</div>
@endsection
