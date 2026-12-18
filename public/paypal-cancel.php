<?php
require_once dirname(__DIR__).'/config/bootstrap.php';
$id=(string)($_GET['intent']??'');
$repo=new PaymentRepository(Database::connection());
if ($intent=$repo->find($id)) $repo->updateStatus($id,'cancelled',null,'CANCELLED','Customer cancelled PayPal checkout');
?><h2>Checkout cancelled</h2><p>No payment was confirmed. You may return to the application and try again.</p>
