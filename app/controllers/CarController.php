<?php
final class CarController
{
    private function filters(): array
    {
        return [
            'fuel_type' => trim((string)($_GET['fuel_type'] ?? '')),
            'min_price' => trim((string)($_GET['min_price'] ?? '')),
            'max_price' => trim((string)($_GET['max_price'] ?? '')),
            'availability' => trim((string)($_GET['availability'] ?? '')),
            'sort' => trim((string)($_GET['sort'] ?? 'featured')),
        ];
    }

    public function index(): void
    {
        $q = trim((string)($_GET['q'] ?? ''));
        $brand = trim((string)($_GET['brand'] ?? ''));
        $body = trim((string)($_GET['body_type'] ?? ''));
        $filters = $this->filters();
        $allCars = Car::all($q, $brand, $body, $filters);
        $total = count($allCars);
        $page = max(1, (int)($_GET['page'] ?? 1));
        $pages = max(1, (int)ceil($total / 12));
        $page = min($page, $pages);
        render('cars/index', [
            'cars' => array_slice($allCars, ($page - 1) * 12, 12), 'totalCars' => $total,
            'currentPage' => $page, 'totalPages' => $pages, 'paginationPath' => 'cars',
            'paginationParams' => array_filter($_GET, static fn($key) => $key !== 'page', ARRAY_FILTER_USE_KEY),
            'categories' => Car::categories(), 'brands' => Car::brands(),
            'fuelTypes' => Car::fuelTypes(), 'selectedBrand' => $brand,
            'selectedBody' => $body, 'search' => $q, 'filters' => $filters,
        ]);
    }

    public function search(): void
    {
        $q = trim((string)($_GET['q'] ?? ''));
        $brand = trim((string)($_GET['brand'] ?? ''));
        $body = trim((string)($_GET['body_type'] ?? ''));
        $allCars = Car::all($q, $brand, $body, $this->filters());
        $fuzzy = false;
        if (!$allCars && $q !== '') {
            $allCars = $this->fuzzyMatches(Car::all('', $brand, $body, $this->filters()), $q);
            $fuzzy = (bool)$allCars;
        }
        $total = count($allCars);
        $cars = array_slice($allCars, 0, 12);
        ob_start();
        if ($fuzzy) { ?><p class="live-search-hint" role="status">Chưa khớp chính xác với “<?= e($q) ?>”. Đây là những mẫu xe gần nhất:</p><?php }
        if ($cars) { ?><div class="row car-grid"><?php foreach ($cars as $car) { ?><div class="col-6 col-lg-4" data-reveal data-scroll-zoom><?php require ROOT . '/app/views/cars/card.php'; ?></div><?php } ?></div><?php }
        else { ?><div class="empty-state"><h2>Chưa tìm thấy mẫu xe phù hợp</h2><p>Thử đổi từ khóa hoặc điều chỉnh bộ lọc.</p><a class="btn btn-primary" href="<?= e(url('cars')) ?>">Xem tất cả xe</a></div><?php }
        $html = ob_get_clean();
        header('Content-Type: application/json; charset=utf-8');
        $params = array_filter($_GET, static fn($key) => $key !== 'page', ARRAY_FILTER_USE_KEY);
        echo json_encode(['count' => $total, 'label' => $fuzzy ? 'Gợi ý gần đúng' : $total . ' lựa chọn', 'html' => $html, 'pagination' => $fuzzy ? '' : pagination_html('cars', $total, 1, $params)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function fuzzyMatches(array $items, string $query): array
    {
        $normalize = static function (string $value): string {
            $value = function_exists('iconv') ? (iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value) : $value;
            return strtolower(trim(preg_replace('/[^a-z0-9]+/i', ' ', $value)));
        };
        $queryWords = array_values(array_filter(explode(' ', $normalize($query)), static fn($word) => strlen($word) >= 3));
        if (!$queryWords) return [];
        $ranked = [];
        foreach ($items as $item) {
            $identity = $normalize(implode(' ', [$item['brand'] ?? '', $item['name'] ?? '', $item['model'] ?? '', $item['trim_name'] ?? '']));
            $targetWords = explode(' ', $identity);
            $scores = [];
            foreach ($queryWords as $word) {
                $best = 0.0;
                foreach ($targetWords as $target) {
                    if ($target === '') continue;
                    if (str_contains($target, $word) || str_contains($word, $target)) { $best = max($best, 0.88); continue; }
                    $distance = levenshtein($word, $target);
                    $best = max($best, 1 - $distance / max(strlen($word), strlen($target)));
                }
                $scores[] = $best;
            }
            $score = array_sum($scores) / count($scores);
            if ($score >= 0.58) $ranked[] = ['score' => $score, 'item' => $item];
        }
        usort($ranked, static fn($a, $b) => $b['score'] <=> $a['score']);
        return array_column(array_slice($ranked, 0, 6), 'item');
    }

    public function category(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $allCars = Car::byCategory($id);$total=count($allCars);$page=max(1,(int)($_GET['page']??1));$pages=max(1,(int)ceil($total/12));$page=min($page,$pages);
        render('cars/index', ['cars' => array_slice($allCars,($page-1)*12,12),'totalCars'=>$total,'currentPage'=>$page,'totalPages'=>$pages,'paginationPath'=>'cars/category','paginationParams'=>['id'=>$id], 'categories' => Car::categories(), 'brands' => Car::brands(), 'fuelTypes' => Car::fuelTypes(), 'selectedCategory' => $id, 'selectedBody' => '', 'selectedBrand' => '', 'search' => '', 'filters' => $this->filters()]);
    }

    public function reference(): void
    {
        $allCars=Car::all();$total=count($allCars);$page=max(1,(int)($_GET['page']??1));$pages=max(1,(int)ceil($total/12));$page=min($page,$pages);
        render('cars/index', ['cars' => array_slice($allCars,($page-1)*12,12),'totalCars'=>$total,'currentPage'=>$page,'totalPages'=>$pages,'paginationPath'=>'references','paginationParams'=>[], 'categories' => Car::categories(), 'brands' => Car::brands(), 'fuelTypes' => Car::fuelTypes(), 'reference' => true, 'selectedBody' => '', 'selectedBrand' => '', 'search' => '', 'filters' => $this->filters()]);
    }

    public function show(): void
    {
        $car = Car::find((int)($_GET['id'] ?? 0));
        if (!$car) { http_response_code(404); render('errors/404'); return; }
        render('cars/show', ['car' => $car]);
    }

    public function compareAdd(): void
    {
        verify_csrf();
        $id = (int)($_POST['car_id'] ?? 0);
        if (!Car::find($id)) { flash('Không tìm thấy xe.', 'danger'); redirect('cars'); }
        $ids = $_SESSION['compare'] ?? [];
        if (!in_array($id, $ids, true) && count($ids) < 3) $ids[] = $id;
        elseif (!in_array($id, $ids, true)) flash('Bạn chỉ có thể so sánh tối đa 3 xe.', 'warning');
        $_SESSION['compare'] = $ids;
        redirect('compare');
    }

    public function compareRemove(): void
    {
        verify_csrf();
        $_SESSION['compare'] = array_values(array_diff($_SESSION['compare'] ?? [], [(int)($_POST['car_id'] ?? 0)]));
        redirect('compare');
    }

    public function compare(): void
    {
        $cars = array_values(array_filter(array_map(static fn($id) => Car::find((int)$id), $_SESSION['compare'] ?? [])));
        render('cars/compare', ['cars' => $cars]);
    }
}
