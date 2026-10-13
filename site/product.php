<?php
// Server-side product pages: /product.html?id=<slug> and /th/product.html?id=<slug> are
// rewritten here (.htaccess). The static page is served with the product already filled in:
// title, description, canonical + hreflang, Open Graph photo (Facebook/LINE previews),
// schema.org Product + BreadcrumbList, and the product's name/photo/price/description in the
// body, so search engines and link previews don't depend on JavaScript. product.html's script
// then renders the interactive page over it, exactly as before.
// If Supabase can't be reached, the page is served unchanged (the browser loads it as before).
require __DIR__ . '/catalog.inc.php';

$th = ib_is_th();
$page = file_get_contents(__DIR__ . ($th ? '/th/product.html' : '/product.html'));
$id = isset($_GET['id']) ? (string) $_GET['id'] : '';
header('Content-Type: text/html; charset=UTF-8');

$rows = $id === '' ? null : ib_products();
if ($rows === null) { echo $page; exit; }

$p = null;
foreach ($rows as $r) { if (($r['slug'] ?? '') === $id) { $p = $r; break; } }
if ($p === null) {
  // Unknown or removed product: a real 404 so it drops out of search results (the script
  // still shows "We couldn't find that product").
  http_response_code(404);
  echo str_replace('</head>', "<meta name=\"robots\" content=\"noindex\">\n</head>", $page);
  exit;
}

function clip($s, $n) {
  if (preg_match('/^.{' . ($n + 1) . '}/us', $s) !== 1) return $s;
  preg_match('/^.{0,' . ($n - 3) . '}/us', $s, $m);
  return rtrim($m[0]) . '…';
}

$t = ib_translator($th);
$name = ib_name($p, $th);
$desc = ($th && !empty($p['description_th'])) ? $p['description_th'] : (string) ($p['description'] ?? '');
$specs = ($th && !empty($p['specs_th']) && is_array($p['specs_th'])) ? $p['specs_th'] : (is_array($p['specs'] ?? null) ? $p['specs'] : []);
$category = (string) ($p['category'] ?? '');
$images = ib_images($p);
list($min, $max) = ib_price_range($p);
$soldOut = !((int) ($p['stock'] ?? 0) > 0);

$path = 'product.html?id=' . rawurlencode($p['slug']);
$enUrl = IB_ORIGIN . '/' . $path;
$thUrl = IB_ORIGIN . '/th/' . $path;
$url = $th ? $thUrl : $enUrl;
$descLines = array_values(array_filter(array_map(function ($l) { return trim(preg_replace('/^\s*[-•*]\s*/u', '', $l)); }, preg_split('/\r?\n/', $desc)), 'strlen'));
$summary = implode(' ', $descLines);
$metaDesc = clip($summary !== '' ? $summary : $name, 155);
$title = $name . ' — Infinite Box';
$ogImage = $images ? ib_abs_url($images[0]) : IB_ORIGIN . '/assets/img/logo-dark.png';

// ---- schema.org: Product (with shipping + returns from the terms) and BreadcrumbList ----
$offer = [
  '@type' => 'Offer',
  'url' => $url,
  'priceCurrency' => 'THB',
  'price' => number_format($min / 100, 2, '.', ''),
  'availability' => 'https://schema.org/' . ($soldOut ? 'OutOfStock' : 'InStock'),
  'itemCondition' => 'https://schema.org/NewCondition',
  'seller' => ['@type' => 'Organization', '@id' => IB_ORIGIN . '/#organization', 'name' => 'Infinite Box'],
  // Thailand: flat ฿50 (free above ฿800, set in Admin; the flat fee is the conservative figure).
  // Handling 3–5 business days (FAQ); domestic transit 1–3 days.
  'shippingDetails' => [
    '@type' => 'OfferShippingDetails',
    'shippingRate' => ['@type' => 'MonetaryAmount', 'value' => '50.00', 'currency' => 'THB'],
    'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'TH'],
    'deliveryTime' => [
      '@type' => 'ShippingDeliveryTime',
      'handlingTime' => ['@type' => 'QuantitativeValue', 'minValue' => 3, 'maxValue' => 5, 'unitCode' => 'DAY'],
      'transitTime' => ['@type' => 'QuantitativeValue', 'minValue' => 1, 'maxValue' => 3, 'unitCode' => 'DAY'],
    ],
  ],
  // Terms §6: unused catalogue items within 7 days of delivery, return shipping paid by the customer.
  'hasMerchantReturnPolicy' => [
    '@type' => 'MerchantReturnPolicy',
    'applicableCountry' => 'TH',
    'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
    'merchantReturnDays' => 7,
    'returnMethod' => 'https://schema.org/ReturnByMail',
    'returnFees' => 'https://schema.org/ReturnShippingFees',
  ],
];
if ($min !== $max) {
  // Variants priced differently: price is the "from" price; the range sits in priceSpecification.
  $offer['priceSpecification'] = [
    '@type' => 'PriceSpecification', 'priceCurrency' => 'THB',
    'minPrice' => number_format($min / 100, 2, '.', ''), 'maxPrice' => number_format($max / 100, 2, '.', ''),
  ];
}
$product = array_filter([
  '@type' => 'Product',
  '@id' => $url . '#product',
  'name' => $name,
  'description' => $summary !== '' ? $summary : null,
  'image' => $images ? array_map('ib_abs_url', $images) : null,
  'sku' => $p['slug'],
  'material' => $p['material'] ?? null,
  'category' => $category !== '' ? $category : null,
  'brand' => ['@type' => 'Brand', 'name' => 'Infinite Box'],
  'offers' => $offer,
], function ($v) { return $v !== null && $v !== ''; });
$home = IB_ORIGIN . '/' . ($th ? 'th/' : '');
$crumbs = [
  '@type' => 'BreadcrumbList',
  'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => $th ? 'หน้าแรก' : 'Home', 'item' => $home],
    ['@type' => 'ListItem', 'position' => 2, 'name' => $t('Shop'), 'item' => $home . 'shop.html'],
    ['@type' => 'ListItem', 'position' => 3, 'name' => $name, 'item' => $url],
  ],
];
$ld = json_encode(['@context' => 'https://schema.org', '@graph' => [$product, $crumbs]],
  JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_PRETTY_PRINT);

// ---- head ----
// Each pattern captures the tag up to its value; the value is replaced.
$swap = [
  '#(<title id="page-title">)[^<]*#' => h($title),
  '#(<meta name="description" id="page-description" content=")[^"]*#' => h($metaDesc),
  '#(<meta property="og:title" content=")[^"]*#' => h($title),
  '#(<meta property="og:description" content=")[^"]*#' => h($metaDesc),
  '#(<meta property="og:image" content=")[^"]*#' => h($ogImage),
  '#(<meta property="og:type" content=")[^"]*#' => 'product',
  '#(<meta name="twitter:card" content=")[^"]*#' => 'summary_large_image',
];
foreach ($swap as $re => $to) {
  $page = preg_replace_callback($re, function ($m) use ($to) { return $m[1] . $to; }, $page, 1);
}
$page = str_replace('</head>',
  "<link rel=\"canonical\" href=\"" . h($url) . "\">\n"
  . "<link rel=\"alternate\" hreflang=\"en\" href=\"" . h($enUrl) . "\">\n"
  . "<link rel=\"alternate\" hreflang=\"th\" href=\"" . h($thUrl) . "\">\n"
  . "<link rel=\"alternate\" hreflang=\"x-default\" href=\"" . h($enUrl) . "\">\n"
  . "<meta property=\"og:url\" content=\"" . h($url) . "\">\n"
  . "<script type=\"application/ld+json\" id=\"product-jsonld\" data-server>\n" . $ld . "\n</script>\n</head>", $page);

// ---- body: the product as plain HTML (the script replaces it with the interactive version) ----
// Description: plain lines stay text, "- " lines become bullets (same rules as the script).
$descHtml = ''; $bullets = [];
$flush = function () use (&$descHtml, &$bullets) {
  if ($bullets) { $descHtml .= '<ul class="pd-desc-list"><li>' . implode('</li><li>', array_map('h', $bullets)) . '</li></ul>'; $bullets = []; }
};
foreach (preg_split('/\r?\n/', $desc) as $line) {
  if (preg_match('/^\s*[-•*]\s+(.*)$/u', $line, $m)) { $bullets[] = $m[1]; }
  else { $flush(); if (trim($line) !== '') $descHtml .= ($descHtml ? '<br>' : '') . h(trim($line)); }
}
$flush();
$specsHtml = '';
foreach ($specs as $k => $v) {
  $lines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $v)), 'strlen'));
  $val = count($lines) > 1 ? '<ul><li>' . implode('</li><li>', array_map('h', $lines)) . '</li></ul>' : h($lines[0] ?? '');
  $specsHtml .= '<div class="pd-meta-row' . (count($lines) > 1 ? ' pd-meta-stack' : '') . '"><span>' . h($k) . '</span><span>' . $val . '</span></div>';
}
$detail = ($images ? '<div class="pd-image"><img src="' . h(ib_img_src($images[0])) . '" alt="' . h($name) . '"></div>' : '')
  . '<div class="pd-info">'
  . '<p class="eyebrow">' . h($t($category)) . '</p>'
  . '<h1>' . h($name) . '</h1>'
  . '<p class="pd-price">' . h(ib_price_text($p)) . '</p>'
  . ($soldOut ? '<p class="form-note">' . h($t('Sold out')) . '</p>' : '')
  . '<div class="pd-details"><div class="pd-desc">' . $descHtml . '</div><div class="pd-meta">' . $specsHtml . '</div></div>'
  . '</div>';
$page = str_replace('<div class="product-detail" id="product-detail"></div>',
  '<div class="product-detail" id="product-detail" data-prerendered>' . $detail . '</div>', $page);

// Related products as real links, so crawlers can follow them without JavaScript.
$others = array_slice(array_values(array_filter($rows, function ($r) use ($p) { return $r['slug'] !== $p['slug']; })), 0, 3);
$cards = implode('', array_map(function ($r) use ($th, $t) { return ib_card($r, $th, $t); }, $others));
$page = str_replace('<div class="product-grid" id="related-grid"></div>', '<div class="product-grid" id="related-grid">' . $cards . '</div>', $page);

echo $page;
