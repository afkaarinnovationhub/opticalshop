<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Simple offset pagination. Build with the total row count, then use
 * ->limit / ->offset in SQL and render partials/pagination.php.
 */
final class Paginator
{
    public int $page;
    public int $pages;
    public int $offset;

    public function __construct(public int $total, public int $limit = 25)
    {
        $this->pages = max(1, (int) ceil($total / $limit));
        $this->page = min(max(1, (int) ($_GET['page'] ?? 1)), $this->pages);
        $this->offset = ($this->page - 1) * $limit;
    }

    /** URL for page $n keeping the current query string. */
    public function url(int $n): string
    {
        $q = $_GET;
        $q['page'] = $n;
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        return $path . '?' . http_build_query($q);
    }

    public function from(): int
    {
        return $this->total ? $this->offset + 1 : 0;
    }

    public function to(): int
    {
        return min($this->offset + $this->limit, $this->total);
    }
}
