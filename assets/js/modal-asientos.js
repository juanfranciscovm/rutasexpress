import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

(() => {
  const overlay = document.getElementById('re-seat-overlay');
  if (!overlay) return;

  const modal = overlay.querySelector('.re-seat-modal');
  const closeBtn = overlay.querySelector('[data-modal-close]');
  const subtitleEl = overlay.querySelector('[data-cabin-subtitle]');
  const floorButtons = Array.from(overlay.querySelectorAll('[data-floor-target]'));
  const stageEl = overlay.querySelector('[data-bus-3d-stage]');

  const camZoomInBtn = overlay.querySelector('[data-cam-zoom="in"]');
  const camZoomOutBtn = overlay.querySelector('[data-cam-zoom="out"]');
  const camResetBtn = overlay.querySelector('[data-cam-reset]');

  const priceEl = overlay.querySelector('[data-panel-price]');
  const metaEl = overlay.querySelector('[data-panel-meta]');
  const chipsEl = overlay.querySelector('[data-seat-chips]');
  const confirmBtn = overlay.querySelector('[data-confirm-seat]');
  const statusBanner = overlay.querySelector('[data-status-banner]');

  const maletaValEl = overlay.querySelector('[data-luggage-val="maleta"]');
  const manoValEl = overlay.querySelector('[data-luggage-val="mano"]');
  const stepperBtns = Array.from(overlay.querySelectorAll('[data-luggage-step]'));

  const apiAvailableUrl = overlay.dataset.apiAvailable || 'api/asientos_disponibles.php';
  const apiReserveUrl = overlay.dataset.apiReserve || 'api/reservar_asiento.php';

  const state = {
    rutaId: 2,
    origen: 'Caracas',
    destino: 'Maracaibo',
    priceGeneral: 45.0,
    priceVip: 60.0,
    floor: 'general', // 'general' | 'vip'
    selectedSeats: new Map(), // seatNum -> { numero_asiento, piso, clase, precio }
    occupiedSeats: new Set(),
    hoveredSeat: null,
    maleta: 1,
    mano: 1,
    lastTrigger: null,
    submitting: false,
  };

  // ==========================================================================
  // Helpers UI
  // ==========================================================================
  const formatMoney = (n) => '$' + Number(n).toFixed(2);
  const getPesoKg = () => state.maleta * 15 + state.mano * 5;
  const getSeatPrice = (floor) => (floor === 'vip' ? state.priceVip : state.priceGeneral);

  const getTotalPrice = () => {
    let seatsSum = 0;
    state.selectedSeats.forEach((s) => {
      seatsSum += s.precio;
    });
    const extraKg = Math.max(0, getPesoKg() - 20);
    return seatsSum + (state.selectedSeats.size > 0 ? extraKg * 1.5 : 0);
  };

  const setBanner = (type, text) => {
    if (!statusBanner) return;
    statusBanner.classList.remove('is-success', 'is-error', 'is-warning');
    if (type === 'success') statusBanner.classList.add('is-success');
    if (type === 'error') statusBanner.classList.add('is-error');
    if (type === 'warning') statusBanner.classList.add('is-warning');
    statusBanner.textContent = text;
  };

  const renderChipsAndPanel = () => {
    const kg = getPesoKg();
    const total = getTotalPrice();
    const count = state.selectedSeats.size;

    if (priceEl) priceEl.textContent = formatMoney(count > 0 ? total : getSeatPrice(state.floor));
    if (maletaValEl) maletaValEl.textContent = String(state.maleta);
    if (manoValEl) manoValEl.textContent = String(state.mano);

    let genCount = 0;
    let vipCount = 0;
    state.selectedSeats.forEach((s) => {
      if (s.clase === 'VIP') vipCount++;
      else genCount++;
    });

    if (metaEl) {
      if (count === 0) {
        metaEl.textContent = `${state.origen} → ${state.destino} • Sin asientos seleccionados • ${kg} kg`;
      } else {
        const parts = [];
        if (genCount > 0) parts.push(`${genCount} General`);
        if (vipCount > 0) parts.push(`${vipCount} VIP`);
        metaEl.textContent = `${state.origen} → ${state.destino} • ${count} asiento${count > 1 ? 's' : ''} (${parts.join(', ')}) • ${kg} kg`;
      }
    }

    if (confirmBtn) {
      confirmBtn.disabled = count === 0 || state.submitting;
      confirmBtn.textContent = count > 1 ? `Reservar (${count})` : 'Reservar';
    }

    if (chipsEl) {
      chipsEl.innerHTML = '';
      if (count === 0) {
        const empty = document.createElement('span');
        empty.className = 're-seat-chip-empty';
        empty.textContent = 'Haz clic en los asientos 3D para agregarlos a tu orden.';
        chipsEl.appendChild(empty);
      } else {
        const sorted = Array.from(state.selectedSeats.values()).sort(
          (a, b) => a.numero_asiento - b.numero_asiento
        );
        sorted.forEach((seat) => {
          const chip = document.createElement('span');
          chip.className = `re-seat-chip ${seat.clase === 'VIP' ? 'is-vip' : 'is-general'}`;
          chip.innerHTML = `<span>N.° ${seat.numero_asiento} ${seat.clase}</span>`;

          const rm = document.createElement('button');
          rm.type = 'button';
          rm.className = 're-chip-remove';
          rm.setAttribute('aria-label', `Quitar asiento ${seat.numero_asiento}`);
          rm.innerHTML = '&times;';
          rm.addEventListener('click', () => {
            state.selectedSeats.delete(seat.numero_asiento);
            syncAllSeatMaterials();
            renderChipsAndPanel();
          });

          chip.appendChild(rm);
          chipsEl.appendChild(chip);
        });
      }
    }
  };

  // ==========================================================================
  // Escena 3D Three.js: Autobús Completo de Dos Pisos
  // ==========================================================================
  let renderer = null;
  let scene = null;
  let camera = null;
  let controls = null;
  let rafId = null;
  let isSceneReady = false;

  const busRoot = new THREE.Group();
  const chassisGroup = new THREE.Group();
  const floor1Group = new THREE.Group();
  const floor2Group = new THREE.Group();
  const roofGroup = new THREE.Group();

  let cabinAccentLight = null;
  const floor1Seats = [];
  const floor2Seats = [];
  const seatMapByNum = new Map();

  // Animación cutaway & cámara
  const animState = {
    active: false,
    startTime: 0,
    duration: 520,
    f2StartY: 2.05,
    f2TargetY: 5.4,
    f2StartOpacity: 1,
    f2TargetOpacity: 0,
    f1StartOpacity: 1,
    f1TargetOpacity: 1,
    camStartPos: new THREE.Vector3(),
    camTargetPos: new THREE.Vector3(),
    ctrlStartTarget: new THREE.Vector3(),
    ctrlTargetTarget: new THREE.Vector3(),
  };

  const FLOOR2_REST_Y = 2.05;
  const FLOOR2_LIFT_Y = 5.5;

  const createSeatNumberTexture = (num) => {
    const canvas = document.createElement('canvas');
    canvas.width = 128;
    canvas.height = 128;
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, 128, 128);

    ctx.fillStyle = 'rgba(15, 23, 42, 0.55)';
    ctx.beginPath();
    ctx.roundRect(18, 22, 92, 84, 18);
    ctx.fill();

    ctx.font = '800 54px Montserrat, Arial, sans-serif';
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
      color: isVip ? 0x3b312d : 0x2c384e,
      roughness: 0.52,
      metalness: 0.18,
      transparent: true,
      opacity: 1,
    });

    const trimMat = new THREE.MeshStandardMaterial({
      color: isVip ? 0x261f1c : 0x1c2433,
      roughness: 0.6,
      metalness: 0.25,
      transparent: true,
      opacity: 1,
    });

    // Base pedestal
    const base = new THREE.Mesh(new THREE.BoxGeometry(0.32, 0.12, 0.34), trimMat);
    base.position.set(0, 0.06, 0);
    base.castShadow = true;

    // Cojín inferior acolchado
    const cushion = new THREE.Mesh(new THREE.BoxGeometry(0.46, 0.13, 0.44), mainMat);
    cushion.position.set(0, 0.18, 0.04);
    cushion.castShadow = true;
    cushion.receiveShadow = true;

    // Respaldo ergonómico
    const backrest = new THREE.Mesh(new THREE.BoxGeometry(0.46, 0.56, 0.13), mainMat);
    backrest.position.set(0, 0.48, -0.15);
    backrest.rotation.x = -0.1;
    backrest.castShadow = true;

    // Cabecera moldeada
    const headrest = new THREE.Mesh(new THREE.BoxGeometry(0.34, 0.18, 0.14), trimMat);
    headrest.position.set(0, 0.80, -0.18);
    headrest.rotation.x = -0.06;
    headrest.castShadow = true;

    // Apoyabrazos izquierdo y derecho
    const armGeo = new THREE.BoxGeometry(0.07, 0.12, 0.38);
    const armL = new THREE.Mesh(armGeo, trimMat);
    armL.position.set(-0.25, 0.30, 0.02);
    const armR = new THREE.Mesh(armGeo, trimMat);
    armR.position.set(0.25, 0.30, 0.02);

    // Número de asiento (CanvasTexture) sobre respaldo
    const badgeMat = new THREE.MeshBasicMaterial({
      map: createSeatNumberTexture(seatNum),
      transparent: true,
      opacity: 0.96,
      depthWrite: false,
    });
    const badgeFront = new THREE.Mesh(new THREE.PlaneGeometry(0.32, 0.32), badgeMat);
    badgeFront.position.set(0, 0.50, -0.08);
    badgeFront.rotation.x = -0.1;

    group.add(base, cushion, backrest, headrest, armL, armR, badgeFront);

    // Hitbox invisible ligeramente más amplia para raycasting cómodo
    const hitbox = new THREE.Mesh(
      new THREE.BoxGeometry(0.56, 0.92, 0.56),
      new THREE.MeshBasicMaterial({ visible: false })
    );
    hitbox.position.set(0, 0.46, 0);
    hitbox.userData.seatNum = seatNum;
    hitbox.userData.floor = floorType;
    group.add(hitbox);

    group.userData = {
      seatNum,
      floor: floorType,
      mainMat,
      trimMat,
      badgeMat,
      hitbox,
    };

    return group;
  };

  const applyGroupOpacity = (group, opacity) => {
    group.traverse((obj) => {
      if (obj.isMesh && obj.material && obj.material.visible !== false) {
        obj.material.transparent = opacity < 0.999 || obj.userData?.keepTransparent;
        obj.material.opacity = opacity * (obj.userData?.baseOpacity ?? 1);
      }
    });
  };

  const syncSeatMaterial = (seatNum) => {
    const group = seatMapByNum.get(seatNum);
    if (!group) return;
    const { floor, mainMat, trimMat, badgeMat } = group.userData;
    const isVip = floor === 'vip';
    const isOccupied = state.occupiedSeats.has(seatNum);
    const isSelected = state.selectedSeats.has(seatNum);
    const isHovered = state.hoveredSeat === seatNum;

    if (isOccupied) {
      mainMat.color.setHex(0xc62828);
      mainMat.emissive.setHex(0x3a0808);
      mainMat.emissiveIntensity = 0.22;
      trimMat.color.setHex(0x8e1919);
      trimMat.emissive.setHex(0x000000);
      trimMat.emissiveIntensity = 0;
      badgeMat.userData.baseOpacity = 0.90;
      badgeMat.opacity = 0.90;
      return;
    }

    badgeMat.userData.baseOpacity = 0.98;
    badgeMat.opacity = 0.98;

    if (isSelected) {
      const selColor = isVip ? 0xf27935 : 0x1e88e5;
      const selEmissive = isVip ? 0xff6b1a : 0x0ea5e9;
      mainMat.color.setHex(selColor);
      mainMat.emissive.setHex(selEmissive);
      mainMat.emissiveIntensity = isHovered ? 0.85 : 0.65;
      trimMat.color.setHex(isVip ? 0xd95f1e : 0x1565c0);
      trimMat.emissive.setHex(selEmissive);
      trimMat.emissiveIntensity = 0.35;
    } else if (isHovered) {
      mainMat.color.setHex(isVip ? 0x5c473e : 0x3b4e6d);
      mainMat.emissive.setHex(isVip ? 0xf27935 : 0x38bdf8);
      mainMat.emissiveIntensity = 0.32;
      trimMat.color.setHex(isVip ? 0x3b2f2a : 0x253247);
      trimMat.emissive.setHex(0x000000);
    } else {
      mainMat.color.setHex(isVip ? 0x3b312d : 0x2c384e);
      mainMat.emissive.setHex(0x000000);
      mainMat.emissiveIntensity = 0;
      trimMat.color.setHex(isVip ? 0x261f1c : 0x1c2433);
      trimMat.emissive.setHex(0x000000);
      trimMat.emissiveIntensity = 0;
    }
  };

  const syncAllSeatMaterials = () => {
    seatMapByNum.forEach((_, num) => syncSeatMaterial(num));
  };

  const buildBus3D = () => {
    // 1. Carrocería / Chasis exterior ejecutivo
    const bodyMat = new THREE.MeshStandardMaterial({
      color: 0x141c2b,
      roughness: 0.38,
      metalness: 0.55,
    });
    const glassMat = new THREE.MeshPhysicalMaterial({
      color: 0x0f2038,
      roughness: 0.1,
      metalness: 0.1,
      transparent: true,
      opacity: 0.32,
      depthWrite: false,
    });
    glassMat.userData = { keepTransparent: true, baseOpacity: 0.32 };

    // Base chasis inferior
    const lowerHull = new THREE.Mesh(new THREE.BoxGeometry(3.56, 0.34, 7.6), bodyMat);
    lowerHull.position.set(0, -0.22, 0);
    lowerHull.receiveShadow = true;
    chassisGroup.add(lowerHull);

    // Frente aerodinámico inferior
    const nose = new THREE.Mesh(new THREE.BoxGeometry(3.48, 0.85, 0.42), bodyMat);
    nose.position.set(0, 0.2, -3.72);
    nose.rotation.x = 0.14;
    chassisGroup.add(nose);

    // Faros LED delanteros
    const headlightMat = new THREE.MeshStandardMaterial({
      color: 0xffffff,
      emissive: 0xdbeafe,
      emissiveIntensity: 1.6,
    });
    const hlL = new THREE.Mesh(new THREE.BoxGeometry(0.45, 0.14, 0.08), headlightMat);
    hlL.position.set(-1.18, 0.12, -3.93);
    const hlR = hlL.clone();
    hlR.position.x = 1.18;
    chassisGroup.add(hlL, hlR);

    // 4 Ruedas detalladas
    const tireMat = new THREE.MeshStandardMaterial({ color: 0x0b0f17, roughness: 0.85 });
    const rimMat = new THREE.MeshStandardMaterial({ color: 0x94a3b8, roughness: 0.25, metalness: 0.85 });
    const wheelPositions = [
      [-1.78, -0.34, -2.3],
      [1.78, -0.34, -2.3],
      [-1.78, -0.34, 2.2],
      [1.78, -0.34, 2.2],
    ];
    wheelPositions.forEach(([wx, wy, wz]) => {
      const wheelGrp = new THREE.Group();
      const tire = new THREE.Mesh(new THREE.CylinderGeometry(0.42, 0.42, 0.26, 24), tireMat);
      tire.rotation.z = Math.PI / 2;
      const rim = new THREE.Mesh(new THREE.CylinderGeometry(0.24, 0.24, 0.28, 16), rimMat);
      rim.rotation.z = Math.PI / 2;
      wheelGrp.add(tire, rim);
      wheelGrp.position.set(wx, wy, wz);
      chassisGroup.add(wheelGrp);
    });

    // Ventanas laterales semitransparentes del chasis
    const sideWinGeo = new THREE.BoxGeometry(0.06, 1.1, 6.8);
    const sideWinL = new THREE.Mesh(sideWinGeo, glassMat);
    sideWinL.position.set(-1.76, 0.85, 0);
    const sideWinR = sideWinL.clone();
    sideWinR.position.x = 1.76;
    chassisGroup.add(sideWinL, sideWinR);

    // 2. Primer Piso (General: asientos 1-20)
    const f1DeckMat = new THREE.MeshStandardMaterial({
      color: 0x101827,
      roughness: 0.72,
      metalness: 0.15,
      transparent: true,
      opacity: 1,
    });
    const f1Deck = new THREE.Mesh(new THREE.BoxGeometry(3.46, 0.12, 7.2), f1DeckMat);
    f1Deck.position.set(0, 0, 0);
    f1Deck.receiveShadow = true;
    floor1Group.add(f1Deck);

    // Tiras LED azul/cian del pasillo Piso 1
    const blueLedMat = new THREE.MeshStandardMaterial({
      color: 0x38bdf8,
      emissive: 0x1e88e5,
      emissiveIntensity: 1.8,
      transparent: true,
      opacity: 1,
    });
    const f1LedL = new THREE.Mesh(new THREE.BoxGeometry(0.04, 0.03, 5.4), blueLedMat);
    f1LedL.position.set(-0.34, 0.07, 0.35);
    const f1LedR = f1LedL.clone();
    f1LedR.position.x = 0.34;
    floor1Group.add(f1LedL, f1LedR);

    // Tablero y volante 3D Conductor (Piso 1 frente izquierda)
    const dashMat = new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.5, transparent: true, opacity: 1 });
    const dash = new THREE.Mesh(new THREE.BoxGeometry(1.1, 0.45, 0.45), dashMat);
    dash.position.set(-1.02, 0.28, -3.15);
    const wheelRing = new THREE.Mesh(new THREE.TorusGeometry(0.18, 0.03, 10, 24), dashMat);
    wheelRing.position.set(-1.02, 0.54, -2.92);
    wheelRing.rotation.x = 0.55;
    floor1Group.add(dash, wheelRing);

    // Escalera interior + Acceso (Piso 1 frente derecha)
    for (let s = 0; s < 5; s++) {
      const step = new THREE.Mesh(new THREE.BoxGeometry(0.75, 0.12, 0.24), dashMat);
      step.position.set(1.12, 0.15 + s * 0.34, -2.5 - s * 0.18);
      floor1Group.add(step);
    }
    const accessLed = new THREE.Mesh(new THREE.BoxGeometry(0.85, 0.04, 0.08), blueLedMat);
    accessLed.position.set(1.25, 0.08, -3.38);
    floor1Group.add(accessLed);

    // 20 Asientos Piso 1 (1 al 20)
    const colX = [-1.32, -0.72, 0.72, 1.32];
    for (let row = 0; row < 5; row++) {
      const z = -1.9 + row * 1.12;
      for (let col = 0; col < 4; col++) {
        const seatNum = 1 + row * 4 + col;
        const seatGrp = createSeatMesh3D(seatNum, 'general');
        seatGrp.position.set(colX[col], 0.06, z);
        floor1Group.add(seatGrp);
        floor1Seats.push(seatGrp);
        seatMapByNum.set(seatNum, seatGrp);
      }
    }

    // 3. Segundo Piso (VIP: asientos 21-40)
    const f2DeckMat = new THREE.MeshStandardMaterial({
      color: 0x161414,
      roughness: 0.72,
      metalness: 0.15,
      transparent: true,
      opacity: 1,
    });
    const f2Deck = new THREE.Mesh(new THREE.BoxGeometry(3.46, 0.12, 7.2), f2DeckMat);
    f2Deck.position.set(0, 0, 0);
    f2Deck.receiveShadow = true;
    floor2Group.add(f2Deck);

    // Tiras LED naranja/ámbar del pasillo Piso 2
    const orangeLedMat = new THREE.MeshStandardMaterial({
      color: 0xff8a3d,
      emissive: 0xf27935,
      emissiveIntensity: 1.8,
      transparent: true,
      opacity: 1,
    });
    const f2LedL = new THREE.Mesh(new THREE.BoxGeometry(0.04, 0.03, 5.4), orangeLedMat);
    f2LedL.position.set(-0.34, 0.07, 0.35);
    const f2LedR = f2LedL.clone();
    f2LedR.position.x = 0.34;
    floor2Group.add(f2LedL, f2LedR);

    // Frente Panorámico Piso 2
    const panoWindshield = new THREE.Mesh(new THREE.BoxGeometry(3.38, 0.85, 0.08), glassMat);
    panoWindshield.position.set(0, 0.48, -3.52);
    panoWindshield.rotation.x = 0.22;
    const panoTrim = new THREE.Mesh(new THREE.BoxGeometry(3.42, 0.05, 0.08), orangeLedMat);
    panoTrim.position.set(0, 0.90, -3.42);
    floor2Group.add(panoWindshield, panoTrim);

    // 20 Asientos Piso 2 (21 al 40)
    for (let row = 0; row < 5; row++) {
      const z = -1.9 + row * 1.12;
      for (let col = 0; col < 4; col++) {
        const seatNum = 21 + row * 4 + col;
        const seatGrp = createSeatMesh3D(seatNum, 'vip');
        seatGrp.position.set(colX[col], 0.06, z);
        floor2Group.add(seatGrp);
        floor2Seats.push(seatGrp);
        seatMapByNum.set(seatNum, seatGrp);
      }
    }

    // 4. Techo translúcido con contorno LED
    const roofGlass = new THREE.Mesh(new THREE.BoxGeometry(3.44, 0.06, 7.2), glassMat);
    roofGlass.position.set(0, 4.15, 0);
    roofGroup.add(roofGlass);

    floor2Group.position.y = FLOOR2_LIFT_Y;
    floor2Group.visible = false;
    roofGroup.visible = false;

    busRoot.add(chassisGroup, floor1Group, floor2Group, roofGroup);
    scene.add(busRoot);
  };

  const initThreeScene = () => {
    if (isSceneReady || !stageEl) return;
    isSceneReady = true;

    const w = stageEl.clientWidth || 640;
    const h = stageEl.clientHeight || 430;

    scene = new THREE.Scene();

    camera = new THREE.PerspectiveCamera(42, w / h, 0.1, 60);
    camera.position.set(5.8, 6.2, 6.8);

    renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(w, h);
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    stageEl.insertBefore(renderer.domElement, stageEl.firstChild);

    controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.08;
    controls.enablePan = false;
    controls.minDistance = 6.0;
    controls.maxDistance = 16.5;
    controls.maxPolarAngle = Math.PI / 2 - 0.08;
    controls.target.set(0, 0.5, 0);
    controls.update();

    // Iluminación
    const hemi = new THREE.HemisphereLight(0xdbeafe, 0x0f172a, 1.05);
    scene.add(hemi);

    const keyLight = new THREE.DirectionalLight(0xffffff, 1.35);
    keyLight.position.set(6, 12, 7);
    keyLight.castShadow = true;
    keyLight.shadow.mapSize.set(1024, 1024);
    scene.add(keyLight);

    const rimLight = new THREE.DirectionalLight(0x93c5fd, 0.55);
    rimLight.position.set(-7, 6, -6);
    scene.add(rimLight);

    cabinAccentLight = new THREE.PointLight(0x1e88e5, 2.2, 14);
    cabinAccentLight.position.set(0, 3.2, 0);
    scene.add(cabinAccentLight);

    buildBus3D();
    syncAllSeatMaterials();

    // Resize observer
    const onResize = () => {
      if (!renderer || !camera || !stageEl) return;
      const cw = stageEl.clientWidth || 640;
      const ch = stageEl.clientHeight || 430;
      camera.aspect = cw / ch;
      camera.updateProjectionMatrix();
      renderer.setSize(cw, ch);
    };
    window.addEventListener('resize', onResize);

    // Raycaster para hover & click (distinguiendo drag de click)
    const raycaster = new THREE.Raycaster();
    const pointer = new THREE.Vector2();
    let downX = 0;
    let downY = 0;

    const getHitSeat = (clientX, clientY) => {
      if (!renderer || !camera) return null;
      const rect = renderer.domElement.getBoundingClientRect();
      pointer.x = ((clientX - rect.left) / rect.width) * 2 - 1;
      pointer.y = -((clientY - rect.top) / rect.height) * 2 + 1;
      raycaster.setFromCamera(pointer, camera);

      const activeSeats = state.floor === 'vip' ? floor2Seats : floor1Seats;
      const hitboxes = activeSeats.map((g) => g.userData.hitbox);
      const hits = raycaster.intersectObjects(hitboxes, false);
      return hits.length > 0 ? hits[0].object.userData.seatNum : null;
    };

    renderer.domElement.addEventListener('pointermove', (e) => {
      const hitNum = getHitSeat(e.clientX, e.clientY);
      if (hitNum !== state.hoveredSeat) {
        const prev = state.hoveredSeat;
        state.hoveredSeat = hitNum;
        if (prev !== null) syncSeatMaterial(prev);
        if (hitNum !== null) syncSeatMaterial(hitNum);
      }
      stageEl.classList.toggle('is-hover-seat', hitNum !== null && !state.occupiedSeats.has(hitNum));
      stageEl.classList.toggle('is-hover-occupied', hitNum !== null && state.occupiedSeats.has(hitNum));
    });

    renderer.domElement.addEventListener('pointerdown', (e) => {
      downX = e.clientX;
      downY = e.clientY;
    });

    renderer.domElement.addEventListener('pointerup', (e) => {
      const dist = Math.hypot(e.clientX - downX, e.clientY - downY);
      if (dist > 6) return; // Fue rotación de cámara, no click
      const seatNum = getHitSeat(e.clientX, e.clientY);
      if (seatNum === null) return;

      if (state.occupiedSeats.has(seatNum)) {
        setBanner('warning', `El asiento ${seatNum} ya está ocupado. Elige otro disponible.`);
        return;
      }

      if (state.selectedSeats.has(seatNum)) {
        state.selectedSeats.delete(seatNum);
        setBanner('idle', `Asiento ${seatNum} removido de tu orden.`);
      } else {
        const isVip = seatNum > 20;
        state.selectedSeats.set(seatNum, {
          numero_asiento: seatNum,
          piso: isVip ? 2 : 1,
          clase: isVip ? 'VIP' : 'General',
          precio: getSeatPrice(isVip ? 'vip' : 'general'),
        });
        setBanner('success', `✓ Asiento ${seatNum} (${isVip ? 'VIP' : 'General'}) agregado a tu orden`);
      }

      syncSeatMaterial(seatNum);
      renderChipsAndPanel();
    });
  };

  const triggerFloorTransition = (targetFloor, instant = false) => {
    if (!isSceneReady) return;
    const toVip = targetFloor === 'vip';

    if (cabinAccentLight) {
      cabinAccentLight.color.setHex(toVip ? 0xf27935 : 0x1e88e5);
    }

    const f2TargetY = toVip ? FLOOR2_REST_Y : FLOOR2_LIFT_Y;
    const f2TargetOp = toVip ? 1 : 0;
    const f1TargetOp = toVip ? 0.28 : 1;
    const camTargetPos = toVip ? new THREE.Vector3(5.6, 8.2, 6.8) : new THREE.Vector3(5.6, 6.2, 6.8);
    const ctrlTargetTarget = toVip ? new THREE.Vector3(0, 2.35, 0) : new THREE.Vector3(0, 0.45, 0);

    floor2Group.visible = true;

    if (instant) {
      floor2Group.position.y = f2TargetY;
      floor2Group.visible = toVip;
      applyGroupOpacity(floor2Group, f2TargetOp);
      applyGroupOpacity(floor1Group, f1TargetOp);
      camera.position.copy(camTargetPos);
      controls.target.copy(ctrlTargetTarget);
      controls.update();
      return;
    }

    animState.active = true;
    animState.startTime = performance.now();
    animState.f2StartY = floor2Group.position.y;
    animState.f2TargetY = f2TargetY;
    animState.f2StartOpacity = toVip ? 0 : 1;
    animState.f2TargetOpacity = f2TargetOp;
    animState.f1StartOpacity = toVip ? 1 : 0.28;
    animState.f1TargetOpacity = f1TargetOp;
    animState.camStartPos.copy(camera.position);
    animState.camTargetPos.copy(camTargetPos);
    animState.ctrlStartTarget.copy(controls.target);
    animState.ctrlTargetTarget.copy(ctrlTargetTarget);
  };

  const animateLoop = (now) => {
    if (!overlay.classList.contains('is-open')) {
      rafId = null;
      return;
    }

    if (animState.active) {
      const elapsed = now - animState.startTime;
      const t = Math.min(1, elapsed / animState.duration);
      const ease = 1 - Math.pow(1 - t, 3); // Cubic ease-out

      floor2Group.position.y = THREE.MathUtils.lerp(animState.f2StartY, animState.f2TargetY, ease);
      const f2Op = THREE.MathUtils.lerp(animState.f2StartOpacity, animState.f2TargetOpacity, ease);
      const f1Op = THREE.MathUtils.lerp(animState.f1StartOpacity, animState.f1TargetOpacity, ease);

      applyGroupOpacity(floor2Group, f2Op);
      applyGroupOpacity(floor1Group, f1Op);

      camera.position.lerpVectors(animState.camStartPos, animState.camTargetPos, ease);
      controls.target.lerpVectors(animState.ctrlStartTarget, animState.ctrlTargetTarget, ease);

      if (t >= 1) {
        animState.active = false;
        if (state.floor === 'general') {
          floor2Group.visible = false;
        }
      }
    }

    controls?.update();
    renderer?.render(scene, camera);
    rafId = requestAnimationFrame(animateLoop);
  };

  const startLoop = () => {
    if (rafId === null) {
      rafId = requestAnimationFrame(animateLoop);
    }
  };

  const stopLoop = () => {
    if (rafId !== null) {
      cancelAnimationFrame(rafId);
      rafId = null;
    }
  };

  // Controles de cámara (+, -, Centrar vista)
  const zoomBy = (factor) => {
    if (!camera || !controls) return;
    const offset = camera.position.clone().sub(controls.target);
    const nextLen = THREE.MathUtils.clamp(offset.length() * factor, controls.minDistance, controls.maxDistance);
    offset.setLength(nextLen);
    camera.position.copy(controls.target).add(offset);
    controls.update();
  };

  camZoomInBtn?.addEventListener('click', () => zoomBy(0.84));
  camZoomOutBtn?.addEventListener('click', () => zoomBy(1.18));
  camResetBtn?.addEventListener('click', () => triggerFloorTransition(state.floor, false));

  // ==========================================================================
  // Sincronización API PHP + MySQL
  // ==========================================================================
  const fetchOccupiedSeats = async () => {
    try {
      const url = `${apiAvailableUrl}?ruta_id=${encodeURIComponent(String(state.rutaId))}&_t=${Date.now()}`;
      const res = await fetch(url, { headers: { Accept: 'application/json' } });
      if (!res.ok) return;
      const data = await res.json();
      if (data && data.ok && Array.isArray(data.ocupados)) {
        state.occupiedSeats = new Set(data.ocupados.map((n) => Number(n)));
        let removed = false;
        state.occupiedSeats.forEach((occ) => {
          if (state.selectedSeats.has(occ)) {
            state.selectedSeats.delete(occ);
            removed = true;
          }
        });
        if (removed) {
          setBanner('warning', 'Uno de tus asientos seleccionados ya no está disponible.');
        }
        syncAllSeatMaterials();
        renderChipsAndPanel();
      }
    } catch (e) {
      // Mantiene estado actual
    }
  };

  const setFloorUI = (targetFloor) => {
    state.floor = targetFloor === 'vip' ? 'vip' : 'general';
    modal?.setAttribute('data-cabin-theme', state.floor);
    if (subtitleEl) {
      subtitleEl.textContent = state.floor === 'vip' ? 'Segundo Piso - VIP' : 'Primer Piso';
    }
    floorButtons.forEach((btn) => {
      const active = btn.dataset.floorTarget === state.floor;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', String(active));
    });
  };

  const openModal = async (trigger) => {
    state.lastTrigger = trigger || null;
    state.rutaId = Number(trigger?.dataset.routeId || 2);
    state.origen = trigger?.dataset.origen || 'Caracas';
    state.destino = trigger?.dataset.destino || 'Maracaibo';
    state.priceGeneral = Number(trigger?.dataset.priceGeneral || 45);
    state.priceVip = Number(trigger?.dataset.priceVip || state.priceGeneral + 15);
    state.selectedSeats.clear();
    state.hoveredSeat = null;
    state.maleta = 1;
    state.mano = 1;
    state.submitting = false;

    setFloorUI('general');
    renderChipsAndPanel();
    setBanner('idle', 'Haz clic en uno o más asientos 3D para armar tu orden.');

    overlay.classList.add('is-open');
    overlay.setAttribute('aria-hidden', 'false');
    document.body.classList.add('re-modal-open');

    initThreeScene();
    triggerFloorTransition('general', true);
    startLoop();

    await fetchOccupiedSeats();
    closeBtn?.focus();
  };

  const closeModal = () => {
    overlay.classList.remove('is-open');
    overlay.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('re-modal-open');
    stopLoop();
    state.lastTrigger?.focus();
  };

  // Cambio de piso (conservando asientos elegidos en ambos pisos)
  floorButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.dataset.floorTarget === 'vip' ? 'vip' : 'general';
      if (state.floor === target) return;
      state.hoveredSeat = null;
      setFloorUI(target);
      renderChipsAndPanel();
      triggerFloorTransition(target, false);
      setBanner(
        'idle',
        target === 'vip'
          ? 'Segundo Piso VIP (21–40). Tus asientos del Piso 1 se mantienen guardados.'
          : 'Primer Piso General (1–20). Tus asientos del Piso 2 se mantienen guardados.'
      );
    });
  });

  // Equipaje (+ / -)
  stepperBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const kind = btn.dataset.luggageType;
      const step = Number(btn.dataset.luggageStep || 0);
      if (kind === 'maleta') state.maleta = Math.max(0, Math.min(3, state.maleta + step));
      else if (kind === 'mano') state.mano = Math.max(0, Math.min(3, state.mano + step));
      renderChipsAndPanel();
    });
  });

  // Confirmar orden atómica multi-asiento con transición animada en paralelo
  confirmBtn?.addEventListener('click', async () => {
    if (state.selectedSeats.size === 0 || state.submitting) return;
    state.submitting = true;
    renderChipsAndPanel();
    setBanner('idle', 'Verificando disponibilidad de todos los asientos...');

    const asientosArray = Array.from(state.selectedSeats.values());
    const payload = {
      ruta_id: state.rutaId,
      asientos: asientosArray,
      equipaje_maleta: state.maleta,
      equipaje_mano: state.mano,
      peso_kg: getPesoKg(),
      precio_total: Number(getTotalPrice().toFixed(2)),
    };

    const executeReservation = async () => {
      try {
        const res = await fetch(apiReserveUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify(payload),
        });

        let data = null;
        try {
          data = await res.json();
        } catch (parseErr) {
          data = null;
        }

        if (res.status === 409 || data?.code === 'SEAT_TAKEN') {
          const conflicts = Array.isArray(data?.conflict_seats) ? data.conflict_seats.map(Number) : [];
          conflicts.forEach((num) => {
            state.occupiedSeats.add(num);
            state.selectedSeats.delete(num);
          });
          syncAllSeatMaterials();
          renderChipsAndPanel();
          const msg = data?.message || 'Uno o más asientos acaban de ser reservados por otro pasajero.';
          setBanner('error', msg);
          return { ok: false, message: msg };
        }

        if (!res.ok || !data?.ok) {
          const msg = data?.message || `Error del servidor (${res.status}). No se pudo completar la reserva.`;
          setBanner('error', msg);
          return { ok: false, message: msg };
        }

        // Orden confirmada (201 Created)
        asientosArray.forEach((s) => state.occupiedSeats.add(s.numero_asiento));
        state.selectedSeats.clear();
        syncAllSeatMaterials();
        renderChipsAndPanel();
        setBanner('success', `✓ ${data.message}`);

        return {
          ok: true,
          isPendingDecision: true,
          codigoOrden: data.codigo_orden,
          payNowUrl: data.pay_now_url || `carrito.php?orden=${encodeURIComponent(data.codigo_orden || '')}`,
          payLaterUrl: data.pay_later_url || `mis-reservas.php?tab=por-pagar&nueva=${encodeURIComponent(data.codigo_orden || '')}`,
          redirectUrl: data.pay_now_url || `carrito.php?orden=${encodeURIComponent(data.codigo_orden || '')}`,
        };
      } catch (e) {
        const msg = 'Error de conexión al confirmar la orden. Verifica tu internet e intenta nuevamente.';
        setBanner('error', msg);
        return { ok: false, message: msg };
      } finally {
        state.submitting = false;
        renderChipsAndPanel();
      }
    };

    if (window.RutasExpressPostCompra && typeof window.RutasExpressPostCompra.runWithTask === 'function') {
      await window.RutasExpressPostCompra.runWithTask(executeReservation, {
        logoLightUrl: 'assets/LOGO COMPLETO A COLOR.png',
        logoDarkUrl: 'assets/LOGO COMPLETO BLANCO.png',
        onRetry: () => {
          confirmBtn?.focus();
        },
        onBack: () => {
          closeModal();
        },
      });
    } else {
      const outcome = await executeReservation();
      if (outcome.ok) {
        window.location.href = outcome.redirectUrl;
      }
    }
  });

  document.querySelectorAll('[data-open-seat-modal]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      openModal(btn);
    });
  });

  closeBtn?.addEventListener('click', closeModal);
  overlay.addEventListener('click', (e) => {
    if (e.target === overlay) closeModal();
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && overlay.classList.contains('is-open')) closeModal();
  });
})();
