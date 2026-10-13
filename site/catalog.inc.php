<?php
// Shared by product.php and shop.php: reads the live catalogue from Supabase (public anon key,
// the same access the shop page has in the browser) and renders it as plain HTML.
// Defines functions only; requesting it directly outputs nothing.
const IB_ORIGIN = 'https://infinite-box.co';
const IB_API = 'https://ptwfidmlnuggxvqhimhe.supabase.co/rest/v1/products?select=*&active=eq.true&order=sort.asc';
const IB_KEY = 'sb_publishable_-98ePc2X1ejc_YscwxuYtw_W_7p4lVq';

// Active products in shop order, or null if Supabase can't be reached.
function ib_products() {
  $headers = ['apikey: ' . IB_KEY, 'Authorization: Bearer ' . IB_KEY, 'Accept: application/json'];
  if (function_exists('curl_init')) {
    $ch = curl_init(IB_API);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_HTTPHEADER => $headers]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($status !== 200) return null;
  } else {
    $ctx = stream_context_create(['http' => ['header' => implode("\r\n", $headers), 'timeout' => 6]]);
    $body = @file_get_contents(IB_API, false, $ctx);
  }
  $rows = $body === false || $body === null ? null : json_decode($body, true);
  return is_array($rows) ? $rows : null;
}

// True on /th/ pages (the rewrite keeps the original URL in REQUEST_URI).
function ib_is_th() { return strpos($_SERVER['REQUEST_URI'] ?? '', '/th/') === 0; }

// Thai labels from the generated i18n-th.js (the same strings the page scripts use).
function ib_translator($th) {
  $dict = [];
  if ($th) {
    $js = @file_get_contents(__DIR__ . '/assets/js/i18n-th.js');
    if ($js !== false && preg_match('/window\.IB_TH\s*=\s*(\{.*\})\s*;?\s*$/s', $js, $m)) $dict = json_decode($m[1], true) ?: [];
  }
  return function ($s) use ($dict) { return $dict[$s] ?? $s; };
}

function h($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function ib_abs_url($u) { return preg_match('#^https?://#i', $u) ? $u : IB_ORIGIN . '/' . ltrim($u, '/'); }
// Bundled photos are stored as relative paths; root-relative so they also load on /th/ pages.
function ib_img_src($u) { return preg_match('#^https?://#i', $u) ? $u : '/' . ltrim($u, '/'); }
// ฿599, ฿1,299, ฿399.50 (same as formatPrice in products.js).
function ib_baht($cents) { $b = $cents / 100; return '฿' . number_format($b, floor($b) == $b ? 0 : 2); }
function ib_name($r, $th) { return ($th && !empty($r['name_th'])) ? $r['name_th'] : $r['name']; }

// image_url first, then products.images, no duplicates (same as products.js).
function ib_images($r) {
  $all = array_merge([$r['image_url'] ?? null], is_array($r['images'] ?? null) ? $r['images'] : []);
  return array_values(array_unique(array_filter($all, function ($u) { return is_string($u) && $u !== ''; })));
}

// [lowest, highest] price in satang: the variants' when the product has them.
function ib_price_range($r) {
  $prices = [];
  foreach (is_array($r['variants'] ?? null) ? $r['variants'] : [] as $v) {
    if (is_array($v) && isset($v['options'])) $prices[] = (int) ($v['price_cents'] ?? 0);
  }
  if (!$prices) $prices = [(int) ($r['price_cents'] ?? 0)];
  return [min($prices), max($prices)];
}
function ib_price_text($r) {
  list($min, $max) = ib_price_range($r);
  return $min === $max ? ib_baht($min) : ib_baht($min) . ' – ' . ib_baht($max);
}

// A product card as a real link (same markup as productCardHTML in products.js).
function ib_card($r, $th, $t) {
  $name = ib_name($r, $th);
  $imgs = ib_images($r);
  $soldOut = !((int) ($r['stock'] ?? 0) > 0);
  return '<a class="product-card' . ($soldOut ? ' sold-out' : '') . '" href="product.html?id=' . h(rawurlencode($r['slug'])) . '">'
    . '<div class="product-thumb">' . ($imgs ? '<img src="' . h(ib_img_src($imgs[0])) . '" alt="' . h($name) . '" loading="lazy">' : '')
    . ($soldOut ? '<span class="sold-out-badge">' . h($t('Sold out')) . '</span>' : '') . '</div>'
    . '<div class="product-body"><div class="product-row"><div><p class="product-name">' . h($name) . '</p>'
    . '<span class="product-material">' . h($r['material'] ?? '') . '</span></div>'
    . '<p class="product-price">' . h(ib_price_text($r)) . '</p></div></div>'
    . '<div class="product-underline"></div></a>';
}
