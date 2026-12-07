<?php
namespace App\Controllers;

use App\Core\Database;
use App\Core\TenantScope;

class RecipeController
{
    /** Daftar resep (BOM) untuk satu produk. */
    public function index(string $id): void
    {
        $productId = (int) $id;
        $product = TenantScope::findOne('products', $productId);
        if (!$product) { flash('error', 'Produk tidak ditemukan.'); redirect('/products'); return; }

        $db = Database::getInstance();
        $tid = TenantScope::tenantId();

        $recipes = $db->select(
            "SELECT r.*, i.name AS ingredient_name, i.unit, i.cost_per_unit
             FROM recipes r
             JOIN ingredients i ON i.id = r.ingredient_id AND i.tenant_id = r.tenant_id
             WHERE r.tenant_id = :t AND r.product_id = :p
             ORDER BY i.name ASC",
            [':t' => $tid, ':p' => $productId]
        );

        $ingredients = TenantScope::select('ingredients', [], 'name ASC');

        // Hitung HPP total dari resep
        $hppTotal = 0.0;
        foreach ($recipes as $r) {
            $hppTotal += (float) $r['qty'] * (float) $r['cost_per_unit'];
        }

        view('recipes.index', [
            'title'      => 'Resep: ' . $product['name'],
            'product'    => $product,
            'recipes'    => $recipes,
            'ingredients'=> $ingredients,
            'hppTotal'   => $hppTotal,
        ]);
    }

    /** Tambah satu bahan ke resep produk. */
    public function store(string $id): void
    {
        $productId = (int) $id;
        $product = TenantScope::findOne('products', $productId);
        if (!$product) { flash('error', 'Produk tidak ditemukan.'); redirect('/products'); return; }

        $ingredientId = (int) post('ingredient_id');
        $qty = post('qty');

        if ($ingredientId <= 0) { flash('error', 'Pilih bahan baku.'); redirect('/products/' . $productId . '/recipes'); return; }
        if (!is_numeric($qty) || (float) $qty <= 0) { flash('error', 'Qty harus angka > 0.'); redirect('/products/' . $productId . '/recipes'); return; }

        // Pastikan bahan milik tenant
        $ingredient = TenantScope::findOne('ingredients', $ingredientId);
        if (!$ingredient) { flash('error', 'Bahan baku tidak valid.'); redirect('/products/' . $productId . '/recipes'); return; }

        TenantScope::insert('recipes', [
            'product_id'    => $productId,
            'ingredient_id' => $ingredientId,
            'qty'           => (float) $qty,
        ]);

        $this->recalcHpp($productId);
        flash('success', 'Bahan ditambahkan ke resep & HPP diperbarui.');
        redirect('/products/' . $productId . '/recipes');
    }

    /** Hapus satu item resep. */
    public function destroy(string $id, string $recipeId): void
    {
        $productId = (int) $id;
        $recipeItemId = (int) $recipeId;

        $product = TenantScope::findOne('products', $productId);
        if (!$product) { flash('error', 'Produk tidak ditemukan.'); redirect('/products'); return; }

        // Pastikan recipe milik tenant & produk ini
        $db = Database::getInstance();
        $tid = TenantScope::tenantId();
        $recipe = $db->selectOne(
            "SELECT * FROM recipes WHERE id = :id AND tenant_id = :t AND product_id = :p LIMIT 1",
            [':id' => $recipeItemId, ':t' => $tid, ':p' => $productId]
        );
        if (!$recipe) { flash('error', 'Item resep tidak ditemukan.'); redirect('/products/' . $productId . '/recipes'); return; }

        TenantScope::delete('recipes', $recipeItemId);
        $this->recalcHpp($productId);
        flash('success', 'Bahan dihapus dari resep.');
        redirect('/products/' . $productId . '/recipes');
    }

    /** Hitung ulang HPP produk berdasarkan resep & update kolom products.hpp. */
    private function recalcHpp(int $productId): void
    {
        $db = Database::getInstance();
        $tid = TenantScope::tenantId();

        $hpp = (float) $db->scalar(
            "SELECT COALESCE(SUM(r.qty * i.cost_per_unit), 0)
             FROM recipes r
             JOIN ingredients i ON i.id = r.ingredient_id AND i.tenant_id = r.tenant_id
             WHERE r.tenant_id = :t AND r.product_id = :p",
            [':t' => $tid, ':p' => $productId]
        );

        TenantScope::update('products', $productId, ['hpp' => $hpp]);
    }
}
