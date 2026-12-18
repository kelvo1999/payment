<?php
declare(strict_types=1);
final class PayPal {
    private function base(): string { return rtrim((string)app_config('PAYPAL_BASE_URL','https://api-m.sandbox.paypal.com'),'/'); }
    private function token(): string {
        $id=app_config('PAYPAL_CLIENT_ID'); $secret=app_config('PAYPAL_CLIENT_SECRET');
        if (!$id || !$secret) throw new RuntimeException('PayPal client ID/secret are not configured.');
        $r=Http::request('POST',$this->base().'/v1/oauth2/token',['Accept: application/json','Accept-Language: en_US','Content-Type: application/x-www-form-urlencoded'],null,$id,$secret);
        // OAuth token endpoint requires form data, handled below with a dedicated cURL request.
        return (string)($r['access_token'] ?? '');
    }
    private function accessToken(): string {
        $id=app_config('PAYPAL_CLIENT_ID'); $secret=app_config('PAYPAL_CLIENT_SECRET');
        if (!$id || !$secret) throw new RuntimeException('PayPal client ID/secret are not configured.');
        $ch=curl_init($this->base().'/v1/oauth2/token');
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_USERPWD=>$id.':'.$secret,
            CURLOPT_HTTPHEADER=>['Accept: application/json','Accept-Language: en_US','Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_POSTFIELDS=>'grant_type=client_credentials',CURLOPT_CONNECTTIMEOUT=>15,CURLOPT_TIMEOUT=>30,
            CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        $raw=curl_exec($ch); $status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $err=curl_error($ch); curl_close($ch);
        $data=json_decode((string)$raw,true);
        if ($raw===false || $status<200 || $status>=300 || empty($data['access_token'])) throw new RuntimeException('PayPal OAuth failed: '.($err ?: ($data['error_description'] ?? 'HTTP '.$status)));
        return $data['access_token'];
    }
    public function createOrder(array $intent, string $returnUrl, string $cancelUrl): array {
        $currency=(string)app_config('PAYPAL_CURRENCY','USD');
        if (!in_array($currency,['USD','EUR','GBP','AUD','CAD'],true)) throw new RuntimeException('Unsupported configured PayPal currency.');
        $body=['intent'=>'CAPTURE','purchase_units'=>[[
            'reference_id'=>$intent['public_id'],
            'custom_id'=>$intent['public_id'],
            'invoice_id'=>substr('INV-'.$intent['public_id'],0,127),
            'amount'=>['currency_code'=>$currency,'value'=>number_format((float)$intent['provider_amount'],2,'.','')]
        ]],'application_context'=>['return_url'=>$returnUrl,'cancel_url'=>$cancelUrl,'user_action'=>'PAY_NOW']];
        return Http::request('POST',$this->base().'/v2/checkout/orders',
            ['Authorization: Bearer '.$this->accessToken(),'PayPal-Request-Id'=>$intent['public_id'],'Prefer: return=representation'],$body);
    }
    public function capture(string $orderId): array {
        if (!preg_match('/^[A-Z0-9-]{5,80}$/i',$orderId)) throw new InvalidArgumentException('Invalid PayPal order ID.');
        return Http::request('POST',$this->base().'/v2/checkout/orders/'.rawurlencode($orderId).'/capture',
            ['Authorization: Bearer '.$this->accessToken(),'Prefer: return=representation'],[]);
    }
}
