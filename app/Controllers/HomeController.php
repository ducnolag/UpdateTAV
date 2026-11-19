<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Product;

class HomeController extends Controller
{
    public function index(): void
    {
        $this->view('home/index', [
            'title'       => 'Tiệm Ăn Vặt Ngon Nhất Thế Giới',
            'bestSellers' => Product::bestSellers(8),
        ]);
    }
}
