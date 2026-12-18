<?php
require_once dirname(__DIR__).'/config/bootstrap.php';
$intentId=(string)($_GET['intent']??''); $paypalOrder=(string)($_GET['token']??'');
$repo=new PaymentRepository(Database::connection()); $intent=$repo->find($intentId);
if (!$intent || $intent['method']!=='paypal' || !$paypalOrder || !hash_equals((string)$intent['provider_checkout_id'],$paypalOrder)) {
    http_response_code(400); exit('Invalid PayPal return.');
}
try {
    $capture=(new PayPal())->capture($paypalOrder);
    $status=$capture['status']??'';
    $captureInfo=$capture['purchase_units'][0]['payments']['captures'][0]??[];
    $captureStatus=$captureInfo['status']??'';
    $amount=$captureInfo['amount']??[];
    $correctAmount=abs((float)($amount['value']??0)-(float)$intent['provider_amount'])<0.01;
    $correctCurrency=($amount['currency_code']??'')===$intent['provider_currency'];
    $captureId=(string)($captureInfo['id']??'');
    if ($status==='COMPLETED' && $captureStatus==='COMPLETED' && $correctAmount && $correctCurrency && $captureId!=='') {
        $repo->updateStatus($intentId,'paid',$captureId,'COMPLETED','PayPal capture completed',$capture);
        $repo->addEvent((int)$intent['id'],'paypal',$captureId,'capture_completed',$capture);
        echo '<h2>Payment successful</h2><p>Your payment has been confirmed.</p>';
    } else {
        $repo->updateStatus($intentId,'review',$captureId,$status,'PayPal capture requires reconciliation.',$capture);
        echo '<h2>Payment received for review</h2><p>We could not automatically reconcile this payment. Contact support.</p>';
    }
} catch (Throwable $e) {
    error_log('[paypal-return] '.$e->getMessage());
    http_response_code(500); echo 'Payment capture could not be confirmed. Please contact support; do not pay again until checked.';
}
