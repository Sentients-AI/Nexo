<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function insertTestCategory(string $slug, ?object $parent = null, array $overrides = []): object
{
    $id = DB::table('categories')->insertGetId($overrides + [
        'public_id' => (string) Str::ulid(),
        'slug' => $slug,
        'name' => json_encode(['en' => 'Books', 'ar' => 'كتب', 'ms' => 'Buku'], JSON_THROW_ON_ERROR),
        'parent_id' => $parent?->id,
        'parent_path' => $parent?->path,
    ]);

    return DB::table('categories')->where('id', $id)->sole();
}

it('derives the three-level path and preserves names through raw MySQL writes', function () {
    $root = insertTestCategory('books');
    $child = insertTestCategory('fiction', $root);
    $leaf = insertTestCategory('mysteries', $child);

    expect([$root->depth, $child->depth, $leaf->depth])->toBe([1, 2, 3])
        ->and($leaf->path)->toBe("/{$root->public_id}/{$child->public_id}/{$leaf->public_id}/")
        ->and($root->is_active)->toBe(0)
        ->and(json_decode($root->name, true, flags: JSON_THROW_ON_ERROR))->toMatchArray([
            'en' => 'Books', 'ar' => 'كتب', 'ms' => 'Buku',
        ]);

    expect(fn () => insertTestCategory('fourth', $leaf))->toThrow(QueryException::class, 'categories_depth_check');
});

it('refuses to detach children, substitute paths or introduce cycles', function () {
    $root = insertTestCategory('books');
    $child = insertTestCategory('fiction', $root);
    $other = insertTestCategory('games');

    expect(fn () => insertTestCategory('wrong-parent', $root, ['parent_path' => $other->path]))
        ->toThrow(QueryException::class, '1452');
    expect(fn () => insertTestCategory('orphan', $other, ['parent_id' => 0]))
        ->toThrow(QueryException::class, '1452');
    expect(fn () => DB::table('categories')->where('id', $root->id)->update([
        'parent_id' => $child->id, 'parent_path' => $child->path,
    ]))->toThrow(QueryException::class, '1451');
    expect(fn () => DB::table('categories')->where('id', $root->id)->delete())
        ->toThrow(QueryException::class, '1451');
});

it('enforces category identity and input constraints at the database', function (array $values, string $error) {
    $category = insertTestCategory('books');
    if (isset($values['public_id']) && $values['public_id'] === 'duplicate') {
        $values['public_id'] = $category->public_id;
    }

    expect(fn () => insertTestCategory('other', null, $values))->toThrow(QueryException::class, $error);
})->with([
    'duplicate slug' => [['slug' => 'books'], '1062'],
    'duplicate public id' => [['public_id' => 'duplicate'], '1062'],
    'invalid public id' => [['public_id' => '90000000000000000000000000'], 'categories_public_id_check'],
    'blank slug' => [['slug' => '  '], 'categories_slug_check'],
    'missing translation' => [['name' => '{"en":"Books","ar":"كتب"}'], 'categories_name_check'],
    'empty translation' => [['name' => '{"en":"Books","ar":"كتب","ms":""}'], 'categories_name_check'],
    'non-string translation' => [['name' => '{"en":"Books","ar":1,"ms":"Buku"}'], 'categories_name_check'],
    'non-boolean flag' => [['is_active' => 2], 'categories_active_check'],
    'path only' => [['parent_path' => '/'], 'categories_parent_check'],
    'id only' => [['parent_id' => 1], 'categories_parent_check'],
]);
