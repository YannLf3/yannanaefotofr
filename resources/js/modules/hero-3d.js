// Scène 3D du hero : une photo de la Brenta (le refuge Brentei sous le Crozzon) découpée en
// cinq calques, chacun posé à sa profondeur (resources/3d/traversee.glb, méthode et scripts
// dans resources/3d/pipeline/ : layers_refuge.py puis build_layers_blender.py).
//
// Principe : les calques ont été bâtis autour d'une caméra placée à l'origine et qui
// regarde vers -z. Depuis ce point exact, leur empilement redonne la photo. Au défilement,
// la caméra plonge dans le vallon : la prairie et le refuge passent dessous, la falaise et
// le sommet s'écartent sur les côtés, puis le brouillard monte et se referme sur l'encre de
// la section. Ce qui était caché derrière chaque calque a été comblé automatiquement :
// c'est flou de près, d'où le brouillard qui monte pendant la seconde moitié du trajet.
// Au repos, on cadre 8 % plus serré que la photo pour ne jamais voir ses bords.
//
// Ce module n'est chargé que si le visiteur accepte les animations et que WebGL 2 existe
// (voir front.js). Sinon, l'image fixe (public/3d/refuge-fallback*.webp) reste affichée :
// c'est aussi elle qui compte pour le LCP, car elle est dans le HTML dès le départ. Elle est
// cadrée comme la caméra au repos, donc le fondu vers le canvas ne fait rien bouger.
//
// Rendu « à la demande » : on ne redessine que lorsque la caméra bouge ou que la taille
// change. Une scène immobile ne consomme donc rien (batterie, ventilateur).
import {
  Color,
  Fog,
  MathUtils,
  MeshBasicMaterial,
  PerspectiveCamera,
  Scene,
  SRGBColorSpace,
  Vector3,
  WebGLRenderer,
} from 'three';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { DRACOLoader } from 'three/examples/jsm/loaders/DRACOLoader.js';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import modelUrl from '../../3d/traversee.glb?url';

gsap.registerPlugin(ScrollTrigger);

// Décodeur Draco (décompresse la géométrie du GLB, en WebAssembly, dans un worker) :
// three.js le déclare lui-même avec new URL(…, import.meta.url), donc Vite le copie dans
// le build avec un nom hashé. En dev, three est exclu du pré-bundling (vite.config.js)
// pour que ce chemin relatif reste valide.

// Caméra de la photo (brentei_10.jpg) : Panasonic FZ300, focale réelle 13 mm, image
// recadrée en 3994 x 2493, soit 6,161 mm de capteur en largeur. Ces valeurs sont celles
// passées au script Blender : les changer désaligne la photo et la géométrie.
const PHOTO_ASPECT = 3994 / 2493;
const HALF_TAN_H = 6.161 / 13.0 / 2; // tangente du demi-champ horizontal
const HALF_TAN_V = HALF_TAN_H / PHOTO_ASPECT;
const BASE_DEPTH = 34.7; // distance de référence des calques (le refuge est à 0,9 ×)
const OVERSCAN = 1.08; // marge de cadrage pour la parallaxe (même valeur que les images de repli)

// Trajet, en unités de scène. Profondeurs des calques : prairie 24-44, refuge 31,
// falaise 37-52 (bord droit à x = -1,1), sommet 62-73 (bord gauche à x = +2), fond 90.
const DIVE_END = 0.9; // part du défilement consacrée à l'avancée
const DIVE_Z = 76; // la caméra s'arrête à 14 unités du fond
const DIVE_X = 0.4; // vers le milieu du passage entre falaise et sommet
const DIVE_ARC = 1.2; // bosse de la trajectoire : passe au-dessus du toit du refuge (y = -1,8)
const DIVE_Y_END = -2.5; // puis redescend, la prairie passée, face à la paroi du fond
const POINTER_X = 0.6; // décalage maximal à la souris, au repos
const POINTER_Y = 0.3;
const POINTER_DIVE = 0.3; // part du décalage gardée au fond du vallon (on frôle les parois)

// Brouillard : la couleur du brouillard de la photo, puis l'encre de la section
const FOG_PHOTO = new Color(0xafbac7); // médiane du brouillard au centre de la photo
const FOG_INK = new Color(0x211d20); // --c-ink
const FOG_START = 0.6; // le brouillard commence à monter
const FOG_INK_START = 0.75; // il vire à l'encre

export async function initHero3D(hero) {
  const host = hero.querySelector('[data-hero-scene]');
  if (!host) return;

  const canvas = document.createElement('canvas');
  canvas.className = 'hero__canvas';
  canvas.setAttribute('aria-hidden', 'true'); // décor : le titre HTML porte le sens
  host.append(canvas);

  // Fond transparent : à la fin du trajet, le brouillard rejoint le fond --c-ink de la section
  const renderer = new WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.5)); // au-delà, coût élevé pour un gain invisible
  renderer.setClearColor(0x000000, 0);
  renderer.outputColorSpace = SRGBColorSpace; // pas de tone mapping : couleurs de la photo intactes

  const scene = new Scene();
  scene.fog = new Fog(FOG_PHOTO.clone(), 1000, 1001); // éteint au repos
  const camera = new PerspectiveCamera(30, 1, 0.1, 200);
  const target = new Vector3();

  const draco = new DRACOLoader();
  const gltf = await new GLTFLoader().setDRACOLoader(draco).loadAsync(modelUrl);
  draco.dispose(); // libère le worker : le modèle est décodé

  // Le GLB porte un matériau « base noire + photo en émission » (le seul moyen d'exprimer
  // un rendu non éclairé depuis Blender). On le remplace par un MeshBasicMaterial qui
  // affiche la texture telle quelle. Les objets s'appellent L<ordre>_<nom> : le fond (L0)
  // est opaque, les autres calques sont dessinés par-dessus, du plus loin au plus proche,
  // avec leur bord fondu.
  const anisotropy = renderer.capabilities.getMaxAnisotropy();
  gltf.scene.traverse((node) => {
    if (!node.isMesh) return;
    const order = Number(/^L(\d+)_/.exec(node.name)?.[1] ?? 0);
    const source = node.material;
    const map = source.emissiveMap;
    map.colorSpace = SRGBColorSpace;
    map.anisotropy = anisotropy; // les parois sont vues en biais : évite le flou des mipmaps
    node.material = order === 0
      ? new MeshBasicMaterial({ map })
      : new MeshBasicMaterial({ map, transparent: true, depthWrite: false });
    node.renderOrder = order;
    source.map?.dispose(); // texture de base (alpha seul) devenue inutile
    source.dispose();
  });
  scene.add(gltf.scene);

  // Défilement (0..1) et pointeur (-1..1), lissés par GSAP
  const state = { progress: 0, px: 0, py: 0 };
  let needsRender = true;
  const markDirty = () => { needsRender = true; };

  const easeDive = gsap.parseEase('power2.inOut');
  const fogColor = new Color();

  function placeCamera() {
    const p = state.progress;
    const k = easeDive(Math.min(p / DIVE_END, 1));
    const reach = 1 - (1 - POINTER_DIVE) * k;
    const x = k * DIVE_X;
    const y = DIVE_ARC * 4 * k * (1 - k) + DIVE_Y_END * k ** 3;
    const z = -k * DIVE_Z;
    camera.position.set(x + state.px * POINTER_X * reach, y + state.py * POINTER_Y * reach, z);
    // Le point visé avance avec la caméra, sans suivre la souris : la souris fait donc
    // pivoter légèrement la vue, comme au repos sur la version précédente.
    target.set(x, y, z - BASE_DEPTH);
    camera.lookAt(target);

    // Brouillard : éteint, puis de plus en plus dense, puis couleur de l'encre
    const f = MathUtils.clamp((p - FOG_START) / (1 - FOG_START), 0, 1);
    if (f === 0) {
      scene.fog.near = 1000;
      scene.fog.far = 1001;
    } else {
      // Portée divisée par 30 entre le début et la fin, à rythme régulier : de 200 unités
      // (rien n'est voilé) à 7 (le fond, à 14 unités de la caméra arrêtée, disparaît)
      scene.fog.far = 200 * (7 / 200) ** f;
      scene.fog.near = scene.fog.far * 0.3;
    }
    const ink = MathUtils.clamp((p - FOG_INK_START) / (1 - FOG_INK_START), 0, 1);
    scene.fog.color.copy(fogColor.copy(FOG_PHOTO).lerp(FOG_INK, ink));
  }

  // Cadrage « cover » : la photo remplit la section quel que soit son format, comme
  // object-fit: cover sur l'image de repli.
  function resize() {
    const { clientWidth: w, clientHeight: h } = host;
    if (w === 0 || h === 0) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    const halfTanV = camera.aspect > PHOTO_ASPECT ? HALF_TAN_H / camera.aspect : HALF_TAN_V;
    camera.fov = MathUtils.radToDeg(2 * Math.atan(halfTanV / OVERSCAN));
    camera.updateProjectionMatrix();
    markDirty();
  }
  new ResizeObserver(resize).observe(host);
  resize();

  // Défilement : la section reste épinglée pendant 250 % de la hauteur d'écran, le temps de
  // la plongée. scrub: 1 = la caméra rattrape le défilement en une seconde.
  // Le titre s'efface en montant dès le début de l'avancée.
  // L'en-tête est collant : l'épinglage commence quand le hero touche son bord inférieur,
  // c'est-à-dire dès le haut de la page.
  const header = document.querySelector('[data-site-header]');
  const timeline = gsap.timeline({
    scrollTrigger: {
      trigger: hero,
      start: () => `top ${header?.offsetHeight ?? 0}px`,
      end: '+=250%',
      pin: true,
      scrub: 1,
      onUpdate(self) {
        state.progress = self.progress;
        markDirty();
      },
    },
  });
  timeline.to(hero.querySelector('.hero__content'), { opacity: 0, y: -60, ease: 'none', duration: 0.25 }, 0.05);
  timeline.fromTo(hero, { '--hero-veil': 1 }, { '--hero-veil': 0.2, ease: 'none', duration: 0.25 }, 0.05);
  timeline.set({}, {}, 1); // la timeline dure 1 : les positions ci-dessus sont des parts du défilement

  // Souris seulement : sur écran tactile, le défilement suffit
  if (window.matchMedia('(pointer: fine)').matches) {
    const toX = gsap.quickTo(state, 'px', { duration: 1.2, ease: 'power3.out', onUpdate: markDirty });
    const toY = gsap.quickTo(state, 'py', { duration: 1.2, ease: 'power3.out', onUpdate: markDirty });
    window.addEventListener('pointermove', (event) => {
      toX((event.clientX / window.innerWidth) * 2 - 1);
      toY(1 - (event.clientY / window.innerHeight) * 2);
    }, { passive: true });
  }

  let visible = true;
  new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; markDirty(); }).observe(hero);

  gsap.ticker.add(() => {
    if (!needsRender || !visible || document.hidden) return;
    needsRender = false;
    placeCamera();
    renderer.render(scene, camera);
    canvas.classList.add('is-ready'); // fondu depuis l'image fixe
  });

  canvas.addEventListener('webglcontextlost', () => canvas.remove()); // l'image fixe reprend la place
}
