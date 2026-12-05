/*!
 * Dragsö områdeskarta i 3D, version 1
 * Fristående: inga externa anrop. three.js r147 (MIT) ligger i vendor/.
 * Användning: <script src="/assets/karta3d/karta3d.js" defer></script>
 * Inställningar (valfritt, före skriptet):
 *   window.DragsoKarta3D = { flik: true, bas: '/assets/karta3d/', redigera: false, lagen: { <grupp>: { x, z, r } }, sparaUrl: '/api/karta3d.php', csrf: '<token>' };
 */
(function () {
  'use strict';
  if (window.__dragsoKarta3D) return;
  window.__dragsoKarta3D = true;
  var CFG = window.DragsoKarta3D || {};
  var skript = document.currentScript;
  var REDIGERA = CFG.redigera === true;
  var SPARA_URL = typeof CFG.sparaUrl === 'string' ? CFG.sparaUrl : '';
  var BAS = CFG.bas || (skript ? skript.src.replace(/[^\/]*$/, '') : '/assets/karta3d/');

  // Minimal ersättning för designverktygets komponentbas, så att kartkoden kan delas mellan prototyp och sajt.
  class DCLogic {
    constructor(props) { this.props = props || {}; this.state = {}; }
    setState(s) { Object.assign(this.state, s); if (this.componentDidUpdate) this.componentDidUpdate(); if (this.onState) this.onState(this.state); }
  }

  /* ---- kartscenen (samma kod som i prototypen) ---- */
  class Component extends DCLogic {
  constructor(props) {
    super(props);
    this.state = { val: '', kat: 'alla', fel: false };
  }
  componentWillUnmount() {
    this._stopp = true;
    if (this._ro) this._ro.disconnect();
    if (this._rend) this._rend.dispose();
  }
  componentDidMount() {
    setTimeout(() => {
      if (this._startad) return;
      const el = document.querySelector('canvas[data-karta3d]');
      if (el) { this._startad = true; this.starta(el); }
    }, 60);
  }
  componentDidUpdate() { this.synka(); }
  poi() { return [{"id": "reception", "namn": "Receptionen", "kat": "service", "ikon": "info", "x": 52.7, "z": 119.5, "text": "Incheckning och frågor. Måndag–fredag 08:00–16:30, stängt helger.", "lank": "Kontakt och öppettider"}, {"id": "restaurang", "namn": "Restaurang Havsviken och butik", "kat": "service", "ikon": "mat", "x": 59.6, "z": 113.1, "text": "Mat med utsikt över vattnet, och butiken. Nära lekplatsen och minigolfen.", "lank": "Restaurang och butik"}, {"id": "sandstranden", "namn": "Sandstranden", "kat": "aktivitet", "ikon": "strand", "x": 57.2, "z": 102.0, "text": "Campingens sandstrand med badbrygga, mitt emellan stugorna, restaurangen och uthyrningen.", "lank": ""}, {"id": "uthyrning", "namn": "Kajak, SUP och trampbåt", "kat": "aktivitet", "ikon": "paddla", "x": 63.8, "z": 92.6, "text": "Hyrs vid stranden. Hel dag kan förbokas, några timmar hyr du i receptionen.", "lank": "Uthyrning och priser"}, {"id": "bastuflotte", "namn": "Bastuflotten", "kat": "aktivitet", "ikon": "bastu", "x": 43.0, "z": 69.4, "text": "Vedeldad bastu och badtunna ute på vattnet, för upp till 11 personer.", "lank": "Bastuflotte"}, {"id": "minigolf", "namn": "Äventyrsminigolf", "kat": "aktivitet", "ikon": "golf", "x": 61.4, "z": 121.5, "text": "18 hål med Karlskronas världsarv i miniatyr.", "lank": "Äventyrsminigolf"}, {"id": "lekplatsen", "namn": "Lekplatsen", "kat": "aktivitet", "ikon": "lek", "x": 70.6, "z": 120.4, "text": "Mitt på campingen, nära restaurangen och minigolfen.", "lank": ""}, {"id": "lekplats2", "namn": "Lekplats", "kat": "aktivitet", "ikon": "lek", "x": 61.0, "z": 83.7, "text": "[Kort text om lekplatsen.]", "lank": ""}, {"id": "skattjakt", "namn": "Skattjakten", "kat": "aktivitet", "ikon": "skatt", "x": 181.8, "z": 48.8, "text": "Spåret går genom skogen till trollet. Kapten Grims skatt från 5 år.", "lank": "Skattjakt"}, {"id": "klippbad", "namn": "Klippbadet", "kat": "aktivitet", "ikon": "klipp", "x": 129.9, "z": 19.4, "text": "Släta klippor på norra sidan, med kvällssol och utsikt över skärgården.", "lank": ""}, {"id": "ostrastranden", "namn": "Östra stranden", "kat": "aktivitet", "ikon": "strand", "x": 184.4, "z": 98.0, "text": "Lugnare strand längst bort på Östra, nära tältplatserna.", "lank": ""}, {"id": "lekplats-ostra", "namn": "Lekplats vid Östra stranden", "kat": "aktivitet", "ikon": "lek", "x": 178.0, "z": 101.5, "text": "Vid sandstranden på Östra. [Kort text om lekplatsen.]", "lank": ""}, {"id": "jacuzzi", "namn": "Jacuzzi", "kat": "aktivitet", "ikon": "jacuzzi", "x": 112.4, "z": 124.5, "text": "Utomhus vid Östra servicehuset.", "lank": ""}, {"id": "fotboll", "namn": "Fotbollsplan", "kat": "aktivitet", "ikon": "boll", "x": 159.1, "z": 42.2, "text": "Med basketkorg.", "lank": ""}, {"id": "bryggan", "namn": "Bryggan", "kat": "service", "ikon": "bat", "x": 95.1, "z": 145.3, "text": "Båtplatser på södra sidan.", "lank": ""}, {"id": "skargardsbaten", "namn": "Skärgårdsbåten", "kat": "service", "ikon": "bat", "x": 103.5, "z": 155.6, "text": "Hop-on Hop-off till stan på sommaren, 32 kr.", "lank": "Skärgårdstrafiken"}, {"id": "servicev", "namn": "Servicehus Västra", "kat": "service", "ikon": "dusch", "x": 118.7, "z": 43.1, "text": "Toaletter, duschar, tvättmaskin, torktumlare och kök.", "lank": ""}, {"id": "servicec", "namn": "Servicehus Centrala", "kat": "service", "ikon": "dusch", "x": 82.0, "z": 100.5, "text": "Toaletter, duschar och kök.", "lank": ""}, {"id": "serviceo", "namn": "Servicehus Östra", "kat": "service", "ikon": "dusch", "x": 124.9, "z": 124.3, "text": "Toaletter, duschar, bastu, tvättstuga, diskrum och kök.", "lank": ""}, {"id": "tomningv", "namn": "Tömning husbil, Västra", "kat": "service", "ikon": "tomning", "x": 125.1, "z": 37.6, "text": "Grå- och svartvatten.", "lank": ""}, {"id": "tomningo", "namn": "Tömning husbil, Östra", "kat": "service", "ikon": "tomning", "x": 118.2, "z": 128.2, "text": "Grå- och svartvatten.", "lank": ""}, {"id": "ladda", "namn": "Laddplats elbil", "kat": "service", "ikon": "ladda", "x": 69.9, "z": 104.0, "text": "Vid Centrala, nära Beach Lounge.", "lank": ""}, {"id": "pentre", "namn": "Parkering vid entrén", "kat": "service", "ikon": "parkering", "x": 39.7, "z": 138.5, "text": "För ankomst och besökare.", "lank": ""}, {"id": "pvastra", "namn": "Parkering Västra", "kat": "service", "ikon": "parkering", "x": 69.8, "z": 70.2, "text": "Nära platserna på västra sidan.", "lank": ""}, {"id": "ptalt", "namn": "Parkering tältplatser", "kat": "service", "ikon": "parkering", "x": 161.3, "z": 117.0, "text": "För tältplatserna T1–T6 på Östra.", "lank": ""}, {"id": "samling", "namn": "Återsamlingsplats", "kat": "service", "ikon": "samling", "x": 32.2, "z": 142.2, "text": "Hit går alla vid brand eller annat larm.", "lank": ""}]; }
  synka() {
    if (!this._sprites) return;
    const { val, kat } = this.state;
    this._sprites.forEach((s) => {
      const p = s.userData.p;
      s.visible = kat === 'alla' || p.kat === kat;
      s.userData.pole.visible = s.visible;
      const v = p.id === val;
      s.userData.mal = v ? 0.09 : 0.062;
      s.material.opacity = (val && !v) ? 0.82 : 1;
      s.renderOrder = v ? 10 : 1;
    });
    if (val !== this._senast) {
      this._senast = val;
      const s = this._sprites.find((q) => q.userData.p.id === val);
      if (s) this.flyg(s.userData.x, s.userData.z, 95);
    }
  }
  flyg(x, z, dist) {
    const T = window.THREE, cam = this._cam, ctl = this._ctl;
    if (!T || !cam) return;
    const nyT = new T.Vector3(x, 0, z);
    const dir = cam.position.clone().sub(ctl.target).normalize();
    this._tween = { t: 0, fT: ctl.target.clone(), tT: nyT, fP: cam.position.clone(), tP: nyT.clone().add(dir.multiplyScalar(dist)) };
  }
  hem() {
    const T = window.THREE;
    if (!T || !this._cam) return;
    this._tween = { t: 0, fT: this._ctl.target.clone(), tT: new T.Vector3(112, 0, 88), fP: this._cam.position.clone(), tP: new T.Vector3(112, 165, 255) };
  }
  zooma(f) {
    if (!this._cam) return;
    const ctl = this._ctl, cam = this._cam;
    const off = cam.position.clone().sub(ctl.target);
    const d = Math.min(ctl.maxDistance, Math.max(ctl.minDistance, off.length() * f));
    this._tween = { t: 0, fT: ctl.target.clone(), tT: ctl.target.clone(), fP: cam.position.clone(), tP: ctl.target.clone().add(off.setLength(d)) };
  }
  starta(cv) {
    const T = window.THREE;
    if (!T || !T.OrbitControls) { this.setState({ fel: true }); return; }
    let r;
    try { r = new T.WebGLRenderer({ canvas: cv, antialias: true }); } catch (e) { this.setState({ fel: true }); return; }
    this._rend = r;
    const lugn = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    r.setPixelRatio(Math.min(2, window.devicePixelRatio || 1));
    r.shadowMap.enabled = true;
    r.shadowMap.type = T.PCFSoftShadowMap;
    r.outputEncoding = T.sRGBEncoding;
    const sc = new T.Scene();
    sc.background = new T.Color('#cdeefc');
    sc.fog = new T.Fog('#cdeefc', 300, 620);
    const cam = new T.PerspectiveCamera(38, 1, 1, 2000);
    cam.position.set(112, 165, 255);
    const ctl = new T.OrbitControls(cam, cv);
    ctl.target.set(112, 0, 88);
    ctl.enableDamping = true; ctl.dampingFactor = 0.08;
    ctl.minPolarAngle = 0.2; ctl.maxPolarAngle = 1.22;
    ctl.minDistance = 16; ctl.maxDistance = 360;
    ctl.screenSpacePanning = false;
    ctl.enablePan = true; ctl.panSpeed = 1.1;
    ctl.mouseButtons = { LEFT: T.MOUSE.PAN, MIDDLE: T.MOUSE.DOLLY, RIGHT: T.MOUSE.ROTATE };
    ctl.touches = { ONE: T.TOUCH.PAN, TWO: T.TOUCH.DOLLY_ROTATE };
    this._cam = cam; this._ctl = ctl;
    // ljus
    sc.add(new T.HemisphereLight('#ffffff', '#6f9c4f', 0.7));
    const sol = new T.DirectionalLight('#fff3dc', 0.95);
    sol.position.set(40, 170, 30); sol.target.position.set(115, 0, 85);
    sol.castShadow = true;
    sol.shadow.mapSize.set(2048, 2048);
    const sca = sol.shadow.camera; sca.left = -150; sca.right = 150; sca.top = 120; sca.bottom = -120; sca.near = 10; sca.far = 400;
    sol.shadow.bias = -0.0006;
    sc.add(sol); sc.add(sol.target);
    // geografi (kartans pixlar / 10)
    const ISL = [[-6.0, 115.0], [15.0, 111.2], [30.0, 108.2], [42.0, 106.2], [47.5, 104.0], [52.5, 98.5], [56.0, 90.0], [58.5, 80.0], [55.5, 75.5], [49.5, 71.5], [45.5, 66.0], [43.2, 56.0], [44.0, 45.0], [43.2, 36.0], [47.0, 30.2], [56.0, 28.2], [65.0, 27.2], [72.2, 29.2], [79.0, 32.2], [86.0, 29.6], [93.0, 23.8], [101.0, 19.6], [111.0, 18.0], [121.0, 19.0], [130.0, 16.8], [140.0, 15.0], [146.2, 12.8], [152.2, 14.0], [160.0, 17.0], [170.0, 15.8], [177.0, 17.0], [184.0, 19.8], [191.0, 23.0], [197.5, 26.2], [204.0, 30.2], [209.5, 36.2], [212.5, 43.2], [214.0, 50.5], [212.0, 60.0], [208.5, 70.0], [201.0, 81.5], [195.0, 87.2], [189.5, 90.5], [190.0, 93.5], [198.5, 94.5], [207.5, 92.8], [216.0, 94.0], [215.0, 99.5], [208.0, 108.5], [198.0, 118.2], [185.0, 128.2], [172.0, 135.2], [160.0, 139.2], [145.0, 140.4], [130.0, 141.2], [110.0, 142.0], [90.0, 142.4], [70.0, 141.4], [53.0, 143.2], [43.0, 146.2], [37.5, 152.2], [33.0, 158.0], [31.0, 210.0], [-6.0, 210.0]], LITEN = [[152.0, 210.0], [156.0, 153.0], [166.0, 148.5], [180.0, 148.0], [193.0, 152.0], [201.0, 158.0], [203.0, 210.0]], VAGAR = [[[-40.0, 129.2], [30.0, 125.0], [48.0, 120.5], [64.0, 113.2]], [[64.0, 113.2], [70.0, 100.0], [72.2, 86.0], [76.5, 70.5], [86.5, 60.0], [100.5, 50.5], [118.5, 42.5], [130.0, 35.2], [141.0, 27.2], [154.5, 24.0]], [[47.0, 137.2], [90.0, 136.2], [125.0, 133.5], [145.0, 130.5], [154.5, 124.5], [170.0, 113.5], [184.0, 104.0]], [[64.0, 113.2], [76.0, 117.2], [88.0, 129.2], [90.0, 136.2]], [[76.5, 70.5], [70.0, 64.0], [64.0, 56.0], [62.0, 47.0], [68.0, 41.0], [78.0, 43.0], [86.5, 60.0]], [[118.5, 42.5], [126.0, 34.5], [136.0, 30.0], [145.0, 29.0], [152.0, 30.0]], [[86.0, 52.0], [90.0, 42.0], [100.0, 38.0], [106.0, 43.0]]], FALT = [[58.0, 130.0, 15.0, 5.8, -4, "c"], [170.0, 106.2, 15.0, 5.2, -32, "c"], [64.0, 139.8, 23.0, 2.0, -2, "c"], [57.5, 61.5, 3.4, 10.5, 8, "c"], [61.0, 34.5, 9.5, 6.2, 0, "t"], [130.0, 32.2, 7.0, 2.4, 0, "c"], [160.0, 127.2, 7.0, 2.6, -12, "t"], [86.0, 41.0, 4.5, 3.0, 0, "c"], [130.0, 136.8, 27.0, 1.8, -3, "c"], [149.0, 23.2, 30.0, 2.4, -9, "c"], [90.0, 35.5, 13.0, 4.0, -18, "c"], [60.0, 52.5, 4.0, 7.0, 10, "c"], [78.0, 92.5, 8.5, 11.8, 10, "c"], [136.0, 129.8, 20.0, 3.0, -6, "c"], [77.0, 52.5, 11.0, 8.5, 0, "c"], [129.0, 38.5, 12.0, 4.6, -8, "c"], [101.0, 42.0, 9.0, 6.0, -10, "c"], [150.5, 125.0, 3.0, 2.2, 0, "c"], [104.5, 129.5, 6.0, 1.8, -4, "c"], [69.0, 69.0, 2.2, 3.0, 0, "c"], [150.0, 101.0, 4.0, 3.0, -30, "c"]], SKOG = [[88.0, 47.0], [115.0, 47.0], [133.0, 36.0], [152.0, 30.0], [180.0, 25.0], [203.0, 42.0], [206.0, 65.0], [188.0, 88.0], [156.0, 98.0], [130.0, 115.0], [112.0, 121.0], [93.0, 116.0], [83.0, 96.0], [80.0, 76.0]];
    const inP = (x, z, p) => { let c = false; for (let i = 0, j = p.length - 1; i < p.length; j = i++) { const xi = p[i][0], zi = p[i][1], xj = p[j][0], zj = p[j][1]; if (((zi > z) !== (zj > z)) && (x < (xj - xi) * (z - zi) / (zj - zi + 1e-9) + xi)) c = !c; } return c; };
    const kulle = (x, z) => 13 * Math.exp(-(((x - 138) ** 2) / (2 * 34 * 34) + ((z - 66) ** 2) / (2 * 24 * 24))) + 4 * Math.exp(-(((x - 186) ** 2) / (2 * 13 * 13) + ((z - 45) ** 2) / (2 * 11 * 11)));
    const pa = (x, z) => inP(x, z, ISL) || inP(x, z, LITEN);
    // höjdfält: klippkust runt om, men mjuka sandstränder där STRAND säger
    const x0 = -40, z0 = -10, nx = 290, nz = 200, GW = nx + 1, GH = nz + 1;
    const inne = new Uint8Array(GW * GH);
    for (let j = 0; j < GH; j++) for (let i = 0; i < GW; i++) inne[j * GW + i] = pa(x0 + i, z0 + j) ? 1 : 0;
    const avst = (mal) => { const d = new Float32Array(GW * GH); for (let k = 0; k < d.length; k++) d[k] = inne[k] === mal ? 0 : 1e9;
      for (let j = 0; j < GH; j++) for (let i = 0; i < GW; i++) { const k = j * GW + i; if (i > 0) d[k] = Math.min(d[k], d[k - 1] + 1); if (j > 0) d[k] = Math.min(d[k], d[k - GW] + 1); if (i > 0 && j > 0) d[k] = Math.min(d[k], d[k - GW - 1] + 1.414); if (i < GW - 1 && j > 0) d[k] = Math.min(d[k], d[k - GW + 1] + 1.414); }
      for (let j = GH - 1; j >= 0; j--) for (let i = GW - 1; i >= 0; i--) { const k = j * GW + i; if (i < GW - 1) d[k] = Math.min(d[k], d[k + 1] + 1); if (j < GH - 1) d[k] = Math.min(d[k], d[k + GW] + 1); if (i < GW - 1 && j < GH - 1) d[k] = Math.min(d[k], d[k + GW + 1] + 1.414); if (i > 0 && j < GH - 1) d[k] = Math.min(d[k], d[k + GW - 1] + 1.414); }
      return d; };
    const dIn = avst(0), dUt = avst(1);
    const STRAND = [[184.5, 96.5, 12], [52, 99, 11], [149, 15, 6]];
    const strandV = (x, z) => { let w = 0; STRAND.forEach(([sx, sz, r]) => { const d = Math.hypot(x - sx, z - sz); w = Math.max(w, Math.min(1, Math.max(0, (r - d) / (r * 0.45)))); }); return w; };
    // platta ytor under fotbollsplanen och de större husen
    const FLAT = [[159, 41, 7, 4.5, -0.15], [59.5, 108, 6.5, 4.5, 0.4], [121, 44, 5.5, 3.5, 0.69], [121.5, 128, 6, 3.5, 0.1], [80.5, 101.5, 5, 4.5, 0.2], [62, 120, 7.5, 5, 0], [178, 101.5, 3.6, 3.6, 0.5], [34, 143, 9, 4, 0], [68, 71, 5, 3, 0], [160, 122, 4.5, 3, 0], [52, 115, 3, 3, 0], [73.5, 120.5, 5.4, 4.4, 0.25], [54.8, 128.3, 7.5, 5, 0], [69.9, 122.6, 5.4, 4.4, -2.066], [192.4, 103.8, 3.6, 3.6, 0.5]];
    const hg = new Float32Array(GW * GH), sandW = new Float32Array(GW * GH);
    for (let j = 0; j < GH; j++) for (let i = 0; i < GW; i++) {
      const k = j * GW + i, x = x0 + i, z = z0 + j, w = strandV(x, z);
      let h;
      if (inne[k]) { h = 1.6 + Math.min(1, dIn[k] / 6) * 0.8 + kulle(x, z); if (w > 0) h = h + (Math.min(h, 0.55 + (dIn[k] - 0.5) * 0.32) - h) * w; }
      else { h = -2.2; if (w > 0) h = -2.2 + (Math.max(-2.2, 0.5 - (dUt[k] - 0.5) * 0.28) + 2.2) * w; }
      hg[k] = h; sandW[k] = w;
    }
    const raw = hg.slice();
    const rawAt = (x, z) => raw[Math.round(z - z0) * GW + Math.round(x - x0)];
    FLAT.forEach(([cx, cz, hx, hz, r]) => {
      const lvl = Math.max(0.7, rawAt(cx, cz)), R = Math.ceil(Math.hypot(hx, hz) + 4);
      for (let j = Math.round(cz - z0) - R; j <= Math.round(cz - z0) + R; j++) for (let i = Math.round(cx - x0) - R; i <= Math.round(cx - x0) + R; i++) {
        if (i < 0 || j < 0 || i >= GW || j >= GH) continue; const k = j * GW + i; if (!inne[k]) continue;
        const dx = x0 + i - cx, dz = z0 + j - cz, u = Math.abs(dx * Math.cos(r) + dz * Math.sin(r)), v = Math.abs(-dx * Math.sin(r) + dz * Math.cos(r));
        const f = Math.min(1, Math.max(0, 1 - Math.max(u - hx, v - hz, 0) / 3)); if (f > 0) hg[k] = hg[k] + (lvl - hg[k]) * f;
      }
    });
    const H = (x, z) => { const fx = x - x0, fz = z - z0; if (fx < 0 || fz < 0 || fx >= nx || fz >= nz) return -2.2; const i = Math.floor(fx), j = Math.floor(fz), u = fx - i, v = fz - j, k = j * GW + i; return (hg[k] * (1 - u) + hg[k + 1] * u) * (1 - v) + (hg[k + GW] * (1 - u) + hg[k + GW + 1] * u) * v; };
    this._H = H;
    // hav
    const hav = new T.Mesh(new T.PlaneGeometry(1800, 1800), new T.MeshStandardMaterial({ color: '#4fb0e4', roughness: 0.3, metalness: 0.1 }));
    hav.rotation.x = -Math.PI / 2; hav.position.y = 0.4; hav.receiveShadow = true; sc.add(hav);
    // terräng
    const g = new T.PlaneGeometry(nx, nz, nx, nz); g.rotateX(-Math.PI / 2);
    const pos = g.attributes.position, col = new Float32Array(pos.count * 3);
    const cSten = new T.Color('#a8a293'), cGron = new T.Color('#93cb6c'), cMork = new T.Color('#6aa64d'), cSand = new T.Color('#ecdcae'), cBotten = new T.Color('#d4c08a'), tmp = new T.Color();
    for (let i = 0; i < pos.count; i++) {
      const x = pos.getX(i) + x0 + nx / 2, z = pos.getZ(i) + z0 + nz / 2;
      const h = H(x, z);
      pos.setX(i, x); pos.setZ(i, z); pos.setY(i, h);
      const sw = sandW[Math.round(z - z0) * GW + Math.round(x - x0)] || 0;
      if (h < 0) tmp.copy(cBotten);
      else if (sw > 0.25 && h < 2.5) tmp.copy(cSand);
      else if (H(x + 1.6, z) < 0 || H(x - 1.6, z) < 0 || H(x, z + 1.6) < 0 || H(x, z - 1.6) < 0) tmp.copy(cSten).lerp(cGron, (Math.sin(x * 3.1) * Math.cos(z * 2.7) + 1) * 0.12);
      else tmp.copy(cGron).lerp(cMork, Math.min(1, kulle(x, z) / 12) * 0.7 + (Math.sin(x * 0.7) * Math.cos(z * 0.6) + 1) * 0.08);
      col[i * 3] = tmp.r; col[i * 3 + 1] = tmp.g; col[i * 3 + 2] = tmp.b;
    }
    g.setAttribute('color', new T.BufferAttribute(col, 3));
    g.computeVertexNormals();
    const mark = new T.Mesh(g, new T.MeshStandardMaterial({ vertexColors: true, roughness: 1 }));
    mark.receiveShadow = true; sc.add(mark);
    // vägar
    const vagM = new T.MeshStandardMaterial({ color: '#b5bdc2', roughness: 0.9 });
    const dSeg = (px, pz, a, b) => { const dx = b[0] - a[0], dz = b[1] - a[1]; const t = Math.max(0, Math.min(1, ((px - a[0]) * dx + (pz - a[1]) * dz) / (dx * dx + dz * dz + 1e-9))); return Math.hypot(px - a[0] - t * dx, pz - a[1] - t * dz); };
    const naraVag = (x, z, m) => VAGAR.some((v) => v.some((p, i) => i > 0 && dSeg(x, z, v[i - 1], p) < m));
    VAGAR.forEach((v) => {
      const P = [], N = [];
      for (let i = 1; i < v.length; i++) { const a = v[i - 1], b = v[i]; const L = Math.hypot(b[0] - a[0], b[1] - a[1]); const n = Math.max(1, Math.ceil(L)); for (let k = (i === 1 ? 0 : 1); k <= n; k++) P.push([a[0] + (b[0] - a[0]) * k / n, a[1] + (b[1] - a[1]) * k / n]); }
      const vert = [];
      for (let i = 0; i < P.length; i++) {
        const a = P[Math.max(0, i - 1)], b = P[Math.min(P.length - 1, i + 1)];
        let dx = b[0] - a[0], dz = b[1] - a[1]; const l = Math.hypot(dx, dz) || 1; dx /= l; dz /= l;
        const w = 1.1, x = P[i][0], z = P[i][1];
        const y1 = Math.max(H(x - dz * w, z + dx * w), 0.5) + 0.12, y2 = Math.max(H(x + dz * w, z - dx * w), 0.5) + 0.12;
        vert.push(x - dz * w, y1, z + dx * w, x + dz * w, y2, z - dx * w);
      }
      const idx = [];
      for (let i = 0; i < P.length - 1; i++) { const a = i * 2; idx.push(a, a + 2, a + 1, a + 1, a + 2, a + 3); }
      const vg = new T.BufferGeometry(); vg.setAttribute('position', new T.Float32BufferAttribute(vert, 3)); vg.setIndex(idx); vg.computeVertexNormals();
      const m = new T.Mesh(vg, vagM); m.receiveShadow = true; sc.add(m);
    });
    // slumptal
    let seed = 7; const rnd = () => { seed = (seed * 16807) % 2147483647; return (seed - 1) / 2147483646; };
    const iFalt = (x, z, m) => FALT.some(([fx, fz, rx, rz, rot]) => { const a = -rot * Math.PI / 180, dx = x - fx, dz = z - fz; const u = dx * Math.cos(a) - dz * Math.sin(a), w = dx * Math.sin(a) + dz * Math.cos(a); return (u / (rx + m)) ** 2 + (w / (rz + m)) ** 2 < 1; });
    const UPPTAGET = [[60.0, 109.0, 11.0, 6.0], [62.0, 120.0, 11.0, 6.0], [70.0, 118.0, 4.0, 3.0], [80.0, 102.0, 7.0, 4.0], [121.0, 43.0, 7.0, 4.0], [121.5, 127.5, 9.0, 4.0], [159.0, 41.5, 7.0, 3.0], [177.2, 17.0, 3.0, 5.0], [185.0, 47.0, 7.0, 6.0], [34.5, 142.0, 11.0, 5.0], [68.0, 71.0, 5.0, 3.0], [160.0, 122.5, 5.0, 3.0], [65.5, 78.0, 4.0, 4.0], [88.0, 122.0, 5.0, 4.0], [81.0, 111.0, 5.0, 6.0], [67.0, 107.0, 4.0, 7.0], [52.0, 115.0, 3.0, 3.0], [94.0, 150.0, 6.0, 12.0], [16.0, 157.0, 12.0, 6.0], [73.5, 120.5, 7.5, 6.0]];
    const upptaget = (x, z) => UPPTAGET.some(([rx, rz, w, h]) => Math.abs(x - rx) < w && Math.abs(z - rz) < h);
    // träd
    const tradP = [];
    for (let i = 0; i < 9000 && tradP.length < 600; i++) {
      const x = -30 + rnd() * 250, z = 8 + rnd() * 160;
      if (H(x, z) < 0 || H(x + 2, z) < 0 || H(x - 2, z) < 0 || H(x, z + 2) < 0 || H(x, z - 2) < 0) continue;
      if (iFalt(x, z, 1.2) || naraVag(x, z, 2.4) || upptaget(x, z) || strandV(x, z) > 0.05) continue;
      const iSkog = inP(x, z, SKOG);
      if ((iSkog && rnd() < 0.22) || rnd() < 0.08) tradP.push([x, z, 0.8 + rnd() * 0.6, rnd()]);
    }
    const kon = new T.ConeGeometry(1.5, 4.6, 7); kon.translate(0, 3.1, 0);
    const klot = new T.IcosahedronGeometry(2.1, 1); klot.scale(1, 0.85, 1); klot.translate(0, 3.2, 0);
    const klot2 = new T.IcosahedronGeometry(1.4, 1); klot2.translate(0.9, 4.2, 0.4);
    const stam = new T.CylinderGeometry(0.25, 0.32, 1.4, 5); stam.translate(0, 0.7, 0);
    const granar = tradP.filter((t) => t[3] < 0.22), lovtrad = tradP.filter((t) => t[3] >= 0.22);
    const instLista = [];
    const mkInst = (geo, mat, lista, farger) => {
      const im = new T.InstancedMesh(geo, mat, lista.length); const o = new T.Object3D(); const c = new T.Color();
      lista.forEach((t, i) => { o.position.set(t[0], H(t[0], t[1]) - 0.1, t[1]); o.scale.setScalar(t[2]); o.rotation.y = t[3] * 6.28; o.updateMatrix(); im.setMatrixAt(i, o.matrix); if (farger) { c.set(farger[i % farger.length]); im.setColorAt(i, c); } });
      im.castShadow = true; im.receiveShadow = true; sc.add(im); instLista.push({ im, lista }); return im;
    };
    mkInst(kon, new T.MeshStandardMaterial({ roughness: 0.9, flatShading: true }), granar, ['#2f6b34', '#3a7d3c', '#2a5f30', '#447f3c']);
    mkInst(klot, new T.MeshStandardMaterial({ roughness: 0.9, flatShading: true }), lovtrad, ['#4f8f3c', '#5f9f45', '#467f35', '#6aa94e', '#3f7a32']);
    mkInst(klot2, new T.MeshStandardMaterial({ roughness: 0.9, flatShading: true }), lovtrad, ['#5f9f45', '#4f8f3c', '#72b055']);
    mkInst(stam, new T.MeshStandardMaterial({ color: '#6b4b2e', roughness: 1 }), tradP, null);
    // husvagnar och tält
    const vagnar = [], talt = [];
    FALT.forEach(([fx, fz, rx, rz, rot, typ]) => {
      const n = Math.max(3, Math.round(rx * rz / 8)); const a0 = rot * Math.PI / 180;
      for (let i = 0; i < n; i++) { const a = rnd() * 6.28, rr = Math.sqrt(rnd()) * 0.75; const u = Math.cos(a) * rx * rr, w = Math.sin(a) * rz * rr; const x = fx + u * Math.cos(a0) - w * Math.sin(a0), z = fz + u * Math.sin(a0) + w * Math.cos(a0); if (H(x, z) < 0) continue; (typ === 't' ? talt : vagnar).push([x, z, 1, typ === 't' ? rnd() : (-a0 / 6.28 + (rnd() < 0.5 ? 0 : 0.5))]); }
    });
    const vagnGeo = new T.BoxGeometry(2.4, 1.25, 1.15); vagnGeo.translate(0, 0.68, 0);
    const taltGeo2 = new T.BoxGeometry(2.0, 1.0, 1.1); taltGeo2.translate(0.1, 0.5, 1.1);
    mkInst(vagnGeo, new T.MeshStandardMaterial({ roughness: 0.6 }), vagnar, ['#ffffff', '#f3f0e6', '#e8f1f8']);
    mkInst(taltGeo2, new T.MeshStandardMaterial({ roughness: 0.9 }), vagnar, ['#8a8f94', '#b9bcc0', '#6d7378', '#c7c2b4']);
    const taltGeo = new T.ConeGeometry(1.1, 1.4, 4); taltGeo.translate(0, 0.7, 0);
    mkInst(taltGeo, new T.MeshStandardMaterial({ roughness: 0.8, flatShading: true }), talt, ['#ede4c8', '#d9cfae', '#f08a3c']);
    // byggnader
    const REG = {}; this._reg = REG;
    const N0 = () => sc.children.length;
    const samla = (id, namn, cx, cz, poi, start, vatten) => {
      const nya = sc.children.slice(start); const g = new T.Group(); g.position.set(cx, 0, cz);
      nya.forEach((o) => { sc.remove(o); o.position.x -= cx; o.position.z -= cz; g.add(o); });
      sc.add(g); REG[id] = { g, namn, poi, cx, cz, y0: vatten ? 0 : H(cx, cz), vatten: !!vatten }; return g;
    };
    const mat = {}; const M = (c) => mat[c] || (mat[c] = new T.MeshStandardMaterial({ color: c, roughness: 0.75, flatShading: true }));
    const hus = (x, z, w, d, h, vagg, tak, rot) => {
      const gr = new T.Group();
      const b = new T.Mesh(new T.BoxGeometry(w, h, d), M(vagg)); b.position.y = h / 2; b.castShadow = true; b.receiveShadow = true; gr.add(b);
      const s = new T.Shape(); s.moveTo(-w / 2 - 0.2, 0); s.lineTo(w / 2 + 0.2, 0); s.lineTo(0, h * 0.6); s.lineTo(-w / 2 - 0.2, 0);
      const tg = new T.ExtrudeGeometry(s, { depth: d + 0.4, bevelEnabled: false }); tg.translate(0, 0, -(d + 0.4) / 2);
      const t = new T.Mesh(tg, M(tak)); t.position.y = h; t.castShadow = true; gr.add(t);
      gr.position.set(x, Math.max(H(x, z), 0.6), z); gr.rotation.y = rot || 0; sc.add(gr); return gr;
    };
    const lada = (x, z, w, d, h, c, rot) => { const b = new T.Mesh(new T.BoxGeometry(w, h, d), M(c)); b.position.set(x, Math.max(H(x, z), 0.6) + h / 2, z); b.rotation.y = rot || 0; b.castShadow = true; b.receiveShadow = true; sc.add(b); return b; };
    // stugraden 17–39 längs vägen
    const ang = -Math.atan2(47 - 81.5, 115 - 73.5);
    for (let i = 0; i < 20; i++) { const t = i / 19; const x = 75.5 + t * 41.5, z = 83.5 - t * 34.5; hus(x + 1.6, z + 1.8, 2.6, 2.2, 1.7, '#3d4248', '#b8322a', ang); }
    [[65, 100], [65, 104], [68, 108], [68, 110.5], [69, 113], [66, 106]].forEach(([x, z]) => hus(x, z, 2.4, 2, 1.6, '#f4efe2', '#4a5058', 0));
    [[81, 106.5], [82.5, 109], [83.5, 111.5], [84.5, 114], [79, 116]].forEach(([x, z]) => hus(x, z, 2.4, 2, 1.6, '#3d4248', '#5a6168', 0.3));
    [[86, 120], [89.5, 120], [86, 123.5], [89.5, 123.5]].forEach(([x, z]) => hus(x, z, 2.6, 2.2, 1.7, '#40464d', '#6b737b', 0));
    [[77, 126], [83, 130], [84, 126]].forEach(([x, z]) => hus(x, z, 2.4, 2, 1.6, '#b8322a', '#3a3f45', 0));
    [[15, 156], [21, 154], [27, 158], [31, 160]].forEach(([x, z]) => hus(x, z, 2.4, 2, 1.6, '#b8322a', '#3a3f45', 0.2));
    let s0 = N0(); hus(59.5, 107.5, 9, 5, 3.2, '#a0452f', '#4a3b33', 0.4); lada(61, 111, 10, 2.5, 0.4, '#c79a62', 0.4); samla('restaurang', 'Restaurang Havsviken', 60, 109, ['restaurang'], s0);
    s0 = N0(); hus(80.5, 99.5, 7, 4, 2.6, '#a0452f', '#3a3f45', 0.2); hus(81, 103.5, 6, 3.5, 2.4, '#a0452f', '#3a3f45', 0.2); samla('centrala', 'Servicehus Centrala', 80.7, 101.5, ['servicec'], s0);
    s0 = N0(); hus(121, 44, 8, 4, 2.6, '#a0452f', '#3a3f45', ang); samla('vastra', 'Servicehus Västra', 121, 44, ['servicev'], s0);
    s0 = N0(); hus(121.5, 128, 9, 4.5, 2.8, '#a0452f', '#3a3f45', 0.1); samla('ostra', 'Servicehus Östra', 121.5, 128, ['serviceo'], s0);
    hus(67, 77, 4, 4, 3.6, '#a0452f', '#3a3f45', 0);
    lada(62.2, 102, 3, 2.2, 1.6, '#f2f4f6', 0.3);                      // Beach lounge
    s0 = N0(); hus(52, 115, 3, 2.4, 2, '#f6f2e7', '#035a92', 0); samla('reception', 'Receptionen', 52, 115, ['reception'], s0);
    // minigolf
    s0 = N0();
    const golf = new T.Mesh(new T.CylinderGeometry(1, 1, 0.3, 28), M('#5fae4f')); golf.scale.set(6.5, 1, 4); golf.position.set(62, H(62, 120) + 0.15, 120); golf.receiveShadow = true; sc.add(golf);
    lada(60.5, 119, 1, 1, 1.6, '#e6dccb'); lada(63, 121, 0.9, 0.9, 2.4, '#efe7d6'); lada(65, 118.5, 1.2, 0.8, 1, '#9a3b2e');
    const flagg = new T.Mesh(new T.BoxGeometry(1.1, 0.6, 0.05), M('#e8463a')); flagg.position.set(67.5, H(67, 121) + 2.6, 121); sc.add(flagg);
    lada(67, 121, 0.08, 0.08, 3, '#333333');
    samla('minigolf', 'Äventyrsminigolf', 62, 120, ['minigolf'], s0);
    s0 = N0();
    // lekplatsen vid restaurangen: piratskepp med torn, rutschkanor och gungor (efter bilder från platsen)
    const pl = new T.Group(); pl.position.set(73.5, H(73.5, 120.5), 120.5); pl.rotation.y = 0.25; pl.scale.setScalar(1.25); sc.add(pl);
    const P_ = (geo, c, x, y, z, rx, ry, rz) => { const m = new T.Mesh(geo, M(c)); m.position.set(x, y, z); m.rotation.set(rx || 0, ry || 0, rz || 0); m.castShadow = true; m.receiveShadow = true; pl.add(m); return m; };
    // gummimatta och staket
    const matta = new T.Mesh(new T.BoxGeometry(8, 0.12, 6.2), M('#45484c')); matta.position.y = 0.06; matta.receiveShadow = true; pl.add(matta);
    const tra2 = '#8b6b4a';
    const staket = (x1, z1, x2, z2) => { const L = Math.hypot(x2 - x1, z2 - z1), a = -Math.atan2(z2 - z1, x2 - x1); [0.35, 0.7].forEach((y) => P_(new T.BoxGeometry(L, 0.1, 0.06), tra2, (x1 + x2) / 2, y, (z1 + z2) / 2, 0, a, 0)); for (let i = 0; i <= Math.round(L / 1.4); i++) { const f = i / Math.round(L / 1.4); P_(new T.BoxGeometry(0.12, 0.85, 0.12), tra2, x1 + (x2 - x1) * f, 0.42, z1 + (z2 - z1) * f); } };
    staket(-4.3, -3.4, 4.3, -3.4); staket(4.3, -3.4, 4.3, 3.4); staket(-4.3, 3.4, -4.3, -3.4); staket(-4.3, 3.4, -0.8, 3.4); staket(0.8, 3.4, 4.3, 3.4);
    // skrovet
    const sk2 = new T.Shape(); sk2.moveTo(-2.4, 1.15); sk2.lineTo(2.5, 1.35); sk2.quadraticCurveTo(2.1, 0.1, 1.3, 0); sk2.lineTo(-1.5, 0); sk2.quadraticCurveTo(-2.2, 0.15, -2.4, 1.15);
    const skG = new T.ExtrudeGeometry(sk2, { depth: 1.7, bevelEnabled: true, bevelSize: 0.08, bevelThickness: 0.08, bevelSegments: 1 }); skG.translate(0, 0, -0.85);
    P_(skG, '#8a5a35', 0.2, 0.12, 0.6);
    for (let i = 0; i < 3; i++) P_(new T.BoxGeometry(4.6 - i * 0.3, 0.05, 1.95), '#6e4527', 0.25, 0.45 + i * 0.32, 0.6);
    const hal = new T.Mesh(new T.TorusGeometry(0.3, 0.05, 6, 14), M('#4a2f1a')); hal.position.set(0.3, 0.55, 1.58); pl.add(hal);
    // stora tornet
    const torn = (x, z, h, w) => {
      [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([a, b]) => P_(new T.CylinderGeometry(0.07, 0.07, h, 6), '#2f8a6a', x + a * w / 2, h / 2, z + b * w / 2));
      P_(new T.BoxGeometry(w, 0.1, w), '#6b4a33', x, h * 0.48, z);
      P_(new T.BoxGeometry(w, h * 0.32, 0.06), '#7a2f2a', x, h * 0.66, z + w / 2);
      P_(new T.BoxGeometry(0.06, h * 0.32, w), '#7a2f2a', x - w / 2, h * 0.66, z);
      P_(new T.BoxGeometry(w + 0.1, 0.3, w + 0.1), '#b8673a', x, h - 0.05, z).material = M('#b8673a');
      for (let i = 0; i < 4; i++) { P_(new T.BoxGeometry(0.22, 0.25, 0.08), '#b8673a', x - w / 2 + 0.15 + i * (w - 0.3) / 3, h + 0.22, z + w / 2); P_(new T.BoxGeometry(0.22, 0.25, 0.08), '#b8673a', x - w / 2 + 0.15 + i * (w - 0.3) / 3, h + 0.22, z - w / 2); }
    };
    torn(-0.3, 0.3, 3.0, 1.4);
    torn(1.6, -0.6, 2.4, 1.1);
    // mast med utkik och flagga
    P_(new T.CylinderGeometry(0.07, 0.07, 3.0, 6), '#2f8a6a', -0.3, 4.4, 0.3);
    P_(new T.CylinderGeometry(0.45, 0.35, 0.35, 12, 1, true), '#2b2f33', -0.3, 4.6, 0.3);
    const flaggP = P_(new T.BoxGeometry(0.05, 0.35, 0.55), '#e9e2d0', -0.3, 5.7, 0.6);
    // randig tunnel mellan tornen
    for (let i = 0; i < 6; i++) { const r = P_(new T.CylinderGeometry(0.42, 0.42, 0.22, 14, 1, true), i % 2 ? '#ffffff' : '#c0392b', 0.65 + i * 0.12, 1.55 + i * 0.02, -0.15 - i * 0.07, 0, 0.55, Math.PI / 2); r.material = new T.MeshStandardMaterial({ color: i % 2 ? '#ffffff' : '#c0392b', side: T.DoubleSide, roughness: 0.6 }); }
    // spiralrutschkanor
    class Spiral extends T.Curve { constructor(r, h, v, rev) { super(); this.r = r; this.h = h; this.v = v; this.rev = rev; } getPoint(u, o) { o = o || new T.Vector3(); const a = u * this.v * (this.rev ? -1 : 1); return o.set(Math.cos(a) * this.r, this.h * (1 - u), Math.sin(a) * this.r); } }
    const kana = (x, z, h, c, rev) => { const g = new T.TubeGeometry(new Spiral(0.75, h, Math.PI * 2.4, rev), 60, 0.32, 8, false); const m = new T.Mesh(g, new T.MeshStandardMaterial({ color: c, roughness: 0.45, side: T.DoubleSide })); m.position.set(x, 0.15, z); m.castShadow = true; pl.add(m); P_(new T.CylinderGeometry(0.06, 0.06, h, 6), '#9aa3a8', x, h / 2, z); };
    kana(-1.9, -0.6, 1.6, '#d0302a', false);
    kana(3.0, 0.9, 1.25, '#f08a1c', true);
    // rak rutschkana
    P_(new T.BoxGeometry(2.4, 0.08, 0.6), '#d0302a', 2.8, 0.75, -1.4, 0, 0.2, -0.45);
    P_(new T.BoxGeometry(2.4, 0.18, 0.06), '#d0302a', 2.8, 0.82, -1.1, 0, 0.2, -0.45);
    // galler på toppen
    P_(new T.BoxGeometry(1.2, 0.6, 0.05), '#8f979c', -1.2, 1.75, -0.4);
    // gungställning med två gungor och däckgunga
    const gx = -2.6, gz = -2.3;
    [-1.8, 1.8].forEach((s) => { P_(new T.CylinderGeometry(0.08, 0.08, 2.6, 6), '#a07a4f', gx + s, 1.2, gz - 0.5, 0.38, 0, 0); P_(new T.CylinderGeometry(0.08, 0.08, 2.6, 6), '#a07a4f', gx + s, 1.2, gz + 0.5, -0.38, 0, 0); });
    P_(new T.CylinderGeometry(0.08, 0.08, 3.8, 6), '#a07a4f', gx, 2.4, gz, 0, 0, Math.PI / 2);
    const piratGungor = [];
    [[-1.0, 'sits'], [0.1, 'sits'], [1.2, 'dack']].forEach(([dx, typ]) => { const gr = new T.Group(); gr.position.set(gx + dx, 2.4, gz); pl.add(gr); const rep = new T.Mesh(new T.CylinderGeometry(0.02, 0.02, 1.8, 4), M('#555555')); rep.position.y = -0.9; gr.add(rep); const s = typ === 'dack' ? new T.Mesh(new T.TorusGeometry(0.32, 0.12, 6, 14), M('#1f2124')) : new T.Mesh(new T.BoxGeometry(0.5, 0.07, 0.3), M('#2b2f33')); s.position.y = -1.85; if (typ === 'dack') s.rotation.x = Math.PI / 2; s.castShadow = true; gr.add(s); piratGungor.push(gr); });
    // bänkar utanför staketet
    [[-1.5, 4.1], [2.2, 4.1]].forEach(([x, z]) => { P_(new T.BoxGeometry(1.6, 0.08, 0.4), tra2, x, 0.45, z); P_(new T.BoxGeometry(1.6, 0.35, 0.06), tra2, x, 0.7, z + 0.2); });
    samla('lekplatsen', 'Lekplatsen', 73.5, 120.5, ['lekplatsen'], s0);
    // Östra stranden: lekplats, parasoller och solstolar
    s0 = N0();
    const lekX = 178, lekZ = 101.5, lekY = Math.max(H(lekX, lekZ), 0.6);
    const lekSand = new T.Mesh(new T.CylinderGeometry(4.2, 4.4, 0.25, 24), M('#e9d6a4')); lekSand.position.set(lekX, lekY + 0.05, lekZ); lekSand.receiveShadow = true; sc.add(lekSand);
    const lek = new T.Group(); lek.position.set(lekX, lekY, lekZ); lek.rotation.y = 0.5; sc.add(lek);
    const del = (geo, c, x, y, z, rx, ry, rz) => { const m = new T.Mesh(geo, M(c)); m.position.set(x, y, z); m.rotation.set(rx || 0, ry || 0, rz || 0); m.castShadow = true; lek.add(m); return m; };
    [-1.6, 1.6].forEach((sx) => { del(new T.CylinderGeometry(0.1, 0.1, 2.7, 6), '#d9473a', sx, 1.25, -0.55, 0.42, 0, 0); del(new T.CylinderGeometry(0.1, 0.1, 2.7, 6), '#d9473a', sx, 1.25, 0.55, -0.42, 0, 0); });
    del(new T.CylinderGeometry(0.09, 0.09, 3.4, 6), '#d9473a', 0, 2.5, 0, 0, 0, Math.PI / 2);
    const gungor = [-0.7, 0.7].map((sx) => { const gr = new T.Group(); gr.position.set(sx, 2.5, 0); lek.add(gr); const rep = new T.Mesh(new T.CylinderGeometry(0.03, 0.03, 1.8, 4), M('#444444')); rep.position.y = -0.9; gr.add(rep); const sits = new T.Mesh(new T.BoxGeometry(0.6, 0.08, 0.35), M('#f0b44c')); sits.position.y = -1.8; sits.castShadow = true; gr.add(sits); return gr; });
    del(new T.BoxGeometry(1.4, 2, 1.4), '#2e6ea6', -1.2, 1, 2.6);
    del(new T.BoxGeometry(1.6, 0.15, 1.5), '#f0b44c', -1.2, 2.05, 2.6);
    del(new T.BoxGeometry(0.9, 0.12, 3.2), '#e8463a', 0.15, 1.1, 2.6, 0, Math.PI / 2, -0.58).position.set(0.4, 1.05, 2.6);
    del(new T.SphereGeometry(0.9, 10, 6, 0, Math.PI * 2, 0, Math.PI / 2), '#2f8a47', 2.3, 0, 1.8);
    samla('lekostra', 'Lekplats vid Östra stranden', 178, 101.5, ['lekplats-ostra'], s0);
    const parasoll = (x, z, c) => { const y = Math.max(H(x, z), 0.6); const p = new T.Mesh(new T.CylinderGeometry(0.06, 0.06, 2.4, 5), M('#666666')); p.position.set(x, y + 1.2, z); sc.add(p); const s = new T.Mesh(new T.ConeGeometry(1.5, 0.6, 10), M(c)); s.position.set(x, y + 2.5, z); s.castShadow = true; sc.add(s); const st = new T.Mesh(new T.BoxGeometry(0.7, 0.18, 1.8), M('#ffffff')); st.position.set(x + 1.1, y + 0.2, z + 0.3); st.rotation.y = 0.4; st.castShadow = true; sc.add(st); };
    [[186, 93.5, '#2e6ea6'], [189.5, 97, '#f0b44c'], [187, 100.5, '#2e6ea6'], [52, 97.5, '#f0b44c'], [55, 101, '#2e6ea6']].forEach(([x, z, c]) => parasoll(x, z, c));
    // fotbollsplan
    s0 = N0();
    const fp = new T.Group(); fp.position.set(159, H(159, 41) + 0.04, 41); fp.rotation.y = 0.15; sc.add(fp);
    const plan = new T.Mesh(new T.BoxGeometry(12, 0.12, 7.5), M('#5fae4f')); plan.receiveShadow = true; fp.add(plan);
    const vit = M('#ffffff');
    const linje = (w, d, x, z) => { const l = new T.Mesh(new T.BoxGeometry(w, 0.14, d), vit); l.position.set(x, 0.02, z); fp.add(l); };
    linje(11.4, 0.12, 0, -3.45); linje(11.4, 0.12, 0, 3.45); linje(0.12, 7, -5.65, 0); linje(0.12, 7, 5.65, 0); linje(0.12, 7, 0, 0);
    const ring = new T.Mesh(new T.TorusGeometry(1.2, 0.06, 4, 24), vit); ring.rotation.x = Math.PI / 2; ring.position.y = 0.08; fp.add(ring);
    [-1, 1].forEach((sd) => { const gx = sd * 5.65; [-1, 1].forEach((s2) => { const st = new T.Mesh(new T.CylinderGeometry(0.07, 0.07, 1.2, 6), vit); st.position.set(gx, 0.6, s2 * 1.1); st.castShadow = true; fp.add(st); }); const rb = new T.Mesh(new T.CylinderGeometry(0.07, 0.07, 2.2, 6), vit); rb.rotation.x = Math.PI / 2; rb.position.set(gx, 1.2, 0); rb.castShadow = true; fp.add(rb); const nat = new T.Mesh(new T.BoxGeometry(0.7, 1.1, 2.1), new T.MeshStandardMaterial({ color: '#ffffff', transparent: true, opacity: 0.35 })); nat.position.set(gx + sd * 0.4, 0.6, 0); fp.add(nat); });
    const korg = new T.Group(); korg.position.set(7.2, 0, -2.8); fp.add(korg);
    const kp = new T.Mesh(new T.CylinderGeometry(0.09, 0.09, 3.2, 6), M('#40464d')); kp.position.y = 1.6; kp.castShadow = true; korg.add(kp);
    const tavla = new T.Mesh(new T.BoxGeometry(0.08, 0.9, 1.3), vit); tavla.position.set(-0.15, 3, 0); tavla.castShadow = true; korg.add(tavla);
    const krg = new T.Mesh(new T.TorusGeometry(0.25, 0.04, 4, 12), M('#e8463a')); krg.rotation.x = Math.PI / 2; krg.position.set(-0.45, 2.7, 0); korg.add(krg);
    samla('fotboll', 'Fotbollsplan', 159, 41, ['fotboll'], s0);
    // jacuzzi
    s0 = N0();
    const jac = new T.Mesh(new T.CylinderGeometry(1.4, 1.4, 0.7, 20), M('#8a6a4a')); jac.position.set(114.5, H(114.5, 127) + 0.35, 127); jac.castShadow = true; sc.add(jac);
    const jacV = new T.Mesh(new T.CylinderGeometry(1.15, 1.15, 0.05, 20), new T.MeshStandardMaterial({ color: '#6cc0ff', roughness: 0.2 })); jacV.position.set(114.5, H(114.5, 127) + 0.72, 127); sc.add(jacV);
    samla('jacuzzi', 'Jacuzzi', 114.5, 127, ['jacuzzi'], s0);
    // utsiktstorn
    s0 = N0();
    const tx = 177, tz = 17, ty = H(tx, tz);
    [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([a, b]) => { const ben = new T.Mesh(new T.CylinderGeometry(0.12, 0.12, 9, 5), M('#3a3f45')); ben.position.set(tx + a * 0.9, ty + 4.5, tz + b * 0.9); ben.rotation.z = -a * 0.08; ben.rotation.x = b * 0.08; ben.castShadow = true; sc.add(ben); });
    lada(tx, tz, 2.4, 2.4, 0.8, '#5a6168').position.y = ty + 9.2;
    samla('torn', 'Utsiktstornet', 177, 17, [], s0);
    // trollet
    s0 = N0();
    const trY = H(185, 47);
    const sten = new T.Mesh(new T.DodecahedronGeometry(3, 0), M('#9aa3a8')); sten.scale.set(1.3, 0.7, 1); sten.position.set(185, trY + 1, 48); sten.castShadow = true; sc.add(sten);
    const kropp = new T.Mesh(new T.SphereGeometry(1.6, 10, 8), M('#6b8a5a')); kropp.scale.set(1, 1.3, 1); kropp.position.set(184, trY + 4, 47.5); kropp.castShadow = true; sc.add(kropp);
    const huvud = new T.Mesh(new T.SphereGeometry(1.2, 10, 8), M('#8c6a4f')); huvud.position.set(184, trY + 6.4, 47.5); huvud.castShadow = true; sc.add(huvud);
    const nasa = new T.Mesh(new T.SphereGeometry(0.45, 8, 6), M('#8c6a4f')); nasa.position.set(184, trY + 6.3, 48.7); sc.add(nasa);
    samla('troll', 'Trollet (skattjakten)', 185, 47.5, ['skattjakt'], s0);
    // parkeringar
    [[34, 143, 15, 5, 'pentre', 'Parkering vid entrén'], [68, 71, 7, 3, 'pvastra', 'Parkering Västra'], [160, 122, 6, 2.5, 'ptalt', 'Parkering tältplatser']].forEach(([x, z, w, d, pid, pn]) => { const s1 = N0(); lada(x, z, w, d, 0.1, '#c3c9cd', 0); for (let i = 0; i < Math.floor(w / 2); i++) lada(x - w / 2 + 1 + i * 2, z, 1.4, 0.8, 0.8, ['#e8463a', '#2e6ea6', '#f4f4f4', '#40464d', '#f0b44c'][i % 5]); samla(pid, pn, x, z, [pid], s1); });
    // tömning, laddplats
    s0 = N0(); lada(125.5, 36.5, 2.4, 1.4, 1.6, '#7a8792'); samla('tomningv', 'Tömning Västra', 125.5, 36.5, ['tomningv'], s0);
    s0 = N0(); lada(118.5, 129.5, 2.4, 1.4, 1.6, '#7a8792'); samla('tomningo', 'Tömning Östra', 118.5, 129.5, ['tomningo'], s0);
    s0 = N0(); lada(69.6, 100, 0.6, 1.6, 0.6, '#2f8a47'); lada(70.6, 100, 0.6, 1.6, 0.6, '#2f8a47'); samla('ladda', 'Laddplats', 70.1, 100, ['ladda'], s0);
    // brygga och båtar
    s0 = N0();
    const tra = M('#a37a48');
    const brygga = new T.Mesh(new T.BoxGeometry(2.6, 0.4, 20), tra); brygga.position.set(94, 1.1, 152); brygga.castShadow = true; brygga.receiveShadow = true; sc.add(brygga);
    for (let i = 0; i < 8; i++) { const f = new T.Mesh(new T.BoxGeometry(7, 0.25, 0.5), tra); f.position.set(94, 1.0, 145 + i * 2.2); sc.add(f); }
    const nock = new T.Mesh(new T.BoxGeometry(6, 0.45, 3.4), tra); nock.position.set(94, 1.12, 163); nock.castShadow = true; nock.receiveShadow = true; sc.add(nock);
    const stang = new T.Mesh(new T.CylinderGeometry(0.06, 0.06, 4, 5), M('#eeeeee')); stang.position.set(96.4, 3.2, 164); sc.add(stang);
    const flaggaB = new T.Mesh(new T.BoxGeometry(0.05, 0.7, 1.1), M('#d8402f')); flaggaB.position.set(96.4, 4.7, 164.6); sc.add(flaggaB);
    const smaBat = [];
    [[90.6, 146.5], [97.4, 146.5], [90.6, 150.5], [97.4, 150.5], [90.6, 154.5], [97.4, 154.5], [90.6, 158.5]].forEach(([x, z]) => { const gr = new T.Group(); const sk = new T.Mesh(new T.BoxGeometry(1.5, 0.55, 3.4), M('#c9cfd4')); sk.position.y = 0.1; gr.add(sk); const in2 = new T.Mesh(new T.BoxGeometry(1.2, 0.2, 2.6), M('#7d868d')); in2.position.y = 0.3; gr.add(in2); const mot = new T.Mesh(new T.BoxGeometry(0.4, 0.6, 0.4), M('#2b2f33')); mot.position.set(0, 0.5, x < 94 ? -1.8 : 1.8); gr.add(mot); gr.traverse((o) => { o.castShadow = true; }); gr.position.set(x, 0.7, z); sc.add(gr); smaBat.push(gr); });
    samla('bryggan', 'Bryggan', 94, 154, ['bryggan'], s0, true);
    const bat = new T.Group();
    const skrov = new T.Mesh(new T.BoxGeometry(11, 1.6, 3.4), M('#ffffff')); skrov.position.y = 0.8; bat.add(skrov);
    const rand = new T.Mesh(new T.BoxGeometry(11.1, 0.35, 3.5), M('#035a92')); rand.position.y = 1.4; bat.add(rand);
    const hytt = new T.Mesh(new T.BoxGeometry(8.5, 1.5, 3.0), M('#f6f7f8')); hytt.position.set(0, 2.3, 0); bat.add(hytt);
    const fonst = new T.Mesh(new T.BoxGeometry(8.6, 0.55, 3.05), M('#2c4f6b')); fonst.position.set(0, 2.45, 0); bat.add(fonst);
    const dack2 = new T.Mesh(new T.BoxGeometry(9, 0.15, 3.3), M('#e9edf0')); dack2.position.set(-0.2, 3.1, 0); bat.add(dack2);
    [[-1.62], [1.62]].forEach(([zz]) => { const rail = new T.Mesh(new T.BoxGeometry(8.6, 0.5, 0.06), M('#ffffff')); rail.position.set(-0.2, 3.4, zz); bat.add(rail); });
    const styr = new T.Mesh(new T.BoxGeometry(1.8, 1, 2), M('#f6f7f8')); styr.position.set(3.2, 3.65, 0); bat.add(styr);
    for (let i = 0; i < 10; i++) { const p = new T.Mesh(new T.SphereGeometry(0.22, 6, 4), M(['#e8463a', '#2e6ea6', '#f0b44c', '#ffffff', '#40464d'][i % 5])); p.position.set(-3.8 + i * 0.7, 3.45, (i % 2 ? 0.7 : -0.7)); bat.add(p); }
    bat.traverse((o) => { o.castShadow = true; });
    bat.position.set(102.2, 0.2, 156.5); bat.rotation.y = Math.PI / 2; s0 = N0(); sc.add(bat); samla('baten', 'Skärgårdsbåten', 102.2, 156.5, ['skargardsbaten'], s0, true);
    // segelbåtar och måsar
    const segel = [];
    const mkSegel = () => { const gr = new T.Group(); const h = new T.Mesh(new T.BoxGeometry(3.2, 0.6, 1.2), M('#ffffff')); h.position.y = 0.3; gr.add(h); const s = new T.Shape(); s.moveTo(0, 0); s.lineTo(0, 4.2); s.lineTo(2.2, 0); s.lineTo(0, 0); const sg = new T.Mesh(new T.ShapeGeometry(s), new T.MeshStandardMaterial({ color: '#ffffff', side: T.DoubleSide, roughness: 0.8 })); sg.position.set(-0.3, 0.6, 0); gr.add(sg); gr.traverse((o) => { o.castShadow = true; }); sc.add(gr); return gr; };
    [[150, 0, 70, 9, 0.010, 0], [-15, 60, 22, 26, 0.008, 2], [225, 125, 18, 14, 0.012, 4]].forEach(([cx, cz, rx, rz, v, f]) => segel.push({ g: mkSegel(), cx, cz, rx, rz, v, f }));
    const masar = [];
    const masGeo = new T.BufferGeometry(); masGeo.setAttribute('position', new T.Float32BufferAttribute([-1, 0.3, 0, 0, 0, 0, 0, 0, 0.12, 1, 0.3, 0, 0, 0, 0, 0, 0, 0.12], 3)); masGeo.computeVertexNormals();
    const masM = new T.MeshBasicMaterial({ color: '#ffffff', side: T.DoubleSide });
    [[60, 120, 14, 0], [62, 118, 11, 2], [150, 110, 18, 4]].forEach(([cx, cz, r, f]) => { const m = new T.Mesh(masGeo, masM); m.scale.setScalar(1.3); sc.add(m); masar.push({ m, cx, cz, r, f }); });
    segel.forEach((s) => s.g.position.set(s.cx + s.rx * Math.cos(s.f), 0.35, s.cz + s.rz * Math.sin(s.f)));
    masar.forEach((q) => q.m.position.set(q.cx + q.r * Math.cos(q.f), 24, q.cz + q.r * Math.sin(q.f)));
    // kajaker och badbojar
    const kajaker = [];
    [[44, 95, '#e8463a'], [45.5, 96.5, '#f0b44c'], [47, 98, '#2e6ea6'], [45, 99, '#f08a3c'], [48.5, 95.5, '#e8463a']].forEach(([x, z, c]) => { const k = new T.Mesh(new T.CapsuleGeometry(0.35, 2.6, 4, 8), M(c)); k.rotation.z = Math.PI / 2; k.rotation.y = 0.9; k.position.set(x, 0.65, z); sc.add(k); kajaker.push(k); });
    // bastuflotte
    const flotte = new T.Group();
    const dack = new T.Mesh(new T.BoxGeometry(7, 0.5, 4), tra); flotte.add(dack);
    const bastu = new T.Mesh(new T.BoxGeometry(3, 2.2, 2.6), M('#b07a43')); bastu.position.set(-1.4, 1.35, 0); flotte.add(bastu);
    const btak = new T.Mesh(new T.BoxGeometry(3.4, 0.25, 3), M('#3a3f45')); btak.position.set(-1.4, 2.55, 0); flotte.add(btak);
    const tunna = new T.Mesh(new T.CylinderGeometry(0.9, 0.9, 0.9, 16), M('#5b3d22')); tunna.position.set(2, 0.7, 0); flotte.add(tunna);
    const skorsten = new T.Mesh(new T.CylinderGeometry(0.15, 0.15, 1.2, 6), M('#333333')); skorsten.position.set(-0.4, 3.1, 0.6); flotte.add(skorsten);
    flotte.traverse((o) => { o.castShadow = true; });
    flotte.position.set(43, 0.8, 70.5); s0 = N0(); sc.add(flotte);
    const rok = [];
    for (let i = 0; i < 4; i++) { const p = new T.Mesh(new T.SphereGeometry(0.5, 8, 6), new T.MeshStandardMaterial({ color: '#ffffff', transparent: true, opacity: 0.7 })); flotte.add(p); rok.push(p); }
    samla('bastuflotte', 'Bastuflotten', 43, 70.5, ['bastuflotte'], s0, true);
    // symboler
    const IKON = {"info": "M3 12 a9 9 0 1 0 18 0 a9 9 0 1 0 -18 0|M12 11v6M12 7.5v.5", "mat": "M7 3v8M5 3v4a2 2 0 0 0 4 0V3M7 11v10M16 3c-2 1.5-2.5 4-2.5 7h3V21", "strand": "M4 12a8 8 0 0 1 16 0z|M12 12v9M3 21h18", "paddla": "M4 20 20 4|M3 16c2-1 4 1 5 3s-2 3-4 2-2-4-1-5zM21 8c-2 1-4-1-5-3s2-3 4-2 2 4 1 5z", "bastu": "M12 21c-4 0-6-3-6-6 0-4 4-6 4-10 3 2 4 4 4 6 1-1 2-2 2-3 2 2 2 4 2 7 0 3-2 6-6 6z", "golf": "M7 21V3l10 4-10 4|M4 21h10", "lek": "M4 21 9 4h6l5 17M9 4h6M12 4v10|M10 14h4", "skatt": "M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3z|M13 10l4 4M17 10l-4 4", "klipp": "M3 17c3 0 3-2 6-2s3 2 6 2 3-2 6-2|M5 13l4-6 3 4 2-2 4 4", "jacuzzi": "M3 13h18v2a5 5 0 0 1-5 5H8a5 5 0 0 1-5-5z|M6.5 8 a1.5 1.5 0 1 0 3 0 a1.5 1.5 0 1 0 -3 0|M11.5 6 a1.5 1.5 0 1 0 3 0 a1.5 1.5 0 1 0 -3 0|M15 9 a1 1 0 1 0 2 0 a1 1 0 1 0 -2 0", "boll": "M3 12 a9 9 0 1 0 18 0 a9 9 0 1 0 -18 0|M12 7l4 3-1.5 5h-5L8 10z", "bat": "M3 15h18l-3 5H6z|M12 15V4l6 8h-6", "dusch": "M4 20V8a4 4 0 0 1 8 0|M9 11h6|M10 15v1M13 15v1M16 15v1M11.5 18v1M14.5 18v1", "tomning": "M12 3v10M8 9l4 4 4-4|M4 15v4h16v-4", "ladda": "M13 3 6 13h6l-1 8 7-10h-6z", "parkering": "M4 3h16v18h-16z|M10 17V8h3a2.5 2.5 0 0 1 0 5h-3", "samling": "M3 12 a9 9 0 1 0 18 0 a9 9 0 1 0 -18 0|M12 7v10M7 12h10", "stuga": "M3 11 12 4l9 7|M5 10v10h14V10|M10 20v-5h4v5"};
    const tex = (farg, d) => {
      const c = document.createElement('canvas'); c.width = 128; c.height = 150; const x = c.getContext('2d');
      x.fillStyle = 'rgba(1,36,61,.28)'; x.beginPath(); x.ellipse(64, 70, 50, 50, 0, 0, 6.29); x.fill();
      x.fillStyle = farg; x.beginPath(); x.arc(64, 62, 52, 0, 6.29); x.fill();
      x.beginPath(); x.moveTo(46, 108); x.lineTo(64, 142); x.lineTo(82, 108); x.fill();
      x.lineWidth = 7; x.strokeStyle = '#ffffff'; x.beginPath(); x.arc(64, 62, 52, 0, 6.29); x.stroke();
      x.save(); x.translate(64 - 36, 62 - 36); x.scale(3, 3); x.lineWidth = 2.2; x.lineCap = 'round'; x.lineJoin = 'round'; x.strokeStyle = '#ffffff';
      d.split('|').forEach((s) => x.stroke(new Path2D(s))); x.restore();
      const t = new T.CanvasTexture(c); t.encoding = T.sRGBEncoding; t.anisotropy = 4; return t;
    };
    const FARG = { aktivitet: '#0277c4', service: '#01243d' };
    const sprites = [];
    this.poi().forEach((p, i) => {
      const y = H(p.x, p.z);
      const s = new T.Sprite(new T.SpriteMaterial({ map: tex(FARG[p.kat], IKON[p.ikon]), transparent: true, depthTest: false, sizeAttenuation: false }));
      s.center.set(0.5, 0.02);
      const by = Math.max(y, 0.8) + 5;
      s.position.set(p.x, by, p.z);
      s.scale.set(0.062 * 128 / 150, 0.062, 1);
      const pole = new T.Mesh(new T.CylinderGeometry(0.12, 0.12, by - Math.max(y, 0.8), 5), M(FARG[p.kat]));
      pole.position.set(p.x, (by + Math.max(y, 0.8)) / 2, p.z); sc.add(pole);
      s.userData = { p, by, i, mal: 0.062, pole, x: p.x, z: p.z };
      Object.keys(REG).forEach((gid) => { if (REG[gid].poi.indexOf(p.id) >= 0) { s.userData.grupp = gid; s.userData.ox = p.x - REG[gid].cx; s.userData.oz = p.z - REG[gid].cz; } });
      sc.add(s); sprites.push(s);
    });
    this._sprites = sprites;
    // flyttläge: lägen sparas i webbläsaren och kan kopieras ut
    this.flyttaPins = (gid) => {
      const R = REG[gid]; if (!R) return;
      sprites.forEach((s) => { const u = s.userData; if (u.grupp !== gid) return; const a = R.g.rotation.y, c = Math.cos(a), sn = Math.sin(a);
        const x = R.g.position.x + u.ox * c + u.oz * sn, z = R.g.position.z - u.ox * sn + u.oz * c, y = Math.max(H(x, z), 0.8);
        u.x = x; u.z = z; u.by = y + 5; s.position.x = x; s.position.z = z; u.pole.position.set(x, y + 2.5, z); });
    };
    this.placera = (gid, x, z, r) => { const R = REG[gid]; if (!R) return; R.g.position.set(x, R.vatten ? 0 : H(x, z) - R.y0, z); R.g.rotation.y = r; this.flyttaPins(gid); };
    const NYCKEL = 'dragso-karta3d-lagen-v2';
    this.lagen = () => { const o = {}; Object.keys(REG).forEach((gid) => { const R = REG[gid]; const dx = R.g.position.x - R.cx, dz = R.g.position.z - R.cz, r = R.g.rotation.y; if (Math.abs(dx) > 0.01 || Math.abs(dz) > 0.01 || Math.abs(r) > 0.001) o[gid] = { x: +R.g.position.x.toFixed(2), z: +R.g.position.z.toFixed(2), r: +r.toFixed(3) }; }); return o; };
    this.spara = () => { if (this.doljNara) this.doljNara(); this.setState({ andrad: Date.now() }); };
    this.arOsparat = () => Object.keys(REG).some((gid) => { const R = REG[gid], S = R.start || { x: R.cx, z: R.cz, r: 0 }; return Math.abs(R.g.position.x - S.x) > 0.01 || Math.abs(R.g.position.z - S.z) > 0.01 || Math.abs(R.g.rotation.y - S.r) > 0.001; });
    this.markeraSparat = () => { Object.keys(REG).forEach((gid) => { const R = REG[gid]; R.start = { x: R.g.position.x, z: R.g.position.z, r: R.g.rotation.y }; }); this.setState({ andrad: Date.now() }); };
    const ringen = new T.Mesh(new T.RingGeometry(1, 1.25, 40), new T.MeshBasicMaterial({ color: '#f0a64a', transparent: true, opacity: 0.9, depthTest: false })); ringen.rotation.x = -Math.PI / 2; ringen.visible = false; ringen.renderOrder = 5; sc.add(ringen);
    const radie = {}; Object.keys(REG).forEach((gid) => { const b = new T.Box3().setFromObject(REG[gid].g); const sz = new T.Vector3(); b.getSize(sz); radie[gid] = Math.max(2, Math.hypot(sz.x, sz.z) / 2 + 0.6); });
    this._ringen = ringen; this._radie = radie;
    // göm träd, husvagnar och tält som hamnar under ett flyttat objekt
    const oInst = new T.Object3D();
    this.doljNara = () => {
      const G = Object.keys(REG).filter((gid) => { const R = REG[gid]; return Math.abs(R.g.position.x - R.cx) > 0.05 || Math.abs(R.g.position.z - R.cz) > 0.05 || Math.abs(R.g.rotation.y) > 0.01; }).map((gid) => [REG[gid].g.position.x, REG[gid].g.position.z, radie[gid] * 0.9]);
      instLista.forEach(({ im, lista }) => { lista.forEach((tr, i) => { const dolj = G.some(([x, z, r]) => Math.hypot(tr[0] - x, tr[1] - z) < r); oInst.position.set(tr[0], H(tr[0], tr[1]) - 0.1, tr[1]); oInst.scale.setScalar(dolj ? 0.0001 : tr[2]); oInst.rotation.set(0, tr[3] * 6.28, 0); oInst.updateMatrix(); im.setMatrixAt(i, oInst.matrix); }); im.instanceMatrix.needsUpdate = true; });
    };
    const BAS_LAGEN = { minigolf: { x: 54.77, z: 128.28, r: 0 }, lekplatsen: { x: 69.88, z: 122.59, r: 2.316 }, lekostra: { x: 192.41, z: 103.79, r: 0 }, baten: { x: 94.09, z: 169.12, r: -4.704 } };
    // På sajten kommer lägena från sajtens inställningar (props.lagen). Saknas de helt används BAS_LAGEN.
    const PA_SAJT = !!this.props.paSajt;
    const L = this.props.lagen;
    const START = (L && typeof L === 'object') ? L : BAS_LAGEN;
    Object.keys(REG).forEach((gid) => { const R = REG[gid], v = START[gid]; const ok = v && isFinite(v.x) && isFinite(v.z); R.start = ok ? { x: +v.x, z: +v.z, r: +v.r || 0 } : { x: R.cx, z: R.cz, r: 0 }; if (ok) this.placera(gid, R.start.x, R.start.z, R.start.r); });
    this.doljNara();
    // Karlskrona på andra sidan vattnet
    const stad = new T.Mesh(new T.PlaneGeometry(120, 90), new T.MeshStandardMaterial({ color: '#8fbf6c', roughness: 1 })); stad.rotation.x = -Math.PI / 2; stad.position.set(300, 0.9, 150); stad.receiveShadow = true; sc.add(stad);
    const husF = ['#c9614a', '#e3d3b4', '#f2efe8', '#b5473a', '#d9b98a', '#9fb3c4'];
    for (let i = 0; i < 70; i++) { const w = 3 + rnd() * 4, h = 2 + rnd() * 6, d = 3 + rnd() * 4; const b = new T.Mesh(new T.BoxGeometry(w, h, d), M(husF[i % husF.length])); b.position.set(250 + rnd() * 50, 0.9 + h / 2, 115 + rnd() * 60); b.castShadow = true; sc.add(b); }
    const mast = new T.Mesh(new T.CylinderGeometry(0.3, 0.6, 26, 6), M('#d0d4d8')); mast.position.set(268, 13.9, 128); sc.add(mast);
    // klick och hovring
    const ray = new T.Raycaster(), mus = new T.Vector2();
    let ned = null;
    const traff = (e) => { const b = cv.getBoundingClientRect(); mus.set(((e.clientX - b.left) / b.width) * 2 - 1, -((e.clientY - b.top) / b.height) * 2 + 1); ray.setFromCamera(mus, cam); const h = ray.intersectObjects(sprites.filter((s) => s.visible)); return h.length ? h[0].object : null; };
    const grupper = () => Object.keys(REG).map((gid) => REG[gid].g);
    const vilkenGrupp = (obj) => { while (obj) { const gid = Object.keys(REG).find((k) => REG[k].g === obj); if (gid) return gid; obj = obj.parent; } return null; };
    const golv = new T.Plane(new T.Vector3(0, 1, 0), 0), pkt = new T.Vector3();
    let drag = null;
    cv.addEventListener('pointerdown', (e) => {
      if (!this._flytt || e.button === 2) return;
      const b = cv.getBoundingClientRect(); mus.set(((e.clientX - b.left) / b.width) * 2 - 1, -((e.clientY - b.top) / b.height) * 2 + 1); ray.setFromCamera(mus, cam);
      const h = ray.intersectObjects(grupper(), true); if (!h.length) return;
      const gid = vilkenGrupp(h[0].object); if (!gid) return;
      e.stopImmediatePropagation(); e.preventDefault();
      const R = REG[gid]; golv.constant = -h[0].point.y; ray.ray.intersectPlane(golv, pkt);
      drag = { gid, x0: R.g.position.x, z0: R.g.position.z, r0: R.g.rotation.y, px: pkt.x, pz: pkt.z, cx: e.clientX, id: e.pointerId };
      try { cv.setPointerCapture(e.pointerId); } catch (er) {}
      if (this.state.flyttVal !== gid) this.setState({ flyttVal: gid, flyttNamn: R.namn });
    }, { capture: true });
    cv.addEventListener('pointermove', (e) => {
      if (!drag || e.pointerId !== drag.id) return;
      e.stopImmediatePropagation();
      if (e.shiftKey) { this.placera(drag.gid, REG[drag.gid].g.position.x, REG[drag.gid].g.position.z, drag.r0 + (e.clientX - drag.cx) * 0.012); return; }
      const b = cv.getBoundingClientRect(); mus.set(((e.clientX - b.left) / b.width) * 2 - 1, -((e.clientY - b.top) / b.height) * 2 + 1); ray.setFromCamera(mus, cam);
      if (ray.ray.intersectPlane(golv, pkt)) this.placera(drag.gid, drag.x0 + pkt.x - drag.px, drag.z0 + pkt.z - drag.pz, REG[drag.gid].g.rotation.y);
    }, { capture: true });
    cv.addEventListener('pointerup', (e) => { if (!drag || e.pointerId !== drag.id) return; e.stopImmediatePropagation(); drag = null; ned = null; this.spara(); }, { capture: true });
    cv.addEventListener('pointerdown', (e) => { ned = [e.clientX, e.clientY]; });
    cv.addEventListener('pointerup', (e) => { if (!ned || Math.hypot(e.clientX - ned[0], e.clientY - ned[1]) > 6) return; if (this._flytt) return; const s = traff(e); if (s) this.setState({ val: s.userData.p.id }); });
    cv.addEventListener('pointermove', (e) => { if (e.pointerType === 'mouse') cv.style.cursor = traff(e) ? 'pointer' : (e.buttons ? 'grabbing' : 'grab'); });
    // storlek
    const wrap = cv.parentNode;
    const storlek = () => { const w = wrap.clientWidth, h = wrap.clientHeight; if (!w || !h) return; r.setSize(w, h, false); cam.aspect = w / h; cam.updateProjectionMatrix(); };
    storlek();
    if (cam.aspect < 0.8) { ctl.target.set(78, 0, 104); cam.position.set(78, 150, 190); }
    if (window.ResizeObserver) { this._ro = new ResizeObserver(storlek); this._ro.observe(wrap); }
    this.synka();
    // loop
    const GRANS = { x1: 15, x2: 210, z1: 12, z2: 158 };
    const klocka = new T.Clock();
    const ease = (t) => t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
    const loop = () => {
      if (this._stopp) return;
      if (this._paus) { this._vantar = true; return; }
      requestAnimationFrame(loop);
      const dt = Math.min(0.05, klocka.getDelta()), t = klocka.elapsedTime;
      if (this._tween) {
        const tw = this._tween; tw.t = Math.min(1, tw.t + dt / 0.9); const k = ease(tw.t);
        ctl.target.lerpVectors(tw.fT, tw.tT, k); cam.position.lerpVectors(tw.fP, tw.tP, k);
        if (tw.t >= 1) this._tween = null;
      }
      sprites.forEach((s) => {
        const u = s.userData; const cur = s.scale.y; const nx = cur + (u.mal - cur) * Math.min(1, dt * 10);
        s.scale.set(nx * 128 / 150, nx, 1);
        s.position.y = u.by + (lugn ? 0 : Math.sin(t * 1.3 + u.i) * 0.22);
      });
      if (!lugn) {
        bat.position.y = 0.2 + Math.sin(t * 1.2) * 0.12; bat.rotation.z = Math.sin(t * 0.9) * 0.02;
        flotte.position.y = 0.8 + Math.sin(t * 1.4 + 1) * 0.08;
        smaBat.forEach((b, i) => { b.position.y = 0.7 + Math.sin(t * 1.5 + i) * 0.08; });
        kajaker.forEach((k, i) => { k.position.y = 0.65 + Math.sin(t * 1.7 + i * 2) * 0.06; });
        rok.forEach((p, i) => { const f = ((t * 0.35 + i / rok.length) % 1); p.position.set(-0.4 + f * 1.5, 3.7 + f * 6, 0.6); p.scale.setScalar(0.6 + f * 1.6); p.material.opacity = 0.65 * (1 - f); });
        flagg.scale.x = 0.8 + Math.sin(t * 4) * 0.2;
        gungor.forEach((g2, i) => { g2.rotation.x = Math.sin(t * 1.6 + i * 1.7) * 0.25; });
        piratGungor.forEach((g2, i) => { g2.rotation.x = Math.sin(t * 1.4 + i * 2.1) * (i === 2 ? 0.12 : 0.3); });
        flaggP.scale.z = 0.85 + Math.sin(t * 4.5) * 0.15;
        segel.forEach((s) => { const a = t * s.v * 6.28 / 6 + s.f; const x = s.cx + Math.cos(a) * s.rx, z = s.cz + Math.sin(a) * s.rz; s.g.position.set(x, 0.35 + Math.sin(t * 1.3 + s.f) * 0.08, z); s.g.rotation.y = -a + Math.PI; s.g.rotation.z = Math.sin(t * 0.8 + s.f) * 0.04; });
        masar.forEach((q) => { const a = t * 0.25 + q.f; q.m.position.set(q.cx + Math.cos(a) * q.r, 24 + Math.sin(t * 0.7 + q.f) * 1.5, q.cz + Math.sin(a) * q.r); q.m.rotation.y = -a; q.m.scale.y = 1 + Math.sin(t * 6 + q.f) * 0.5; });
      } else rok.forEach((p) => { p.visible = false; });
      if (this._flytt && this.state.flyttVal && REG[this.state.flyttVal]) { const g2 = REG[this.state.flyttVal].g, rr = radie[this.state.flyttVal]; ringen.visible = true; ringen.position.set(g2.position.x, Math.max(H(g2.position.x, g2.position.z), 0.6) + 0.25, g2.position.z); ringen.scale.setScalar(rr * (1 + Math.sin(t * 3) * 0.03)); } else ringen.visible = false;
      ctl.update();
      // håll kartan inom ön: flytta tillbaka mittpunkten och kameran lika mycket
      const mx = Math.min(GRANS.x2, Math.max(GRANS.x1, ctl.target.x)), mz = Math.min(GRANS.z2, Math.max(GRANS.z1, ctl.target.z));
      if (mx !== ctl.target.x || mz !== ctl.target.z || ctl.target.y !== 0) {
        const dx = mx - ctl.target.x, dz = mz - ctl.target.z, dy = -ctl.target.y;
        ctl.target.set(mx, 0, mz); cam.position.x += dx; cam.position.z += dz; cam.position.y += dy;
      }
      r.render(sc, cam);
    };
    this._loop = loop;
    loop();
  }
  flyttlage(on) { this._flytt = on; this.setState({ flytt: on, flyttVal: '', flyttNamn: '', val: '' }); }
  vrid(grader) { const gid = this.state.flyttVal; if (!gid || !this._reg || !this._reg[gid]) return; const g = this._reg[gid].g; this.placera(gid, g.position.x, g.position.z, g.rotation.y + grader * Math.PI / 180); this.spara(); }
  aterstall(gid) { const R = this._reg && this._reg[gid]; if (!R) return; const B = R.start || { x: R.cx, z: R.cz, r: 0 }; this.placera(gid, B.x, B.z, B.r); this.spara(); }
  aterstallAlla() { if (!this._reg) return; Object.keys(this._reg).forEach((gid) => { const R = this._reg[gid]; const B = R.start || { x: R.cx, z: R.cz, r: 0 }; this.placera(gid, B.x, B.z, B.r); }); this.spara(); }
  lagenText() { return this.lagen ? JSON.stringify(this.lagen(), null, 1) : '{}'; }
  pausa(p) { this._paus = p; if (!p && this._loop && this._vantar) { this._vantar = false; this._loop(); } }
  renderVals() {
    const { val, kat, fel } = this.state;
    const P = this.poi();
    const KAT = { aktivitet: ['AKTIVITETER OCH BAD', '#0270b8'], service: ['SERVICE', '#035a92'] };
    const mob = !!this.props.mobil;
    const pr = {}, rs = {}, valFn = {};
    P.forEach((p) => {
      const v = val === p.id;
      pr[p.id] = v ? 'true' : 'false';
      rs[p.id] = v ? 'background:#e1f0fb; font-weight:700' : 'background:transparent';
      valFn[p.id] = () => this.setState({ val: v ? '' : p.id });
    });
    const valt = P.find((p) => p.id === val);
    const chip = 'font:inherit; font-size:15px; font-weight:700; border:0; padding:9px 16px; border-radius:999px; cursor:pointer; min-height:44px; flex:none; ';
    const chips = [['alla', 'Allt'], ['aktivitet', 'Aktiviteter och bad'], ['service', 'Service']].map(([v, label]) => ({
      label, pressed: kat === v ? 'true' : 'false',
      style: chip + (kat === v ? 'background:#035a92; color:#ffffff' : 'background:#ffffff; color:#0270b8; box-shadow:inset 0 0 0 1px #c9dded'),
      pick: () => this.setState({ kat: v, val: (valt && (v === 'alla' || valt.kat === v)) ? val : '' })
    }));
    const visKat = { aktivitet: kat === 'alla' || kat === 'aktivitet', service: kat === 'alla' || kat === 'service' };
    const kort = valt ? { namn: valt.namn, text: valt.text, kat: KAT[valt.kat][0], farg: KAT[valt.kat][1], lank: valt.lank, harLank: !!valt.lank } : { namn: '', text: '', kat: '', farg: '', lank: '', harLank: false };
    return {
      pr, rs, val: valFn, chips, visKat, kort, harVal: !!valt, fel, ok: !fel,
      flytt: !!this.state.flytt, inteFlytt: !this.state.flytt, harFlyttVal: !!this.state.flyttVal, harFlyttValInte: !this.state.flyttVal, flyttNamn: this.state.flyttNamn || '',
      visaLagen: !!this.state.visaLagen, lagenTxt: this.state.visaLagen ? this.lagenText() : '',
      flyttKnapp: this.state.flytt ? 'Klar' : 'Flytta objekt',
      flyttPressed: this.state.flytt ? 'true' : 'false',
      togglaFlytt: () => this.flyttlage(!this.state.flytt),
      vridV: () => this.vrid(-15), vridH: () => this.vrid(15),
      aterstallVal: () => this.aterstall(this.state.flyttVal),
      aterstallAllt: () => this.aterstallAlla(),
      visaLagenFn: () => this.setState({ visaLagen: !this.state.visaLagen, kopierat: false }),
      kopiera: () => { const txt = this.lagenText(); try { navigator.clipboard.writeText(txt).then(() => this.setState({ kopierat: true }), () => this.setState({ kopieraFel: true })); } catch (e) { this.setState({ kopieraFel: true }); } },
      kopieraFel: !!this.state.kopieraFel,
      kopieratTxt: this.state.kopierat ? 'Kopierat' : 'Kopiera',
      duk: (el) => { if (el && !this._startad) { this._startad = true; this.starta(el); } },
      stang: () => this.setState({ val: '' }),
      zoomIn: () => this.zooma(0.75),
      zoomUt: () => this.zooma(1.33),
      hemvy: () => { this.setState({ val: '' }); this._senast = ''; this.hem(); },
      kortStil: mob
        ? 'position:absolute; left:12px; right:12px; bottom:12px; background:#ffffff; border-radius:14px; padding:16px 18px; box-shadow:0 10px 30px rgba(1,36,61,.25); z-index:10'
        : 'position:absolute; right:20px; top:20px; width:320px; background:#ffffff; border-radius:12px; padding:20px 22px; box-shadow:0 10px 30px rgba(1,36,61,.22); z-index:10'
    };
  }
}


  var POI = [{"id": "reception", "namn": "Receptionen", "kat": "service", "ikon": "info", "text": "Incheckning och frågor. Måndag–fredag 08:00–16:30, stängt helger.", "lank": "Kontakt och öppettider", "url": "/kontakt"}, {"id": "restaurang", "namn": "Restaurang Havsviken och butik", "kat": "service", "ikon": "mat", "text": "Mat med utsikt över vattnet, och butiken. Nära lekplatsen och minigolfen.", "lank": "Restaurang och butik", "url": "/information/restaurang-butik"}, {"id": "sandstranden", "namn": "Sandstranden", "kat": "aktivitet", "ikon": "strand", "text": "Campingens sandstrand med badbrygga, mitt emellan stugorna, restaurangen och uthyrningen.", "lank": "", "url": ""}, {"id": "uthyrning", "namn": "Kajak, SUP och trampbåt", "kat": "aktivitet", "ikon": "paddla", "text": "Hyrs vid stranden. Hel dag kan förbokas, några timmar hyr du i receptionen.", "lank": "Uthyrning och priser", "url": "/aktiviteter/uthyrning"}, {"id": "bastuflotte", "namn": "Bastuflotten", "kat": "aktivitet", "ikon": "bastu", "text": "Vedeldad bastu och badtunna ute på vattnet, för upp till 11 personer.", "lank": "Bastuflotte", "url": "/bastuflotte"}, {"id": "minigolf", "namn": "Äventyrsminigolf", "kat": "aktivitet", "ikon": "golf", "text": "18 hål med Karlskronas världsarv i miniatyr.", "lank": "Äventyrsminigolf", "url": "/aktiviteter/aventyrsminigolf"}, {"id": "lekplatsen", "namn": "Lekplatsen", "kat": "aktivitet", "ikon": "lek", "text": "Mitt på campingen, nära restaurangen och minigolfen.", "lank": "", "url": ""}, {"id": "lekplats2", "namn": "Lekplats", "kat": "aktivitet", "ikon": "lek", "text": "[Kort text om lekplatsen.]", "lank": "", "url": ""}, {"id": "skattjakt", "namn": "Skattjakten", "kat": "aktivitet", "ikon": "skatt", "text": "Spåret går genom skogen till trollet. Kapten Grims skatt från 5 år.", "lank": "Skattjakt", "url": "/skattjakt"}, {"id": "klippbad", "namn": "Klippbadet", "kat": "aktivitet", "ikon": "klipp", "text": "Släta klippor på norra sidan, med kvällssol och utsikt över skärgården.", "lank": "", "url": ""}, {"id": "ostrastranden", "namn": "Östra stranden", "kat": "aktivitet", "ikon": "strand", "text": "Lugnare strand längst bort på Östra, nära tältplatserna.", "lank": "", "url": ""}, {"id": "lekplats-ostra", "namn": "Lekplats vid Östra stranden", "kat": "aktivitet", "ikon": "lek", "text": "Vid sandstranden på Östra. [Kort text om lekplatsen.]", "lank": "", "url": ""}, {"id": "jacuzzi", "namn": "Jacuzzi", "kat": "aktivitet", "ikon": "jacuzzi", "text": "Utomhus vid Östra servicehuset.", "lank": "", "url": ""}, {"id": "fotboll", "namn": "Fotbollsplan", "kat": "aktivitet", "ikon": "boll", "text": "Med basketkorg.", "lank": "", "url": ""}, {"id": "bryggan", "namn": "Bryggan", "kat": "service", "ikon": "bat", "text": "Båtplatser på södra sidan.", "lank": "", "url": ""}, {"id": "skargardsbaten", "namn": "Skärgårdsbåten", "kat": "service", "ikon": "bat", "text": "Hop-on Hop-off till stan på sommaren, 32 kr.", "lank": "Skärgårdstrafiken", "url": "/skargardstrafiken"}, {"id": "servicev", "namn": "Servicehus Västra", "kat": "service", "ikon": "dusch", "text": "Toaletter, duschar, tvättmaskin, torktumlare och kök.", "lank": "", "url": ""}, {"id": "servicec", "namn": "Servicehus Centrala", "kat": "service", "ikon": "dusch", "text": "Toaletter, duschar och kök.", "lank": "", "url": ""}, {"id": "serviceo", "namn": "Servicehus Östra", "kat": "service", "ikon": "dusch", "text": "Toaletter, duschar, bastu, tvättstuga, diskrum och kök.", "lank": "", "url": ""}, {"id": "tomningv", "namn": "Tömning husbil, Västra", "kat": "service", "ikon": "tomning", "text": "Grå- och svartvatten.", "lank": "", "url": ""}, {"id": "tomningo", "namn": "Tömning husbil, Östra", "kat": "service", "ikon": "tomning", "text": "Grå- och svartvatten.", "lank": "", "url": ""}, {"id": "ladda", "namn": "Laddplats elbil", "kat": "service", "ikon": "ladda", "text": "Vid Centrala, nära Beach Lounge.", "lank": "", "url": ""}, {"id": "pentre", "namn": "Parkering vid entrén", "kat": "service", "ikon": "parkering", "text": "För ankomst och besökare.", "lank": "", "url": ""}, {"id": "pvastra", "namn": "Parkering Västra", "kat": "service", "ikon": "parkering", "text": "Nära platserna på västra sidan.", "lank": "", "url": ""}, {"id": "ptalt", "namn": "Parkering tältplatser", "kat": "service", "ikon": "parkering", "text": "För tältplatserna T1–T6 på Östra.", "lank": "", "url": ""}, {"id": "samling", "namn": "Återsamlingsplats", "kat": "service", "ikon": "samling", "text": "Hit går alla vid brand eller annat larm.", "lank": "", "url": ""}];
  var IKON = {"info": "<circle cx=\"12\" cy=\"12\" r=\"9\"></circle><path d=\"M12 11v6M12 7.5v.5\"></path>", "mat": "<path d=\"M7 3v8M5 3v4a2 2 0 0 0 4 0V3M7 11v10M16 3c-2 1.5-2.5 4-2.5 7h3V21\"></path>", "strand": "<path d=\"M4 12a8 8 0 0 1 16 0z\"></path><path d=\"M12 12v9M3 21h18\"></path>", "paddla": "<path d=\"M4 20 20 4\"></path><path d=\"M3 16c2-1 4 1 5 3s-2 3-4 2-2-4-1-5zM21 8c-2 1-4-1-5-3s2-3 4-2 2 4 1 5z\"></path>", "bastu": "<path d=\"M12 21c-4 0-6-3-6-6 0-4 4-6 4-10 3 2 4 4 4 6 1-1 2-2 2-3 2 2 2 4 2 7 0 3-2 6-6 6z\"></path>", "golf": "<path d=\"M7 21V3l10 4-10 4\"></path><path d=\"M4 21h10\"></path>", "lek": "<path d=\"M4 21 9 4h6l5 17M9 4h6M12 4v10\"></path><path d=\"M10 14h4\"></path>", "skatt": "<path d=\"M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3z\"></path><path d=\"M13 10l4 4M17 10l-4 4\"></path>", "klipp": "<path d=\"M3 17c3 0 3-2 6-2s3 2 6 2 3-2 6-2\"></path><path d=\"M5 13l4-6 3 4 2-2 4 4\"></path>", "jacuzzi": "<path d=\"M3 13h18v2a5 5 0 0 1-5 5H8a5 5 0 0 1-5-5z\"></path><circle cx=\"8\" cy=\"8\" r=\"1.5\"></circle><circle cx=\"13\" cy=\"6\" r=\"1.5\"></circle><circle cx=\"16\" cy=\"9\" r=\"1\"></circle>", "boll": "<circle cx=\"12\" cy=\"12\" r=\"9\"></circle><path d=\"M12 7l4 3-1.5 5h-5L8 10z\"></path>", "bat": "<path d=\"M3 15h18l-3 5H6z\"></path><path d=\"M12 15V4l6 8h-6\"></path>", "dusch": "<path d=\"M4 20V8a4 4 0 0 1 8 0\"></path><path d=\"M9 11h6\"></path><path d=\"M10 15v1M13 15v1M16 15v1M11.5 18v1M14.5 18v1\"></path>", "tomning": "<path d=\"M12 3v10M8 9l4 4 4-4\"></path><path d=\"M4 15v4h16v-4\"></path>", "ladda": "<path d=\"M13 3 6 13h6l-1 8 7-10h-6z\"></path>", "parkering": "<rect x=\"4\" y=\"3\" width=\"16\" height=\"18\" rx=\"3\"></rect><path d=\"M10 17V8h3a2.5 2.5 0 0 1 0 5h-3\"></path>", "samling": "<circle cx=\"12\" cy=\"12\" r=\"9\"></circle><path d=\"M12 7v10M7 12h10\"></path>", "stuga": "<path d=\"M3 11 12 4l9 7\"></path><path d=\"M5 10v10h14V10\"></path><path d=\"M10 20v-5h4v5\"></path>", "karta": "<path d=\"M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3z\"></path><path d=\"M9 3v15M15 6v15\"></path>", "stang": "<path d=\"M6 6l12 12M18 6 6 18\"></path>", "hem": "<path d=\"M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5\"></path>"};
  var KAT = { aktivitet: 'Aktiviteter och bad', service: 'Service' };
  var FARG = { aktivitet: '#0277c4', service: '#01243d' };

  function ikon(k, s) { return '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + IKON[k] + '</svg>'; }
  function el(tag, cls, html) { var e = document.createElement(tag); if (cls) e.className = cls; if (html != null) e.innerHTML = html; return e; }
  function laddaSkript(src) { return new Promise(function (ok, fel) { var s = document.createElement('script'); s.src = src; s.async = false; s.onload = ok; s.onerror = function () { fel(new Error('Kunde inte ladda ' + src)); }; document.head.appendChild(s); }); }
  function laddaCss() { if (document.querySelector('link[data-k3d]')) return; var l = document.createElement('link'); l.rel = 'stylesheet'; l.href = BAS + 'karta3d.css'; l.setAttribute('data-k3d', ''); document.head.appendChild(l); }

  laddaCss();

  /* ---- fliken ---- */
  var flik = null;
  if (CFG.flik !== false) {
    flik = el('button', 'k3d-flik', ikon('karta', 20) + '<span>Områdeskarta 3D</span>');
    flik.type = 'button';
    flik.setAttribute('aria-haspopup', 'dialog');
    flik.setAttribute('aria-controls', 'k3d-panel');
    document.body.appendChild(flik);
  }

  /* ---- panelen ---- */
  var panel = el('div', 'k3d-panel');
  panel.id = 'k3d-panel';
  panel.setAttribute('role', 'dialog');
  panel.setAttribute('aria-modal', 'true');
  panel.setAttribute('aria-labelledby', 'k3d-rubrik');
  panel.hidden = true;
  panel.innerHTML =
    '<div class="k3d-topp">' +
      '<div class="k3d-titel"><p class="k3d-etikett">OMRÅDESKARTA</p><h2 id="k3d-rubrik">Hitta på Dragsö</h2></div>' +
      '<div class="k3d-chips" role="group" aria-label="Visa"></div>' +
      '<button type="button" class="k3d-lista-knapp" aria-expanded="false" aria-controls="k3d-lista">Lista</button>' +
      '<button type="button" class="k3d-stang" aria-label="Stäng kartan">' + ikon('stang', 22) + '</button>' +
    '</div>' +
    '<div class="k3d-kropp">' +
      '<aside class="k3d-lista" id="k3d-lista" aria-label="Alla platser"></aside>' +
      '<div class="k3d-karta">' +
        '<canvas class="k3d-duk" role="img" aria-label="3D-karta över Dragsö. Använd listan för att välja en plats."></canvas>' +
        '<p class="k3d-tips"><span class="k3d-tips-dator">Dra för att flytta. Högerklicka och dra för att vrida. Scrolla för att zooma.</span><span class="k3d-tips-mobil">Dra för att flytta. Två fingrar vrider och zoomar.</span></p>' +
        '<div class="k3d-laddar" role="status">Laddar kartan …</div>' +
        '<div class="k3d-fel" hidden>3D-kartan kunde inte visas på den här enheten. Listan visar alla platser.</div>' +
        '<div class="k3d-verktyg">' +
          '<button type="button" data-k3d="in" aria-label="Zooma in">+</button>' +
          '<button type="button" data-k3d="ut" aria-label="Zooma ut">−</button>' +
          '<button type="button" data-k3d="hem" aria-label="Visa hela ön">' + ikon('hem', 20) + '</button>' +
        '</div>' +
        '<div class="k3d-kort" role="region" aria-live="polite" hidden></div>' +
        (REDIGERA ? '<button type="button" class="k3d-flytt-knapp" aria-pressed="false">Flytta objekt</button>' +
          '<div class="k3d-flytt" hidden><p class="k3d-flytt-rubrik">FLYTTLÄGE</p><p class="k3d-flytt-namn">Dra i ett objekt för att flytta det. Håll ned Shift och dra för att vrida, eller välj objektet och använd pilarna.</p>' +
          '<div class="k3d-flytt-rad"><button type="button" data-f="v" aria-label="Vrid åt vänster">↺</button><button type="button" data-f="h" aria-label="Vrid åt höger">↻</button><button type="button" data-f="ater">Återställ</button></div>' +
          '<div class="k3d-flytt-rad k3d-flytt-fot">' + (SPARA_URL ? '<button type="button" data-f="spara" class="k3d-flytt-spara">Spara</button>' : '') + '<button type="button" data-f="kopiera">Kopiera lägen</button><button type="button" data-f="alla">Återställ allt</button></div>' +
          '<p class="k3d-flytt-status" role="status" aria-live="polite"></p>' +
          '<textarea class="k3d-flytt-text" readonly aria-label="Lägen att kopiera" hidden></textarea></div>' : '') +
      '</div>' +
    '</div>';
  document.body.appendChild(panel);

  var $ = function (s) { return panel.querySelector(s); };
  var chipsEl = $('.k3d-chips'), listaEl = $('.k3d-lista'), kortEl = $('.k3d-kort'), duk = $('.k3d-duk');
  var listaKnapp = $('.k3d-lista-knapp');

  [['alla', 'Allt'], ['aktivitet', 'Aktiviteter och bad'], ['service', 'Service']].forEach(function (c) {
    var b = el('button', 'k3d-chip', c[1]); b.type = 'button'; b.dataset.kat = c[0]; chipsEl.appendChild(b);
  });
  ['aktivitet', 'service'].forEach(function (k) {
    var g = el('div', 'k3d-grupp'); g.dataset.kat = k;
    g.appendChild(el('p', 'k3d-grupp-rubrik', KAT[k].toUpperCase()));
    POI.filter(function (p) { return p.kat === k; }).forEach(function (p) {
      var b = el('button', 'k3d-rad', '<span class="k3d-prick" style="background:' + FARG[k] + '">' + ikon(p.ikon, 16) + '</span><span>' + p.namn + '</span>');
      b.type = 'button'; b.dataset.id = p.id; g.appendChild(b);
    });
    listaEl.appendChild(g);
  });

  var komp = null, tillstand = { val: '', kat: 'alla' }, oppen = false, senastFokus = null, laddning = null;

  function rita() {
    chipsEl.querySelectorAll('.k3d-chip').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.kat === tillstand.kat ? 'true' : 'false'); });
    listaEl.querySelectorAll('.k3d-grupp').forEach(function (g) { g.hidden = !(tillstand.kat === 'alla' || g.dataset.kat === tillstand.kat); });
    listaEl.querySelectorAll('.k3d-rad').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.id === tillstand.val ? 'true' : 'false'); });
    var p = POI.find(function (q) { return q.id === tillstand.val; });
    if (!p) { kortEl.hidden = true; kortEl.innerHTML = ''; return; }
    kortEl.innerHTML =
      '<div class="k3d-kort-topp"><div><p class="k3d-kort-kat" style="color:' + (p.kat === 'aktivitet' ? '#0270b8' : '#035a92') + '">' + KAT[p.kat].toUpperCase() + '</p><h3>' + p.namn + '</h3></div>' +
      '<button type="button" class="k3d-kort-stang" aria-label="Stäng">' + ikon('stang', 18) + '</button></div>' +
      '<p class="k3d-kort-text">' + p.text + '</p>' +
      (p.url ? '<a class="k3d-kort-lank" href="' + p.url + '">' + p.lank + '</a>' : '');
    kortEl.hidden = false;
  }
  function satt(s) {
    if (s.kat && s.kat !== tillstand.kat) {
      var p = POI.find(function (q) { return q.id === tillstand.val; });
      if (p && s.kat !== 'alla' && p.kat !== s.kat) s.val = '';
    }
    Object.assign(tillstand, s);
    if (komp) komp.setState(Object.assign({}, tillstand)); else rita();
  }

  function starta() {
    if (laddning) return laddning;
    laddning = (window.THREE && window.THREE.OrbitControls ? Promise.resolve() :
      laddaSkript(BAS + 'vendor/three.min.js').then(function () { return laddaSkript(BAS + 'vendor/OrbitControls.js'); }))
      .then(function () {
        komp = new Component({ mobil: window.matchMedia('(max-width: 899px)').matches, paSajt: true, lagen: (CFG.lagen && typeof CFG.lagen === 'object') ? CFG.lagen : undefined });
        komp.state = { val: tillstand.val, kat: tillstand.kat, fel: false };
        komp.onState = function (st) {
          tillstand.val = st.val; tillstand.kat = st.kat;
          if (REDIGERA) { visaStatus(); var fn = $('.k3d-flytt-namn'); if (fn) fn.innerHTML = st.flyttVal ? '<b>' + st.flyttNamn + '</b>' : 'Dra i ett objekt för att flytta det. Håll ned Shift och dra för att vrida, eller välj objektet och använd pilarna.'; var rad = panel.querySelector('.k3d-flytt-rad'); if (rad) rad.hidden = !st.flyttVal; }
          if (st.fel) { $('.k3d-fel').hidden = false; }
          rita();
        };
        komp.starta(duk);
        $('.k3d-laddar').hidden = true;
        if (komp.state.fel) $('.k3d-fel').hidden = false;
      })
      .catch(function () { $('.k3d-laddar').hidden = true; $('.k3d-fel').hidden = false; });
    return laddning;
  }

  var sparStatus = '', sparFel = false, sparar = false;
  function osparat() { return !!(REDIGERA && komp && komp.arOsparat && komp.arOsparat()); }
  function visaStatus() {
    var s = $('.k3d-flytt-status'); if (!s) return;
    var txt = sparar ? 'Sparar …' : (sparFel ? sparStatus : (osparat() ? 'Osparade ändringar' : sparStatus));
    s.textContent = txt; s.classList.toggle('k3d-flytt-fel', !!sparFel && !sparar);
    var b = panel.querySelector('.k3d-flytt-spara'); if (b) b.disabled = sparar;
  }
  function sparaLagen() {
    if (!komp || !SPARA_URL || sparar) return;
    sparar = true; sparFel = false; visaStatus();
    var lagen = komp.lagen();
    fetch(SPARA_URL, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CFG.csrf || '' }, body: JSON.stringify({ lagen: lagen }) })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { return { r: r, d: d }; }); })
      .then(function (x) {
        sparar = false;
        if (x.r.ok && x.d && x.d.ok) { komp.markeraSparat(); sparFel = false; sparStatus = 'Sparat'; }
        else { sparFel = true; sparStatus = (x.d && x.d.error) ? String(x.d.error) : 'Kunde inte spara (fel ' + x.r.status + ').'; }
        visaStatus();
      })
      .catch(function () { sparar = false; sparFel = true; sparStatus = 'Kunde inte nå servern. Lägena ligger kvar, försök igen.'; visaStatus(); });
  }
  window.addEventListener('beforeunload', function (e) { if (osparat()) { e.preventDefault(); e.returnValue = ''; } });
  function oppna(push) {
    if (oppen) return;
    oppen = true;
    senastFokus = document.activeElement;
    panel.hidden = false;
    document.documentElement.classList.add('k3d-las');
    requestAnimationFrame(function () { requestAnimationFrame(function () { panel.classList.add('k3d-oppen'); }); });
    if (flik) flik.setAttribute('aria-expanded', 'true');
    if (push !== false && location.hash !== '#karta') history.pushState({ k3d: true }, '', '#karta');
    setTimeout(function () { $('.k3d-stang').focus(); }, 60);
    starta().then(function () { if (komp) komp.pausa(false); });
    rita();
  }
  function stang(franHistorik) {
    if (!oppen) return;
    if (osparat() && !window.confirm('Du har osparade ändringar i kartan. Vill du stänga ändå?')) { if (franHistorik) history.pushState({ k3d: true }, '', '#karta'); return; }
    oppen = false;
    panel.classList.remove('k3d-oppen');
    document.documentElement.classList.remove('k3d-las');
    if (flik) flik.setAttribute('aria-expanded', 'false');
    if (komp) komp.pausa(true);
    var klar = function () { if (!oppen) panel.hidden = true; };
    var lugn = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    setTimeout(klar, lugn ? 0 : 480);
    if (!franHistorik && history.state && history.state.k3d) history.back();
    if (senastFokus && senastFokus.focus) senastFokus.focus();
  }

  if (flik) flik.addEventListener('click', function () { oppna(); });
  document.addEventListener('click', function (e) { var t = e.target.closest && e.target.closest('[data-oppna-karta]'); if (t) { e.preventDefault(); oppna(); } });
  $('.k3d-stang').addEventListener('click', function () { stang(); });
  chipsEl.addEventListener('click', function (e) { var b = e.target.closest('.k3d-chip'); if (b) satt({ kat: b.dataset.kat }); });
  listaEl.addEventListener('click', function (e) {
    var b = e.target.closest('.k3d-rad'); if (!b) return;
    satt({ val: tillstand.val === b.dataset.id ? '' : b.dataset.id });
    if (window.matchMedia('(max-width: 899px)').matches) { panel.classList.remove('k3d-visa-lista'); listaKnapp.setAttribute('aria-expanded', 'false'); }
  });
  kortEl.addEventListener('click', function (e) { if (e.target.closest('.k3d-kort-stang')) satt({ val: '' }); });
  listaKnapp.addEventListener('click', function () { var p = panel.classList.toggle('k3d-visa-lista'); listaKnapp.setAttribute('aria-expanded', p ? 'true' : 'false'); });
  $('.k3d-verktyg').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b || !komp) return;
    var a = b.dataset.k3d;
    if (a === 'in') komp.zooma(0.75); else if (a === 'ut') komp.zooma(1.33); else if (a === 'hem') { satt({ val: '' }); komp._senast = ''; komp.hem(); }
  });
  panel.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { e.preventDefault(); if (tillstand.val) satt({ val: '' }); else stang(); return; }
    if (e.key !== 'Tab') return;
    var f = [].slice.call(panel.querySelectorAll('button, a[href], [tabindex]:not([tabindex="-1"])')).filter(function (x) { return x.offsetParent !== null; });
    if (!f.length) return;
    var forsta = f[0], sista = f[f.length - 1];
    if (e.shiftKey && document.activeElement === forsta) { e.preventDefault(); sista.focus(); }
    else if (!e.shiftKey && document.activeElement === sista) { e.preventDefault(); forsta.focus(); }
  });
  if (REDIGERA) {
    var fk = $('.k3d-flytt-knapp'), fp = $('.k3d-flytt'), ft = $('.k3d-flytt-text');
    fk.addEventListener('click', function () { if (!komp) return; var on = !komp._flytt; komp.flyttlage(on); fk.setAttribute('aria-pressed', on ? 'true' : 'false'); fk.textContent = on ? 'Klar' : 'Flytta objekt'; fp.hidden = !on; panel.querySelector('.k3d-flytt-rad').hidden = true; });
    fp.addEventListener('click', function (e) {
      var b = e.target.closest('button'); if (!b || !komp) return; var f = b.dataset.f;
      if (f === 'v' || f === 'h' || f === 'ater' || f === 'alla') { sparStatus = ''; sparFel = false; }
      if (f === 'v') komp.vrid(-15); else if (f === 'h') komp.vrid(15); else if (f === 'ater') komp.aterstall(komp.state.flyttVal); else if (f === 'alla') komp.aterstallAlla();
      else if (f === 'spara') sparaLagen();
      else if (f === 'kopiera') { var txt = komp.lagenText(); ft.value = txt; ft.hidden = false; ft.select(); try { navigator.clipboard.writeText(txt).then(function () { b.textContent = 'Kopierat'; }, function () { b.textContent = 'Markera och kopiera'; }); } catch (er) {} }
    });
  }
  window.addEventListener('popstate', function () { if (oppen && location.hash !== '#karta') stang(true); else if (!oppen && location.hash === '#karta') oppna(false); });
  if (location.hash === '#karta') oppna(false);

  window.DragsoKarta3D = Object.assign(CFG, { oppna: oppna, stang: stang, open: oppna, close: stang, _komp: function () { return komp; } });
})();
