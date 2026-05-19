<?php

namespace App\Controllers;

use App\Models\Category;
use App\Models\Product;

class CatalogController
{
    public function index(): void
    {
        $categories = Category::all();
        $categoryId = isset($_GET['category_id']) ? (int) $_GET['category_id'] : null;
        $search = trim($_GET['q'] ?? '');
        $selectedCategory = $categoryId ? Category::findById($categoryId) : null;

        if ($search !== '') {
            $products = Product::search($search);
            $heading = 'Search results';
            $subheading = 'Results for "' . $search . '"';
        } elseif ($selectedCategory) {
            $products = Product::byCategory((int) $selectedCategory['id']);
            $heading = (string) $selectedCategory['name'];
            $subheading = 'Browse products in this category.';
        } else {
            $products = Product::featured(24);
            $heading = 'Popular products';
            $subheading = 'Fresh picks from across all grocery categories.';
        }

        render('catalog/index', [
            'title' => 'Product Catalog',
            'categories' => $categories,
            'products' => $products,
            'selectedCategory' => $selectedCategory,
            'search' => $search,
            'heading' => $heading,
            'subheading' => $subheading,
        ]);
    }
}