<?php
declare(strict_types=1);
final class PaymentRepository {
    public function __construct(private PDO $db) {}
    public function create(array $d): array {
        $sql = 'INSERT INTO payment_intents
          (public_id,order_reference,customer_reference,customer_email,phone_number,amount_kes,payment_currency,provider_amount,provider_currency,exchange_rate,method,status)
          VALUES (:public_id,:order_reference,:customer_reference,:customer_email,:phone_number,:amount_kes,"KES",:provider_amount,:provider_currency,:exchange_rate,:method,"created")';
        $id = self::uuid();
        $s = $this->db->prepare($sql);
        $s->execute([
            ':public_id'=>$id, ':order_reference'=>$d['order_reference'],
            ':customer_reference'=>$d['customer_reference'] ?? null, ':customer_email'=>$d['customer_email'] ?? null,
            ':phone_number'=>$d['phone_number'] ?? null, ':amount_kes'=>$d['amount_kes'],
            ':provider_amount'=>$d['provider_amount'] ?? null, ':provider_currency'=>$d['provider_currency'] ?? null,
            ':exchange_rate'=>$d['exchange_rate'] ?? null, ':method'=>$d['method']
        ]);
        return $this->find($id);
    }
    public function find(string $publicId): ?array {
        $s=$this->db->prepare('SELECT * FROM payment_intents WHERE public_id=? LIMIT 1'); $s->execute([$publicId]); return $s->fetch() ?: null;
    }
    public function findByCheckout(string $checkout): ?array {
        $s=$this->db->prepare('SELECT * FROM payment_intents WHERE provider_checkout_id=? LIMIT 1'); $s->execute([$checkout]); return $s->fetch() ?: null;
    }
    public function setProviderData(string $id, string $checkout, string $status='pending'): void {
        $s=$this->db->prepare('UPDATE payment_intents SET provider_checkout_id=?,status=? WHERE public_id=? AND status IN ("created","pending")');
        $s->execute([$checkout,$status,$id]);
    }
    public function updateStatus(string $id, string $status, ?string $providerRef=null, ?string $code=null, ?string $description=null, ?array $payload=null): void {
        $allowed=['pending','paid','failed','cancelled','review'];
        if (!in_array($status,$allowed,true)) throw new InvalidArgumentException('Invalid payment status');
        $s=$this->db->prepare('UPDATE payment_intents SET status=?,provider_reference=COALESCE(?,provider_reference),result_code=?,result_description=?,raw_callback=?,paid_at=IF(?="paid",NOW(),paid_at) WHERE public_id=? AND status <> "paid"');
        $s->execute([$status,$providerRef,$code,$description,$payload ? json_encode($payload) : null,$status,$id]);
    }
    public function addEvent(?int $intentId,string $provider,string $eventKey,string $type,array $payload): bool {
        try {
            $s=$this->db->prepare('INSERT INTO payment_events (intent_id,provider,event_key,event_type,payload) VALUES (?,?,?,?,?)');
            $s->execute([$intentId,$provider,$eventKey,$type,json_encode($payload)]); return true;
        } catch (PDOException $e) {
            if ((string)$e->getCode()==='23000') return false;
            throw $e;
        }
    }
    public static function uuid(): string {
        $b=random_bytes(16); $b[6]=chr((ord($b[6])&0x0f)|0x40); $b[8]=chr((ord($b[8])&0x3f)|0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($b),4));
    }
}
