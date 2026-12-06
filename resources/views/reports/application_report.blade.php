
@php
    use App\Helpers\Helper;
    use Rakibhstu\Banglanumber\NumberToBangla;
    $numto = new NumberToBangla();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>আবেদন রিপোর্ট</title>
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
            top: 100px;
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
        <img src="{{ asset('images/logo.png') }}" alt="" class="logo">
        <div class="title">
            <h2>ঢাকা ক্যান্টনমেন্ট বোর্ড</h2>
            <p> আবেদন রিপোর্ট</p>
            @if ($year)
            <p style="text-decoration: underline;">{{ 'বছরঃ ' . Helper::en2bn($year) . 'ইং'}}</p>
                
            @endif
            @if ($area)
                <p style="text-decoration: underline;">এরিয়াঃ {{ $area }}</p>
            @endif
            @if ($category)
                <p style="text-decoration: underline;">ক্যাটাগরিঃ {{ $category }}</p>
            @endif
            @if ($application_status)
                <p style="text-decoration: underline;">স্ট্যাটাসঃ {{ $application_status }}</p>
            @endif
        </div>
         <div class="summary-box">
        <table>
            <tr>
                <td>সর্বমোট আবেদন:  </td>
                <td>{{ $numto->bnCommaLakh($applicants->count()) }} টি</td>
            </tr>
        </table>
    </div>

    </div>
   
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>আবেদনকারীর নাম</th>
                    <th>এলাকা</th>
                    <th>ক্যাটাগরি</th>
                    <th>আবেদনের তারিখ</th>
                    <th>স্ট্যাটাস</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($applicants as $key => $applicant)
                    <tr>
                        <td>{{ Helper::en2bn($key + 1) }}</td>
                        <td>{{ $applicant->applicant_name }}</td>
                        <td>{{ 'রুট-' .  Helper::en2bn($applicant->area_id) }}</td>
                        <td>{{ $applicant->category->category_name }}</td>
                        
                        <td>{{ Helper::en2bn(date('d-m-Y', strtotime($applicant->applicaton_date))) }}</td>
                        <td>{{$applicant->status }}</td>
                    </tr>
                @endforeach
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