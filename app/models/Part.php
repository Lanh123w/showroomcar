<?php
final class Part
{
    public static function all(array $filters = []): array
    {
        $sql = 'SELECT * FROM parts WHERE is_active = 1';
        $args = [];
        $q = trim((string)($filters['q'] ?? ''));
        $brand = trim((string)($filters['brand'] ?? ''));
        $model = trim((string)($filters['model'] ?? ''));
        $category = trim((string)($filters['category'] ?? ''));
        $min = filter_var($filters['min_price'] ?? '', FILTER_VALIDATE_INT);
        $max = filter_var($filters['max_price'] ?? '', FILTER_VALIDATE_INT);

        if ($q !== '') {
            $sql .= ' AND (name LIKE ? OR sku LIKE ? OR description LIKE ? OR vehicle_model LIKE ? OR vehicle_brand LIKE ?)';
            $like = '%' . $q . '%';
            array_push($args, $like, $like, $like, $like, $like);
        }
        if ($brand !== '') { $sql .= ' AND vehicle_brand = ?'; $args[] = $brand; }
        if ($model !== '') { $sql .= ' AND vehicle_model = ?'; $args[] = $model; }
        if ($category !== '') { $sql .= ' AND category = ?'; $args[] = $category; }
        if ($min !== false && $min >= 0) { $sql .= ' AND price >= ?'; $args[] = $min; }
        if ($max !== false && $max >= 0) { $sql .= ' AND price <= ?'; $args[] = $max; }
        if (($filters['availability'] ?? '') === 'available') $sql .= ' AND stock > 0';

        $order = match ((string)($filters['sort'] ?? 'featured')) {
            'price_asc' => 'price ASC, name ASC',
            'price_desc' => 'price DESC, name ASC',
            'name' => 'name ASC',
            'newest' => 'created_at DESC, id DESC',
            default => 'vehicle_brand ASC, vehicle_model ASC, category ASC, name ASC',
        };
        $statement = db()->prepare($sql . ' ORDER BY ' . $order);
        $statement->execute($args);
        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = db()->prepare('SELECT * FROM parts WHERE id = ? AND is_active = 1 LIMIT 1');
        $statement->execute([$id]);
        $part = $statement->fetch();
        return $part ?: null;
    }

    public static function categories(): array
    {
        return db()->query('SELECT DISTINCT category name FROM parts WHERE is_active = 1 ORDER BY category')->fetchAll();
    }

    public static function vehicleBrands(): array
    {
        return db()->query('SELECT DISTINCT vehicle_brand name FROM parts WHERE is_active = 1 ORDER BY vehicle_brand')->fetchAll();
    }

    public static function vehicleModels(): array
    {
        return db()->query('SELECT DISTINCT vehicle_brand brand, vehicle_model name FROM parts WHERE is_active = 1 ORDER BY vehicle_brand, vehicle_model')->fetchAll();
    }
}
