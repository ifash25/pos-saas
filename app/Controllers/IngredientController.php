<?php
namespace App\Controllers;

use App\Core\TenantScope;

class IngredientController
{
    public function index(): void
    {
        $ingredients = TenantScope::select('ingredients', [], 'name ASC');
        view('ingredients.index', ['title' => 'Bahan Baku', 'ingredients' => $ingredients]);
    }

    public function create(): void
    {
        view('ingredients.form', ['title' => 'Tambah Bahan Baku', 'ingredient' => null]);
    }

    public function store(): void
    {
        $data = $this->validate();
        if ($data === null) { redirect('/ingredients/create'); return; }

        TenantScope::insert('ingredients', $data);
        flash('success', 'Bahan baku berhasil ditambahkan.');
        redirect('/ingredients');
    }

    public function edit(string $id): void
    {
        $ingredient = TenantScope::findOne('ingredients', (int) $id);
        if (!$ingredient) { flash('error', 'Bahan baku tidak ditemukan.'); redirect('/ingredients'); return; }
        view('ingredients.form', ['title' => 'Edit Bahan Baku', 'ingredient' => $ingredient]);
    }

    public function update(string $id): void
    {
        $ingredient = TenantScope::findOne('ingredients', (int) $id);
        if (!$ingredient) { flash('error', 'Bahan baku tidak ditemukan.'); redirect('/ingredients'); return; }

        $data = $this->validate();
        if ($data === null) { redirect('/ingredients/' . (int) $id . '/edit'); return; }

        TenantScope::update('ingredients', (int) $id, $data);
        flash('success', 'Bahan baku berhasil diperbarui.');
        redirect('/ingredients');
    }

    public function destroy(string $id): void
    {
        $affected = TenantScope::delete('ingredients', (int) $id);
        flash($affected ? 'success' : 'error', $affected ? 'Bahan baku dihapus.' : 'Bahan baku tidak ditemukan.');
        redirect('/ingredients');
    }

    /** Validasi input, return array data atau null jika gagal. */
    private function validate(): ?array
    {
        $name = post('name');
        $unit = post('unit');
        $stock = post('stock_qty');
        $min = post('min_stock');
        $cost = post('cost_per_unit');

        $errors = [];
        if ($name === '') $errors[] = 'Nama bahan wajib diisi.';
        if ($unit === '') $errors[] = 'Satuan wajib diisi.';
        if (!is_numeric($stock) || (float) $stock < 0) $errors[] = 'Stok awal harus angka >= 0.';
        if (!is_numeric($min) || (float) $min < 0) $errors[] = 'Min stok harus angka >= 0.';
        if (!is_numeric($cost) || (float) $cost < 0) $errors[] = 'Harga per satuan harus angka >= 0.';

        if ($errors) {
            flash('error', implode(' ', $errors));
            set_old_input(['name' => $name, 'unit' => $unit, 'stock_qty' => $stock, 'min_stock' => $min, 'cost_per_unit' => $cost]);
            return null;
        }

        clear_old_input();
        return [
            'name'          => $name,
            'unit'          => $unit,
            'stock_qty'     => (float) $stock,
            'min_stock'     => (float) $min,
            'cost_per_unit' => (float) $cost,
        ];
    }
}
