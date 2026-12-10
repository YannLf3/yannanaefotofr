// Scène 3D du hero (phase 5) : le relief modélisé dans Blender (resources/3d/relief.glb),
// posé au bord d'un lac qui le reflète, comme sur la photo de référence de la Brenta.
// La caméra glisse sur une courbe (CatmullRom) pendant que le visiteur fait défiler la page :
// la section est épinglée, la progression du défilement devient la position sur la courbe.
//
// Ce module n'est chargé que si le visiteur accepte les animations et que WebGL 2 existe
// (voir front.js). Sinon, l'image fixe du relief (public/3d/) reste affichée : c'est aussi
// elle qui compte pour le LCP, car elle est dans le HTML dès le départ.
//
// Rendu « à la demande » : on ne redessine que lorsque la caméra bouge ou que la taille
// change. Une scène immobile ne consomme donc rien (batterie, ventilateur).
import {
  CatmullRomCurve3,
  Color,
  DirectionalLight,
  Fog,
  HemisphereLight,
  MeshStandardMaterial,
  PerspectiveCamera,
  PlaneGeometry,
  Scene,
  SRGBColorSpace,
  Vector3,
  WebGLRenderer,
} from 'three';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { DRACOLoader } from 'three/examples/jsm/loaders/DRACOLoader.js';
import { Reflector } from 'three/examples/jsm/objects/Reflector.js';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import reliefUrl from '../../3d/relief.glb?url';

gsap.registerPlugin(ScrollTrigger);

const INK = '#211D20'; // --c-ink : fond de la section, brume et horizon

// Décodeur Draco (décompresse la géométrie du GLB, en WebAssembly, dans un worker) :
// three.js le déclare lui-même avec new URL(…, import.meta.url), donc Vite le copie dans
// le build avec un nom hashé. Rien à configurer, en dev comme en production.

// Trajet de la caméra (repère three.js : y vers le haut, le massif est vers -z).
// Départ au ras du lac, face au massif comme sur la photo ; arrivée en surplomb, de trois quarts.
// La caméra reste à distance : de trop près, la carte de hauteurs paraît molle.
const CAMERA_PATH = new CatmullRomCurve3([
  new Vector3(0.0, 0.85, 10.0),
  new Vector3(1.6, 1.3, 9.6),
  new Vector3(3.6, 2.5, 9.0),
  new Vector3(6.0, 4.2, 8.0),
]);
// Point regardé : il glisse lui aussi, du dôme central vers les campaniles.
const TARGET_PATH = new CatmullRomCurve3([
  new Vector3(0.0, 1.25, -2.0),
  new Vector3(0.3, 1.2, -2.0),
  new Vector3(0.8, 1.0, -2.0),
  new Vector3(1.2, 0.8, -2.0),
]);

// Eau : le reflet calculé par Reflector, assombri, légèrement ridé, et fondu dans la
// brume au loin (le matériau du reflet n'utilise pas la brume de three.js : on la refait).
const waterShader = {
  name: 'LakeShader',
  uniforms: {
    color: { value: null },
    tDiffuse: { value: null },
    textureMatrix: { value: null },
    uFogColor: { value: new Color(INK) },
    uFogNear: { value: 9 },
    uFogFar: { value: 26 },
  },
  vertexShader: /* glsl */ `
    uniform mat4 textureMatrix;
    varying vec4 vUv;
    varying vec3 vWorld;
    void main() {
      vUv = textureMatrix * vec4(position, 1.0);   // coordonnées dans l'image du reflet
      vWorld = (modelMatrix * vec4(position, 1.0)).xyz;
      gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
    }
  `,
  fragmentShader: /* glsl */ `
    uniform vec3 color;
    uniform sampler2D tDiffuse;
    uniform vec3 uFogColor;
    uniform float uFogNear;
    uniform float uFogFar;
    varying vec4 vUv;
    varying vec3 vWorld;
    void main() {
      vec4 uv = vUv;
      // Petites rides fixes : le reflet se brise un peu, comme une eau calme mais réelle
      uv.xy += vec2(sin(vWorld.z * 6.0 + vWorld.x * 1.5), cos(vWorld.x * 5.0 + vWorld.z)) * 0.0012 * uv.w;
      vec3 reflection = texture2DProj(tDiffuse, uv).rgb * color;
      float fog = smoothstep(uFogNear, uFogFar, distance(cameraPosition, vWorld));
      gl_FragColor = vec4(mix(reflection, uFogColor, fog), 1.0);
      #include <colorspace_fragment>
    }
  `,
};

export async function initHero3D(hero) {
  const host = hero.querySelector('[data-hero-scene]');
  if (!host) return;

  const canvas = document.createElement('canvas');
  canvas.className = 'hero__canvas';
  canvas.setAttribute('aria-hidden', 'true'); // décor : le titre HTML porte le sens
  host.append(canvas);

  const renderer = new WebGLRenderer({ canvas, antialias: true, powerPreference: 'high-performance' });
  const pixelRatio = Math.min(window.devicePixelRatio, 1.5); // au-delà, coût élevé pour un gain invisible
  renderer.setPixelRatio(pixelRatio);
  renderer.outputColorSpace = SRGBColorSpace;

  const scene = new Scene();
  scene.background = new Color(INK);
  scene.fog = new Fog(INK, 9, 26);

  const camera = new PerspectiveCamera(32, 1, 0.1, 60);

  // Lumière rasante venue de l'avant gauche, comme dans le rendu Blender validé,
  // et une lumière d'ambiance ciel (crème) / sol (encre) pour garder du modelé à l'ombre.
  const sun = new DirectionalLight(new Color('#F4EFE6'), 3.2);
  sun.position.set(-9, 5, 5); // devant à gauche : les parois face à nous restent éclairées
  scene.add(sun, new HemisphereLight(new Color('#F4EFE6'), new Color(INK), 0.6));

  // Lac : un grand plan miroir juste au-dessus du pied du relief (il cache aussi ses bords).
  const lake = new Reflector(new PlaneGeometry(120, 120), {
    shader: waterShader,
    color: new Color('#B9B1AB'), // reflet un peu plus sombre que la montagne
    textureWidth: 1024,
    textureHeight: 1024,
    clipBias: 0.003,
  });
  lake.rotation.x = -Math.PI / 2;
  lake.position.y = 0.03;
  scene.add(lake);

  const draco = new DRACOLoader();
  const gltf = await new GLTFLoader().setDRACOLoader(draco).loadAsync(reliefUrl);
  draco.dispose(); // libère le worker : le modèle est décodé
  const relief = gltf.scene;
  relief.traverse((node) => {
    if (node.isMesh) {
      // Les couleurs viennent des sommets (peintes dans Blender d'après le design system)
      node.material = new MeshStandardMaterial({ vertexColors: true, roughness: 1, metalness: 0 });
    }
  });
  scene.add(relief);

  let progress = 0;
  let needsRender = true;
  const position = new Vector3();
  const target = new Vector3();

  function placeCamera() {
    CAMERA_PATH.getPointAt(progress, position);
    TARGET_PATH.getPointAt(progress, target);
    camera.position.copy(position);
    camera.lookAt(target);
  }

  function resize() {
    const { clientWidth: w, clientHeight: h } = host;
    if (w === 0 || h === 0) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    // Écran étroit (téléphone) : angle plus large pour garder le massif dans le cadre
    camera.fov = w / h < 1 ? 52 : 32;
    camera.updateProjectionMatrix();
    // Le reflet est calculé à 60 % de la définition : l'eau le floute de toute façon
    lake.getRenderTarget().setSize(Math.round(w * pixelRatio * 0.6), Math.round(h * pixelRatio * 0.6));
    needsRender = true;
  }
  new ResizeObserver(resize).observe(host);
  resize();
  placeCamera();

  // Défilement : la section reste épinglée pendant 120 % de la hauteur d'écran et la caméra
  // parcourt la courbe. scrub: 1 = la caméra rattrape le défilement en une seconde.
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
        progress = self.progress;
        placeCamera();
        needsRender = true;
      },
    },
  });
  timeline.to(hero.querySelector('.hero__content'), { opacity: 0, y: -60, ease: 'none', duration: 0.55 }, 0.45);

  let visible = true;
  new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; }).observe(hero);

  gsap.ticker.add(() => {
    if (!needsRender || !visible || document.hidden) return;
    needsRender = false;
    renderer.render(scene, camera);
    canvas.classList.add('is-ready'); // fondu depuis l'image fixe
  });

  canvas.addEventListener('webglcontextlost', () => canvas.remove()); // l'image fixe reprend la place
}
