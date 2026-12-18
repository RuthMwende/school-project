<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Server-side pagination. Instead of loading every record, a list page loads
 * one page at a time with SQL "LIMIT x OFFSET y".
 *
 *   $page = Paginator::query($selectSql, $countSql, $params);
 *   $page->items  -> rows for this page
 *   $page->total  -> total matching rows
 */
final class Paginator
{
    public function __construct(
        public readonly array $items,
        public readonly int $total,
        public readonly int $page,
        public readonly int $perPage,
    ) {
    }

    public static function query(string $sql, string $countSql, array $params = [], ?int $perPage = null): self
    {
        $perPage ??= config('app')['per_page'];
        $total = (int) DB::value($countSql, $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
        $offset = ($page - 1) * $perPage;
        // LIMIT/OFFSET are integers we calculated ourselves, so they are safe to embed.
        $items = DB::all($sql . " LIMIT $perPage OFFSET $offset", $params);
        return new self($items, $total, $page, $perPage);
    }

    public function pages(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    public function from(): int
    {
        return $this->total === 0 ? 0 : ($this->page - 1) * $this->perPage + 1;
    }

    public function to(): int
    {
        return min($this->total, $this->page * $this->perPage);
    }
}
