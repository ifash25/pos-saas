<?php
namespace App\Controllers;

use App\Core\Database;
use App\Core\TenantScope;

class ProductController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $tid = TenantScope::tenantId();

        $products = $db->select(
            "SELECT p.*, c.name AS category_name
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id AND c.tenant_id = p.tenant_id
             WHERE p.tenant_id = :t
             ORDER BY p.name ASC",
            [':t' => $tid]
        );

        view('products.index', ['title' => 'Produk', 'products' => $products]);
    }

    public function create(): void
    {
        $categories = TenantScope::select('categories', [], 'sort_order ASC, name ASC');
        view('products.form', ['title' => 'Tambah Produk', 'product' => null, 'categories' => $categories]);
    }

    public function store(): void
    {
        $data = $this->validate();
        if ($data === null) { redirect('/products/create'); return; }

        TenantScope::insert('products', $data);
        flash('success', 'Produk berhasil ditambahkan.');
        redirect('/products');
    }

    public function edit(string $id): void
    {
        $product = TenantScope::findOne('products', (int) $id);
        if (!$product) { flash('error', 'Produk tidak ditemukan.'); redirect('/products'); return; }
        $categories = TenantScope::select('categories', [], 'sort_order ASC, name ASC');
        view('products.form', ['title' => 'Edit Produk', 'product' => $product, 'categories' => $categories]);
    }

    public function update(string $id): void
    {
        $product = TenantScope::findOne('products', (int) $id);
        if (!$product) { flash('error', 'Produk tidak ditemukan.'); redirect('/products'); return; }

        $data = $this->validate($product);
        if ($data === null) { redirect('/products/' . (int) $id . '/edit'); return; }

        TenantScope::update('products', (int) $id, $data);
        flash('success', 'Produk berhasil diperbarui.');
        redirect('/products');
    }

    public function destroy(string $id): void
    {
        $product = TenantScope::findOne('products', (int) $id);
        if ($product && !empty($product['image'])) {
            $path = __DIR__ . '/../../public/' . $product['image'];
            if (file_exists($path)) unlink($path);
        }
        $affected = TenantScope::delete('products', (int) $id);
        flash($affected ? 'success' : 'error', $affected ? 'Produk dihapus.' : 'Produk tidak ditemukan.');
        redirect('/products');
    }

    private function validate(?array $existingProduct = null): ?array
    {
        $name = post('name');
        $categoryId = post('category_id');
        $sku = post('sku');
        $basePrice = post('base_price');
        $takeaway = post('takeaway_price');
        $hpp = post('hpp');
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;
        $isSoldOut = isset($_POST['is_sold_out']) ? 1 : 0;

        $errors = [];
        if ($name === '') $errors[] = 'Nama produk wajib diisi.';
        if (!is_numeric($basePrice) || (float) $basePrice < 0) $errors[] = 'Harga dasar harus angka >= 0.';
        if ($takeaway !== '' && (!is_numeric($takeaway) || (float) $takeaway < 0)) $errors[] = 'Harga take-away tidak valid.';
        if (!is_numeric($hpp) || (float) $hpp < 0) $errors[] = 'HPP harus angka >= 0.';

        $imagePath = $existingProduct['image'] ?? null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['image'];
            if ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Ukuran gambar maksimal 2MB.';
            } else {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                
                if (!isset($allowed[$mime])) {
                    $errors[] = 'Format gambar harus JPG, PNG, atau WEBP.';
                } else {
                    $filename = 'prod_' . uniqid() . '.' . $allowed[$mime];
                    $dest = __DIR__ . '/../../public/uploads/products/' . $filename;
                    
                    if (move_uploaded_file($file['tmp_name'], $dest)) {
                        if ($imagePath && file_exists(__DIR__ . '/../../public/' . $imagePath)) {
                            unlink(__DIR__ . '/../../public/' . $imagePath);
                        }
                        $imagePath = 'uploads/products/' . $filename;
                    } else {
                        $errors[] = 'Gagal mengunggah gambar.';
                    }
                }
            }
        }

        if ($errors) {
            flash('error', implode(' ', $errors));
            set_old_input($_POST);
            return null;
        }

        clear_old_input();
        return [
            'name'          => $name,
            'category_id'   => $categoryId !== '' ? (int) $categoryId : null,
            'sku'           => $sku !== '' ? $sku : null,
            'base_price'    => (float) $basePrice,
            'takeaway_price'=> $takeaway !== '' ? (float) $takeaway : null,
            'hpp'           => (float) $hpp,
            'image'         => $imagePath,
            'is_available'  => $isAvailable,
            'is_sold_out'   => $isSoldOut,
        ];
    }
}
