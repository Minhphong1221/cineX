<?php
/**
 * User Model - Schema mới (users, roles, bookings)
 */
class User extends Model
{
    public static function resolveTier(float $spending): array
    {
        if ($spending >= 10000000) {
            return ['id' => 3, 'name' => 'C-Diamond', 'discount_percent' => 15];
        }
        if ($spending >= 2000000) {
            return ['id' => 2, 'name' => 'C-VIP', 'discount_percent' => 10];
        }
        return ['id' => 1, 'name' => 'C-Friend', 'discount_percent' => 5];
    }

    public function findByEmail(string $email): ?array
    {
        if (!$this->db) {
            return null;
        }
        $sql = "SELECT u.User_ID AS id, u.Role_ID AS role_id, u.Full_name AS full_name,
                       u.Email AS email, u.Password AS password, u.Phone AS phone,
                       u.Avatar AS avatar, u.Created_at AS created_at,
                       r.Name AS role, 'active' AS status,
                       COALESCE((SELECT SUM(b.Total_amount) FROM bookings b WHERE b.User_ID = u.User_ID AND b.Status != 'cancelled'), 0) AS total_spending
                FROM users u
                INNER JOIN roles r ON u.Role_ID = r.Role_ID
                WHERE u.Email = :email
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $tier = self::resolveTier((float)$row['total_spending']);
        $row['tier_id'] = $tier['id'];
        $row['tier_name'] = $tier['name'];
        $row['discount_percent'] = $tier['discount_percent'];
        return $row;
    }

    public function findById(int $id): ?array
    {
        if (!$this->db) {
            return null;
        }
        $sql = "SELECT u.User_ID AS id, u.Role_ID AS role_id, u.Full_name AS full_name,
                       u.Email AS email, u.Password AS password, u.Phone AS phone,
                       u.Avatar AS avatar, u.Created_at AS created_at,
                       r.Name AS role, 'active' AS status,
                       COALESCE((SELECT SUM(b.Total_amount) FROM bookings b WHERE b.User_ID = u.User_ID AND b.Status != 'cancelled'), 0) AS total_spending
                FROM users u
                INNER JOIN roles r ON u.Role_ID = r.Role_ID
                WHERE u.User_ID = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $tier = self::resolveTier((float)$row['total_spending']);
        $row['tier_id'] = $tier['id'];
        $row['tier_name'] = $tier['name'];
        $row['discount_percent'] = $tier['discount_percent'];
        return $row;
    }

    public function create(array $data): int|false
    {
        if (!$this->db) {
            return false;
        }

        // Role_ID = 3 (customer)
        $roleStmt = $this->db->query("SELECT Role_ID FROM roles WHERE Name = 'customer' LIMIT 1");
        $roleId = (int)($roleStmt->fetchColumn() ?: 3);

        $sql = "INSERT INTO users (Role_ID, Full_name, Email, Password, Phone)
                VALUES (:role_id, :full_name, :email, :password, :phone)";
        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            'role_id'   => $roleId,
            'full_name' => $data['full_name'],
            'email'     => $data['email'],
            'password'  => password_hash($data['password'], PASSWORD_DEFAULT),
            'phone'     => $data['phone'] ?: null,
        ]);

        if (!$ok) {
            return false;
        }

        $newUserId = (int)$this->db->lastInsertId();
        if (!empty($data['favorite_cinema'])) {
            $ucStmt = $this->db->prepare("INSERT IGNORE INTO user_cinemas (User_ID, Cinema_ID) VALUES (?, ?)");
            $ucStmt->execute([$newUserId, (int)$data['favorite_cinema']]);
        }
        return $newUserId;
    }

    public function updateProfile(int $id, array $data): bool
    {
        if (!$this->db) {
            return false;
        }
        $sql = "UPDATE users SET Full_name = :full_name, Phone = :phone WHERE User_ID = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'full_name' => $data['full_name'],
            'phone'     => $data['phone'] ?: null,
            'id'        => $id,
        ]);
    }

    public function updatePassword(int $id, string $newPassword): bool
    {
        if (!$this->db) {
            return false;
        }
        $sql = "UPDATE users SET Password = :password WHERE User_ID = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
            'id'       => $id,
        ]);
    }
}
