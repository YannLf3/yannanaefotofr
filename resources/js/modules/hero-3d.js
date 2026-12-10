// Scène 3D du hero : une photo de la Brenta (le refuge Brentei sous le Crozzon) projetée
// depuis la caméra sur une géométrie construite pour elle dans Blender
// (resources/3d/refuge.glb, méthode et scripts dans resources/3d/pipeline/).
//
// Principe de la projection : le maillage a été bâti autour d'une caméra placée à
// l'origine et qui regarde vers -z. Depuis ce point exact, on voit la photo à l'identique ;
// en s'en écartant un peu, ses plans de profondeur (prairie et refuge, falaise, sommet,
// fond du vallon) glissent les uns par rapport aux autres. Les mouvements restent donc petits, et on
// cadre 8 % plus serré que la photo pour ne jamais voir les bords du maillage.
//
// Ce module n'est chargé que si le visiteur accepte les animations et que WebGL 2 existe
// (voir front.js). Sinon, l'image fixe (public/3d/refuge-fallback*.webp) reste affichée :
// c'est aussi elle qui compte pour le LCP, car elle est dans le HTML dès le départ. Elle est
// cadrée comme la caméra au repos, donc le fondu vers le canvas ne fait rien bouger.
//
// Rendu « à la demande » : on ne redessine que lorsque la caméra bouge ou que la taille
// change. Une scène immobile ne consomme donc rien (batterie, ventilateur).
import {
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
import modelUrl from '../../3d/refuge.glb?url';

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
const BASE_DEPTH = 34.7; // distance du refuge (point visé par la caméra)
const OVERSCAN = 1.08; // marge de cadrage pour la parallaxe (même valeur que les images de repli)

// Amplitude des mouvements, en unités de scène
const DOLLY = 3.0; // avance vers la paroi sur toute la durée de l'épinglage
const RISE = 0.5; // légère montée
const POINTER_X = 0.6; // décalage maximal à la souris
const POINTER_Y = 0.3;

export async function initHero3D(hero) {
  const host = hero.querySelector('[data-hero-scene]');
  if (!host) return;

  const canvas = document.createElement('canvas');
  canvas.className = 'hero__canvas';
  canvas.setAttribute('aria-hidden', 'true'); // décor : le titre HTML porte le sens
  host.append(canvas);

  // Fond transparent : le ciel détouré laisse voir le fond --c-ink de la section
  const renderer = new WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.5)); // au-delà, coût élevé pour un gain invisible
  renderer.setClearColor(0x000000, 0);
  renderer.outputColorSpace = SRGBColorSpace; // pas de tone mapping : couleurs de la photo intactes

  const scene = new Scene();
  const camera = new PerspectiveCamera(30, 1, 0.5, 120);
  const target = new Vector3(0, 0, -BASE_DEPTH);

  const draco = new DRACOLoader();
  const gltf = await new GLTFLoader().setDRACOLoader(draco).loadAsync(modelUrl);
  draco.dispose(); // libère le worker : le modèle est décodé

  // Le GLB porte un matériau « base noire + photo en émission » (le seul moyen d'exprimer
  // un rendu non éclairé depuis Blender). On le remplace par un MeshBasicMaterial qui
  // affiche la texture telle quelle, alpha du détourage compris.
  const anisotropy = renderer.capabilities.getMaxAnisotropy();
  gltf.scene.traverse((node) => {
    if (!node.isMesh) return;
    const source = node.material;
    const map = source.emissiveMap;
    map.colorSpace = SRGBColorSpace;
    map.anisotropy = anisotropy; // la paroi est vue en biais : évite le flou des mipmaps
    node.material = new MeshBasicMaterial({ map, transparent: true, alphaTest: 0.02 });
    source.map?.dispose(); // texture de base (alpha seul) devenue inutile
    source.dispose();
  });
  scene.add(gltf.scene);

  // Défilement (0..1) et pointeur (-1..1), lissés par GSAP
  const state = { progress: 0, px: 0, py: 0 };
  let needsRender = true;
  const markDirty = () => { needsRender = true; };

  function placeCamera() {
    camera.position.set(
      state.px * POINTER_X,
      state.progress * RISE + state.py * POINTER_Y,
      -state.progress * DOLLY,
    );
    camera.lookAt(target);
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

  // Défilement : la section reste épinglée pendant 120 % de la hauteur d'écran et la caméra
  // avance vers la paroi. scrub: 1 = la caméra rattrape le défilement en une seconde.
  // Le titre reste lisible pendant la première moitié du trajet, puis s'efface en montant.
  // L'en-tête est collant : l'épinglage commence quand le hero touche son bord inférieur,
  // c'est-à-dire dès le haut de la page.
  const header = document.querySelector('[data-site-header]');
  const timeline = gsap.timeline({
    scrollTrigger: {
      trigger: hero,
      start: () => `top ${header?.offsetHeight ?? 0}px`,
      end: '+=120%',
      pin: true,
      scrub: 1,
      onUpdate(self) {
        state.progress = self.progress;
        markDirty();
      },
    },
  });
  timeline.to(hero.querySelector('.hero__content'), { opacity: 0, y: -60, ease: 'none', duration: 0.55 }, 0.45);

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
