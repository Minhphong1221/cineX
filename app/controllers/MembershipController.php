<?php
/**
 * MembershipController - Trang Chương trình Thành viên (C'Member: C'Friend & C'VIP)
 */
class MembershipController extends Controller
{
    public function index(): void
    {
        $db = Database::getConnection();
        $cinemaModel = $this->model('Cinema');
        $cards = [];

        if ($db) {
            try {
                $cards = $db->query(
                    "SELECT Card_ID AS id, Tier_code AS tier_code, Name AS name, Subtitle AS subtitle,
                            Ticket_price AS ticket_price, Food_discount AS food_discount,
                            Ticket_discount AS ticket_discount, Min_points AS min_points, Min_spending AS min_spending,
                            Condition_text AS condition_text, Benefits AS benefits,
                            Card_image AS card_image, Status AS status, Sort_order AS sort_order
                     FROM membership_cards
                     WHERE Status = 1
                     ORDER BY Sort_order ASC, Card_ID ASC"
                )->fetchAll();
            } catch (Throwable $e) {
                $cards = [];
            }
        }

        $this->view('membership/index', [
            'pageTitle' => 'Chương trình thành viên - CineX Cinema',
            'cards'     => $cards,
            'cinemas'   => $cinemaModel->getAll(),
            'flash'     => $this->getFlash(),
        ]);
    }
}
