// Galerie WebGL des pages catégories (phase 5). Chaque photo de la grille HTML est
// redessinée par la carte graphique sur un plan, à la même place et à la même taille.
// La grille HTML reste la vraie page : liens, textes alternatifs, clavier, visionneuse.
// Le canvas est posé par-dessus, en `pointer-events: none` : les clics passent au travers.
//
// Deux effets, pilotés par des « uniforms » (valeurs envoyées aux shaders à chaque image) :
//  - uVelocity : la vitesse du défilement courbe les plans, comme une feuille qu'on tire ;
//  - uRipple   : à l'appui sur une photo, une onde part du point touché pendant que la
//                visionneuse s'ouvre (transition d'ouverture).
//
// Chargé seulement si le visiteur accepte les animations et que WebGL 2 existe (front.js).
import {
  Mesh,
  OrthographicCamera,
  PlaneGeometry,
  Scene,
  ShaderMaterial,
  SRGBColorSpace,
  TextureLoader,
  Vector2,
  WebGLRenderer,
} from 'three';
import gsap from 'gsap';

const vertexShader = /* glsl */ `
  uniform float uVelocity;   // vitesse du défilement, en pixels par image (bornée)
  uniform vec2 uSize;        // taille du plan à l'écran, en pixels
  varying vec2 vUv;

  void main() {
    vUv = uv;
    vec3 pos = position;
    // Courbure : le centre du plan (uv.x = 0,5) se décale plus que ses bords.
    // sin(uv.x * PI) vaut 0 sur les bords et 1 au centre.
    float bend = sin(uv.x * 3.14159265);
    pos.y -= bend * uVelocity * 0.9 / uSize.y;
    gl_Position = projectionMatrix * modelViewMatrix * vec4(pos, 1.0);
  }
`;

const fragmentShader = /* glsl */ `
  uniform sampler2D uTexture;
  uniform vec2 uCover;       // recadrage façon object-fit: cover
  uniform float uVelocity;
  uniform float uRipple;     // 0 → 1 pendant l'onde d'ouverture
  uniform vec2 uPointer;     // point touché, en coordonnées uv du plan
  uniform float uAlpha;      // opacité de l'élément HTML (apparition au scroll)
  varying vec2 vUv;

  void main() {
    vec2 uv = (vUv - 0.5) * uCover + 0.5;

    // Onde : un anneau qui grandit depuis le point touché et déforme l'image.
    float d = distance(vUv, uPointer);
    float ring = smoothstep(0.12, 0.0, abs(d - uRipple * 1.2)) * (1.0 - uRipple);
    uv += normalize(vUv - uPointer + 1e-4) * ring * 0.035;
    // Léger zoom pendant l'onde : l'image « avance » vers la visionneuse.
    uv = (uv - 0.5) * (1.0 - uRipple * (1.0 - uRipple) * 0.16) + 0.5;

    // Séparation des couches rouge / bleu à grande vitesse : la vitesse se lit dans l'image.
    float shift = uVelocity * 0.00035;
    vec4 color = texture2D(uTexture, uv);
    color.r = texture2D(uTexture, uv + vec2(0.0, shift)).r;
    color.b = texture2D(uTexture, uv - vec2(0.0, shift)).b;

    gl_FragColor = vec4(color.rgb, color.a * uAlpha);
    #include <colorspace_fragment>
  }
`;

export function initGalleryWebGL(grid, lenis) {
  const items = [...grid.querySelectorAll('.photo-grid__item')];
  if (items.length === 0) return;

  const canvas = document.createElement('canvas');
  canvas.className = 'gallery-webgl';
  canvas.setAttribute('aria-hidden', 'true');
  document.body.append(canvas);

  const renderer = new WebGLRenderer({ canvas, alpha: true, antialias: true, powerPreference: 'high-performance' });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
  renderer.outputColorSpace = SRGBColorSpace;

  // Caméra orthographique en pixels : 1 unité = 1 pixel CSS, origine en haut à gauche.
  // On place donc un plan avec les mêmes chiffres que getBoundingClientRect().
  const camera = new OrthographicCamera(0, 1, 0, -1, -10, 10);
  const scene = new Scene();
  const geometry = new PlaneGeometry(1, 1, 24, 24); // subdivisé pour que la courbure soit lisse
  const loader = new TextureLoader();
  const planes = [];

  function resize() {
    // clientWidth : largeur sans la barre de défilement (sinon décalage sous Windows)
    const w = document.documentElement.clientWidth;
    const h = document.documentElement.clientHeight;
    renderer.setSize(w, h, false);
    camera.right = w;
    camera.bottom = -h;
    camera.updateProjectionMatrix();
  }
  resize();
  window.addEventListener('resize', resize);

  items.forEach((item) => {
    const img = item.querySelector('img');
    if (!img) return;
    const material = new ShaderMaterial({
      vertexShader,
      fragmentShader,
      transparent: true,
      uniforms: {
        uTexture: { value: null },
        uCover: { value: new Vector2(1, 1) },
        uSize: { value: new Vector2(1, 1) },
        uVelocity: { value: 0 },
        uRipple: { value: 0 },
        uPointer: { value: new Vector2(0.5, 0.5) },
        uAlpha: { value: 1 },
      },
    });
    const mesh = new Mesh(geometry, material);
    mesh.visible = false;
    scene.add(mesh);
    const plane = { item, img, mesh, material, ready: false, near: false, imageRatio: 1 };
    planes.push(plane);

    // La texture reprend l'image déjà choisie par le navigateur (srcset) : pas de second
    // téléchargement, elle sort du cache. Tant qu'elle n'est pas prête, la photo HTML reste visible.
    const load = () => loader.load(img.currentSrc || img.src, (texture) => {
      texture.colorSpace = SRGBColorSpace;
      material.uniforms.uTexture.value = texture;
      plane.imageRatio = texture.image.width / texture.image.height;
      plane.ready = true;
      item.classList.add('is-webgl'); // le CSS masque alors la photo HTML (opacity: 0)
    });
    if (img.complete && img.naturalWidth > 0) load();
    else img.addEventListener('load', load, { once: true });

    // Transition d'ouverture : l'onde part dès l'appui (avant le clic), pour répondre sans délai.
    item.addEventListener('pointerdown', (event) => {
      const rect = item.getBoundingClientRect();
      material.uniforms.uPointer.value.set(
        (event.clientX - rect.left) / rect.width,
        1 - (event.clientY - rect.top) / rect.height,
      );
      gsap.fromTo(material.uniforms.uRipple, { value: 0 }, { value: 1, duration: 0.9, ease: 'expo.out' });
    });
  });

  // Seuls les plans proches de l'écran sont mesurés et dessinés à chaque image.
  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      const plane = planes.find((p) => p.item === entry.target);
      if (plane) plane.near = entry.isIntersecting;
    });
  }, { rootMargin: '25% 0px' });
  planes.forEach((p) => observer.observe(p.item));

  let velocity = 0;
  let running = true;

  function render() {
    if (!running) return;
    // Vitesse amortie et bornée : l'effet reste discret même sur un grand coup de molette.
    const target = Math.max(-60, Math.min(60, lenis?.velocity ?? 0));
    velocity += (target - velocity) * 0.12;

    planes.forEach((p) => {
      const show = p.ready && p.near;
      p.mesh.visible = show;
      if (!show) return;
      const r = p.item.getBoundingClientRect();
      p.mesh.position.set(r.left + r.width / 2, -(r.top + r.height / 2), 0);
      p.mesh.scale.set(r.width, r.height, 1);
      const u = p.material.uniforms;
      u.uSize.value.set(r.width, r.height);
      // object-fit: cover — on ne montre que la partie de l'image qui remplit le cadre
      const boxRatio = r.width / r.height;
      if (p.imageRatio > boxRatio) u.uCover.value.set(boxRatio / p.imageRatio, 1);
      else u.uCover.value.set(1, p.imageRatio / boxRatio);
      u.uVelocity.value = velocity;
      // L'apparition au scroll (motion.js) anime l'opacité de l'élément : on la suit.
      u.uAlpha.value = p.item.style.opacity === '' ? 1 : parseFloat(p.item.style.opacity);
    });
    renderer.render(scene, camera);
  }
  gsap.ticker.add(render); // même horloge que Lenis et ScrollTrigger

  // Pause quand la grille est loin de l'écran, quand l'onglet est caché ou la visionneuse ouverte.
  const dialog = document.querySelector('[data-lightbox]');
  let gridVisible = true;
  const update = () => {
    running = gridVisible && !document.hidden && !dialog?.open;
    canvas.hidden = !gridVisible;
  };
  new IntersectionObserver(([entry]) => { gridVisible = entry.isIntersecting; update(); })
    .observe(grid);
  document.addEventListener('visibilitychange', update);
  if (dialog) {
    new MutationObserver(() => {
      // La visionneuse s'ouvre en fondu : on laisse l'onde se jouer avant la pause.
      if (dialog.open) setTimeout(update, 900);
      else update();
    }).observe(dialog, { attributes: true, attributeFilter: ['open'] });
  }

  // Contexte WebGL perdu (pilote graphique réinitialisé) : retour à la grille HTML seule.
  canvas.addEventListener('webglcontextlost', () => {
    running = false;
    canvas.remove();
    items.forEach((item) => item.classList.remove('is-webgl'));
  });
}
