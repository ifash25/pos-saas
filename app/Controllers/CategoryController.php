<?php
namespace App\Controllers;

use App\Core\TenantScope;

class CategoryController
{
    public function index(): void
    {
        $categories = TenantScope::select('categories', [], 'sort_order ASC, name ASC');
        view('categories.index', ['title' => 'Kategori', 'categories' => $categories]);
    }

    public function create(): void
    {
        view('categories.form', ['title' => 'Tambah Kategori', 'category' => null]);
    }

    public function store(): void
    {
        $data = $this->validate();
        if ($data === null) { redirect('/categories/create'); return; }
        TenantScope::insert('categories', $data);
        flash('success', 'Kategori berhasil ditambahkan.');
        redirect('/categories');
    }

    public function edit(string $id): void
    {
        $category = TenantScope::findOne('categories', (int) $id);
        if (!$category) { flash('error', 'Kategori tidak ditemukan.'); redirect('/categories'); return; }
        view('categories.form', ['title' => 'Edit Kategori', 'category' => $category]);
    }

    public function update(string $id): void
    {
        $category = TenantScope::findOne('categories', (int) $id);
        if (!$category) { flash('error', 'Kategori tidak ditemukan.'); redirect('/categories'); return; }
        $data = $this->validate();
        if ($data === null) { redirect('/categories/' . (int) $id . '/edit'); return; }
        TenantScope::update('categories', (int) $id, $data);
        flash('success', 'Kategori diperbarui.');
        redirect('/categories');
    }

    public function destroy(string $id): void
    {
        $affected = TenantScope::delete('categories', (int) $id);
        flash($affected ? 'success' : 'error', $affected ? 'Kategori dihapus.' : 'Kategori tidak ditemukan.');
        redirect('/categories');
    }

    private function validate(): ?array
    {
        $name = post('name');
        $sort = post('sort_order', '0');
        $station = post('station', 'none');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $errors = [];
        if ($name === '') $errors[] = 'Nama kategori wajib diisi.';
        if (!is_numeric($sort)) $errors[] = 'Urutan harus angka.';
        if (!in_array($station, ['kitchen', 'bar', 'none'], true)) $errors[] = 'Stasiun tidak valid.';

        if ($errors) {
            flash('error', implode(' ', $errors));
            set_old_input($_POST);
            return null;
        }
        clear_old_input();
        return [
            'name'       => $name,
            'sort_order' => (int) $sort,
            'station'    => $station,
            'is_active'  => $isActive,
        ];
    }
}
