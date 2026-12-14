<?php
final class HomeController
{
    public function index(): void
    {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $catalog = Car::homepageCatalog($page);
        $banners = db()->query('SELECT * FROM banners WHERE is_active=1 ORDER BY sort_order ASC,id ASC')->fetchAll();

        render('home', [
            'cars' => $catalog['featured'],
            'totalCars' => $catalog['total'],
            'currentPage' => $catalog['currentPage'],
            'banners' => $banners,
            'categories' => $catalog['categories'],
            'brands' => $catalog['brands'],
            'navCarEnergies' => $catalog['energies'],
            'isHomePage' => true,
        ]);
    }
}
