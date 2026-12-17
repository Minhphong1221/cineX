<?php
/** Một nguồn định giá duy nhất cho sơ đồ ghế, checkout, hồ sơ và xác nhận. */
final class Pricing
{
    public static function tiers(PDO $db): array
    {
        $rows=$db->query("SELECT Card_ID AS id,Name AS name,Min_spending AS spending_min,Ticket_price AS ticket_price,Ticket_discount AS discount_percent,Food_discount AS food_discount,COALESCE(Subtitle,'') AS description FROM membership_cards WHERE Status=1 ORDER BY Min_spending,Sort_order,Card_ID")->fetchAll();
        foreach($rows as $i=>&$r) {
            $r['spending_max']=isset($rows[$i+1])? max((float)$r['spending_min'],(float)$rows[$i+1]['spending_min']-1):null;
        }
        unset($r);
        return $rows;
    }

    public static function membership(PDO $db,int $userId): array
    {
        $empty=['id'=>0,'name'=>'Không có ưu đãi','discount_percent'=>0,'food_discount'=>0,'ticket_price'=>null,'total_spending'=>0];
        if($userId<=0) return $empty;
        $q=$db->prepare("SELECT COALESCE(SUM(b.Total_amount),0) FROM bookings b WHERE b.User_ID=? AND b.Status='confirmed' AND EXISTS(SELECT 1 FROM payments p WHERE p.Booking_ID=b.Booking_ID AND p.Status='paid')");
        $q->execute([$userId]); $spending=(float)$q->fetchColumn();
        $r=$db->prepare("SELECT Card_ID AS id,Name AS name,Ticket_discount AS discount_percent,Food_discount AS food_discount,Ticket_price AS ticket_price FROM membership_cards WHERE Status=1 AND Min_spending<=? ORDER BY Min_spending DESC,Sort_order DESC,Card_ID DESC LIMIT 1");
        $r->execute([$spending]); $tier=$r->fetch()?:$empty;
        $tier['total_spending']=$spending;
        return $tier;
    }

    public static function catalog(PDO $db,float $adultPrice,int $userId): array
    {
        $adult=max(0,(int)round($adultPrice));
        $tier=self::membership($db,$userId);
        return [
            'adult'=>['label'=>'NGƯỜI LỚN','seat_label'=>'ĐƠN','price'=>$adult],
            'student'=>['label'=>'HSSV-U22-GV','seat_label'=>'ĐƠN','price'=>min($adult,49000)],
            'senior'=>['label'=>'NGƯỜI CAO TUỔI','seat_label'=>'ĐƠN','price'=>min($adult,55000)],
            'member'=>['label'=>'GIÁ VÉ THÀNH VIÊN','seat_label'=>'ĐƠN','price'=>$tier['ticket_price']===null?$adult:min($adult,(int)round($tier['ticket_price']))],
            'couple'=>['label'=>'NGƯỜI LỚN','seat_label'=>'ĐÔI','price'=>2*$adult+10000],
        ];
    }

    public static function quote(PDO $db,array $pending,string $code,int $userId,bool $lock=false): array
    {
        $ticket=max(0,(int)round($pending['ticket_subtotal']));
        $food=max(0,(int)round($pending['food_subtotal']));
        $subtotal=$ticket+$food;
        $tier=self::membership($db,$userId);
        $discount=(int)round($ticket*max(0,min(100,(int)$tier['discount_percent']))/100+$food*max(0,min(100,(int)$tier['food_discount']))/100);
        $voucherId=null;
        if($code!=='') {
            $q=$db->prepare("SELECT Voucher_ID,Discount_type,Discount_value,Min_order,Max_discount FROM vouchers WHERE UPPER(Code)=? AND Status=1 AND Start_date<=NOW() AND End_date>=NOW() AND (Usage_limit IS NULL OR Used_count<Usage_limit) LIMIT 1".($lock?' FOR UPDATE':''));
            $q->execute([strtoupper(trim($code))]); $v=$q->fetch();
            if(!$v || $subtotal<(float)$v['Min_order'] || !in_array($v['Discount_type'],['fixed','percent'],true)) throw new RuntimeException('Mã không hợp lệ, hết lượt/hạn hoặc chưa đủ giá trị đơn tối thiểu.');
            $voucherId=(int)$v['Voucher_ID'];
            $discount=$v['Discount_type']==='fixed'?(int)round($v['Discount_value']):(int)round($subtotal*(float)$v['Discount_value']/100);
            if($v['Max_discount']!==null) $discount=min($discount,(int)$v['Max_discount']);
        }
        $discount=max(0,min($subtotal,$discount));
        return ['voucher_id'=>$voucherId,'discount'=>$discount,'total'=>$subtotal-$discount,'subtotal'=>$subtotal];
    }
    public static function defaultAdult(string $cinemaName): int
    {
        return str_contains(mb_strtolower($cinemaName,'UTF-8'),'hà nội')?49000:75000;
    }
}
