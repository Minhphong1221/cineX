<?php
/**
 * Cinema Model - Cụm rạp & Khuyến mãi (Schema mới: cinemas, vouchers)
 */
class Cinema extends Model
{
    public function getAll(): array
    {
        if (!$this->db) {
            return [
                ['id' => 1, 'name' => 'CineX Parkcity Hà Nội', 'address' => 'Tầng 3, TTTM The LINC, Khu đô thị ParkCity Hanoi, 165 Lê Trọng Tấn, Q. Hà Đông, Hà Nội'],
            ];
        }
        return $this->db->query(
            "SELECT Cinema_ID AS id, Name AS name, Address AS address, Phone AS phone, Status AS status
             FROM cinemas WHERE Status = 1 ORDER BY Cinema_ID ASC LIMIT 1"
        )->fetchAll();
    }

    public function getPromotions(int $limit = 12): array
    {
        if (!$this->db) {
            return [];
        }
        $stmt = $this->db->prepare(
            "SELECT Voucher_ID AS id, Code AS code, COALESCE(Title, Code) AS title,
                    Discount_value AS discount_percent, Discount_type AS discount_type,
                    DATE(Start_date) AS start_date, DATE(End_date) AS end_date,
                    Description AS description, Image AS image, Conditions AS conditions, Notes AS notes,
                    CASE WHEN Status = 1 THEN 'active' ELSE 'inactive' END AS status,
                    'ĐẶT VÉ NGAY' AS cta, Usage_limit AS usage_limit, Used_count AS usage_used
             FROM vouchers
             WHERE Status = 1
             ORDER BY Voucher_ID DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
