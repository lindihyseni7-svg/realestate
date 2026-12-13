<?php
/** Map markers as JSON for site.js: only the fields a popup needs. @var array $points */
$data = array_map(static fn ($p) => [
    'lat' => (float) $p['lat'],
    'lng' => (float) $p['lng'],
    'title' => $p['title'],
    'price' => money($p['price'], $p['purpose']),
    'short' => $p['purpose'] === 'rent' ? number($p['price']) . ' €' : ((float) $p['price'] >= 1000000 ? round((float) $p['price'] / 1000000, 1) . 'M €' : round((float) $p['price'] / 1000) . 'k €'),
    'type' => $p['type_name'],
    'place' => $p['location_name'],
    'url' => url('/properties/' . $p['slug']),
    'img' => upload_url($p['cover']),
    'purpose' => $p['purpose'],
], $points);
?>
<script type="application/json" id="<?= e($id ?? 'map-points') ?>"><?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
