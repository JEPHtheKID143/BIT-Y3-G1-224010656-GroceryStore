<?php
namespace App\Support;

final class View {
    public static function render(string $template, array $data = []): void {
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../Views/layouts/header.php';
        require __DIR__ . '/../Views/' . $template . '.php';
        require __DIR__ . '/../Views/layouts/footer.php';
        Flash::clearOld();
    }
    /** Render a partial without the layout (used inside views). */
    public static function partial(string $template, array $data = []): void {
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../Views/' . $template . '.php';
    }
    /** Escape for HTML output (XSS protection). */
    public static function e(mixed $v): string {
        return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    }
    public static function money(float|int|string $n): string {
        $n = (float)$n;
        return number_format($n, fmod($n, 1.0) === 0.0 ? 0 : 2) . ' RWF';
    }
    public static function productImage(array $product): string {
        $path = trim((string)($product['image_path'] ?? ''));
        if ($path !== '') {
            if (preg_match('#^https://images\.unsplash\.com/#', $path)) return $path;
            if (preg_match('#^uploads/products/[A-Za-z0-9._-]+$#', $path)) return \App\Support\Url::to('/' . $path);
        }
        $fallbacks = [
            'Fruits' => 'https://images.unsplash.com/photo-1619566636858-adf3ef46400b?w=700&q=85',
            'Vegetables' => 'https://images.unsplash.com/photo-1540420773420-3366772f4999?w=700&q=85',
            'Dairy' => 'https://images.unsplash.com/photo-1550583724-b2692b85b150?w=700&q=85',
            'Bakery' => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=700&q=85',
            'Grains' => 'https://images.unsplash.com/photo-1586201375761-83865001e31c?w=700&q=85',
            'Pantry' => 'https://images.unsplash.com/photo-1542838132-92c53300491e?w=700&q=85',
            'Beverages' => 'https://images.unsplash.com/photo-1544145945-f90425340c7e?w=700&q=85',
            'Meat' => 'https://images.unsplash.com/photo-1607623814075-e51df1bdc82f?w=700&q=85',
            'Household' => 'https://images.unsplash.com/photo-1585421514738-01798e348b17?w=700&q=85',
        ];
        return $fallbacks[(string)($product['category'] ?? '')] ?? 'https://images.unsplash.com/photo-1542838132-92c53300491e?w=700&q=85';
    }

    public static function emoji(string $category): string {
        return [
            'Fruits' => '🍎', 'Vegetables' => '🥦', 'Dairy' => '🥛', 'Bakery' => '🍞',
            'Grains' => '🌾', 'Pantry' => '🧂', 'Beverages' => '🥤', 'Meat' => '🍗', 'Household' => '🧴',
        ][$category] ?? '🛒';
    }
}
