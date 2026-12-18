<?php
require_once dirname(__DIR__).'/config/bootstrap.php';
$csrf=csrf_token();
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Secure Checkout</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>body{background:#f4f6f9}.checkout{max-width:540px;margin:6vh auto}.card{border:0;box-shadow:0 10px 35px #172b4d12}</style></head>
<body><main class="checkout container"><div class="card p-4"><h3>Payment checkout</h3><p class="text-secondary">Demo integration screen. Connect your application's authenticated order lookup before production.</p>
<div class="alert alert-warning small">KES is the account ledger currency. PayPal checkout uses the configured USD conversion rate.</div>
<form id="payForm"><input type="hidden" id="csrf" value="<?=htmlspecialchars($csrf,ENT_QUOTES)?>">
<div class="mb-3"><label class="form-label">Order reference</label><input class="form-control" id="order_reference" required maxlength="100" placeholder="e.g. INV-10023"></div>
<div class="mb-3"><label class="form-label">Amount (KES)</label><input class="form-control" id="amount" type="number" min="1" step="1" required></div>
<div class="mb-3"><label class="form-label">Customer email (optional)</label><input class="form-control" id="email" type="email"></div>
<div class="mb-3"><label class="form-label">M-Pesa phone (2547XXXXXXXX)</label><input class="form-control" id="phone" placeholder="2547XXXXXXXX"></div>
<div class="d-grid gap-2"><button class="btn btn-success" type="button" id="mpesa">Pay with M-Pesa</button><button class="btn btn-primary" type="button" id="paypal">Pay with PayPal</button></div>
</form><div id="message" class="mt-3 small" aria-live="polite"></div></div></main>
<script>
const csrf=document.getElementById('csrf').value, msg=document.getElementById('message');
async function start(method){
 msg.textContent='Starting checkout…';
 const body={method,order_reference:document.getElementById('order_reference').value.trim(),
 amount_kes:document.getElementById('amount').value,email:document.getElementById('email').value.trim(),
 phone:document.getElementById('phone').value.trim()};
 try{
  const r=await fetch('api/create-payment.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},body:JSON.stringify(body)});
  const d=await r.json(); if(!r.ok) throw new Error(d.error||'Could not start payment.');
  if(method==='paypal') location.href=d.approval_url;
  else msg.textContent=d.message||'STK Push sent. Complete the prompt on your phone, then refresh payment status.';
 }catch(e){msg.textContent=e.message;}
}
document.getElementById('mpesa').onclick=()=>start('mpesa');
document.getElementById('paypal').onclick=()=>start('paypal');
</script></body></html>
