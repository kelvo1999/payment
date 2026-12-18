<?php
require_once dirname(__DIR__,2).'/config/bootstrap.php';
require_csrf();
try {
    $d=json_input();
    $method=$d['method']??'';
    if (!in_array($method,['mpesa','paypal'],true)) Http::json(['error'=>'Choose a valid payment method.'],422);
    $ref=trim((string)($d['order_reference']??''));
    $amount=filter_var($d['amount_kes']??null,FILTER_VALIDATE_FLOAT);
    if ($ref==='' || strlen($ref)>100 || $amount===false || $amount<=0 || $amount>1000000) Http::json(['error'=>'Valid order reference and amount are required.'],422);
    if ($method==='mpesa' && abs($amount-round($amount))>0.00001) Http::json(['error'=>'M-Pesa STK Push amounts must be whole KES.'],422);
    // IMPORTANT: Replace this demo input with a trusted lookup of the order amount in your existing application.
    // Never accept amount_kes from the browser in production.
    $phone=null;
    if ($method==='mpesa') {
        $phone=preg_replace('/\D/','',(string)($d['phone']??''));
        if (preg_match('/^0[17]\d{8}$/',$phone)) $phone='254'.substr($phone,1);
        if (!preg_match('/^254[17]\d{8}$/',$phone)) Http::json(['error'=>'Enter a valid Kenyan mobile number, e.g. 2547XXXXXXXX.'],422);
    }
    $email=filter_var((string)($d['email']??''),FILTER_VALIDATE_EMAIL) ?: null;
    $providerAmount=null; $currency=null; $rate=null;
    if ($method==='paypal') {
        $rate=(float)app_config('KES_PER_USD','0');
        if ($rate<=0) Http::json(['error'=>'Set a valid KES_PER_USD exchange rate in .env.'],500);
        $providerAmount=round($amount/$rate,2); $currency=app_config('PAYPAL_CURRENCY','USD');
        if ($providerAmount<0.01) Http::json(['error'=>'Amount is too small for PayPal after conversion.'],422);
    }
    $repo=new PaymentRepository(Database::connection());
    $intent=$repo->create(['order_reference'=>$ref,'customer_email'=>$email,'phone_number'=>$phone,'amount_kes'=>$amount,
        'provider_amount'=>$providerAmount,'provider_currency'=>$currency,'exchange_rate'=>$rate,'method'=>$method]);
    if ($method==='mpesa') {
        $callback=rtrim((string)app_config('APP_URL'),'/').'/../callbacks/mpesa.php';
        $result=(new Daraja())->stkPush($intent,$phone,$callback);
        $checkout=$result['CheckoutRequestID']??null;
        if (!$checkout) throw new RuntimeException($result['errorMessage']??'Daraja did not return CheckoutRequestID.');
        $repo->setProviderData($intent['public_id'],$checkout);
        Http::json(['success'=>true,'payment_id'=>$intent['public_id'],'message'=>'STK Push request submitted. Check your phone.']);
    }
    $base=rtrim((string)app_config('APP_URL'),'/');
    $result=(new PayPal())->createOrder($intent,$base.'/paypal-return.php?intent='.$intent['public_id'],$base.'/paypal-cancel.php?intent='.$intent['public_id']);
    $approval=null;
    foreach (($result['links']??[]) as $link) if (($link['rel']??'')==='approve') $approval=$link['href'];
    if (!$approval || empty($result['id'])) throw new RuntimeException('PayPal approval link was not returned.');
    $repo->setProviderData($intent['public_id'],$result['id']);
    Http::json(['success'=>true,'payment_id'=>$intent['public_id'],'approval_url'=>$approval]);
} catch (Throwable $e) {
    error_log('[create-payment] '.$e->getMessage());
    Http::json(['error'=>app_config('APP_ENV')==='local'?$e->getMessage():'Unable to start payment. Check server logs.'],500);
}
