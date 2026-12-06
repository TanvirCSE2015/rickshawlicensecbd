

@php
    use App\Helpers\Helper;
    use Rakibhstu\Banglanumber\NumberToBangla;

    $numto = new NumberToBangla();

    // রিপোর্টের মোট হিসাব
    $totalApplicationFee = $payments->sum('fee');
    $totalYearlyFee = $payments->sum('yearly_fee');
    $totalYearlyRefund = $payments->sum('yearly_fee_refund');
    $totalYearlyFeePaid = $payments->sum('yearly_fee_paid');
    $totalSecurityFee = $payments->sum('security_fee');
    $totalSecurityRefund = $payments->sum('security_fee_refund');

    $totalRefund = $totalYearlyRefund + $totalSecurityRefund;
    $grandTotal = $totalApplicationFee+$totalYearlyFee+$totalSecurityFee - $totalSecurityRefund;

     function en2bn($number): string
        {
            $en = ['0','1','2','3','4','5','6','7','8','9','January','February','March','April','May','June','July','August','September','October','November','December'];
            $bn = ['০','১','২','৩','৪','৫','৬','৭','৮','৯','জানুয়ারি','ফেব্রুয়ারি','মার্চ','এপ্রিল','মে','জুন','জুলাই','আগস্ট','সেপ্টেম্বর','অক্টোবর','নভেম্বর','ডিসেম্বর'];
            return str_replace($en, $bn, $number);
        }
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>সামারি রিপোর্ট</title>
    <style>
         @font-face {
            font-family: 'Kalpurush';
            src: url('/fonts/Kalpurush.ttf') format('truetype');
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        
        @media print {
            @page {
                size: A4 portrait;
                margin: 10mm;
            }
        }

        body {
            font-family: 'Kalpurush', sans-serif;
            /* font-size: 1.1rem; */
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid #000;
            padding: 4px;
            text-align: center;
            font-size: .9rem;
        }

        th {
            background: #eee;
            font-size: .9rem !important;
        }

         .header {
            position: relative;
            text-align: center;
        }

        .header-left {
            position: absolute;
            left: 0;
            top: 0;
        }
        .logo {
            height: 60px;
        }


        .title h2 {
            margin: 0;
            font-size: 1.2rem;
        }

        .title p {
            margin: 2px 0;
            font-size: 1rem;
        }
        .text-left {
            text-align: left;
        }
        
         .summary-box {
            position: absolute;
            right: 0;
            top: 0;
            border: 1px solid #000;
            padding: 3px 5px;
            font-size: 1rem;
            text-align: left;
            min-width: 100px;
        }

        .summary-box p {
            margin: 2px 0;
            margin-bottom: 4px;
            /* border-bottom: 1px solid #000; */
        }
    </style>
</head>

<body>
    <div class="header">
        <img src="{{ asset('images/logo.png') }}" class="logo">

        <div class="title">
            <h2>ঢাকা ক্যান্টনমেন্ট বোর্ড</h2>
            <p>সামারি রিপোর্ট</p>
            <p>
                <b style="text-decoration: underline;">বছরঃ {{en2bn($year)}} ইং</b>
            </p>
        </div>
        <div class="summary-box">
            <table>
                <tr>
                    <td>আবেদন ফি:  </td>
                    <td>{{ $numto->bnCommaLakh($totalApplicationFee) }} /=</td>
                </tr>
                <tr>
                    <td>বার্ষিক ফি: </td>
                    <td>{{ $numto->bnCommaLakh($totalYearlyFee) }} /=</td> 
                </tr>
                <tr>
                    <td>সিকিউরিটি ফি: </td>
                    <td>{{ $numto->bnCommaLakh($totalSecurityFee) }} /=</td>
                </tr>
                <tr>
                    <td>সিকিউরিটি রিফান্ড:   </td>
                    <td>{{ $numto->bnCommaLakh($totalSecurityRefund) }} /=</td>
                </tr>
                <tr>
                    <td><b>সর্বমোট :   </b></td>
                    <td>{{ $numto->bnCommaLakh($totalApplicationFee + $totalYearlyFee + $totalSecurityFee - $totalSecurityRefund)}} /=</td>
                </tr> 
            </table>
       
        </div>
    </div>

        <table style="margin-top: 1.5rem;">
            <thead>
                <tr>
                    <th rowspan="2">#</th>
                    <th rowspan="2">আবেদন নং</th>
                    <th rowspan="2">নাম</th>
                    <th rowspan="2">আবেদন ফি</th>
                    <th rowspan="2">বার্ষিক ফি</th>
                    <th colspan="2">সিকিউরিটি ফি</th>
                    <th rowspan="2">মোট</th>
                </tr>
                <tr>
                    <th>জমা</th>
                    <th>ফেরত</th>
                </tr>
            </thead>

            <tbody>
                 @forelse ($payments as $key => $payment)

                    <tr>
                        <td>
                            {{ Helper::en2bn($key + 1) }}
                        </td>

                        <td>
                            {{ Helper::en2bn($payment->applicant?->application_number ?? '') }}
                        </td>

                        <td class="text-left">
                            {{ $payment->applicant?->applicant_name ?? '' }}
                        </td>

                        <td>
                            {{ $numto->bnCommaLakh($payment->fee) }}
                        </td>

                        <td>
                            {{ $numto->bnCommaLakh($payment->yearly_fee) }}
                        </td>

                        

                        <td>
                            {{ $numto->bnCommaLakh($payment->security_fee) }}
                        </td>

                        <td>
                            {{ $numto->bnCommaLakh($payment->security_fee_refund) }}
                        </td>

                        <td>
                            {{ $numto->bnCommaLakh($payment->fee + $payment->yearly_fee + $payment->security_fee - $payment->security_fee_refund) }}
                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="10">
                            কোনো তথ্য পাওয়া যায়নি।
                        </td>
                    </tr>

                @endforelse

                {{-- Grand Total --}}
                <tr class="total-row">

                    <th colspan="3">সর্বমোট</th>

                    <th>
                        {{ $numto->bnCommaLakh($totalApplicationFee) }}
                    </th>

                    <th>
                        {{ $numto->bnCommaLakh($totalYearlyFee) }}
                    </th>

                    
                    <th>
                        {{ $numto->bnCommaLakh($totalSecurityFee) }}
                    </th>

                    <th>
                        {{ $numto->bnCommaLakh($totalSecurityRefund) }}
                    </th>

                    <th>
                        {{ $numto->bnCommaLakh($grandTotal) }}
                    </th>

                </tr>

            </tbody>
    </table>


    <script>
        window.onload = function () {
            window.print();
            window.onafterprint = function () {
                window.close();
            };

        }
    </script>
    
</body>
</html>