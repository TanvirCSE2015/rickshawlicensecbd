<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="icon" href="{{ asset('images/favicon.png') }}" type="image/png">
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

    @yield('title')

    <!-- <link rel="stylesheet" href="{{ asset('css/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bootstrap/bootstrap-datepicker.css') }}"> -->
   
</head>   
<body onload="printReport()">
    
    
        @yield('main_content')
    
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r" crossorigin="anonymous"></script>
     <script>
    function printReport() {
         window.print();
            window.onafterprint = function () {
                window.close();
            };
    }
 </script>
    
    
</body>
</html>