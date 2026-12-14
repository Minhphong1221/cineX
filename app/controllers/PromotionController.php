<?php
/**
 * PromotionController - Trang Khuyến mãi & Ưu đãi Cinestar Style
 */
class PromotionController extends Controller
{
    public function index(): void
    {
        $cinemaModel = $this->model('Cinema');
        $promotions = $cinemaModel->getPromotions(50);

        $this->view('promotions/index', [
            'pageTitle'  => 'Khuyến mãi & Ưu đãi - CineX Cinema',
            'promotions' => $promotions,
            'cinemas'    => $cinemaModel->getAll(),
            'flash'      => $this->getFlash(),
        ]);
    }
}
