// 3D-модель автомобиля, которую можно крутить мышкой или пальцем.
// Кузов строится из тех же пропорций, что и силуэт в каталоге (includes/cars.php -> car_profiles()).
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/OrbitControls.js';
import { RoomEnvironment } from 'three/addons/RoomEnvironment.js';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { MeshoptDecoder } from 'three/addons/libs/meshopt_decoder.module.js';

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Боковой профиль: нижняя часть кузова с арками колёс. Ось X - вперёд, Y - вверх. */
function lowerShape(p) {
  const h = p.L / 2, R = p.r + 0.06;
  const fx = p.wb / 2 + 0.05, rx = -p.wb / 2 + 0.05;
  const s = new THREE.Shape();
  s.moveTo(-h, p.sill);
  for (const cx of [rx, fx]) {
    s.lineTo(cx - R, p.sill);
    s.lineTo(cx - R, p.r);
    s.absarc(cx, p.r, R, Math.PI, 0, true);   // арка над колесом
    s.lineTo(cx + R, p.sill);
  }
  s.lineTo(h - 0.12, p.sill);
  s.quadraticCurveTo(h, p.sill, h, p.sill + 0.12);
  s.lineTo(h, p.nose);
  // капот плавно поднимается от носа к лобовому стеклу
  s.quadraticCurveTo(h - 0.04, p.nose + 0.1, h - 0.4, p.nose + 0.13);
  s.quadraticCurveTo(h - p.hood * 0.7, p.belt - 0.04, h - p.hood + 0.05, p.belt);
  s.lineTo(-h + p.deck + 0.1, p.belt);
  s.quadraticCurveTo(-h + 0.05, p.belt - 0.01, -h, p.tail);
  s.lineTo(-h, p.sill);
  return s;
}

/** Стеклянная «теплица» салона: от линии окон до крыши. */
function cabinShape(p, inset = 0) {
  const h = p.L / 2;
  const s = new THREE.Shape();
  s.moveTo(h - p.hood - inset, p.belt);
  s.lineTo(h - p.hood - p.ws + inset * 0.6, p.roof - inset);
  s.lineTo(-h + p.deck + p.rr - inset * 0.6, p.roof - inset);
  s.lineTo(-h + p.deck + inset, p.belt);
  s.closePath();
  return s;
}

function extrude(shape, depth, bevel) {
  const g = new THREE.ExtrudeGeometry(shape, {
    depth, bevelEnabled: true, bevelThickness: bevel, bevelSize: bevel, bevelSegments: 5, curveSegments: 28,
  });
  g.translate(0, 0, -depth / 2);
  return g;
}

function buildCar(p, color) {
  const car = new THREE.Group();
  const paint = new THREE.MeshPhysicalMaterial({ color, metalness: 0.55, roughness: 0.32, clearcoat: 1, clearcoatRoughness: 0.08 });
  const glass = new THREE.MeshPhysicalMaterial({ color: 0x17293a, metalness: 0.3, roughness: 0.06, clearcoat: 1, side: THREE.DoubleSide });
  const rubber = new THREE.MeshStandardMaterial({ color: 0x15191d, roughness: 0.92 });
  const metal = new THREE.MeshStandardMaterial({ color: 0xc3ccd4, metalness: 1, roughness: 0.28 });
  const trim = new THREE.MeshStandardMaterial({ color: 0x1b2026, roughness: 0.6 });

  const bodyW = p.W - 0.16;
  car.add(new THREE.Mesh(extrude(lowerShape(p), bodyW, 0.08), paint));

  // салон в цвет кузова, стёкла - отдельными панелями поверх
  const cabW = bodyW * 0.84, bev = 0.07, h = p.L / 2;
  car.add(new THREE.Mesh(extrude(cabinShape(p), cabW, bev), paint));
  const A = [h - p.hood, p.belt], B = [h - p.hood - p.ws, p.roof], C = [-h + p.deck + p.rr, p.roof], D = [-h + p.deck, p.belt];

  // боковые окна: два стекла с центральной стойкой между ними
  const ins = 0.07, gap = 0.06;
  const lerpX = (P, Q, y) => P[0] + (Q[0] - P[0]) * (y - P[1]) / (Q[1] - P[1]);
  const yb = p.belt + ins, yt = p.roof - ins;
  const midX = (lerpX(A, B, yt) + lerpX(D, C, yt)) / 2 + 0.1;
  const win = (pts) => { const sh = new THREE.Shape(); sh.moveTo(...pts[0]); pts.slice(1).forEach((q) => sh.lineTo(...q)); sh.closePath(); return sh; };
  const sideDepth = cabW + 2 * bev + 0.012;
  for (const pts of [
    [[lerpX(A, B, yb) - ins, yb], [lerpX(A, B, yt) - ins * 0.5, yt], [midX + gap, yt], [midX + gap, yb]],
    [[midX - gap, yb], [midX - gap, yt], [lerpX(D, C, yt) + ins * 0.5, yt], [lerpX(D, C, yb) + ins, yb]],
  ]) {
    const g = new THREE.ExtrudeGeometry(win(pts), { depth: sideDepth, bevelEnabled: false });
    g.translate(0, 0, -sideDepth / 2);
    car.add(new THREE.Mesh(g, glass));
  }

  // лобовое и заднее стекло - четырёхугольники вдоль наклона, чуть снаружи кузова
  const slopeGlass = (P, Q) => {
    const dx = Q[0] - P[0], dy = Q[1] - P[1], len = Math.hypot(dx, dy);
    const ux = dx / len, uy = dy / len, nx = uy, ny = -ux;      // нормаль наружу
    const off = bev + 0.006, z = cabW / 2 * 0.94, k = 0.06;
    const p1 = [P[0] + ux * k + nx * off, P[1] + uy * k + ny * off];
    const p2 = [Q[0] - ux * k + nx * off, Q[1] - uy * k + ny * off];
    const g = new THREE.BufferGeometry();
    g.setAttribute('position', new THREE.Float32BufferAttribute([
      p1[0], p1[1], -z, p2[0], p2[1], -z, p2[0], p2[1], z, p1[0], p1[1], z], 3));
    g.setIndex([0, 1, 2, 0, 2, 3]);
    g.computeVertexNormals();
    return new THREE.Mesh(g, glass);
  };
  car.add(slopeGlass(A, B), slopeGlass(C, D));

  // фары, фонари, решётка
  const head = new THREE.MeshStandardMaterial({ color: 0xffffff, emissive: 0xdfefff, emissiveIntensity: 0.9 });
  const tailM = new THREE.MeshStandardMaterial({ color: 0x9b1020, emissive: 0xff2030, emissiveIntensity: 0.6 });
  for (const z of [-1, 1]) {
    const hl = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.08, 0.34), head);
    hl.position.set(h + 0.05, p.nose - 0.06, z * bodyW * 0.34); car.add(hl);
    const tl = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.09, 0.32), tailM);
    tl.position.set(-h - 0.05, p.tail - 0.1, z * bodyW * 0.36); car.add(tl);
  }
  const grille = new THREE.Mesh(new THREE.BoxGeometry(0.04, 0.16, bodyW * 0.42), trim);
  grille.position.set(h + 0.07, (p.sill + p.nose) / 2, 0); car.add(grille);

  // колёса
  const tireG = new THREE.CylinderGeometry(p.r, p.r, 0.25, 40); tireG.rotateX(Math.PI / 2);
  const rimG = new THREE.CylinderGeometry(p.r * 0.6, p.r * 0.6, 0.26, 24); rimG.rotateX(Math.PI / 2);
  const hubG = new THREE.CylinderGeometry(p.r * 0.16, p.r * 0.16, 0.27, 12); hubG.rotateX(Math.PI / 2);
  for (const x of [p.wb / 2 + 0.05, -p.wb / 2 + 0.05]) {
    for (const z of [-1, 1]) {
      const w = new THREE.Group();
      w.add(new THREE.Mesh(tireG, rubber), new THREE.Mesh(rimG, metal), new THREE.Mesh(hubG, trim));
      w.position.set(x, p.r, z * (bodyW / 2 - 0.02));
      car.add(w);
    }
  }
  return { car, paint };
}

/** Мягкая тень под машиной - нарисованная текстура (дешевле настоящих теней). */
function contactShadow(p) {
  const c = document.createElement('canvas'); c.width = c.height = 128;
  const g = c.getContext('2d');
  const grad = g.createRadialGradient(64, 64, 4, 64, 64, 64);
  grad.addColorStop(0, 'rgba(0,0,0,0.55)'); grad.addColorStop(1, 'rgba(0,0,0,0)');
  g.fillStyle = grad; g.fillRect(0, 0, 128, 128);
  const m = new THREE.Mesh(new THREE.PlaneGeometry(p.L * 1.35, p.W * 1.6),
    new THREE.MeshBasicMaterial({ map: new THREE.CanvasTexture(c), transparent: true, depthWrite: false }));
  m.rotation.x = -Math.PI / 2; m.position.y = 0.002;
  return m;
}

/** Загрузка готовой модели .glb: масштаб под реальную длину, центр, колёса на земле. */
async function loadModel(url, targetLength) {
  const loader = new GLTFLoader().setMeshoptDecoder(MeshoptDecoder);
  const gltf = await loader.loadAsync(url);
  const model = gltf.scene;
  // precise = true: габариты по вершинам (у сжатых моделей сохранённые габариты бывают неверными)
  const measure = () => { model.updateMatrixWorld(true); return new THREE.Box3().setFromObject(model, true); };
  let box = measure();
  let size = box.getSize(new THREE.Vector3());
  if (size.z > size.x) { model.rotation.y = Math.PI / 2; box = measure(); size = box.getSize(new THREE.Vector3()); }
  const k = targetLength / size.x;
  model.scale.setScalar(k);
  box = measure();
  const c = box.getCenter(new THREE.Vector3());
  model.position.x -= c.x; model.position.z -= c.z; model.position.y -= box.min.y;

  const paints = [];
  model.traverse((o) => {
    if (!o.isMesh) return;
    const mats = Array.isArray(o.material) ? o.material : [o.material];
    for (const m of mats) {
      if (/^paint/i.test(m.name || '') && !paints.includes(m)) paints.push(m);
      if ((m.name || '') === 'License') { m.map = null; m.color?.set(0xf4f6f8); m.needsUpdate = true; }   // номер без логотипа
    }
  });
  return { model, paints };
}

export function mountCar(el) {
  const profile = JSON.parse(el.dataset.profile);
  const color = el.dataset.color || '#8a2f3b';

  const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.domElement.setAttribute('aria-label', 'Трёхмерная модель автомобиля: потяните, чтобы повернуть');
  renderer.domElement.setAttribute('role', 'img');

  const scene = new THREE.Scene();
  const pmrem = new THREE.PMREMGenerator(renderer);
  scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
  const sun = new THREE.DirectionalLight(0xffffff, 1.4); sun.position.set(4, 6, 3); scene.add(sun);
  scene.add(contactShadow(profile));

  const holder = new THREE.Group();
  holder.rotation.y = -0.55;
  scene.add(holder);
  let paints = [];
  let current = color;

  const useProcedural = () => {
    const { car, paint } = buildCar(profile, current);
    holder.clear(); holder.add(car); paints = [paint];
    showCanvas();
  };
  let shown = false;
  const showCanvas = () => {
    if (shown) return;
    shown = true;
    el.querySelector('.stage-fallback')?.remove();
    el.querySelector('.stage-loading')?.remove();
    el.prepend(renderer.domElement);
    resize();
  };

  if (el.dataset.model) {
    loadModel(el.dataset.model, profile.L)
      .then(({ model, paints: p }) => {
        holder.clear(); holder.add(model); paints = p;
        paints.forEach((m) => m.color.set(current));
        showCanvas();
      })
      .catch((e) => { console.warn('Модель не загрузилась, показываю упрощённую:', e); useProcedural(); });
  } else {
    useProcedural();
  }

  const camera = new THREE.PerspectiveCamera(32, 1, 0.1, 100);
  camera.position.set(6.2, 2.3, 6.4);
  const controls = new OrbitControls(camera, renderer.domElement);
  controls.target.set(0, 0.55, 0);
  controls.enableDamping = true;
  controls.enablePan = false;
  controls.minDistance = 5; controls.maxDistance = 12;
  controls.minPolarAngle = 0.5; controls.maxPolarAngle = Math.PI / 2 - 0.04;   // не заглядываем под землю
  controls.autoRotate = !reduceMotion; controls.autoRotateSpeed = 0.9;
  controls.addEventListener('start', () => { controls.autoRotate = false; el.querySelector('.stage-hint')?.remove(); });

  function resize() {
    const { clientWidth: w, clientHeight: h } = el;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    // на узких экранах отодвигаем камеру, чтобы машина целиком влезала
    const dir = camera.position.clone().sub(controls.target).normalize();
    camera.position.copy(controls.target).addScaledVector(dir, w < 560 ? 9.5 : 7.4);
    camera.updateProjectionMatrix();
  }
  new ResizeObserver(resize).observe(el);

  // рисуем только когда сцена видна на экране - экономим батарею
  let visible = true;
  new IntersectionObserver(([en]) => { visible = en.isIntersecting; }).observe(el);
  renderer.setAnimationLoop(() => {
    if (!visible || !shown) return;
    controls.update();
    renderer.render(scene, camera);
  });

  return { setColor: (hex) => { current = hex; paints.forEach((m) => m.color.set(hex)); } };
}

// Автоподключение: <div class="stage" data-car3d data-profile='{...}' data-color="#...">
for (const el of document.querySelectorAll('[data-car3d]')) {
  try {
    const api = mountCar(el);
    const group = document.querySelector(`[data-swatches-for="${el.id}"]`);
    group?.addEventListener('click', (ev) => {
      const btn = ev.target.closest('.swatch');
      if (!btn) return;
      api.setColor(btn.dataset.color);
      group.querySelectorAll('.swatch').forEach((s) => s.setAttribute('aria-pressed', String(s === btn)));
      const label = document.getElementById(group.dataset.label);
      if (label) label.textContent = btn.title;
    });
  } catch (e) {
    // нет WebGL - остаётся картинка-силуэт, сайт работает дальше
    console.warn('3D недоступно:', e);
  }
}
