<?php
/**
 * Icônes du BO : tracés SVG maison, trait 1,5 px, 20 × 20, décoratives (le texte voisin
 * porte le sens). @var string $name
 */
$paths = [
    'dashboard' => '<rect x="3" y="3" width="6" height="8" rx="1"/><rect x="11" y="3" width="6" height="5" rx="1"/><rect x="11" y="10" width="6" height="7" rx="1"/><rect x="3" y="13" width="6" height="4" rx="1"/>',
    'text'      => '<path d="M4 5h12M4 9h12M4 13h8"/>',
    'image'     => '<rect x="3" y="4" width="14" height="12" rx="1.5"/><circle cx="7.5" cy="8" r="1.5"/><path d="M3 14l4-4 3 3 2-2 5 5"/>',
    'folder'    => '<path d="M3 6.5A1.5 1.5 0 014.5 5H8l1.5 2h6A1.5 1.5 0 0117 8.5v6a1.5 1.5 0 01-1.5 1.5h-11A1.5 1.5 0 013 14.5z"/>',
    'layers'    => '<path d="M10 3l7 3.5-7 3.5-7-3.5z"/><path d="M3 10l7 3.5 7-3.5"/><path d="M3 13.5L10 17l7-3.5"/>',
    'pen'       => '<path d="M13.5 3.5l3 3L7 16H4v-3z"/><path d="M11.5 5.5l3 3"/>',
    'tag'       => '<path d="M3 3h6l8 8-6 6-8-8z"/><circle cx="6.5" cy="6.5" r="1"/>',
    'mail'      => '<rect x="3" y="5" width="14" height="10" rx="1.5"/><path d="M3.5 5.5L10 11l6.5-5.5"/>',
    'chart'     => '<path d="M3 17h14"/><path d="M5 14V9M9 14V5M13 14v-3M17 14V7"/>',
    'settings'  => '<path d="M4 5h6M14 5h2M4 10h2M10 10h6M4 15h8"/><circle cx="12" cy="5" r="1.8"/><circle cx="8" cy="10" r="1.8"/><circle cx="14" cy="15" r="1.8"/>',
    'user'      => '<circle cx="10" cy="7" r="3"/><path d="M4 17c.8-3 3.2-4.5 6-4.5s5.2 1.5 6 4.5"/>',
    'logout'    => '<path d="M8 4H5a1 1 0 00-1 1v10a1 1 0 001 1h3"/><path d="M12 6l4 4-4 4M16 10H8"/>',
    'upload'    => '<path d="M10 13V3M6 7l4-4 4 4"/><path d="M3 13v3a1 1 0 001 1h12a1 1 0 001-1v-3"/>',
    'up'        => '<path d="M10 15V5M5.5 9.5L10 5l4.5 4.5"/>',
    'down'      => '<path d="M10 5v10M5.5 10.5L10 15l4.5-4.5"/>',
    'trash'     => '<path d="M4 6h12M8 6V4h4v2M6 6l1 11h6l1-11"/>',
    'external'  => '<path d="M11 4h5v5M16 4l-7 7"/><path d="M14 12v3a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1h3"/>',
    'check'     => '<path d="M4 10.5l4 4 8-9"/>',
    'alert'     => '<circle cx="10" cy="10" r="7"/><path d="M10 6.5v4.5M10 13.5v.01"/>',
    'grip'      => '<circle cx="7.5" cy="5" r=".9"/><circle cx="12.5" cy="5" r=".9"/><circle cx="7.5" cy="10" r=".9"/><circle cx="12.5" cy="10" r=".9"/><circle cx="7.5" cy="15" r=".9"/><circle cx="12.5" cy="15" r=".9"/>',
    'eye'       => '<path d="M2.5 10s2.8-5 7.5-5 7.5 5 7.5 5-2.8 5-7.5 5-7.5-5-7.5-5z"/><circle cx="10" cy="10" r="2.2"/>',
    'plus'      => '<path d="M10 4v12M4 10h12"/>',
];
?>
<svg class="icon" aria-hidden="true" focusable="false" width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><?= $paths[$name] ?? '' ?></svg>
