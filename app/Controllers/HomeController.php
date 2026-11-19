<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Services\CatalogService;

class HomeController extends Controller
{
    public function index(): void
    {
        $catalog = new CatalogService();

        $this->view('home/index', [
            'title'       => 'Tiệm Ăn Vặt Ngon Nhất Thế Giới',
            'bestSellers' => $catalog->bestSellers(8),
        ]);
    }
}
