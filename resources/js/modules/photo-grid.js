/**
 * Grille justifiée (partials/photo-grid.php) : centre la dernière ligne quand elle
 * n'est pas pleine.
 *
 * En CSS, les lignes pleines s'étirent jusqu'aux bords ; la dernière reste à gauche
 * parce qu'un ::after (flex-grow: 1000) prend la place libre à droite. On mesure cette
 * place libre et on en donne la moitié en marge gauche à la première photo de la
 * dernière ligne : le ::after garde l'autre moitié, la ligne est centrée.
 * Sans JavaScript, la dernière ligne reste alignée à gauche.
 */
function rowWidth(row, gap) {
  return row.reduce((sum, item) => sum + item.getBoundingClientRect().width, 0) + gap * (row.length - 1);
}

function centerLastRow(grid) {
  const items = [...grid.children];
  if (items.length === 0) return;

  // Repartir de la mise en page CSS, puis mesurer
  items.forEach((item) => { item.style.marginInlineStart = ''; });
  const lastTop = items[items.length - 1].offsetTop;
  const row = items.filter((item) => item.offsetTop === lastTop);
  const gap = parseFloat(getComputedStyle(grid).columnGap) || 0;
  const free = grid.clientWidth - rowWidth(row, gap);
  if (free > 1) {
    row[0].style.marginInlineStart = `${free / 2}px`;
  }
}

export function initPhotoGrids(grids) {
  if (grids.length === 0) return;
  const observer = new ResizeObserver((entries) => {
    entries.forEach((entry) => centerLastRow(entry.target));
  });
  grids.forEach((grid) => observer.observe(grid));
}
