<?php
// Server-side shop grid: /shop.html and /th/shop.html are rewritten here (.htaccess). The page is
// served with every active product already in the grid as a real link, so search engines find
// the product pages without running JavaScript. shop.html's script then rebuilds the grid with
// the category filter, exactly as before. If Supabase can't be reached, the page is served unchanged.
require __DIR__ . '/catalog.inc.php';

$th = ib_is_th();
$page = file_get_contents(__DIR__ . ($th ? '/th/shop.html' : '/shop.html'));
header('Content-Type: text/html; charset=UTF-8');

$rows = ib_products();
if ($rows) {
  $t = ib_translator($th);
  $cards = implode('', array_map(function ($r) use ($th, $t) { return ib_card($r, $th, $t); }, $rows));
  $page = str_replace('<div class="product-grid" id="shop-product-grid"></div>',
    '<div class="product-grid" id="shop-product-grid" data-prerendered>' . $cards . '</div>', $page);
}
echo $page;
