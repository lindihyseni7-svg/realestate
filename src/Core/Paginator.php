<?php
declare(strict_types=1);

namespace RealEstate\Core;

final class Paginator
{
    public readonly int $page;
    public readonly int $pages;
    public readonly int $offset;

    public function __construct(public readonly int $total, public readonly int $perPage, int $requested)
    {
        $this->pages = max(1, (int) ceil($total / $perPage));
        $this->page = min(max(1, $requested), $this->pages);
        $this->offset = ($this->page - 1) * $perPage;
    }

    public static function fromRequest(int $total, int $perPage): self
    {
        return new self($total, $perPage, (int) ($_GET['page'] ?? 1));
    }

    public function from(): int
    {
        return $this->total === 0 ? 0 : $this->offset + 1;
    }

    public function to(): int
    {
        return min($this->total, $this->offset + $this->perPage);
    }
}
