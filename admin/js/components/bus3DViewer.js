import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

/**
 * Visor 3D interactivo del autobús Marcopolo G8 Paradiso 1800 DD
 * Reutiliza la misma geometría, pisos (Piso 1 General 1-20 / Piso 2 VIP 21-40)
 * y paleta oficial de Rutas Express (#1877BE, #19B5D8, #EC732B) que ruta-detalle.php.
 */
export function mountBus3DViewer(stageEl, {
  initialFloor = 'general',
  occupiedSeats = [],
  onSeatClick = null,
} = {}) {
  if (!stageEl) return null;

  let currentFloor = initialFloor; // 'general' | 'vip' | 'todos'
  let occupiedSet = new Set(occupiedSeats.map((n) => Number(n)));
  let selectedSeatNum = null;
  let hoveredSeatNum = null;

  const seatMapByNum = new Map();
  const hitboxes = [];

  const FLOOR2_REST_Y = 2.05;
  const FLOOR2_LIFT_Y = 5.2;

  const scene = new THREE.Scene();
  const w = stageEl.clientWidth || 560;
  const h = stageEl.clientHeight || 390;

  const camera = new THREE.PerspectiveCamera(42, w / h, 0.1, 60);
  camera.position.set(5.8, 6.2, 6.8);

  const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.setSize(w, h);
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  stageEl.insertBefore(renderer.domElement, stageEl.firstChild);

  const controls = new OrbitControls(camera, renderer.domElement);
  controls.enableDamping = true;
  controls.dampingFactor = 0.08;
  controls.enablePan = false;
  controls.minDistance = 4.5;
  controls.maxDistance = 16;
  controls.maxPolarAngle = Math.PI * 0.48;
  controls.minPolarAngle = 0.25;
  controls.target.set(0, 0.7, 0);

  // Iluminación idéntica a ruta-detalle.php
  const ambient = new THREE.AmbientLight(0xdbeafe, 0.75);
  scene.add(ambient);

  const keyLight = new THREE.DirectionalLight(0xffffff, 1.35);
  keyLight.position.set(6, 12, 7);
  keyLight.castShadow = true;
  keyLight.shadow.mapSize.set(1024, 1024);
  scene.add(keyLight);

  const rimLight = new THREE.DirectionalLight(0x19B5D8, 0.65);
  rimLight.position.set(-7, 5, -6);
  scene.add(rimLight);

  const busRoot = new THREE.Group();
  const chassisGroup = new THREE.Group();
  const floor1Group = new THREE.Group();
  const floor2Group = new THREE.Group();
  const roofGroup = new THREE.Group();

  const createSeatNumberTexture = (num) => {
    const canvas = document.createElement('canvas');
    canvas.width = 128;
    canvas.height = 128;
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, 128, 128);
    ctx.fillStyle = 'rgba(15, 23, 42, 0.58)';
    ctx.beginPath();
    ctx.roundRect(18, 22, 92, 84, 18);
    ctx.fill();
    ctx.font = '800 54px Alexandria, Montserrat, Arial, sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillStyle = '#F8FAFC';
    ctx.fillText(String(num), 64, 66);
    const tex = new THREE.CanvasTexture(canvas);
    tex.anisotropy = 4;
    tex.needsUpdate = true;
    return tex;
  };

  const createSeatMesh3D = (seatNum, floorType) => {
    const group = new THREE.Group();
    const isVip = floorType === 'vip';

    const mainMat = new THREE.MeshStandardMaterial({
      color: isVip ? 0xEC732B : 0x1877BE,
      roughness: 0.48,
      metalness: 0.18,
      transparent: true,
      opacity: 1,
    });
    const trimMat = new THREE.MeshStandardMaterial({
      color: isVip ? 0x9A4414 : 0x104E80,
      roughness: 0.58,
      metalness: 0.25,
      transparent: true,
      opacity: 1,
    });

    const base = new THREE.Mesh(new THREE.BoxGeometry(0.32, 0.12, 0.34), trimMat);
    base.position.set(0, 0.06, 0);
    base.castShadow = true;

    const cushion = new THREE.Mesh(new THREE.BoxGeometry(0.46, 0.13, 0.44), mainMat);
    cushion.position.set(0, 0.18, 0.04);
    cushion.castShadow = true;
    cushion.receiveShadow = true;

    const backrest = new THREE.Mesh(new THREE.BoxGeometry(0.46, 0.56, 0.13), mainMat);
    backrest.position.set(0, 0.48, -0.15);
    backrest.rotation.x = -0.1;
    backrest.castShadow = true;

    const headrest = new THREE.Mesh(new THREE.BoxGeometry(0.34, 0.18, 0.14), trimMat);
    headrest.position.set(0, 0.80, -0.18);
    headrest.rotation.x = -0.06;
    headrest.castShadow = true;

    const armGeo = new THREE.BoxGeometry(0.07, 0.12, 0.38);
    const armL = new THREE.Mesh(armGeo, trimMat);
    armL.position.set(-0.25, 0.30, 0.02);
    const armR = new THREE.Mesh(armGeo, trimMat);
    armR.position.set(0.25, 0.30, 0.02);

    const badgeMat = new THREE.MeshBasicMaterial({
      map: createSeatNumberTexture(seatNum),
      transparent: true,
      opacity: 0.98,
      depthWrite: false,
    });
    badgeMat.userData = { keepTransparent: true, baseOpacity: 0.98 };

    const badgeFront = new THREE.Mesh(new THREE.PlaneGeometry(0.32, 0.32), badgeMat);
    badgeFront.position.set(0, 0.50, -0.08);
    badgeFront.rotation.x = -0.1;

    group.add(base, cushion, backrest, headrest, armL, armR, badgeFront);

    const hitbox = new THREE.Mesh(
      new THREE.BoxGeometry(0.56, 0.92, 0.56),
      new THREE.MeshBasicMaterial({ visible: false })
    );
    hitbox.position.set(0, 0.46, 0);
    hitbox.userData.seatNum = seatNum;
    hitbox.userData.floor = floorType;
    group.add(hitbox);
    hitboxes.push(hitbox);

    group.userData = { seatNum, floor: floorType, mainMat, trimMat, badgeMat, hitbox };
    return group;
  };

  const syncSeatMaterial = (seatNum) => {
    const group = seatMapByNum.get(seatNum);
    if (!group) return;
    const { floor, mainMat, trimMat, badgeMat } = group.userData;
    const isVip = floor === 'vip';
    const isOccupied = occupiedSet.has(seatNum);
    const isSelected = selectedSeatNum === seatNum;
    const isHovered = hoveredSeatNum === seatNum;

    if (isOccupied) {
      mainMat.color.setHex(0xc62828);
      mainMat.emissive.setHex(0x3a0808);
      mainMat.emissiveIntensity = 0.25;
      trimMat.color.setHex(0x8e1919);
      trimMat.emissive.setHex(0x000000);
      trimMat.emissiveIntensity = 0;
      badgeMat.opacity = 0.92;
      return;
    }

    if (isSelected) {
      mainMat.color.setHex(0x19B5D8);
      mainMat.emissive.setHex(0x19B5D8);
      mainMat.emissiveIntensity = 0.55;
      trimMat.color.setHex(0x0E84A1);
      trimMat.emissive.setHex(0x19B5D8);
      trimMat.emissiveIntensity = 0.3;
    } else if (isHovered) {
      mainMat.color.setHex(isVip ? 0xFF8A3D : 0x2994E6);
      mainMat.emissive.setHex(isVip ? 0xEC732B : 0x19B5D8);
      mainMat.emissiveIntensity = 0.32;
      trimMat.color.setHex(isVip ? 0xB85218 : 0x1565A6);
      trimMat.emissive.setHex(0x000000);
    } else {
      mainMat.color.setHex(isVip ? 0xEC732B : 0x1877BE);
      mainMat.emissive.setHex(0x000000);
      mainMat.emissiveIntensity = 0;
      trimMat.color.setHex(isVip ? 0x9A4414 : 0x104E80);
      trimMat.emissive.setHex(0x000000);
      trimMat.emissiveIntensity = 0;
    }
  };

  const syncAllSeats = () => {
    seatMapByNum.forEach((_, num) => syncSeatMaterial(num));
  };

  // Construcción del Marcopolo G8 Paradiso 1800 DD
  const bodyMat = new THREE.MeshStandardMaterial({ color: 0x141c2b, roughness: 0.38, metalness: 0.55 });
  const glassMat = new THREE.MeshPhysicalMaterial({
    color: 0x0f2038,
    roughness: 0.1,
    metalness: 0.1,
    transparent: true,
    opacity: 0.30,
    depthWrite: false,
  });

  const lowerHull = new THREE.Mesh(new THREE.BoxGeometry(3.56, 0.34, 7.6), bodyMat);
  lowerHull.position.set(0, -0.22, 0);
  lowerHull.receiveShadow = true;
  chassisGroup.add(lowerHull);

  const nose = new THREE.Mesh(new THREE.BoxGeometry(3.48, 0.85, 0.42), bodyMat);
  nose.position.set(0, 0.2, -3.72);
  nose.rotation.x = 0.14;
  chassisGroup.add(nose);

  const headlightMat = new THREE.MeshStandardMaterial({ color: 0xffffff, emissive: 0xdbeafe, emissiveIntensity: 1.5 });
  const hlL = new THREE.Mesh(new THREE.BoxGeometry(0.45, 0.14, 0.08), headlightMat);
  hlL.position.set(-1.18, 0.12, -3.93);
  const hlR = hlL.clone();
  hlR.position.x = 1.18;
  chassisGroup.add(hlL, hlR);

  const tireMat = new THREE.MeshStandardMaterial({ color: 0x0b0f17, roughness: 0.85 });
  const rimMat = new THREE.MeshStandardMaterial({ color: 0x94a3b8, roughness: 0.25, metalness: 0.85 });
  [
    [-1.78, -0.34, -2.3],
    [1.78, -0.34, -2.3],
    [-1.78, -0.34, 2.2],
    [1.78, -0.34, 2.2],
  ].forEach(([wx, wy, wz]) => {
    const wheelGrp = new THREE.Group();
    const tire = new THREE.Mesh(new THREE.CylinderGeometry(0.42, 0.42, 0.26, 24), tireMat);
    tire.rotation.z = Math.PI / 2;
    const rim = new THREE.Mesh(new THREE.CylinderGeometry(0.24, 0.24, 0.28, 16), rimMat);
    rim.rotation.z = Math.PI / 2;
    wheelGrp.add(tire, rim);
    wheelGrp.position.set(wx, wy, wz);
    chassisGroup.add(wheelGrp);
  });

  const sideWinGeo = new THREE.BoxGeometry(0.06, 1.1, 6.8);
  const sideWinL = new THREE.Mesh(sideWinGeo, glassMat);
  sideWinL.position.set(-1.76, 0.85, 0);
  const sideWinR = sideWinL.clone();
  sideWinR.position.x = 1.76;
  chassisGroup.add(sideWinL, sideWinR);

  // Piso 1 (General: 1-20)
  const f1Deck = new THREE.Mesh(
    new THREE.BoxGeometry(3.46, 0.12, 7.2),
    new THREE.MeshStandardMaterial({ color: 0x101827, roughness: 0.72, metalness: 0.15 })
  );
  f1Deck.receiveShadow = true;
  floor1Group.add(f1Deck);

  const blueLedMat = new THREE.MeshStandardMaterial({ color: 0x19B5D8, emissive: 0x1877BE, emissiveIntensity: 1.7 });
  const f1LedL = new THREE.Mesh(new THREE.BoxGeometry(0.04, 0.03, 5.4), blueLedMat);
  f1LedL.position.set(-0.34, 0.07, 0.35);
  const f1LedR = f1LedL.clone();
  f1LedR.position.x = 0.34;
  floor1Group.add(f1LedL, f1LedR);

  const dashMat = new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.5 });
  const dash = new THREE.Mesh(new THREE.BoxGeometry(1.1, 0.45, 0.45), dashMat);
  dash.position.set(-1.02, 0.28, -3.15);
  const wheelRing = new THREE.Mesh(new THREE.TorusGeometry(0.18, 0.03, 10, 24), dashMat);
  wheelRing.position.set(-1.02, 0.54, -2.92);
  wheelRing.rotation.x = 0.55;
  floor1Group.add(dash, wheelRing);

  for (let s = 0; s < 5; s++) {
    const step = new THREE.Mesh(new THREE.BoxGeometry(0.75, 0.12, 0.24), dashMat);
    step.position.set(1.12, 0.15 + s * 0.34, -2.5 - s * 0.18);
    floor1Group.add(step);
  }

  const colX = [-1.32, -0.72, 0.72, 1.32];
  for (let row = 0; row < 5; row++) {
    const z = -1.9 + row * 1.12;
    for (let col = 0; col < 4; col++) {
      const seatNum = 1 + row * 4 + col;
      const seatGrp = createSeatMesh3D(seatNum, 'general');
      seatGrp.position.set(colX[col], 0.06, z);
      floor1Group.add(seatGrp);
      seatMapByNum.set(seatNum, seatGrp);
    }
  }

  // Piso 2 (VIP: 21-40)
  const f2Deck = new THREE.Mesh(
    new THREE.BoxGeometry(3.46, 0.12, 7.2),
    new THREE.MeshStandardMaterial({ color: 0x161414, roughness: 0.72, metalness: 0.15 })
  );
  f2Deck.receiveShadow = true;
  floor2Group.add(f2Deck);

  const orangeLedMat = new THREE.MeshStandardMaterial({ color: 0xff8a3d, emissive: 0xEC732B, emissiveIntensity: 1.7 });
  const f2LedL = new THREE.Mesh(new THREE.BoxGeometry(0.04, 0.03, 5.4), orangeLedMat);
  f2LedL.position.set(-0.34, 0.07, 0.35);
  const f2LedR = f2LedL.clone();
  f2LedR.position.x = 0.34;
  floor2Group.add(f2LedL, f2LedR);

  const panoWindshield = new THREE.Mesh(new THREE.BoxGeometry(3.38, 0.85, 0.08), glassMat);
  panoWindshield.position.set(0, 0.48, -3.52);
  panoWindshield.rotation.x = 0.22;
  const panoTrim = new THREE.Mesh(new THREE.BoxGeometry(3.42, 0.05, 0.08), orangeLedMat);
  panoTrim.position.set(0, 0.90, -3.42);
  floor2Group.add(panoWindshield, panoTrim);

  for (let row = 0; row < 5; row++) {
    const z = -1.9 + row * 1.12;
    for (let col = 0; col < 4; col++) {
      const seatNum = 21 + row * 4 + col;
      const seatGrp = createSeatMesh3D(seatNum, 'vip');
      seatGrp.position.set(colX[col], 0.06, z);
      floor2Group.add(seatGrp);
      seatMapByNum.set(seatNum, seatGrp);
    }
  }

  busRoot.add(chassisGroup, floor1Group, floor2Group, roofGroup);
  scene.add(busRoot);

  const applyFloorMode = (mode) => {
    currentFloor = mode;
    if (mode === 'vip') {
      floor1Group.visible = false;
      floor2Group.visible = true;
      floor2Group.position.y = FLOOR2_REST_Y;
      camera.position.set(5.4, 7.2, 6.4);
      controls.target.set(0, 2.5, 0);
    } else if (mode === 'todos') {
      floor1Group.visible = true;
      floor2Group.visible = true;
      floor2Group.position.y = FLOOR2_LIFT_Y * 0.65;
      camera.position.set(7.4, 8.2, 8.2);
      controls.target.set(0, 1.8, 0);
    } else {
      floor1Group.visible = true;
      floor2Group.visible = false;
      floor2Group.position.y = FLOOR2_LIFT_Y;
      camera.position.set(5.8, 6.2, 6.8);
      controls.target.set(0, 0.7, 0);
    }
    controls.update();
  };

  applyFloorMode(currentFloor);
  syncAllSeats();

  // Raycasting para hover / click en asientos 3D
  const raycaster = new THREE.Raycaster();
  const pointer = new THREE.Vector2();
  let pointerDownPos = null;

  const getHitSeat = (ev) => {
    const rect = renderer.domElement.getBoundingClientRect();
    pointer.x = ((ev.clientX - rect.left) / rect.width) * 2 - 1;
    pointer.y = -((ev.clientY - rect.top) / rect.height) * 2 + 1;
    raycaster.setFromCamera(pointer, camera);
    const activeHits = hitboxes.filter((hb) => hb.parent?.parent?.visible !== false);
    const intersects = raycaster.intersectObjects(activeHits, false);
    return intersects.length ? intersects[0].object.userData : null;
  };

  const onPointerMove = (ev) => {
    const hit = getHitSeat(ev);
    const nextHover = hit ? hit.seatNum : null;
    if (nextHover !== hoveredSeatNum) {
      const prev = hoveredSeatNum;
      hoveredSeatNum = nextHover;
      if (prev !== null) syncSeatMaterial(prev);
      if (nextHover !== null) syncSeatMaterial(nextHover);
      renderer.domElement.style.cursor = nextHover !== null ? 'pointer' : 'grab';
    }
  };

  const onPointerDown = (ev) => {
    pointerDownPos = { x: ev.clientX, y: ev.clientY };
  };

  const onPointerUp = (ev) => {
    if (!pointerDownPos) return;
    const dist = Math.hypot(ev.clientX - pointerDownPos.x, ev.clientY - pointerDownPos.y);
    pointerDownPos = null;
    if (dist > 6) return;
    const hit = getHitSeat(ev);
    if (!hit) return;
    selectedSeatNum = hit.seatNum;
    syncAllSeats();
    if (typeof onSeatClick === 'function') {
      onSeatClick({
        numero: hit.seatNum,
        piso: hit.floor === 'vip' ? 2 : 1,
        clase: hit.floor === 'vip' ? 'VIP' : 'General',
        ocupado: occupiedSet.has(hit.seatNum),
      });
    }
  };

  renderer.domElement.addEventListener('pointermove', onPointerMove);
  renderer.domElement.addEventListener('pointerdown', onPointerDown);
  renderer.domElement.addEventListener('pointerup', onPointerUp);

  let rafId = 0;
  let disposed = false;
  const animate = () => {
    if (disposed) return;
    rafId = requestAnimationFrame(animate);
    controls.update();
    renderer.render(scene, camera);
  };
  animate();

  const ro = new ResizeObserver(() => {
    if (disposed) return;
    const nw = stageEl.clientWidth;
    const nh = stageEl.clientHeight;
    if (nw > 0 && nh > 0) {
      camera.aspect = nw / nh;
      camera.updateProjectionMatrix();
      renderer.setSize(nw, nh);
    }
  });
  ro.observe(stageEl);

  return {
    setFloor(mode) {
      applyFloorMode(mode);
    },
    setOccupiedSeats(list) {
      occupiedSet = new Set((list || []).map((n) => Number(n)));
      syncAllSeats();
    },
    zoom(dir) {
      const offset = camera.position.clone().sub(controls.target);
      const factor = dir === 'in' ? 0.84 : 1.18;
      offset.multiplyScalar(factor);
      const len = offset.length();
      if (len >= controls.minDistance && len <= controls.maxDistance) {
        camera.position.copy(controls.target).add(offset);
        controls.update();
      }
    },
    resetCamera() {
      applyFloorMode(currentFloor);
    },
    destroy() {
      disposed = true;
      cancelAnimationFrame(rafId);
      ro.disconnect();
      renderer.domElement.removeEventListener('pointermove', onPointerMove);
      renderer.domElement.removeEventListener('pointerdown', onPointerDown);
      renderer.domElement.removeEventListener('pointerup', onPointerUp);
      controls.dispose();
      renderer.dispose();
      renderer.domElement.remove();
    },
  };
}
