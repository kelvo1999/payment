<?php
declare(strict_types=1);
final class Daraja {
    private function base(): string { return rtrim((string)app_config('MPESA_BASE_URL','https://sandbox.safaricom.co.ke'),'/'); }
    private function token(): string {
        $key=app_config('MPESA_CONSUMER_KEY'); $secret=app_config('MPESA_CONSUMER_SECRET');
        if (!$key || !$secret) throw new RuntimeException('Daraja consumer key/secret are not configured.');
        $r=Http::request('GET',$this->base().'/oauth/v1/generate?grant_type=client_credentials', ['Accept: application/json'],null,$key,$secret);
        if (empty($r['access_token'])) throw new RuntimeException('Daraja did not return an access token.');
        return $r['access_token'];
    }
    public function queryStk(string $checkoutRequestId): array {
        $short=(string)app_config('MPESA_SHORTCODE'); $pass=(string)app_config('MPESA_PASSKEY');
        $timestamp=date('YmdHis');
        $password=base64_encode($short.$pass.$timestamp);
        $payload=['BusinessShortCode'=>$short,'Password'=>$password,'Timestamp'=>$timestamp,'CheckoutRequestID'=>$checkoutRequestId];
        return Http::request('POST',$this->base().'/mpesa/stkpushquery/v1/query',
            ['Authorization: Bearer '.$this->token(),'Accept: application/json'],$payload);
    }
    public function stkPush(array $intent, string $phone, string $callbackUrl): array {
        $short=(string)app_config('MPESA_SHORTCODE'); $pass=(string)app_config('MPESA_PASSKEY');
        if (!$short || !$pass) throw new RuntimeException('Daraja shortcode/passkey are not configured.');
        $timestamp=date('YmdHis');
        $password=base64_encode($short.$pass.$timestamp);
        $amount=(int)ceil((float)$intent['amount_kes']);
        $payload=[
            'BusinessShortCode'=>$short, 'Password'=>$password, 'Timestamp'=>$timestamp,
            'TransactionType'=>app_config('MPESA_TRANSACTION_TYPE','CustomerPayBillOnline'),
            'Amount'=>$amount, 'PartyA'=>$phone, 'PartyB'=>$short, 'PhoneNumber'=>$phone,
            'CallBackURL'=>$callbackUrl, 'AccountReference'=>substr($intent['order_reference'],0,12),
            'TransactionDesc'=>'Payment '.$intent['public_id']
        ];
        return Http::request('POST',$this->base().'/mpesa/stkpush/v1/processrequest',
            ['Authorization: Bearer '.$this->token(),'Accept: application/json'],$payload);
    }
}
