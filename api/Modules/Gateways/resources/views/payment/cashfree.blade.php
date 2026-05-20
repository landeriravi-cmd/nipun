<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ _lang('Cashfree Payment') }}</title>
    <link rel="stylesheet" href="{{ asset('public/backend/plugins/bootstrap/css/bootstrap.min.css') }}">
    <style>
        body { background-color: #f8f9fa; }
        .payment-container { max-width: 500px; margin: 100px auto; padding: 30px; background: #fff; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1); text-align: center; }
        .btn-pay { background-color: #111; color: #fff; border: none; padding: 12px 30px; border-radius: 5px; font-weight: 600; transition: 0.3s; width: 100%; }
        .btn-pay:hover { background-color: #333; color: #fff; }
        .loader { border: 4px solid #f3f3f3; border-top: 4px solid #111; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; margin: 20px auto; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <div class="payment-container">
        <img src="https://www.cashfree.com/wp-content/uploads/2021/04/Logo-1.png" alt="Cashfree" style="max-height: 40px; margin-bottom: 20px;">
        <h4>{{ _lang('Finalizing Payment') }}</h4>
        <p class="text-muted">{{ _lang('Please wait while we redirect you to the secure payment page.') }}</p>
        <div class="loader"></div>
        
        <form action="{{ $payment_url }}" method="GET" id="cashfree-form"></form>

        <script>
            window.onload = function() {
                document.getElementById('cashfree-form').submit();
            };
        </script>
    </div>
</body>
</html>
