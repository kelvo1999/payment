<?php
require_once dirname(__DIR__).'/config/bootstrap.php';
header('Content-Type: application/json');
try {
    $payload=json_decode(file_get_contents('php://input'),true);
    if (!is_array($payload)) { http_response_code(400); echo json_encode(['Result'=>'Invalid JSON']); exit; }
    $callback=$payload['Body']['stkCallback']??null;
    if (!is_array($callback)) { http_response_code(400); echo json_encode(['Result'=>'Invalid callback']); exit; }
    $checkout=(string)($callback['CheckoutRequestID']??'');
    $repo=new PaymentRepository(Database::connection());
    $intent=$repo->findByCheckout($checkout);
    if (!$intent) { http_response_code(200); echo json_encode(['Result'=>'Accepted']); exit; }
    $resultCode=(string)($callback['ResultCode']??'');
    $eventKey=$checkout.':'.$resultCode;
    if (!$repo->addEvent((int)$intent['id'],'mpesa',$eventKey,'stk_callback',$payload)) {
        echo json_encode(['Result'=>'Duplicate accepted']); exit;
    }
    if ($resultCode==='0') {
        $items=$callback['CallbackMetadata']['Item']??[];
        $meta=[]; foreach ($items as $item) if (isset($item['Name'])) $meta[$item['Name']]=$item['Value']??null;
        $paidAmount=(float)($meta['Amount']??0);
        $receipt=(string)($meta['MpesaReceiptNumber']??'');
        $phone=(string)($meta['PhoneNumber']??'');
        // Require amount match and a receipt. The phone can be formatted differently by the provider.
        if (abs($paidAmount-(float)$intent['amount_kes'])>0.01 || $receipt==='') {
            $repo->updateStatus($intent['public_id'],'review',$receipt,$resultCode,'Amount/receipt mismatch; manual reconciliation required.',$payload);
        } else {
            // Callback payloads alone are not treated as sufficient proof. Confirm with Daraja STK Query.
            $query=(new Daraja())->queryStk($checkout);
            $queryOk=(string)($query['ResultCode']??'')==='0';
            if ($queryOk) {
                $repo->updateStatus($intent['public_id'],'paid',$receipt,$resultCode,'Payment confirmed by STK Query',$payload);
            } else {
                $repo->updateStatus($intent['public_id'],'review',$receipt,$resultCode,'Callback received; STK Query did not confirm success.',$payload);
            }
        }
    } else {
        $repo->updateStatus($intent['public_id'],'failed',null,$resultCode,(string)($callback['ResultDesc']??'Payment failed'),$payload);
    }
    echo json_encode(['Result'=>'Accepted']);
} catch (Throwable $e) {
    error_log('[mpesa-callback] '.$e->getMessage());
    http_response_code(200);
    echo json_encode(['Result'=>'Received']);
}
