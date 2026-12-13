<?php
declare(strict_types=1);
namespace App\Models;
use PDO;
use App\Services\CatalogueFilters;

// I used AI explanations and suggestions to help with this part: product queries. Only active products in active categories are public.
final class ProductRepository
{
    public function __construct(private readonly PDO $db) {}

    public function categories(): array
    {
        return $this->db->query('SELECT id, name, slug FROM estelley.categories WHERE active = true ORDER BY name')->fetchAll();
    }

    public function search(CatalogueFilters $filters): array
    {
        $where = ['p.active = true', 'c.active = true'];
        $parameters = [];
        if ($filters->query !== '') {
            // Escape LIKE wildcards so searching for % does not match every product.
            $literal = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filters->query));
            $where[] = "LOWER(p.name || ' ' || p.description) LIKE :query ESCAPE '!'";
            $parameters['query'] = '%' . $literal . '%';
        }
        if ($filters->category !== '') { $where[] = 'c.slug = :category'; $parameters['category'] = $filters->category; }
        if ($filters->minimum !== null) { $where[] = 'p.price_minor >= :minimum'; $parameters['minimum'] = $filters->minimum; }
        if ($filters->maximum !== null) { $where[] = 'p.price_minor <= :maximum'; $parameters['maximum'] = $filters->maximum; }
        if ($filters->inStock) $where[] = 'p.stock_quantity > 0';
        $from = ' FROM estelley.products p JOIN estelley.categories c ON c.id = p.category_id WHERE ' . implode(' AND ', $where);
        $count = $this->db->prepare('SELECT COUNT(*)' . $from);
        $count->execute($parameters);
        $total = (int)$count->fetchColumn();
        $pages = max(1, (int)ceil($total / CatalogueFilters::PER_PAGE));
        $page = min($filters->page, $pages);
        // Sort columns cannot be query parameters: choose from our own fixed SQL.
        $sorts = ['name' => 'p.name ASC, p.id ASC', 'price_asc' => 'p.price_minor ASC, p.id ASC',
            'price_desc' => 'p.price_minor DESC, p.id ASC', 'newest' => 'p.created_at DESC, p.id DESC'];
        $order = $sorts[$filters->sort] ?? $sorts['name'];
        $statement = $this->db->prepare('SELECT p.id, p.name, p.slug, p.price_minor, p.currency, p.stock_quantity, p.is_demo, p.image_filename, c.name AS category_name'
            . $from . ' ORDER BY ' . $order . ' LIMIT :limit OFFSET :offset');
        foreach ($parameters as $key => $value) $statement->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        $statement->bindValue(':limit', CatalogueFilters::PER_PAGE, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * CatalogueFilters::PER_PAGE, PDO::PARAM_INT);
        $statement->execute();
        return ['products' => $statement->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function bySlug(string $slug): ?array
    {
        $statement = $this->db->prepare('SELECT p.*, c.name AS category_name, c.slug AS category_slug
            FROM estelley.products p JOIN estelley.categories c ON c.id = p.category_id
            WHERE p.slug = :slug AND p.active = true AND c.active = true');
        $statement->execute(['slug' => $slug]);
        return $statement->fetch() ?: null;
    }

    public function byIds(array $ids): array
    {
        if (!$ids) return [];
        if (count($ids) > 50) throw new \InvalidArgumentException('Too many products requested.');
        foreach ($ids as $id) if (!is_int($id) || $id < 1) throw new \InvalidArgumentException('Invalid product ID.');
        // Only the placeholder count changes. Every ID is still passed as a parameter.
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $statement = $this->db->prepare('SELECT p.id, p.name, p.slug, p.price_minor, p.currency, p.stock_quantity, p.is_demo
            FROM estelley.products p JOIN estelley.categories c ON c.id = p.category_id
            WHERE p.id IN (' . $placeholders . ') AND p.active = true AND c.active = true');
        $statement->execute(array_values($ids));
        $products = [];
        foreach ($statement->fetchAll() as $product) $products[(int)$product['id']] = $product;
        return $products;
    }
}
