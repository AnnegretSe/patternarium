<?php

namespace App\Categories;

use App\Enums\Craft;
use App\Models\Category;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Changes to the category tree of one library: create, rename, move, reorder, delete.
 * Keeps the tree a tree (no cycles, no parent from another library) and only deletes
 * empty categories (SPEC: Vordefinierte Kategorien).
 */
final class CategoryService
{
    public function create(Craft $craft, ?int $parentId, ?string $nameDe, ?string $nameEn): Category
    {
        return Category::create([
            'craft' => $craft,
            'parent_id' => $parentId,
            'name_de' => self::clean($nameDe),
            'name_en' => self::clean($nameEn),
            'sort_order' => $this->nextSortOrder($craft, $parentId),
        ]);
    }

    /** Renames, and moves to the end of the new parent's children if the parent changes. */
    public function update(Category $category, ?string $nameDe, ?string $nameEn, ?int $parentId): void
    {
        $category->name_de = self::clean($nameDe);
        $category->name_en = self::clean($nameEn);
        if ($category->parent_id !== $parentId) {
            $category->parent_id = $parentId;
            $category->sort_order = $this->nextSortOrder($category->craft, $parentId);
        }
        $category->save();
    }

    /** Swaps the category with its previous (-1) or next (+1) sibling. */
    public function move(Category $category, int $direction): void
    {
        DB::transaction(function () use ($category, $direction) {
            $siblings = Category::query()
                ->where('craft', $category->craft)
                ->where('parent_id', $category->parent_id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->values();
            $index = $siblings->search(fn (Category $c) => $c->id === $category->id);
            $target = $index + ($direction < 0 ? -1 : 1);
            if ($index === false || ! isset($siblings[$target])) {
                return;
            }

            $ordered = $siblings->all();
            [$ordered[$index], $ordered[$target]] = [$ordered[$target], $ordered[$index]];
            foreach ($ordered as $position => $sibling) {
                if ($sibling->sort_order !== $position) {
                    $sibling->update(['sort_order' => $position]);
                }
            }
        });
    }

    /**
     * @throws ValidationException under the key "delete" when the category is not empty
     */
    public function delete(Category $category): void
    {
        $patterns = $category->patterns()->count();
        $children = $category->children()->count();

        $messages = [];
        if ($patterns > 0) {
            $messages[] = trans_choice('categories.manage.not_empty_patterns', $patterns, ['name' => $category->name]);
        }
        if ($children > 0) {
            $messages[] = __('categories.manage.not_empty_children', ['name' => $category->name]);
        }
        if ($messages !== []) {
            throw ValidationException::withMessages(['delete' => $messages]);
        }

        $category->delete();
    }

    /**
     * Validation rule for a parent: a category of the same library and, when moving an
     * existing category, not the category itself or anything below it.
     */
    public static function parentRule(Craft $craft, ?Category $moving = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($craft, $moving) {
            if ($value === null || $value === '') {
                return;
            }
            $parent = ctype_digit((string) $value) ? Category::find((int) $value) : null;
            if ($parent === null || $parent->craft !== $craft) {
                $fail(__('categories.manage.invalid_parent'));

                return;
            }
            if ($moving && in_array($parent->id, CategoryTree::load($craft)->subtreeIds($moving->id), true)) {
                $fail(__('categories.manage.cycle'));
            }
        };
    }

    private function nextSortOrder(Craft $craft, ?int $parentId): int
    {
        $max = Category::query()->where('craft', $craft)->where('parent_id', $parentId)->max('sort_order');

        return $max === null ? 0 : $max + 1;
    }

    private static function clean(?string $name): ?string
    {
        return Category::cleanName($name);
    }
}
