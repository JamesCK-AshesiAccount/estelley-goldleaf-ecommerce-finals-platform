<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\{Money, ValidationException};

// I used AI explanations and suggestions to help with this part: check the URL filters before they reach the database query.
final class CatalogueFilters
{
    public const SORTS = ['name' => 'Name', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'newest' => 'Newest'];
    public string $query = '';
    public string $category = '';
    public string $sort = 'name';
    public bool $inStock = false;
    public ?int $minimum = null;
    public ?int $maximum = null;
    public int $page = 1;
    public const PER_PAGE = 12;

    public static function from(array $input): self
    {
        $filters = new self();
        $errors = [];
        $values = [];
        foreach (['q', 'category', 'sort', 'in_stock', 'min_price', 'max_price', 'page'] as $key) {
            if (isset($input[$key]) && !is_string($input[$key])) $errors[$key] = 'Please use a valid filter value.';
            $values[$key] = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        }
        $filters->query = $values['q'];
        if (mb_strlen($filters->query) > 100 || preg_match('/[\x00-\x1f\x7f]/', $filters->query)) $errors['q'] = 'Keep your search within 100 characters.';
        $filters->category = $values['category'];
        if ($filters->category !== '' && (strlen($filters->category) > 80 || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $filters->category))) $errors['category'] = 'Choose a valid category.';
        $filters->sort = $values['sort'] ?: 'name';
        if (!isset(self::SORTS[$filters->sort])) $errors['sort'] = 'Choose one of the available sort options.';
        if (!in_array($values['in_stock'], ['', '1'], true)) $errors['in_stock'] = 'Use the availability checkbox to filter products.';
        $filters->inStock = $values['in_stock'] === '1';
        foreach (['min_price' => 'minimum', 'max_price' => 'maximum'] as $key => $property) {
            if ($values[$key] !== '') {
                $filters->$property = Money::parse($values[$key]);
                if ($filters->$property === null) $errors[$key] = 'Enter a non-negative price with up to two decimal places.';
            }
        }
        if ($filters->minimum !== null && $filters->maximum !== null && $filters->minimum > $filters->maximum) $errors['price'] = 'Minimum price must not exceed maximum price.';
        if ($values['page'] !== '') {
            if (!preg_match('/^[1-9][0-9]{0,3}$/D', $values['page'])) $errors['page'] = 'Choose a valid page.';
            else $filters->page = (int)$values['page'];
        }
        if ($errors) throw new ValidationException($errors);
        return $filters;
    }

    public function url(int $page): string
    {
        $values = ['q' => $this->query, 'category' => $this->category, 'sort' => $this->sort, 'page' => $page];
        if ($this->inStock) $values['in_stock'] = '1';
        if ($this->minimum !== null) $values['min_price'] = self::decimal($this->minimum);
        if ($this->maximum !== null) $values['max_price'] = self::decimal($this->maximum);
        return '/shop?' . http_build_query($values);
    }

    public static function decimal(?int $minor): string
    {
        return $minor === null ? '' : intdiv($minor, 100) . '.' . str_pad((string)($minor % 100), 2, '0', STR_PAD_LEFT);
    }
}
