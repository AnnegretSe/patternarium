<?php

namespace App\Categories;

use App\Enums\Craft;
use App\Models\Category;
use Illuminate\Support\Collection;

/**
 * All categories loaded at once (a few hundred rows at most) and walked in memory:
 * roots, children, subtrees and paths without one query per level.
 */
final class CategoryTree
{
    /** @var array<int, Category> */
    private array $byId = [];

    /** @var array<int, list<int>> parent id (0 for roots) => child ids, in display order */
    private array $childIds = [];

    /**
     * @param  iterable<Category>  $categories
     */
    public function __construct(iterable $categories)
    {
        $sorted = collect($categories)->sortBy([['sort_order', 'asc'], ['id', 'asc']]);
        foreach ($sorted as $category) {
            $this->byId[$category->id] = $category;
            $this->childIds[$category->parent_id ?? 0][] = $category->id;
        }
    }

    /** Loads the categories of one library, or of all of them. */
    public static function load(?Craft $craft = null): self
    {
        return new self(Category::query()->when($craft, fn ($query) => $query->where('craft', $craft))->get());
    }

    public function find(int $id): ?Category
    {
        return $this->byId[$id] ?? null;
    }

    /**
     * @return Collection<int, Category>
     */
    public function roots(Craft $craft): Collection
    {
        return $this->categories($this->childIds[0] ?? [])->filter(fn (Category $c) => $c->craft === $craft)->values();
    }

    /**
     * @return Collection<int, Category>
     */
    public function children(Category $category): Collection
    {
        return $this->categories($this->childIds[$category->id] ?? []);
    }

    /**
     * The category and everything below it.
     *
     * @return list<int>
     */
    public function subtreeIds(int $id): array
    {
        $ids = [];
        $stack = [$id];
        while ($stack !== []) {
            $current = array_pop($stack);
            if (isset($ids[$current])) {
                continue; // guards against a cycle in broken data
            }
            $ids[$current] = $current;
            array_push($stack, ...($this->childIds[$current] ?? []));
        }

        return array_values($ids);
    }

    /**
     * From the root down to the category itself.
     *
     * @return list<Category>
     */
    public function path(int $id): array
    {
        $path = [];
        $seen = [];
        $current = $this->find($id);
        while ($current !== null && ! isset($seen[$current->id])) {
            $seen[$current->id] = true;
            array_unshift($path, $current);
            $current = $current->parent_id !== null ? $this->find($current->parent_id) : null;
        }

        return $path;
    }

    /**
     * Depth-first, for flat lists that indent by depth.
     *
     * @return list<array{category: Category, depth: int}>
     */
    public function flatten(Craft $craft): array
    {
        $rows = [];
        $walk = function (Collection $nodes, int $depth) use (&$walk, &$rows) {
            foreach ($nodes as $node) {
                $rows[] = ['category' => $node, 'depth' => $depth];
                $walk($this->children($node), $depth + 1);
            }
        };
        $walk($this->roots($craft), 0);

        return $rows;
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Category>
     */
    private function categories(array $ids): Collection
    {
        return collect($ids)->map(fn (int $id) => $this->byId[$id]);
    }
}
