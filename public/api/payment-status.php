<?php
require_once dirname(__DIR__,2).'/config/bootstrap.php';
$id=(string)($_GET['id']??'');
if (!preg_match('/^[a-f0-9-]{36}$/i',$id)) Http::json(['error'=>'Invalid payment ID'],422);
$intent=(new PaymentRepository(Database::connection()))->find($id);
if (!$intent) Http::json(['error'=>'Payment not found'],404);
// In a real application, also verify the signed-in customer owns this order/payment.
Http::json(['payment_id'=>$id,'status'=>$intent['status'],'method'=>$intent['method'],'amount_kes'=>$intent['amount_kes'],'paid_at'=>$intent['paid_at']]);
