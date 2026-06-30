<?php

declare(strict_types=1);

// Builds the social card: a BNM "currency board" with the headline rates and
// their trend arrows. Representative values, for illustration.

$rows = [
    ['code' => 'EUR', 'rate' => '20.10', 'trend' => 'up'],
    ['code' => 'USD', 'rate' => '17.30', 'trend' => 'down'],
    ['code' => 'RON', 'rate' => '3.82', 'trend' => 'up'],
    ['code' => 'UAH', 'rate' => '0.39', 'trend' => 'up'],
];

$board = '';
foreach ($rows as $r) {
    $up = $r['trend'] === 'up';
    $arrow = $up ? '&#9650;' : '&#9660;';
    $color = $up ? '#34d399' : '#f87171';
    $board .= <<<ROW
    <div class="row">
      <span class="pair"><span class="code">{$r['code']}</span><span class="base">/ MDL</span></span>
      <span class="rate">{$r['rate']}</span>
      <span class="arrow" style="color:{$color}">{$arrow}</span>
    </div>
    ROW;
}

$html = <<<HTML
<!doctype html><html><head><meta charset="utf-8"><style>
*{margin:0;padding:0;box-sizing:border-box}
html,body{width:1280px;height:640px}
body{font-family:'DejaVu Sans',Verdana,sans-serif;background:#0b1020;color:#e7ecf5;overflow:hidden;position:relative}
.glow{position:absolute;width:720px;height:720px;right:-160px;top:-160px;border-radius:50%;background:radial-gradient(circle,rgba(52,211,153,.16),transparent 62%)}
.wrap{position:absolute;inset:0;display:flex;align-items:center;padding:0 80px}
.left{flex:1}
.kicker{font-size:18px;letter-spacing:.32em;text-transform:uppercase;color:#5eead4;font-weight:bold;margin-bottom:18px}
h1{font-size:58px;line-height:1.05;font-weight:bold;letter-spacing:-.5px}
h1 .accent{color:#34d399}
.tag{margin-top:22px;font-size:22px;line-height:1.5;color:#aab6cc;max-width:430px}
.chips{margin-top:36px;display:flex;gap:14px}
.chip{font-size:18px;font-weight:bold;padding:10px 18px;border:1px solid #24324d;border-radius:999px;color:#cfe0f5;background:#121a2e}
.board{width:430px;margin-left:40px;background:#0f1730;border:1px solid #1e2b48;border-radius:22px;padding:14px 26px;box-shadow:0 30px 60px rgba(0,0,0,.35)}
.row{display:flex;align-items:center;padding:18px 4px;border-bottom:1px solid #1a2540}
.row:last-child{border-bottom:none}
.pair{flex:1;display:flex;align-items:baseline;gap:8px}
.code{font-size:26px;font-weight:bold;color:#e7ecf5}
.base{font-size:15px;color:#6b7a99}
.rate{font-size:28px;font-weight:bold;color:#dfe7f5;font-variant-numeric:tabular-nums;margin-right:18px}
.arrow{font-size:20px;width:22px;text-align:center}
.meta{position:absolute;left:80px;bottom:40px;font-size:16px;color:#5d6b85;letter-spacing:.04em}
</style></head><body>
<div class="glow"></div>
<div class="wrap">
  <div class="left">
    <div class="kicker">Official BNM rates</div>
    <h1>BNM <span class="accent">rates</span><br>for Laravel</h1>
    <div class="tag">Fetch, store and convert the National Bank of Moldova exchange rates, on a schedule.</div>
    <div class="chips"><div class="chip">Laravel 12 · 13</div><div class="chip">PHP 8.3+</div></div>
  </div>
  <div class="board">$board</div>
</div>
<div class="meta">ihangan/laravel-moldova-exchange-rates</div>
</body></html>
HTML;

file_put_contents(__DIR__.'/social-card.html', $html);
echo "wrote art/social-card.html\n";
