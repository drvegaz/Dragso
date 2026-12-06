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
  var VER = skript ? (skript.src.match(/\?[^#]*/) || [''])[0] : '';   // samma versionsnummer på stilmallen som på skriptet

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
  componentDidUpdate() { this.synka(); if (this._red && this._red.upd) this._red.upd(); }
  poi() { const b = [{"id": "reception", "namn": "Receptionen", "kat": "service", "ikon": "info", "x": 52.7, "z": 119.5, "text": "Incheckning och frågor. Måndag–fredag 08:00–16:30, stängt helger.", "lank": "Kontakt och öppettider"}, {"id": "restaurang", "namn": "Restaurang Havsviken och butik", "kat": "service", "ikon": "mat", "x": 59.6, "z": 113.1, "text": "Mat med utsikt över vattnet, och butiken. Nära lekplatsen och minigolfen.", "lank": "Restaurang och butik"}, {"id": "sandstranden", "namn": "Sandstranden", "kat": "aktivitet", "ikon": "strand", "x": 57.2, "z": 102.0, "text": "Campingens sandstrand med badbrygga, mitt emellan stugorna, restaurangen och uthyrningen.", "lank": ""}, {"id": "uthyrning", "namn": "Kajak, SUP och trampbåt", "kat": "aktivitet", "ikon": "paddla", "x": 63.8, "z": 92.6, "text": "Hyrs vid stranden. Hel dag kan förbokas, några timmar hyr du i receptionen.", "lank": "Uthyrning och priser"}, {"id": "bastuflotte", "namn": "Bastuflotten", "kat": "aktivitet", "ikon": "bastu", "x": 43.0, "z": 69.4, "text": "Vedeldad bastu och badtunna ute på vattnet, för upp till 11 personer.", "lank": "Bastuflotte"}, {"id": "minigolf", "namn": "Äventyrsminigolf", "kat": "aktivitet", "ikon": "golf", "x": 61.4, "z": 121.5, "text": "18 hål med Karlskronas världsarv i miniatyr.", "lank": "Äventyrsminigolf"}, {"id": "lekplatsen", "namn": "Lekplatsen", "kat": "aktivitet", "ikon": "lek", "x": 70.6, "z": 120.4, "text": "Mitt på campingen, nära restaurangen och minigolfen.", "lank": ""}, {"id": "lekplats2", "namn": "Lekplats", "kat": "aktivitet", "ikon": "lek", "x": 61.0, "z": 83.7, "text": "[Kort text om lekplatsen.]", "lank": ""}, {"id": "skattjakt", "namn": "Skattjakten", "kat": "aktivitet", "ikon": "skatt", "x": 181.8, "z": 48.8, "text": "Spåret går genom skogen till trollet. Kapten Grims skatt från 5 år.", "lank": "Skattjakt"}, {"id": "klippbad", "namn": "Klippbadet", "kat": "aktivitet", "ikon": "klipp", "x": 129.9, "z": 19.4, "text": "Släta klippor på norra sidan, med kvällssol och utsikt över skärgården.", "lank": ""}, {"id": "ostrastranden", "namn": "Östra stranden", "kat": "aktivitet", "ikon": "strand", "x": 184.4, "z": 98.0, "text": "Lugnare strand längst bort på Östra, nära tältplatserna.", "lank": ""}, {"id": "lekplats-ostra", "namn": "Lekplats vid Östra stranden", "kat": "aktivitet", "ikon": "lek", "x": 178.0, "z": 101.5, "text": "Vid sandstranden på Östra. [Kort text om lekplatsen.]", "lank": ""}, {"id": "jacuzzi", "namn": "Jacuzzi", "kat": "aktivitet", "ikon": "jacuzzi", "x": 112.4, "z": 124.5, "text": "Utomhus vid Östra servicehuset.", "lank": ""}, {"id": "fotboll", "namn": "Fotbollsplan", "kat": "aktivitet", "ikon": "boll", "x": 159.1, "z": 42.2, "text": "Med basketkorg.", "lank": ""}, {"id": "bryggan", "namn": "Bryggan", "kat": "service", "ikon": "bat", "x": 95.1, "z": 145.3, "text": "Båtplatser på södra sidan.", "lank": ""}, {"id": "skargardsbaten", "namn": "Skärgårdsbåten", "kat": "service", "ikon": "bat", "x": 103.5, "z": 155.6, "text": "Hop-on Hop-off till stan på sommaren, 32 kr.", "lank": "Skärgårdstrafiken"}, {"id": "servicev", "namn": "Servicehus Västra", "kat": "service", "ikon": "dusch", "x": 118.7, "z": 43.1, "text": "Toaletter, duschar, tvättmaskin, torktumlare och kök.", "lank": ""}, {"id": "servicec", "namn": "Servicehus Centrala", "kat": "service", "ikon": "dusch", "x": 82.0, "z": 100.5, "text": "Toaletter, duschar och kök.", "lank": ""}, {"id": "serviceo", "namn": "Servicehus Östra", "kat": "service", "ikon": "dusch", "x": 124.9, "z": 124.3, "text": "Toaletter, duschar, bastu, tvättstuga, diskrum och kök.", "lank": ""}, {"id": "tomningv", "namn": "Tömning husbil, Västra", "kat": "service", "ikon": "tomning", "x": 125.1, "z": 37.6, "text": "Grå- och svartvatten.", "lank": ""}, {"id": "tomningo", "namn": "Tömning husbil, Östra", "kat": "service", "ikon": "tomning", "x": 118.2, "z": 128.2, "text": "Grå- och svartvatten.", "lank": ""}, {"id": "ladda", "namn": "Laddplats elbil", "kat": "service", "ikon": "ladda", "x": 69.9, "z": 104.0, "text": "Vid Centrala, nära Beach Lounge.", "lank": ""}, {"id": "pentre", "namn": "Parkering vid entrén", "kat": "service", "ikon": "parkering", "x": 39.7, "z": 138.5, "text": "För ankomst och besökare.", "lank": ""}, {"id": "pvastra", "namn": "Parkering Västra", "kat": "service", "ikon": "parkering", "x": 69.8, "z": 70.2, "text": "Nära platserna på västra sidan.", "lank": ""}, {"id": "ptalt", "namn": "Parkering tältplatser", "kat": "service", "ikon": "parkering", "x": 161.3, "z": 117.0, "text": "För tältplatserna T1–T6 på Östra.", "lank": ""}, {"id": "samling", "namn": "Återsamlingsplats", "kat": "service", "ikon": "samling", "x": 32.2, "z": 142.2, "text": "Hit går alla vid brand eller annat larm.", "lank": ""}]; return this.poiAlla ? this.poiAlla(b) : b; }
  synka() {
    if (!this._sprites) return;
    const { val, kat } = this.state;
    this._sprites.forEach((s) => {
      const p = s.userData.p;
      s.visible = (kat === 'alla' || p.kat === kat) && !s.userData.dold;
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
    this._cam = cam; this._ctl = ctl; this._sc = sc;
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
    // land efter områdeskartan (rutnät tolkat ur bilden); utanför bilden gäller de ritade konturerna
    const LAND = {"w": 291, "h": 201, "d": "////JP///yT///8k////JP///yT///8k////JP///yT///8k////JP8oAOb/Ff8oAOb/Ff8oAOb/Ff8oAOb/Ff8oAOb/Ff8oAOb/Ff8oAOb/Ff8oAOb/Ff8oAOb/Ff8oAOb/Ff8oAOb/Ff8oAOb/Ff8oAOb/Ff8oAJIBBABQ/xX/KACRAQYAT/8V/ygAkAEHAE//Ff8oAJABBwBP/xX/KACQAQgADAEEAAkBBQAw/xX/KACOAQ8AAgEJAAkBBQAw/xX/KABuAQQAHAEbAAcBBwAv/xX/KABrAQoACQEGAAMBMQAu/xX/KABoAQ4AAQFCAC3/Ff8oAGgBUQAt/xX/KABnAVIALf8V/ygAZgFTAC3/Ff8oAGQBVQAt/xX/KABkAVcAAQEEACb/Ff8oAGEBYAAl/xX/KABCAQcAFAFkACX/Ff8oAEEBCQARAWcAJP8V/ygAQAEKAA4BagAk/xX/KAA/AQwADQFrACP/Ff8oAD4BDQANAWwAIv8V/ygAPAEQAAwBbAAi/xX/KAA4ARQABAEDAAIBcAAh/xX/KAA1ARkAAgF2ACD/Ff8oADQBGwABAXkAHf8V/ygAMwGXABz/Ff8oACkBBAABAZ4AGv8V/ygAJwGmABn/Ff8oACcBrQAS/xX/KAAnAbAAD/8V/ygAJwGxAA7/Ff8oACcBsgAN/xX/KAAoAbIADP8V/ygAKAGzAAv/Ff8oACcBtQAK/xX/KAAnAbYACf8V/ygAIwG9AAb/Ff8oACMBvwAE/xX/KAAjAb8ABP8V/ygAIwHAAAP/Ff8oACQBwAAC/xX/KAAlAb8AAv8V/ygAJwG9AAL/Ff8oACwBuAAC/xX/KAAuAbMABf8V/ygAMAGuAAj/Ff8oADABrQAJ/xX/KAAwAasAC/8V/ygAMAGqAAz/Ff8oADABqgAM/xX/KAAwAakADf8V/ygAMAGoAA7/Ff8oAC8BqAAP/xX/KAAvAaUAEv8V/ygAKgGoABT/Ff8oACoBpgAW/xX/KAAqAaYAFv8V/ygAKgGkABj/Ff8oACoBpAAY/xX/KAAqAQMABAGdABj/Ff8oADIBmwAZ/xX/KAA0AZgAGv8V/ygANQGVABz/Ff8oADYBkQAf/xX/KAA3AZAAH/8V/ygAOQGOAB//Ff8oADoBjQAf/xX/KAA6AYwAIP8V/ygAOgGMACD/Ff8oADkBiwAi/xX/KAA5AYsAIv8V/ygAOQGKACP/Ff8oADkBiAAl/xX/KAA5AYcAJv8V/ygAOQGGACf/Ff8oADkBhAAp/xX/KAA6AYEAK/8V/ygAOwF/ACz/Ff8oADsBfwAs/xX/KAA7AX8ALP8V/ygAOwF/ACz/Ff8oADsBgAAr/xX/KAA6AYEAK/8V/ygAOgGBABYBBAAR/xX/KAA5AYIAFAEJAA7/Ff8oADgBhAASAQsADf8V/ygAOAGEAA8BDgAN/xX/KAA4AYQACgETAA3/Ff8oADcBhgAEARgADf8V/ygANQGlAAz/Ff8oADQBpgAM/xX/KAAzAacADP8V/ygAMgGnAA3/Ff8oAC0BqwAO/xX/KAApAa4AD/8V/ygBAwAlAawAEv8V/ygBBAAkAasAE/8V/ygBBQAhAawAFP8V/ygBBgAgAasAFf8V/ygBCQAbAakAGf8V/ygBEwAGAQMAAgGtABv/Ff8oAckAHf8V/ygByAAe/xX/KAHHAB//Ff8oAcYAIP8V/ygBxQAh/xX/KAHDACP/Ff8oAcIAJP8V/ygBwAAm/xX/KAG/ACf/Ff8oAb0AKf8V/ygBvAAq/xX/KAG5AC3/Ff8oAbcAL/8V/ygBtQAx/xX/KAG0ADL/Ff8oAbIANP8V/ygBsAA2/xX/KAGuADj/Ff8oAawAOv8V/ygBqgA8/xX/KAGoAD7/Ff8oAacAP/8V/ygBpABC/xX/KAGgAEb/Ff8oAZ0ASf8V/ygBawACAQoAAQEgAE7/Ff8oAWgAHQEGAFv/Ff8oAVoAKwEGAFv/Ff8oAUcABQEGAAIBBACO/xX/KAE6AKz/Ff8oATUAsf8V/ygBMgC0/xX/KAExALX/Ff8oATAAtv8V/ygBLwC3/xX/KAErAHoBBAAFAQoAAQEDACr/Ff8oASoAeAEaACr/Ff8oASkAeQEaAAMBBAAj/xX/KAEpAHgBIgAj/xX/KAEoAHgBIwAj/xX/KAEoAHIBKgAi/xX/KAEoAHIBKwAh/xX/KAEoAHIBKwAh/xX/KAEnAHMBLAAg/xX/KAEoAG0BMwAe/xX/KAEpAGsBNQAd/xX/KAEpAGoBOAAb/xX/KAEpAGoBOAAb/xX/KAEpAGoBOAAb/xX///8k////JP///yT///8k////JP///yT///8k////JP///yT///8k////JP///yT///8k////JP///yT///8k////JP///yT///8k////JP///yT///8k////JP///yT///8k////JP///yT///8k////JA=="}, lu = atob(LAND.d), lg = new Uint8Array(LAND.w * LAND.h);
    { let k = 0; for (let i = 0; i < lu.length; i += 2) { const v = lu.charCodeAt(i), n = lu.charCodeAt(i + 1); lg.fill(v, k, k + n); k += n; } }
    for (let j = 0; j < GH; j++) for (let i = 0; i < GW; i++) { const v = (j < LAND.h && i < LAND.w) ? lg[j * LAND.w + i] : 255; inne[j * GW + i] = v === 255 ? (pa(x0 + i, z0 + j) ? 1 : 0) : v; }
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
    const Hritad = (x, z) => { const fx = x - x0, fz = z - z0; if (fx < 0 || fz < 0 || fx >= nx || fz >= nz) return -2.2; const i = Math.floor(fx), j = Math.floor(fz), u = fx - i, v = fz - j, k = j * GW + i; return (hg[k] * (1 - u) + hg[k + 1] * u) * (1 - v) + (hg[k + GW] * (1 - u) + hg[k + GW + 1] * u) * v; };
    let Hfn = Hritad; const H = (x, z) => Hfn(x, z);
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
    const vagGrupp = new T.Group(); sc.add(vagGrupp);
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
      const m = new T.Mesh(vg, vagM); m.receiveShadow = true; vagGrupp.add(m);
    });
    // ---- grundkarta "höjddata": kartdatans höjder och vägar, kusten anpassad efter områdeskartan (byggs först när den behövs) ----
    const DG = {"x0":-60,"z0":-10,"nx":300,"nz":210,"h":"//////////////////////////////////////////////////////////////////////////QoKCgo////KSgoKCgo////KCgoKCkoKP8cKP///wsoKCkpKSgo/xooKP///wooKCkpKiopKCj/ASj/Bij/AygoKCj/CSgoKCgo/+Uo/x8oKCgpKSoqKSkoKCgoKCgoKCgoKCgoKCgoKP8JKCgoKCj/5CgoKCgo/xwoKCkpKisrKikpKSkpKSkpKSkpKSkpKioqKCgoKCgoKP8BKCgoKSkpKCj/3ij/AigoKCgpKSgoKCj/AygoKP8DKCgoKCgo/wIoKCgoKCgoKCgpKSorKysqKioqKioqKioqKioqKioqKyoqKSkpKCgoKCgpKioqKikoKP/dKCgoKCgpKSorKywsKij/ASgrLSsoKCgpKywsKykoKCkrKysrKysrKysqKissKyoqKysrKysrKysrKysrKysrKyoqKioqKikpKSoqKysqKikoKP/cKCgoKCkpKissLS4vLywoLTAwMC8uLi4vLy8vLi4uLy8vLy8vLy8uLi0sLCwsKyssLCwsLCsrKysrKyssLCwrKysrKyoqKioqKysrLCwrKyoo/9soKCgpKSkqKywuLy8wMTExMTEyMjIxMTExMTExMTExMjIyMjIyMjIyMTEwLy8vLi4uLi0tLS0tLS0tLS0tLS0tLCwsLCwsLCssLCwtLS4uLSoo/9go/wEoKCgpKSkqKywuLzAxMjMzNDMzNDQ0NDMzMzM0NDQ0NDU1NjY2NjY2NjY1NDQ0MzMyMjIxMTExMTExMTExMTAxMDAwMC8vLy8vLy8wMDAxMTAo/9koKCgoKCkqKistLzAxMjM0NTU2NjY2NjY2NjY2NjY2Nzc4ODk5OTk6Ojo6Ojk5OTk4ODg3Nzc2NjY2NjY2NjY2NjY2NTU1NDQ0NDQ0NDQ0NDQ0NCj/2SgoKCkpKSssLi8xMjM0NTY3Nzg4ODg4ODg4ODg4OTk6Ojs8PD09Pj4+Pj8/Pj4+Pj4+PT09PTw8PDw8PDw8Ozs7Ozs7Ojo6Ojo6OTk5OTk5ODg4NSgoKP8BKCgoKP/NKCgoKCgoKSkqKy0vMDIzNDU3Nzg5OTo6Ojo6Ojs7Ozs7PDw9PT4/QEBBQkJDQ0NEREREREREQ0NDQ0JCQkJCQUFBQUFBQUFAQEA/Pz8/Pz4+Pj49PTw8Ozo4NCgxMS8o/68oKCgoKCgo/xMoKCgoKCgoKCkpKissLi8xMzQ2Nzg5Ojo7PDw8PD09PT09PT4+Pz9AQUJDRERFRkdHSEhJSUlKSkpKSklJSUlISEhISEdHR0dHRkZGRkZFRUVFREREQ0NCQUBAPz48Ojc1MzArKP+tKD5DREVGRkEo/xEoKCopKCkqKioqKywtLzAyNDU3ODk6Ozw9PT4+Pj4/Pz8/QEBBQUJCQ0RFRkdISUpLTE1OTk9PT09QUFBQT09PT05OTk5OTU1NTUxMTExMS0tLS0pKSUlIR0ZFREJBPz06NzUxLigo/6soP0VHSEhJSkgo/w4oKCgtLi0sKysrLCwtLi8xMjM1Njg6Ozw9Pj4/P0BAQEBBQUFCQkNDREVFRkdJSktMTU9QUVJTVFRVVVVWVlZWVVVVVVVUVFRTU1NTU1NSUlJSUVFRUFBPT05NTEtJSEZEQj89OTYyLyso/6ooP0VHSUpLS0xLKP8OKDMzMjEwLy4uLi8vMDEyNDU2ODk6PD0+P0BBQUJCQkJDQ0NERERFRkdISUlLTE1PUFJTVFZXWFlaWltbW1tbW1tbW1tbWlpaWVlZWVlZWFhYWFdXVlZVVVRTUlFPTUtJR0RCPzs3NDAsKCj/qChARkhJS0xNTk5OSCj/DSg3NjU0MzIyMTIyMzM0Njc4Ojs8PT9AQUFCQ0NERERERUVFRkZHR0hJSktMTk9RUlRVV1haW11eX2BgYWFhYWFhYWBgYGBgYF9fX19fXl5eXl5dXVxcW1pZWFdVU1FPTUpHREA9OTUxLSooKP+hKCj/ASgoKEBGSEpLTU5PT1BQT0go/wko/wEoODo5ODY2NTU1NTU2Nzg5Ojs8Pj9AQUJDQ0RFRUZGRkZHR0dISElJSktNTk9QUlNVV1lbXF5gYWJjZGVmZmdnZmZmZmZmZWVlZWVkZGRkZGRjY2NiYmFgX15dW1lXVVNQTUlGQj46NjIuKyko/6EoOCg9QkRHSUpMTU5PUFFRUVFPKP8DKCgoKP8CKCg8Pj08Ozk5ODg4ODk5Ojs8PT4/QEJDQ0RFRUZHR0dISEhISUlKSktMTE5PUFFTVFZYWlxeYGJkZWdoaWpra2tra2tra2trampqampqamlpaWlpaGhoZ2ZlZGNhX11bWFZTUExIREA8ODMvLCooKP+XKCj/BCgoKDg9QEJERkhKTE1PUFFSU1NTU1JNKCj/AihKRigoQkNCQUA+PTw8Ozs7Ozs8PT4/QEFCQ0RFRkZGR0hISUlKSkpKS0tLTE1OTlBRUlRVV1lbXWBhY2VnaWpsbW5vb3Bvb3Bvb29vbm5ubm5ubm5ubm5ubW1sbGtqaGdlY2FeXFlWUk9LR0M/OjUwLSspKCj/ligo/wMoLTQ5PD9BQ0VHSUtNT1BSU1RUVFRUVFNRTCgoS05NS0lIR0VEQkFAPz4+Pj4+Pz9AQUJDREVGR0dHSEhJSUpKS0tMTExMTE1OTk9QUVNUVlhZW11gYmRmaGlrbW9wcnNzc3Nzc3Nzc3NycnJycnJycnJyc3JycXFwb25sa2lnZGFeXFlVUk5KRUE9ODMvLCspKCgoKP+TKCgoKCgvNTk7PkBCREZIS01OUFJTVFVVVVVVVVRUVFJSUVBPTkxKSUdGRURDQkFBQUFBQkJDREVFRkdISElJSUpKS0xMTE1NTU1NTk9PUFFSU1VWWFpcXmBiZGZoamxub3FzdHV1dXV2dnZ2dnV1dXV1dXV2dnZ2d3Z2dXV0c3JwbmxqZ2RhXltYVVFNSURAPDcyLiwpKCgoKCj/jCgoKCj/ASgoKSkrMTU4Ojw+QUNFR0lLTU9RU1RVVlZWVlZWVlZWVVRTUlFPTkxLSUhHRkVFREREREVFRUZGR0hJSUpKSktLS0xMTU1OTk5OTk9PUFBRUlNVVlhaXF5gYmRmaWttbnBydHV2d3d3d3h4eHh4eHh4eHh4eHl5eXp6enp5eHd2dXNxb2xqZ2RhXltYVFBMSEQ/OzYyLispKSkpKCgo/4goKCgqKigoKCstLjE0Njg6PT9BQ0VISkxOUFJUVVZWVldXV1dXWFdXVlVTUlFPTk1LSklISEdHRkZGR0dISEhJSkpLS0xMTExMTU5OT09PT09QUFBRUVJTVFZXWVtdX2FjZWhqbG5wcnR2d3h4eHh4eXl6enl5eXl6enp6e3t8fH19fHx7enh3dXNxb2xqZ2RhXltXVFBMSEQ/OzczLywrKioqKSgo/4coKiwtLSwrLC0vMDM1Nzk7PT9BREZIS01PUVNUVlZWV1dYWFlZWVlYV1ZVU1JRUE5NTEtKSklJSEhISUlJSkpLS0xMTU1NTU5OTk9QUFBQUFBQUVFSUlNUVVdYWlxeYGJkZ2lrbnByc3V3eHl5eXh4eXp6enp6enp7e3x8fX1+f39/fn59fHp5d3VzcW9samdkYV5bWFRRTUlFQT05NTIvLSwrKyooKCgoKCgoKCj/figoLC0uLi4tLi8wMTM1Nzk7PT9BREZIS01PUlRVVlZXV1hYWVpaWlpZWFdWVFNSUVBPTk1MS0tLSkpKSkpLS0xMTE1NTk5OTk9PT1BQUFBQUFFRUlJTU1RVVldZWlxeYWNlZ2lsbnBydHZ3eHl6eXl4eXl6enp6ent8fHx9fn9/gICAgIB/fn17eXd2dHFvbGpnZGFfXFlWUk9LR0RAPTk2MzAuLSwrKikpKSkpKCgoKP98KCotLi8vLy8vMDExMzU3ODs9P0FDRkhLTVBSVFVWVldXWFlaW1tbWllZWFZVVFNSUVBPTk1NTExMTExMTExNTU1OTk5PT09PT1BQUFBRUVFRUlJSU1NUVVZXWFlbXV9hY2VnaWxucHJ0dXZ4eHl4eHh4eHl5enp6e3x8fX5/gICBgYGBgYB/fn17eXh2c3FvbGpoZWNgXltYVVJPS0hFQT47ODUyMC4tLCsrKioqKSgoKP96KCgoLC4vMDAwMDExMTM0Njg6PD9BQ0ZIS01PUVNVVlZXWFlaW1xbW1taWVhXVlVUU1JRUE9PTk5OTU1NTU1OTk5PT09PUFBQUFBQUFFRUVJSUlJSU1NUVFVWV1haW11fYGJlZ2lrbW9xc3R1dnd4d3d3d3h4eHl5ent8fH1+f4CAgYKCgoKBgH9+fXt5d3VzcW9ta2lnZWNhX1xaVlNQTUpGQ0A9Ojc0Mi8uLSsrKioqKSgo/3soKy0vMDExMTExMTIzNjg6PD5BQ0ZISkxPUVNVVlZXV1laW1xbW1taWVhXVlZVVFNSUVBQT09PTk5OTk9PT1BQUFBQUFBQUVFRUVJSUlJSUlJTU1RUVVZWV1laW11eYGJkZ2lrbW9wcnN0dXZ2dnZ2dnd3d3h4eXp7fHx+f4CBgoKCgoKCgYB/fnx6eXd1dHJxb21samlnZWNhXlxZVlNPTElFQj88ODUzMC4sKysqKikoKP96KCstLzAxMTExMTEyMzU3ODs+QEJFR0pMTlFTVFZWV1dYWVtbW1tbWllZWFdWVVRTUlFRUFBQUFBQUFBQUFFRUVFRUVFRUVJSUlJSUlJSUlJTU1RUVFVWV1dZWltdXmBhY2Zoamxtb3BxcnN0dHR0dHV1dnZ3d3h5ent8fX6AgYKCgoKCgoGBgH99fHp5eHZ1dHNycG9ubWxqaWdkYV9cWFVSTktHQ0A8OTUyLy0sKyoqKSgo/3koKy0vMDExMTExMjM0NDMzODs+QENGSUxOUFJUVVZWV1dYWlpbW1paWVhYV1ZVVFRTUlFRUFBQUVFRUVFSUlJSUlJSUlJSUlJSUlJSUlNTU1RUVFRUVVZXWFlaW1xeX2FjZWZoamxtbm9wcXFycnJzc3R0dHV2d3d5ent9fn+AgYKCgoKCgoGAgH59fHt6eXh3d3Z2dXR0c3Jxb21qaGVhXltXU09LSERAPDg0MC4sKyopKCgo/zcoKP88KCgoKSwuLzAxMTExMTM0NDIvLzU3ODk8Q0hLTU9RU1RVVVZXV1laWlpaWVlYV1dWVVRUU1JSUVFRUVJSUlJSUlJSUlJSUlJSUlJSUlJSU1NTVFRUVFRUVFVWV1dYWVtcXV5gYmNlZ2hqa2xtbm9vcHBwcXFxcnJzdHV2eHl6fH5/gIGCgoKCgoKCgYCAf359fHx7e3t7e3t6enl5eHd1c3FuamdkYFxYVE9LRkI9OTUxLiwqKSkpKCgo/zUoKP86KCgoKSssLS8wMTExMTEyNDUzLywuMjMyLzI+RklMTlBSU1RVVVZWV1hZWVlYWFdXVlVVVFRTUlJSUlJSUlJSUlJSUlJSUlJSUlJSUlJSU1NUVFRUVFRUVFRUVVZXV1hZWltcXl9hYmRlZmhpamtsbW1ubm5vb29wcXJzdHV3eHp7fX5/gIGCgoKCgoKCgYGAf39+fn9/f3+AgICAgICAf317eXd0cG1pZWBcV1JNSEM+OTUxLisqKiopKCgoKP8yKDo7KP85KCgoKiwuLi8wMTExMTI0NTQxLSwvMTAsKi06REhKTE9QUlNUVFVVVldYWFhXV1ZWVVVUVFNSUlJSUlJSUlJSUlJSUlJSUlJSUlJSU1NTU1RUVFRUVFRUVFRUVVZWV1hZWltcXV5gYWJjZWZnaGlqa2xsbW1tbW5ub3Fyc3V2d3l6fH1/gIGBgoKCgoKCgoKBgYGBgYKCg4SFhYaGhoeHhoWDgn98eXZybWhjXllTTklDPjk0MC0rKiopKSkoKCj/JigoKCgoKCgo/wEoKD5DQyj/OSgoKCksLi8vMDAxMTIzNTUzLiwuMTEtKikuOkNHSUtNT1BSUlNUVFVVVlZWVlZWVVRUU1NSUlJSUlJSUlJSUlJSUlJSUlJSUlJSU1NUVFRUVFRUVFRUVFRUVFVWVldXWFlaW1xdXl9hYmNkZWZoaGlqa2tra2xsbW9wcXN0dXZ4ent9fn+AgYKCgoKCg4ODg4ODhISFhoeIiYqLjIyNjY2Mi4mHhIF9eXVwa2VfWlROSEM9ODMvLSsqKSkpKSgoKP8iKCgoNDk8PkBBQkAoP0RHSUgo/zooKCgqLS4uLy8vMDIzNDQxLS0wNDMwLi4yPENGSElLTU9QUVJSU1NUVFVVVVVUVFRTU1JSUlJRUVFSUlJSUlJSUlJSUlJSUlJTU1RUVFRUVFRUVFRUVFRUVFVVVldXWFlaW1xcXV5fYGFiY2RmZ2hpaWppaWprbG5vcXJzdHZ4eXt8fn+AgYKCgoODg4OEhIWGhoeJiouMjY+QkZKTk5OSkY+MiYaDf3t3cWtmX1lTTUdBOzYyLisqKSkpKCgoKCj/ICgvNTk9QENFRkdISUlKTE1NTUko/zooKCgqLC0tLi4uMDIzMi4tMDU5Ojg4ODo+QURGSEpLTU5PUFBRUVJTU1RUU1NTUlJSUVFRUVBQUVFSUlJSUlJSUlJSUlJSUlNUVFRUVFRUVFRUVFRUVFRUVVVWVldYWVlaW1xcXV5fYGFiY2VmZ2doaGhoaWpsbW9wcnN0dnd5enx9foCBgoKCg4SEhYWGh4iJiouNjpCRk5SWl5iYmJeVko+MiYaDgX13cWtlXlhRS0U+OTQwLCopKSgoKCgoKCj/HSgoMjg7P0JFSEpLTE1OT09QUVJSUSj/OygoKCgqKysrLC4wMTAuMDY6PDw8PDw8PkBCREZISUtMTU5PT1BQUVFSUlJSUVFRUVBQUFBQUFBQUVFSUlJSUlJSUlJSUlNTVFRUVFRUVFRUVFRUVFRUVFVVVlZXV1hZWlpbW1xdXl9gYWJkZWZmZ2dnZ2hpa21vcHJzdHZ3eXp8fX6AgYKCg4OEhYaHiImKi4yOkJGTlZeYmpucnZ2bmJWRjoqIhoSBfHZwaWJbVE5HQTw2Mi0qKSkpKSkpKCgo/xwoLDQ5PUFFSEpNTk9QUVJTVFRVVlZXUSj/PSgoKCgoKCouLy8wNTo7PDw8PDw8PD5BQ0RGR0lKTExNTk5OT09QUFBQUFBQUFBQUFBQUFBQUFFRUVFSUlJSUlJSUlNTVFRUVFRUVFRUVFRUVFRUVFVVVlZWV1dYWVlaW1tcXV5gYWJjZGVlZmZmZ2hpa21ucHJzdXZ4eXt8fX6AgYKCg4SFhoeIiYuMjY+RkpSWmJqcnZ6goaCem5eTj4yJh4WCfnlzbWZfV1BJQz04My4rKikpKSkoKCgo/xsoLzU6PkNHSk1PUVNUVVVWV1hYWVpaW1oo/0MoLC4wMzg6Ozs7Ozs7Ojs9P0FCREVHSEpLS0xMTU1OTk5PT09PT09PT09PT09PUFBQUFBRUVFSUlJSUlJSU1RUVFRUVFRUVFRUVFRUVFRVVlZWVldXWFhZWVpbXF1eX2BhYmNkZGVlZmZoaWttbnBydHV3eHp7fH1/gIGCg4SFhoeIiYuMjo+Rk5WWmJqcnqCho6Sjop6ZlJCMiIaDgHx4c25nYFhRSkQ+ODMuKyopKSgoKCgo/xooKDE3Oz9ESExPUlRWV1hZWVpbXFxdXl5fXij/QygoKi8yNDY2Nzc3NjY2OTs9P0BCQ0VGSElJSktLTExMTU1NTk5OTk5OTk5OTk9PUFBQUFBQUFFSUlJSUlJTVFRUVFRUVFRUVFRUVFRUVFVWVlZWVldXWFhZWVpbXV5fYGFiY2NkZGVmZ2hqa21vcHJ0dnd5ent9fn+AgYKDhYaHiImLjI6PkZOVl5manJ6goqOlpqakoJuVj4uHhIF9eXVxa2ZfWFFKRD44My4rKSgoKCj/HSgyODxARElNUVRXWVpbXFxdXl5fYGFhYmNjXCj/RCgqKywtLS0tLS0tLzY5Oz0+QEFDREVHR0hJSUpKS0tMTExMTExNTU1NTk5OTk9PUFBQUFBQUVJSUlJSU1RUVFRUVFRUVFRUVFRUVFVVVlZWVlZWV1dYWVlaW1xeX2BhYmNjY2RlZ2hpamxub3FzdHZ4eXp8fX6AgYKDhIWGiImKjI2PkJKUlpianJ6goqOlpqenpaCalI+KhoJ+enVxbGdiXFZPSUM9NzEtKigoKP8eKDA3PEBFSk5TV1pcXV5fYGBhYWJjY2RkZWZnZSj/RCgoKSkpKSkpKSkpLDQ4OTs8Pj9BQkNERUZHR0hJSUpKS0tLS0tLTExMTU1OTk5OT09PUFBQUFFSUlJTU1RUVFRUVFVVVVVVVVVVVVVWVlZWVlZWV1dYWVlaW1xdX2BhYmNjZGVmaGlrbG1vcHJzdXd5ent8fn+AgYKEhYaHiImLjI6PkZOVl5mbnJ6goqSlpqenpJ+Zk42JhIB7d3JtaGNeWFNNR0E6NC8rKCj/HygxODxBRktPVFhcXmBhYmNjZGRlZmZmZ2hoaWppYij/QygoKioqKysrKysrLTM2ODk7PD0/QEFCQ0RFRUZHR0hJSUpKSkpKS0tMTE1NTU5OTk5OT09QUFFRUlJTVFRUVFRUVVVWVlZWVlZWVlZWVlZWVlZXV1dYWVlaW1xdX2BhYmNkZWZoaWtsbW9wcnN0dnh5e3x9f4CBgoOEhYaHiYqLjY6QkZOVl5mbnJ6goaOkpaalop2WkYuGgn14c29pZF9aVU9KQz02MSwoKP8fKDE4PUJGS1BVWV1gY2RlZmZnZ2doaGlpamprbGxtayj/QygqLC0uLi4uLi4uLzI1Njg5Ojw9Pj9AQUJDRERFRkdISEhISUlJSkpLTExMTU1OTk5OTk9PUFBRUlJTVFRUVFVVVVZWVlZWVlZWVlZWVldXV1dXWFhZWVpbXF1eX2BhYmRlZmhpa2xub3Byc3V2eHl6fH1+gICBgoOEhYeIiYuMjY+QkZOVl5iam52foKGjpKSkoJqUjomEf3p1cGtmYFtWUEtFPjgyLSgo/x8oMTk+QkdMUVZbX2JlZ2hoaWlqamtra2xsbW1ubm9vb2Yo/0IoKi0uLy8vLy8vMDAyMzU2Nzk6Ozw+Pj9AQUJCQ0RFRkdHR0hISUlKSktLS0xMTE1NTU5OTk9QUVFSU1RUVFVVVlZWV1dXV1dXV1dXV1dXV1dXWFhZWlpbW1xdX2BhYmNlZmhpa21ub3FydHV3eHl7fH1+f4CBgoOEhYaHiImLjI2OkJGSlJWXmJqbnZ6foKGioZ2XkIuGgXx3cm1oYlxWUUtGPzkzLigo/x8oMDk+Q0hNUldbYGRnaWprbGxsbW1tbm5ub29vcHFxcXFuKP9CKCstLi8vLzAwMDAxMTIzNTY3ODk6PDw+Pz9AQUFCREVFRkZHSEhISUlKSkpLS0tMTExNTU5PUFBRUlNUVFVVVlZXV1dXV1hYWFhYWFhYWFhYWVlZWltbXFxdX2BiY2RlZ2hqa21ucHFzdHZ3eHp7fH5/f4CBgoOEhIWGh4iJiouMjo+QkZKUlZaXmZqbnJ2enp2Zk42Hgn14c29qZV9YUUtFPzkzLSko/yAoOD5DSE5TWFxhZWlrbW5ub29vb29wcHBxcXFxcnJzc3NyaSj/QCgoKy0uLy8wMDAwMTExMTIzNDY3ODk6Ozw9Pj4/QEFCQ0RFRkZHR0dISElJSUpKSktLTExMTU5PUFFSU1RUVVZWV1dYWFhZWVlZWVlZWVlZWlpaWlpbXFxdXl9hYmNkZmhpa2xtbnByc3V2eHl6fH1+f4CAgYKCg4SFhYaHiImKi4yNjo+PkJGSk5SWl5eYmZqamJSOiIN+eXVwbGdiW1NLRD44Mi0oKCj/Hyg0PUJITVNYXWFmam1vcHBxcXFycnJycnJzc3Nzc3R0dHR0cCj/QCgqLC0uLy8vLzAwMDAwMDEyMzQ1Njc4OTo7PD09PkBBQkNEREVGRkZHR0dISEhJSUpKSktMTU5PUFFSU1RVVlZXWFhZWVpaWlpaWlpaWlpaW1tbW1xcXV5fYGFjZGVnaGprbW5vcXJ0dnd4eXt8fn9/gIGBgoKDhISFhYaHiIiJioqLjI2Njo+PkJGSkpOUlJWUko6Jg355dXFsaGNdVk1FPTYwKigo/yAoMTtBR01TWFxhZmpucXJyc3NzdHR0dHR0dHR0dHV1dXV2dnVyKP9AKCosLC0tLS0uLi4uLi8vMDEyMzQ1Njc4ODk6Ozw9PkBBQkJDRERFRUVGRkZGR0dISElJSktMTU9QUVJTVFVWV1hZWlpaW1tbW1tbW1tbW1tcXFxdXV5fYGFiY2RmZ2lrbG1vcHFzdXd4eXp8fX5/gIGBgoKDg4SEhIWFhYaHh4iIiYmKiouLjIyMjY2Ojo+Pj4+NiIN+eXVxbGhjXFVNRTwzKCgo/yIoOkFGS1FXW2Blam5yc3R1dXV2dnZ2dnZ2dnZ2dnZ2dnZ3d3Z0aij/NSgoKCgoKCgoKCgoKissLCwtLS0tLS0tLS4vMDEyMzQ1NTY3ODk5Ojs9PkBAQUJDQ0NDRERERERFRUZHR0hJSkxNTlBRUlNVVldYWVpbW1xcXF1dXV1dXV1dXV1dXl9fYGFiY2RlZmhqa21ub3FydHZ3eXp7fH5/gIGBgoODg4SEhISFhYWFhYaGhoaGhoeHiIiIiIiIiIiJiYmJiIaCfXhzb2tnYVpTTEQ8MSj/JSg/RUpPVVpfY2hucnR2dnd3d3h4eHh4eHh4eHd3d3d3eHh3dnVxKP86KCgpKSkqKisrLCwsLCwsLCwsLS4vLzAxMjIzNDU2Njc4OTo8PT4/QEFBQkJCQkJCQkJDRERFRkdISktNTlBRUlRVVlhZWltcXF1dXl5eXl9fX19fX19fYGBhYmNkZWZnaWtsbm9wcXN1dnh6e3x9f4CBgoKDg4SEhISEhISEhISEhISEhISEhISEhISEhISEg4ODg4KCgX97dnJtaWRfWFFJQjowKP8lKDpESk5TWF1iZmxxdXd4eHh5eXl5eXl5eXl5eXl4eHh4eHh4d3ZyKP86KCkqKioqKiorKywsLCwsLCwsLC0uLi8wMDEyMzQ0NTY2ODk7PD0+P0BAQEBAQEA/P0BBQkNERUZISUtMTlBRU1RWV1laW11dXl9fYGBgYGFhYWFhYWFiYmNjZGVmZ2hqa21vcHFydHZ3eXt8fn+AgYKDhISEhYWFhYWFhISEg4ODg4KCgoGBgICAgICAf39+fn19fHt6eXdzb2tmYVtVTkdAOTAo/yUoOEJITVFWW2Blam9zd3l5enp6enp6enp6enp6enp6enl5eXh4d3ZzKP86KCkqKSkoKCgqKyssLCwsLCwsKywtLi4vLzAxMjIzNDU2Nzg6Ozw9Pj4/Pz4+Pj09PT4/QEFCREVHSEpMTlBRU1VWWFpbXV5fYGBhYWJiYmNjY2NjY2NkZGVmZ2hpamtsbnBxc3R1d3h6e31/gIGCg4SFhYaGhoaGhYWEhIODgoKBgYCAf359fX19fHx7e3p5eHd2dXRzcW9rZ2NdWFJLRT43MSj/JCgoN0BFS09UWF1jaG1xdnl6ent7e3t7e3t7e3t7fHx8e3t6enp5eXh3dCj/OigoKCgoKP8BKCgpKisrLCwsKyoqKiwtLS4uLzAxMTIzNDU2ODk6Ozw9PT09PTw8Ozs8PT4/QEFCREZISkxOUFJTVVdZW1xeX2BhYmNjZGRkZWVlZWVmZmZnaGhpamxtbm9wcnR2d3l6e3x+gIGCg4SFhoeHh4eHh4aFhYSDg4KBgIB/fn18e3p6eXl4d3d2dXRzcXBubWtpZmJeWVROSUI8NjEsKP8jKC42PEJHTFBVWmBma3B0d3p7fHx8fHx8fHx8fHx8fHx8fHx7e3p6enl3dmwo/zkoKCj/BSgoKSoqKysrKyoqKisrKywtLi8vMDEzNDU2Nzg5Ojs7Ozs7Ozo6Ojo7Ozw9P0BBQ0VHSUtNT1FTVVhaXF1fYWJjZGVlZmdnZ2hoaGhoaWlqamtsbW5vcHFzdXZ4ent9fn+BgoSEhYaHiIiIiIiIh4aFhISDgoGAf358e3p5eHd2dnVzc3Jxb25ta2lnZWNgXVlVUEtGQDo1MCwoKP8jMTQ4PUNITFFWXGNpb3N2eXt8fHx8fHx8fHx8fHx8fH19fXx8e3t6enl4d3Io/0IoKCkqKioqKioqKSkoKSosLi4vMDEyMzQ2Nzc4OTk6OTk5OTk4ODk6Ojs8PT9AQkRGSEtNT1FUVlhaXF9gYmRlZmdoaGlpampqa2trbGxtbW5vcHFyc3R2d3l7fH6AgYKDhYaHiIiJiYqJiYmIh4aFhIOCgH9+fXt6eHd2dXRzcnBvbmxraWhmZWNgXltYVVFNSEM+OTMuKigo/yQyNDc8QkdMUVddZGxydXd5e3x8fHx8fHx9fX19fX19fX59fXx8fHt6enl3cyj/QygoKSoqKioqKikoKCgpKy0tLi8wMTI0NTY2Nzg4ODg4Nzc3Nzc4OTk6Ozw+P0FDRUhKTU9RVFZZW15gYmRlZ2hpamtrbGxtbW5ubm9vcHBxcnNzdXZ3eHp7fX+BgoSFhoeIiYqKi4uLi4qJiIeGhYOCgH99fHp5d3V0c3Fwb21samlnZmRiYF5cWVdUUU1JRUA8NzIrKCgo/yUxMjY7QEZLUVddZWxydnd5enx8fHx9fX19fn5+fn5+fn5+fX18fHt7enl4dCj/RCgoKSoqKiopKSkpKSorLC0uLi8wMjM0NTU2Njc3NzY2NTU1Njc4OTk6Oz0/QENFR0pMT1FUV1lcX2FjZWdpamttbW5vb3BwcXFxcnJyc3R0dXZ3eXp7fX6AgYOFh4iJiouLi4yMjIyLiomIh4WEgoB/fXt5eHZ0cnFvbmxqaWhmZGJgXlxaWFVTUE1KRkI+OjYvKCj/KC8xNDg+REpQVl1kbHJ1d3h6e3x8fX1+fn5+fn5+fn5+fn5+fX18fHt6enh1KP9FKCgoKSkpKSkqKSkqKyssLS4vMDEyMzQ0NTU1NTU1NDMzNDU2Nzg5OTs8PkBCRUdJTE9SVFdaXWBiZWdpamxub3BxcnJzc3R0dHV1dXZ3d3h5enx9foCBgoSGh4mKi4yMjY2NjY2NjIqJh4aEgoB+fHt5dnRycG9tbGpoZmRjYV9dW1lXVFJPTEpHREA8ODUwKP8qKCwxNjxCSU9WXGNrcHR2eHl7fHx9fn5+fn5+fn5+fn5+fn5+fX18fHt6eXYo/0YoKCgpKSkpKSkpKiorKywtLi8wMTIzMzM0NDQzMzIyMzM0NTY3ODk6PD0/QURGSUxPUlRXWl1gY2ZoamxucHFyc3R1dnZ2d3d3eHh5eXp7fH1+gIGDhIWHiIqLjI2Ojo6Ojo6NjYuKiIaFg4B+fHp3dXNxb21raWhmZGJgXlxaWFZUUU9MSUdEQT47NzQxLCj/KygvNDlARk1UW2Jpb3J1d3l6e3x8fX5+fn5+fn5+fn5+fn5+fn19fHx7enco/0goKCkpKSkoKCkqKisrLC0uLzAxMTIyMjIyMjExMTIzNDU2Nzg4Ojs9P0FERklMT1FUWFteYWRnaWxucHJzdHZ3eHh5eXp6ent7fHx9fn+AgYKEhoaHiYuMjY6Pj4+Qj4+OjYyLiYeFg4B+e3l2dHJvbWtpZ2VjYWBeXFpYVlNRTkxJR0RBPzw6NzMwLSgo/ysoKjE3PURLUllgZ2xwc3Z4ent8fH1+fn5+fn5+fn5+fn5+fn5+fn18fHt5byj/SCgoKSkoKCgpKSkqKissLS4vMDAxMTExMTEwMDAxMjM0NTY3ODk7PT9BQ0ZJS05RVFhbXmJlaGttcHJ0dXd4eXp7e3x8fX1+fn5/gICCg4SFhoiJiouMjY6PkJCRkJCPjo2LiYeFg4B9e3h1c3Bua2lnZWNhX11bWVdVU1FPTEpHREI/PTs4NTMwLSoo/y0oLDQ6QUhPV15kam5ydHd5ent8fH1+fn5+fn5+fn5+fn5+fn5+fn18fHt2KP9IKCgpKCgoKCkpKCkpKissLS4vLzAwMDAwLy8vMDExMjQ1Njc4OTo8PkBDRUhLTlFUWFtfYmZpbG9xdHZ3eXt8fX1+f39/gICAgYKCg4SFhoeIiYuMjY6PkJCRkZGQkI+Ni4qHhYKAfXp3dHJvbGpnZWNhX11bWVdVU1BOTEpHRUJAPTs5NzQxLy0rKCj/LigxNz5FTFRcYmhscHN2eHl7fHx9fn5+fn5+fn5+fn5+fn5+fn59fXx7eCj/SCgoKCgoKCgoKCgpKSkqKywtLi4vLy8vLy8vLzAxMTIzNDU2Nzg6Oz5AQkVHSk5RVFhbX2JmaW1wcnV3eXt8fX+AgIGBgoKCg4OEhIWGh4iJiouMjY6QkJGRkZGRkI+OjImHhYJ/fHl2c3Bta2hmY2FfXVpYVlRSUE5MSkhFQ0A+PDk3NTMxLiwqKCgo/y4oKzQ7QklRWWBmam5ydXd5ent8fH1+fn5+fn5+fn5+fn5+fn5+fn19fHko/0QoKCgoKCgoKCgoKCgoKCgpKSkqKywtLS0uLi8vLy8wMDExMjM0NTY3ODk7PT9CREdKTVBUV1tfYmZqbXBzdnl7fH5/gIGCg4OEhIWFhYaGh4iJiouMjY6Pj5CRkZGRkJCPjoyKh4SCf3x5dXJvbGlmZGFfXFpYVlRSUE5MSkhFQ0E/PDo4NTMxLy0sKigo/zEoLzg/Rk5WXWNobHBzdnh5ent8fX5+fn5+fn5+fn5+fn5+fn5+fn59eyj/RygoKCgoKCgoKCgoKCgoKCkrLCwtLS0uLi8vMDAxMTEyMzQ1NTY3OTo8P0FERklNUFNXW19iZmptcXR3eXx+f4GCg4SEhYWGhoaHh4iJioqLjI2Oj4+QkZGRkZCPjo2LiYeEgX57eHRxbmpnZWJfXFpYVlRSUE1LSUdFQ0E/PTs4NjQyMC4tKykoKP8zKDQ8Q0tUW2Fma29ydHZ4eXt8fH1+fn5+fn5+fn5+fn5/f39/f39+fXQo/0YoKCgoKCgoKCgoKCgoKCkpKissLS0tLi8vMDAxMTEyMzM0NTU2Nzg6PD5AQ0ZJTE9TVlpeYmZqbXF0d3p9f4CCg4SFhYaGh4eIiIiJioqLjI2Njo+QkJCRkJCPjoyLiIaDgH16dnNwbGlmY2BdWlhVU1FPTUtJR0VDQT89Ozk3NTMxLy4sKykoKP80KC85QUlRWV9kaW1wc3V3eXp7fH1+fn5+fn5+fn5+f39/gICAgIB/f3so/0UoKCgoKCgpKSkpKSkoKCkpKSorLC0tLi8vMDExMjIyMzM0NDU1Njc4Ojs+QEJFSEtPUlZaXmJmam1xdHd6fX+BgoSFhoaHh4eIiImJioqLi4yNjo6Pj4+Pj4+OjYyKh4WCf3x4dXJua2dkYV5bWFVTUE5MS0lHRUNBPz07OTc1MzEwLi0rKikoKP82KDU/R09WXWJna29ydHZ4eXt8fH1+fn5+fn5+f39/gICAgICBgYGAfSj/RSgoKCgpKSkqKioqKSkpKSkqKywtLi4vMDAxMTIzMzM0NDU1NTY3Nzg5Oz0/QkRHS05RVVldYWVpbXB0d3p8f4GChIWGhoeHh4iJiYmKiouLjI2Njo6Ojo6NjYyKiIaEgX56d3NwbGlmYl9bWVZTUU5MSkhGRUNBPz07OTc2NDEwLiwrKikoKCj/OCg9RU1UWmBlaW1xc3V3eXp7fH19fn5+fn5/f4CAgICBgYGCgoKCgCj/RSgoKCkpKioqKioqKiopKSkqLC0uLy8wMTIyMzM0NDU1NTU1NjY3Nzg5Ozw/QUNGSk1QVFhcYGRobG9zdnl8foCCg4SFhoaHh4iIiImJioqLi4yMjY2NjIyLioiGhIJ/fHl1cm5rZ2RgXVlWU1FOTElHRkRCQT89Ozk4NjQyMC4tKyopKCgoKP85KDhES1JYXmJnbG9ydHZ4eXt8fH1+fn5+f4CAgICBgYKCgoODhISDeSj/RSgoKCkqKioqKioqKioqKistLi8wMTIzMzQ0NTU2NjY2Njc3Nzc3ODk6PD5AQ0ZJTE9TV1peYmZqbnF1eHt9f4CCg4SFhYaGh4eIiIiIiYmKiouLi4qKiYiGhYKAfXt3dHBsaWVhXlpXVFFOTElHRUNBQD49Ozk4NjQyMS8tLCsqKSgo/z0oQUpQVlthZWptcHN1dnh6e3x9fX5+f3+AgICBgYKCg4SEhYWGhoIo/0YoKCgpKioqKioqKiorLC0vMDEyMzQ1NTY2Nzc3Nzc3Nzc3Nzc3ODk6Oz0/QkRHS05RVVldYWVpbHBzdnl7fX+AgoODhISFhYWGhoaHh4iIiIiIiIeHhYSCgH57eHVybmpmY19cWFVST0xJR0VDQT89PDo5NzY0MjAvLi0rKiopKCj/Pig+SE5UWl9jaGtucXN1d3l6e3x9fn5/gICBgYKCg4SEhYaHh4iIhSj/RygoKSoqKyoqKiorLC4vMTIzNDU2Nzc4ODk5OTk5ODg4ODc3ODg5OTs8PkBDRkpNUFRXW19jZ2pucXR3eXt9fn+AgYGCgoODg4SEhIWFhYWFhYSEg4F/fXt4dXJvbGhkYV1aVlNPTEpHREJAPz07Ojg3NjQzMS8tLCsrKioqKSj/Pyg6Rk1SWF1hZmptb3J0dnh5e3x9fn5/gIGBgoKDhIWGh4iJioqLiSj/RygoKSkqKysqKyssLS8yMzQ1Njc4OTk6Ozs7Ozo6Ojk5OTg4ODg5OTo7PT9CRUhLTlJVWV1hZWhrbnF0dnh6e3x9fn9/f4CAgYGBgYKCgoKCgYB/fnx6eHVzcG1pZmJfW1dUUU5KR0VCQD48Ozk4NzU0MjEwLi0rKioqKiopKCj/QChDS1FWW2BkaGttcHJ1d3h6e3x9fn+AgYKDg4SFh4iJi4uMjY2Ngyj/RigoKCkqKysrKywtLzEzNTY4OTo7Ozw8PT09PTw7Ozo6OTk5ODg4OTk6PD9BREZJTE9TV1tfYmVoa25xc3V3eHl6e3t8fHx9fX5+fn5+fn59fXx7eXd1cnBtamdjYFxZVVJOS0hFQ0A+PDo5NzY1NDIxLy4tLCoqKSkpKiopKCj/QCg9SU9UWV5iZmlsbnF0dnd5e3x9fn+AgYODhIaHiYqMjY6PkJCQjSj/RigoKCkpKissLS4wMjQ1Nzk6Ozw9Pj4/Pz8/Pj09PDs6OTk5ODc4ODk6Oz1AQkRHSk1RVFhcX2JlaGttcHFzdHV2d3d4eXl5eXp6enp6enl5eHd1c3FvbGpnZGFdWlZTUExJRkNBPjw6ODc2NTMyMTAuLSwrKSkpKSkpKSkpKCj/QShITlNXXGBkZ2ptcHN1d3h6fH1+f4GCg4WGh4mLjY6PkJGSk5SThyj/RSgoKCgpKiwtLzEzNTc4Ojs9Pj9AQUFBQUFAQD8+PTw7Ojk4ODc3ODg5Ojw+QEJFSEtOUlVYXF9iZWdqa21vcHFycnN0dXV1dXZ2dnZ1dXRzcnFvbmxpZmRhXltXVFBNSkdEQT89Ojk3NTQzMjAvLi0sKysqKSgpKSkpKSkpKSgo/0AoRkxRVVpeYmVobG9ydHZ3eXt9foCBg4SGh4mLjY+QkZKUlZaWlpEo/0QoKCgpKSkrLTAyNDY4Ojw9Pj9BQkNDQ0NDQ0JBQD8+PDs6OTg3Nzc3Nzg5Ojw+QEJFSExPUlVYW15hY2VnaWtsbW1ub3BwcHBxcXFxcXBwb25ta2poZmNhXltYVVJOS0hFQj89Ozk3NTQzMTAwLi0sKyoqKyopKCkpKSkpKSkpKCj/QChESk9TWFxgY2dqbXBzdXZ4enx+gIKDhYeJi42PkJKTlZeYmZmYlCj/QygoKioqKiwuMDM1Nzk7PT9AQUJDRUVGRkVFRENCQUA+PTw6OTg3Nzc3Nzc4OTo8PkBDRklMT1JVWFpdX2FjZGZnaGlqamtra2xsbGxsbGtqaWhnZWRiYF5bWFVST0xJRUNAPjs5NzU0MjIwLy4uLSwrKSkqKiopKCgoKSkpKSkpKCj/FSgoKCgo/yYoQklNUVVZXWFlaGtucXN2eHp8foCChIaIio2PkJKUlpeZmpuamZeLKP9BKCgrLCwsLS8yNDY4Oz0/QEJDQ0RFR0dHR0dGRURDQkA/PTw6OTc3NjY2NTY2Nzk6PD5BQ0ZJTE5RVFZZW11eYGFiY2RlZmZmZmdnZ2dmZmZlZGNhYF5cWldVUk9MSUdEQT48Ojg2NDMxMC8uLS0sKysqKSkpKiopKSgoKSkpKSkpKCj/FCgoKSkpKCgoKP8jKEFHS09TV1tfYmZpbG9ydHd5fH6AgoWHiYyOkJKUlpiZmpubm5qZlYgo/0AoKSwtLi8xMzU4Oj0/QUNERUZGR0dISEhJSEdGRUNCQD89Ozo4NzY1NTU0NTU2Nzg6PD9BQ0ZJS05QUlVXWFpbXF1eX2BhYWFhYmJiYWFhYF9eXVtaWFZUUU9MSkdEQj89Ojg3NTQyMC8uLi0sKysqKiopKSkpKiopKCgoKSkpKSkoKP8RKCgoKCorKysqKSkoKP8iKEBFSU1RVVhcYGRna21wc3Z5e36Ag4WIio2PkZOVl5mam5ucm5qamJQo/0AoKS0vMDI0Nzo8PkFDRUdISEhJSUlJSUlJSUhGRUNCQD49Ozk4NjU1NDMzMzQ1Njc4Ojw+QENFSEpMT1FSVFZXWFlZWltcXFxcXV1cXFxbW1pZV1ZUUlBOTEpHRUI/PTs5NzUzMjEwLy4tLCsqKikqKioqKSgpKSkpKSgoKCkpKSkoKP8NKCgoKCgpKSorKywrKysqKSj/ISg2P0NHSk5SVlpeYmVpbG9ydXh7fYCChYiKjY+Rk5WXmZqbnJycm5uamI0o/z4oKCouMTM2ODs+QENFR0lLS0xLS0pKSkpKSUhHRkRDQUA+PDo5NzY1NDMyMjIzMzQ1Njg6PD5AQkRHSUtNTlBRU1RUVVZXV1dXWFdXV1dXVlVUU1JQTk1LSEZEQkA+Ozk3NTQyMTAvLi4tLCsqKSkpKSoqKikpKSkpKSkpKSkpKSoqKigo/wooKCgpKSkqKysrLCwsLCwrKyko/yEoOD1BREhMT1NYXF9jZmptcXR3en1/goWHio2PkZSWmJmbnJydnZ2cm5qYjCj/LSj/DygrLjE1ODs9QENFR0pMTU5PT05NTExLS0pJSEdGREJBPz07OTg2NTMzMjExMTIyMzQ1Njg6Oz0/QUNFR0lKTE1PT1BRUlJSUlNTU1NSUlFRUE9NTEtJSEZEQj89PDo4NjQzMTAvLi4uLy8tKyopKSgpKSoqKywsLCwsKykpKioqKisrKigoKP8DKCgoKCgoKCkqKysrKywsLCwtLCwsKyko/yEoMzs/QkVJTVFVWV1hZGhsb3J1eXx+gYSHio2PkpSWmJqcnZ6enp6dnZybmIso/ywoKP8MKCgsMTQ3Oj1AQkVISkxOUFFSU1JRT05NTEtKSUhHRURCQD48Ojg3NTQyMTExMDExMTEyMzQ2Nzk7PT5AQkRFRkhJSktMTU1OTk5OTk5OTU1NTEtKSEdGRENBPz07Ojg3NTQyMC8uLi0uMDMzLispKSkpKCkqLC8yMzQ0My8rKioqKisrKysqKSgoKCgoKSgoKCgpKissLCwsLCwsLS0tLCwrKigo/yEoODxAQ0ZKTlNWWl5iZmptcXR3e36BhIeKjZCSlZeZm5yen5+fn5+enZyal4ko/ywo/wsoLDA0Nzo9QEJFSEpNT1FTVFVVVVRSUU9OTUxLSUhGRUNBPz07OTc2NDMxMDAwMDAwMDAxMjM0NTc4Ojw9P0BBQ0RFRkdISElJSUlKSklJSUhIR0ZFRENBQD49Ozk4NjUzMjEwLy4tLCwuMjg6NC0qKSkpKSotMjU2Nzc3NC4qKioqKissLCwrKiopKSoqKyopKSgpKiwtLCwsLS0tLSwsLCwrKiko/yEoMzo9QURITFBUWFxgZGhrb3J2eX2Ag4eKjZCTlZianJ6foKGhoaCfnpyamJOGKP8rKCj/CSgvNTg6PUBDRUhLTVBSVFZXWFhYV1ZUUlBPTkxLSUhGREJAPjw6ODY1MzIwLy8vLy8vLy8wMDEyNDU2ODk6PD0+QEFBQkNEREVFRUVGRUVFRUREQ0JBQD89PDo5NzY1MzIxMC8uLS0sKystMTg7OTQuKikpKSowNTc3Nzc3NCwpKioqKissLCwsKyoqKysrLCwrKikpKiwtLS0tLS0tLCwsLCsrKigo/yIoNzs/QkVJTVFVWV5iZWltcXR4fICDh4qOkZSWmZudn6ChoaGhoJ+dm5mXlJCCKP8rKP8FKP8CKDM4Oz5BQ0ZJTE5RU1VXWFpaWlpZWFZUUlFQTkxLSUhGQ0E/PTs5NzUzMjAvLy4uLi4uLi8vLzAxMjM0NTc4OTo8PT0+Pz9AQEFBQkJCQkFBQUA/Pz49PDs6OTc2NDMyMTAvLi0tLCsrKysrLS8yNTc0LiopKSouNDc3Nzc2MispKioqKissLS0tLCsrLCwsLC0tLCopKywtLS0tLS0sLCwrKysqKCj/Iyg0OTxAQ0dLT1NXW19jZ2tvc3d7f4OHio6RlJeanJ6foaGhoaCfnpyamJWTkIyBKCj/KSgoKCgoKC8oKDc9QEJFR0pMT1JUVlhaW11dXV1bWlhXVVNRUE5MS0lHRUNBPz06ODU0MjAvLy4tLS0tLS0uLi4vMDExMjM1Njc4OTo6Ozw8PT0+Pj4+Pj4+PT08PDs6OTg3NjU0MzIxMC8uLS0sKysrKioqKSkpKi4zNDArKSkpKzI2Nzc2My4qKSoqKiorLC0tLSwrKywtLS0tLi0sKywuLi4uLS0tLCwrKiopKCj/JCgwNzo9QUVJTVFVWV1hZWlucnZ6f4OGio6RlJeZm52en6Cgn5+dnJqYlpSRj4yJhHsoKP8mKCwyNDY4OTs9P0JFR0lMTlFTVlhaXF1fYGBgYF5dW1lXVVNRUE5MSklHREJAPjw5NjQyMS8vLi0sLCwsLC0tLS0uLi8wMTIzNDU1Njc4OTk6Ojo7Ozs7Ozs7Ojo5ODg3NjY1NDMyMTAvLy4tLCsrKyoqKSkpKCgoKCosLSwqKSkpKi41Nzc1LyspKSoqKiorLC0tLi0sLCwuLi4uLy8vMDEyMzIxLy4uLSwrKCgoKP8mKDU5PEBESExQU1dbX2NnbHB1eX2BhYmMj5KVl5mbnJ2enp2cm5mYlpSSkI2LiYeEgHUo/yUoNjo8PkBCQ0VISkxOUFNVV1pcXl9hYmNkZGNiYF5cWVdVU1FPTUxKSEZEQT89Ozg1MzEwLy4tLCsrKywsLCwsLS0tLi8vMDEyMzM0NTY2Nzc4ODg4ODg4ODg3NzY2NTQ0MzIxMDAvLi0tLCwrKyoqKSkoKCgoKCgoKCkpKSkpKiorLTQ2NTItKikpKisqKissLS0uLi0sLS4wMDAxMzU2Nzc4NzMxLy4tKygo/ykoMzg7P0NGSk5RVVldYWVqbnN3e3+Dh4uNkJOVl5mam5ubm5qZl5WUkpCOjIqIhoSCf3Qo/yMoOT9CREZISkxOUFJUVlhaXF5gYmNkZWZmZmZmZGJfXFlXVVNRT01LSUdFQ0E/PDo3NTIwLy4tLCwrKysrKysrKywsLS0uLy8wMTEyMjM0NDU1NTU2NjY2NTU1NTQ0MzMyMTEwLy8uLi0sLCsrKyoqKSkoKCgoKCgoKCgoKCgpKSosLzAzMzEuKyopKSorKiorLC0uLi8vLi8wMjQ1Nzo7PDw8Ozo1MS8tKSgo/yooMzg7PkFFSExPU1dbXmNnbHB1eX2BhYmMjpGTlZeYmJmZmJiWlZOSkY+Ni4mHhYSCgH1yKP8hKD5FSEpMTlBSVFZYWlxdX2FjZWZnZ2dnaGhoaGdlYl9cWVZUUlBOTEpIRkRCQD47OTY0MS8uLSwrKysrKysrKysrKywsLS0uLi8vMDAxMTIyMzMzMzQ0NDQzMzMzMjIxMTAwLy4uLS0sLCsrKyoqKSkoKCgoKCgoKCgoKCgoKSkqKy4yNDEuLSwrKyoqKywsLC0uLi8wMTIzNTY5Oz0/QEFAPz4+OzQuLCoo/ywoNDk7PkFDRkpNUVRYXGBlaW5yd3t/g4aJjI6RkpSVlpaWlpWUkpGQj42LioiGhYOCgX98cSj/HyhFTE9RU1VXWVtdXmBiY2VmaGlqa2tqamlpaGhoZ2RiXltYVVNRT01LSUdFQ0E/PTo4NTMwLi0sLCsrKyoqKioqKisrKyssLC0tLi4vLy8wMDExMTIyMjIyMjExMTEwMC8vLy4uLS0sLCsrKyoqKikpKCgoKCgoKCgpKiopKSoqKywtMDU1Mi8uLi4uLi4vLzAwMTMzNDY3OTs9P0FCREVFREJAPz46MCgoKCj/LCg0Ojs9P0FER0tOUlZaXmJna3B0eHyAg4aJjI6QkZOUlJSTk5KQj46Ni4qIh4aEg4KBf357cigoKP8CKCj/DCj/BSgo/wMoS1JWWFtcXmBiZGVmaGlrbG1ub29vbmxramloZ2dlY2BdWldUUlBOS0lHRUNBPz07OTc0Mi8tLCwrKysqKioqKioqKisrKyssLC0tLS4uLi8vLy8wMDAwMDAwMC8vLy8uLi4tLS0sLCsrKysqKikpKCgoKCgoKCgoKSorKysrLC0uLzAzNjY0MjIyMjIzMzQ1NTc4OTo7PT9BQ0VGSEhJSEZFQ0A+OSgo/wMo/y0oOjs7PT9BRUhMUFNXXGBkaW1xdnl9gYSHiYuNj5CRkZGRkZCPjo2LiomIhoWEg4KBgH59e3h1bigoZmQoKCgoKCgo/wQoPigo/wIoRUcoKChSWVxfYmRmZ2lqbG1ub3FycnN0dHRycG5samhnZmVjYV5bWFVTUE5MSkhGREJAPjw6ODY0MS8tLCsrKyoqKioqKioqKioqKysrKywtLS0tLS4uLi4uLy8vLy8vLi4uLi0tLS0sLCwrKysrKioqKSgoKCgoKCgoKCkpKissLS0uLzAxMjM1Nzc3NjY3Nzc4ODk6Oz0/QEFDRUdISktMTEtKSUdFQjwoKP8zKDU4ODo8PkJFSU1RVVldYmZqb3N2en6BhIeJi4yOj4+Pj4+OjYyLiomIh4aFhIOCgYB/fn18enh1cnFva2hlYl5bVCgoKChLTk5KKChNVFZYWl1gY2Zoa21vcHJzdHV2dnd4eHh4eHd1cm9samhmZGJgXlxZVlNRTkxKSEZEQkA+PDo5NzUzMS8tLCsrKioqKioqKioqKioqKisrKyssLCwtLS0tLS0tLS0tLi0tLS0tLSwsLCsrKysrKioqKikpKCgoKCgoKCgoKSkqKy0uLi8wMTI0NTY3OTk6Ojo7PDw9Pj9BQkRGR0lLTE5OT09OTUxKSUdEPSj/NigyNDY4Oz5CRkpOUlZbX2NobHB0d3t+gYSGiIqLjI2NjY2NjIuLiomIh4aFhIOCgoGAf359fHp5d3VzcW5raGVjYF1bWVhYV1dXV1hbXmBjZmhrbW9ydHZ3eXp7fHx8fX19fX18e3l2c3BsaWdlYmBeXFlWU1FPTEpIRkRCQD89Ozk3NjQyMC8tLCsrKioqKiopKSkpKSoqKioqKysrKywsLCwsLCwsLC0tLSwsLCwsLCsrKysrKyoqKiopKSgoKCgoKCgoKCgpKSorLS4vMDIzMzU2ODk6Ozw9Pj4/QEFCREVHSUtMTlBRU1JSUVBPTUxKSUMoKP83KCowMzU4Oz9DR0tQVFhcYGVpbXF1eHx/goSGiImKi4yMjIyLi4qJiYiHhoWFhIODgoGBgH9+fXt6eHZ0cnBta2hmZGNhYGBfYGBhY2Vnam1vcnR3eXt8fn+AgYKDg4OCgYB/f318enh0cGxoZWNgXVtZVlNRTkxKR0VEQkA+PTs5NzY0MjEvLi0sKysqKioqKSkoKCgoKSoqKioqKysrKysrKysrLCwsLCwsKysrKysrKysrKyoqKikpKSgoKCgoKCgoKCgoKCkqLC0uMDEyNDU2Nzk7PD0+P0BBQkNFRkhKS01PUVNUVlZWVVNSUE9OTEpHKP86KCovMjU4PEBESE1RVVleYmZqbnJ2eXx/goSGh4mKi4uLi4uLioqJiYiHhoWFhISDg4KCgYB/fn17enh2dHJwbmxqaWhnZ2dnaGpsbnBzdnh7fX+Bg4SFhoeIiYmIh4aEgoB+fXx7eHRva2djYF1bWFVTUE5LSUdFQ0E/Pjw6ODc1NDIxMC8uLSwrKyoqKiopKCgoKCgoKSoqKioqKisrKysrKysrKysrKysrKysrKysrKyoqKiopKSgoKCgoKCgoKCgoKCgpKistLjAxMzQ1Nzg6PD0/QEFCREVGSEpMTlBRU1VXWFlaWVdVVFJRUE5MRigo/zsoLC8yNjk9QUVKTlJXW19jZ2tvc3d6fX+ChIaIiYqLi4uLi4uKiomJiIeHhoaFhYSEhIOCgoGAfn17enh2dHNxcG9ubm5ub3BydHZ5e36Bg4WHiYqMjY2Ojo6NjIqHhIJ/fXx7eXZybWllYV5bWFVST01KSEZEQkA/PTs5ODY0MzIxMC8uLS0sKysqKiopKCgoKCgoKCgpKSkqKioqKioqKiorKysrKysrKysqKioqKioqKiopKSgoKCgoKCgoKCgoKCkpKistLjAxMzU2Nzk7PD5AQkNERkdJS01PUVRVV1lbXFxcW1lXVVRSUVBORyj/PSgoLTA0Nzo+QkdLT1RYXGFlaW1xdHh7foCDhYeIiYuLjIyMi4uLioqJiYiHh4eGhoaGhYWEg4KBgH99fHt5eHd2dXR0dHV2eHp8foGDhoiLjY+QkZKTk5OTkpCOi4eEgX57eXh1cm5qZmJeW1dUUU5MSUdEQkE/PTw6ODY1MzIxMC8uLSwsLCwrKyoqKikoKCgoKCgoKCgoKSkqKioqKioqKioqKioqKioqKioqKioqKioqKSkoKCgoKCgoKCgoKCgpKSorLS4wMTM1Njg6Oz0/QUJERkdJS01QUlRXWVtdXl9fXVxaWFdVVFJRTkgo/z8oKC4xNTg7P0RITVFVWl5iZmtvcnZ5fICChIaIiouMjY2NjY2Mi4uLioqJiYmIiYiIiIeHhoaEg4KBgH99fHt7enp6e3x9f4GDhoiLjZCSk5WWl5iYmJeWlZKOioaDf3x5d3RxbmpmYl9bV1RRTUpIRUNAPz08Ojk3NTMxMDAvLy4tLCsrKysrKyoqKSgoKCgoKCgoKCgoKCkpKSoqKioqKioqKioqKioqKioqKioqKSkpKSgoKCgoKCgoKCgoKSkpKissLjAxMzU3ODo8PkBBQ0VHSUtNUFJVV1pcXmBhYmFfXVtaWFZVU1JMKCj/QSgqLzM2OT1BRUpOU1dbYGRobHB0eHx/goSGiYqMjY2Ojo6Ojo2NjIyLi4uLiouLioqKiomJiIeGhYSDgYCAgICAgIGChIWIio2PkZSWmJmam5ycm5qZl5aTjomFgX56d3RxbmpmY19bV1NQTUlGQ0E+PDo5ODc2NDIwLi4tLS0tKysrKysrKyoqKikoKCgoKCgoKCgoKCgoKCkpKSkpKSoqKioqKioqKiopKSkpKSgoKCgoKCgoKCgoKCgoKSkqKissLi8xMzU2ODo8PkBCREZISk1PUlRXWlxfYWJjY2NhXlxbWVdWVFFLKP9EKC0xNDc7P0NHS1BVWV5iZmtvc3d7foGEh4mLjY6Pj5CQkI+Pj46OjY2NjY2NjY2NjYyMi4uKiYiHhoWFhISEhYWHiIqMjpCTlZeZm52en6Cfnp2bmZeUkYyHg397eHRxbWpmYl9bV1NPTEhFQj88Ojg2NjU0MzIwLiwrKywsLCsrKysrKyoqKikoKCgoKCgoKCgoKCgoKCgoKCgoKCkpKSkqKioqKiopKCgoKCgoKCgoKCgoKCgoKCgoKSkqKyssLi8xMzQ2ODo8PkBDRUdJS05RVFdZXF9hY2RkZGNhX11bWVhWVE0oKP9FKCgvMjU4PEBESU1SV1xgZGltcnZ6foGFiIqMjo+RkZGRkZGRkJCPj4+Pj4+Pj4+Pj4+Pj46NjIyLioqJiImJiYqMjY+Rk5aYmpyen6ChoqKhn5yamJWSjoqFgX15dXFuamZiXltXU09LSERBPjs4NjUzMjIyMTAvLSsrKysrKysrKysrKyoqKigoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCkpKSkpKSkpKCgoKCgoKCgoKCgoKCgoKCgpKSorKywuLzAyNDY4Ojw+QEJFR0lMT1JWWVteYWNlZWRjYmFfXVtZV1VTTCj/SCgqMDM2Oj5CRktPVFleY2dscHV5fYGFiYuOj5GSk5OTk5OTkpKRkZGRkZGRkpKSkpKSkZGQj46Ojo2NjI2Njo+QkpSWmJqcnqCgoKChoaGgnZuYlZKPi4eDf3p2cm5qZ2JeWlZSTkpHQ0A9Ojc1NDIxMC8vLy4uLCsrKysrKywsLCwrKysqKigoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCkpKissLS4vMDI0NTc5Oz1AQkRHSk1QU1daXWBiZGVmZWNiYF5dWldRKCgoKP9KKC4yNDg8QERITVJXXGFma290eHyAhYiMj5GSk5SVlZWVlJSTk5OTk5OTlJSUlJSUlJOTkpGRkZGQkJCQkZGTlJaYmZudn6ChoaCgoKCfnZuZlpOPjIiEgHx3c29rZ2NeWlZSTkpGQj88OTc1MzEwLy4tLS0tLCwrKyorKyssLCwsLCsrKiopKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCkpKissLS4vMDEzNTY4Ojw/QURHSk1RVFdbXmFjZGVlZGNhX15cWVIoKP9OKCkvMzY6PUJGS1BVWmBlaW5yd3t/hIiMj5GTlZWWlpaWlpWVlZWVlZWVlpaWlpaWlpaVlJSTk5OTk5OTlJWWl5iam5ydnp+goJ+fn56dm5mXlJCNioaBfXl0cGxoY19aVlFNSUZCPzs5NzUzMTAuLS0sLCwsKysrKyorKywsLS0tLCwrKyopKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgpKSoqKywtLS8wMTM0Njc5Oz5BREdKTVFVWFtfYWRlZGNiYV9eXFpXUCj/USgrMDQ4O0BESU5TWV5jaG1xdnp/g4aLjpKUlZaXl5eXl5eWlpaWlpeXl5eYmJiYmJiXlpaVlZWVlZSVlZaXmJmam5ydnp6enp6enZybmZeVko6Lh4N/enZxbWhkYFtXUk1JRkM/Ozg2NDMxMC4tLCsrKysrKysrKiorKywsLS0tLCwrKyoqKSkoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCkpKiorLCwtLi8xMjQ1Nzk7PUBDRkpNUVVYXF9hY2RkYmFfXlxaV1EoKP9TKC4yNjo+QkdMUVdcYmdscXV6foKFiY2Qk5WWl5eXl5eXl5eXl5eXmJiZmZmZmZmZmZiXl5eWlpWVlZWWl5iZmpubnJydnZ2dnZybmpiWk5CMiISAe3dybWllYFxYU05KRkNAPTk2NDIxMC8tLCsrKioqKioqKioqKysrLC0tLS0sLCsrKioqKSgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKSkqKiorKywtLi8wMTM0Njg6PD9DRklNUVRYW15gYmJiYV9dXFpXUSgo/1UoLDA0ODxARUpQVVthZmxwdXl9gISHi46Rk5WWl5eXl5eXl5eXl5iYmZmZmZmampqZmZiXlpaVlZSUlZaXmJmZmpubm5ycm5ubm5uamJWRjoqFgHt2cW1oZGBcWVVQTEhFQj47NzQyMC8vLi0sKyoqKSkpKSoqKioqKyssLS0tLS0sLCsrKiopKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKSkpKioqKyssLC0uLzEyNDU3OTw/QkVJTFBUV1pdX2BgX15dXFlXUCgo/1coKC4yNjo/RElOVFpfZWtwdHl8gIOGiIuOkJKTlJWVlZWVlZaWl5eYmZmZmZmZmpmYl5aVlZSTk5OTlJWWl5iZmpqampqampqam5qZlpKOioWAe3VwbGhkYFxZVVJOSkZDQD05NjMwLy4uLSwrKiopKCgoKCkpKioqKyssLC0tLS0sLCsrKioqKSgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCkqKioqKiorKyssLS0vMDEzNTY5Oz5BREhLT1NWWVxeXl5dXFtZV1AoKP9aKCsxNDg9QkdMUlheZGlvdHh8f4GEhomLjI6PkJGSkpKSk5SUlZWWl5eYl5eXl5aVlZSTkpKRkZGSk5SVl5iZmpqZmZmZmZmZmZiVko2JhH95dG9rZ2NgXFlVUk9LSERBPjs4NTIvLi0tLCsrKikoKCgoKCgoKSoqKisrLC0tLS0tLCsrKyoqKikoKCgoKCgoKCgoKCgoKCgpKiopKSgoKCgoKCgoKCgoKisrKysqKiorKywsLS4vMDI0Njg6PUBDR0pOUVVYWlxcW1taWVdQKCj/XSgvMzc7QEVKUFZcYmdtcnd7foCChIaIiYqLjI2Ojo6Pj5CRkZKTk5SUlJOTk5OSkZGQkJCPj4+QkZKUlpiZmpmZmJiXl5eWlZOQi4eCfXhzbmpmY19cWFVST0xJRUI/PTo3NDEvLSwsKysqKikoKCgoKCgoKCkqKisrLCwtLS0tLCwrKyoqKiopKCgoKCgoKCgoKCgoKCkqKysqKSgoKCgoKCgoKCgqLC0sKysrKiorKywtLS4vMTM1Nzk8P0JFSUxPU1ZZWlpZWFdWVE0o/18oLTE1OT5DSE5UWV9la3B1en1/gYOEhYaGh4iJiYmKiouLjI2Ojo+Pj4+Pj4+Pjo6NjY2NjY2Njo+QkpWXmZmYl5eWlpWUk5CNiYR/enZybWllYl5bWFVST0xJRkNAPTs4NjMxLi0rKysrKiopKCgoKCgoKCgoKSoqKyssLS0tLSwsKysqKioqKSgoKCgoKCgoKCgoKSorLCwsKyooKCgoKCgoKSssLjAwLSsrKioqKyssLS4vMDI0Njg7PkFER0pOUVRXWFhXVlVTTSgo/2AoKS8zNzxBRkxRV11iaG5zd3t9f4GCgoKDg4SEhYWFhYaHiIiJioqKi4uKi4uKioqKioqLi4uLi4yNj5KVl5eWlpWUk5KQjYqGgn14dHBsaGRgXVpXVFFOTElGREE+PDk3NTMwLiwrKyoqKiopKCgoKCgoKCgoKCoqKyssLC0tLS0sKysrKioqKikoKCgoKCgoKCkpKissLS4uLSspKCgpKistLzEzMzIwLCoqKioqKyssLS4vMTM1Nzk8P0JFSEtOUVRVVlVUUUwoKP9jKCsxNjo/RElPVFlfZWpvc3d6fH5/f39/gICAgICAgYKCg4OEhIWFhoaGhoaGhoaGh4eIiIiIiIiJjI+Rk5OTkpGQjoyJhoJ+enZybmpnY19cWVZTUE1LSUZEQT89Ojg2NDIwLi0rKioqKioqKSgoKCgoKCgoKCoqKysrLCwtLSwsKysqKioqKioqKSkpKSoqKioqKywtLzAwMC4rKywuMDM0NDQ1NTEvKykpKioqKyssLS8wMjM2ODo9QENGSUxPUFFRUVBLKCj/ZigvNDg8QUZMUVZbYWZqbnJ1eHl7e3x8fHx7e3t8fH19fn5/gICBgYGBgoKCgoODg4SEhYWEhISFh4mMjY6OjYyKiIWCf3t3c29saGRhXltYVVJPTEpIRkRBPz07OTY0MjEwLy0rKikqKioqKSgoKCgoKCgoKSoqKisrKywsLCwrKysqKioqKioqKioqKiorKysrLC0uMDM0NDMxMTM0NDU1NDIyMjAtKigoKSoqKywtLi8xMjQ2ODs9QENGSEpMSSgoKCgo/2goKjE2Oj9DSE1SV1xhZWlsb3J0dXZ3d3d3d3d3d3d4eHl5ent7fHx8fX19fX5+fn5/f4CAgICAgIKDhYaHh4aFg4B+end0cGxpZmJfXFlWU1BNS0hGRENBQD48Ojc1MjEwLzAuKykoKSorKiopKCgoKCgoKSoqKiorKysrKysrKysqKioqKioqKioqKioqKywsLCwtLzE0NjU0MjM0MjEyMjEwMC8tKikoKCgpKissLS4vMTM0Njg6PD9CREMoKCj/bigsMzg8QUVKT1RYXWBkZmlrbW5vcHFxcXFxcXJyc3N0dXV1dnd3eHh4eHh4eXl4eXl6e3t7e3t8fX6AgIB/fXt5dnNwbGlmY2BdWldUUU5MSUdFQ0E/Pz48Ozk3MzAuLi4wLyooKCkqKysrKikpKiopKSoqKioqKioqKysrKysqKioqKioqKigoKCgoKCkrLCwsLC0uMC8oKisqKCgqLS0tLCwrKikoKCgoKSkqKywtLjAyMzIoKCgoKCgo/3IoLTQ5PkJGS09UWFteYGNlZmhoaWlqamtra2xsbW5vb29wcXJyc3NzcnJycnJycnNzdHR1dXV2d3h5eXh3dXNxbmtoZmNgXVpXVVJPTUpHRUNBPz09PDw7Ozk3MzAuLi4wMCwqKiorLS4tKyorKysqKioqKioqKioqKioqKioqKCgoKCgpKCj/Aij/AigoKCgoKCgoKCj/ASgoKP8CKCgoKCgoKCgoKCgoKCgoKCgoKCgoKCgo/3ooKDQ7P0NHS09SVlhaXF5gYWFiYmJjY2RkZWVmZ2hpampra2xsbGxra2tra2trbGxtbm5vb3BwcXJxcG9ubGpnZGJfXFlXVFJPTUtIRkNBPz07Ojk6Ojo5ODUyMTEwMDExLy4uLS4wMTAuLS4uLCoqKioqKiopKCgoKCgoKCgo/wMoKCj/Cyj/Ayj/DigoKCgoKP8CKP+DKDc7P0NGSk1QUlRWWFlaWltbW1xcXV1eX19gYmJjZGRlZWVlZWRkZGRkZGRlZWZnaGhpampra2ppaGZlY2BeW1hWU1BOTEtIRkRCPz07ODc1NTY2NTQxLSwtLi0tLCwqKCkoKC0oKC0wMCwoKCgoKCkoKCgo/wUoKP8WKP8KKCgoKCgoKCgoKP+GKDA3Oz9CRUhLTU5QUVJTVFRUVVVVVlZXWFlaW1xcXV1eXl5eXV1dXF1cXV1eXl9gYWJiY2RlZWRjYmBeXFpYVVJPTEpIR0ZEQkA+Ozk3NDIwLi4tLCkoKCgoKCgoKCgo/wEo/wIo/wIoKCgo/wQoKCj/CCgo/yEo/wIoKP8DKP+IKC83Oz5BQ0VHSUpLTE1NTk5OT09PUFBRUlNUVVZWVldXV1dWVlZWVlZWV1dYWFlaW1xdXl9fXl1cWllXVFJPS0hFQ0JCQT8+PDo3NTIvKygoKCgoKP8CKP8DKP8EKP8YKCj/sygwNzo8P0BCREVFRkdHR0hISElJSktMTU1OTk9QUFBQUFBQUE9PT09QUFFRUlNUVVZXWVlZWVhXVVNRT0xIRUI/PT09PTs6ODY0MCwoKP8qKCj/tCgwNjg6PD0/QEFBQkJCQkJDQ0RFRUZHSEhJSUpKSkpKSklJSUlJSUpKS0xMTU9PUVJUVFVUVFJQTkxJRkNAPTs5OTk5ODc1Mi0oKP8sKCj/tSgxNDY4OTs8PDw9PT09PT4/P0BBQUJCQ0NEREREREREREREQ0REREVFRkdJSktNTk9QUFBPTkxKR0VBPjw6ODc2NjY1NDIsKP8uKCj/tSgtMTM0NTc3ODg4OTk5OTo6Ozw8PT09Pj4/Pz8/Pz8/Pz8/Pz8/QEBBQkNFR0hKS0xMTExLSkhGQ0E+PDo4NjU0MzMxMCwo/y8oKP+1KCouMDEyMzQ0NTU1NTU1Njc3ODg5OTk6Ojs7Ozs7Ozo6Ozs7Ozw8PT4/QEJERkdISUlJSEdGREJAPjw6OTc1NDMxLigoKP8wKCj/tSgoLC0uLzAxMTEyMjIyMzM0NDQ1NTY2Njc3Nzc3Nzc3Nzc4ODg4OTk6PD0/QkRFRkdHRkZEQ0E/Pj07Ojg3NTQyLSj/Myj/tygqLCwsLi8vLy8vLzAwMTExMjIyMzMzNDQ0NDQ0NDQ0NDU1NTU2Nzg6PD5AQkNEREREQ0JBQD49PDs6ODc1My4o/zQo/7coKSoqKy0uLi4tLS0uLi8vLy8wMDAwMTExMTExMTExMjIyMzMzNDY3OTs9P0FCQkJDQkFAQD8/Pj08Ozk4NTAo/zUo/7coKSkpKi0uLi0sLCwtLi0tLS0uLi4uLi8vLy8vLy8vLzAwMTIzNDY4Ojw9P0BBQUFCQUFBQEBAPz49PDo5Nij/Nij/tygoKSkqLS4tLCsrLC0tLSwsLCwsLCwtLS0tLS0tLS0uLi8wMTM1Nzg6PD0/P0BBQUJCQkJCQkJBQD8+PDs3KP82KP+4KCgpKi0uLSwrKywtLSwsKysqKisrKysrKysrKywsLS0uLzEzNTc5Oz0+P0BAQUJDREVFRUVEQ0JBQD49OSj/Nij/uCgoKSosLi0sKyssLSwsKyoqKSkqKiopKSoqKisrKywtLi8xNDY5Ozw+P0BBQkNFRkdHSEhIR0ZFRENBPzso/zYo/7goKCkqLC0sKysrLC0sKysqKSkpKiopKSkqKikqKissLS4wMTQ3Ojw+P0FCQ0RGSElKS0tLS0tKSUdGREE7KP82KP+5KCgqLC0sKysrLCwsKyoqKSgpKSopKSkpKSkpKissLi8xMzY5PD5AQkNFRkhKTE1OT09PT09OTEtJR0Mo/zco/7koKCosLCwrKyssLCsrKikpKCkpKikpKCgoKSorKy0vMDI1ODs+QENERkhKTE5QUVNTU1RUU1JQTkxJRj8o/zYo/7koKCorKysrKyssLCsqKikoKCkpKikpKCgpKSorLC4wMjQ3Oj1AQ0VISkxOUFJUVldYWFhYV1VTUU9MSUU9KP8zKCgoKCj/tygoKSsrKysrKywrKyopKSgpKSkpKSkoKSkqKywuLzI0Nzo9QENGSUtNUFJVV1laW1xcW1taWFdUUk9LSEMo/zMoKCgoKP+4KCkrKysrKysrKyoqKSgoKSkpKSkpKSkpKissLzE0Nzo9QENGSUxPUVRXWVtcXl5fX19eXVtZV1RRTkpGPSj/7ygoKysrKysrKysqKSkoKCkpKSkpKSkpKSkrLTAzNjk9QENGSUxPUlZZW11fX2BhYmJhYWBeW1lWU1BMSEM6KP/uKCgqKysrKysrKiopKSkpKSkpKSkpKSkpKiwvMjU5PD9DRkpNUFNWWVxeYGFiY2RkZGRjYmBdWlhVUk5KRT8o/+4oKCoqKysrKyoqKSkpKSkpKSkpKSkpKSkrLjE0ODs/QkZJTVFUV1lcX2FiY2RmZmdnZ2ZkYl9cWldUUEtHQSj/7igoKSoqKysqKiopKSkpKSkpKSkpKSkqKi0wMzY6PkFFSU1RVFhbXV9hY2VmZ2hpampqaWdlYl9bWFVRTUhCKP/vKCgqKioqKikpKSkpKSkpKSkpKSoqKiwuMjU5PEBESExQVFhbXmBiZGZoaWprbG5ubm1qZ2RhXVpXU09KRCj/7ygoKSoqKSkpKCgpKSkpKSkpKSkqKiosMDM3Oz9CRkpOUldbX2FjZWdoamxtbnBxcnJwbmpmY19cWFVRTEYo//AoKCkpKSgoKCgoKCkpKSkpKSkqKisuMTU5PUFFSU1RVVldYWRmaGprbW5wcXN1dXVzcGxoZWFdWlZSTUg/KP/vKCgoKCgoKCgoKCgoKCgpKSkpKiosLzM3Oz9DR0tPU1dbYGRnamttbm9xcnR1d3d3dHFuamdjX1tXU09KRCj/8CgoKCgoKCgoKCgoKCgoKCkpKSotMDQ4PEFFSU5SVlpeYmdrbW9wcXJzdHV2eHh3dXNwbGhkYV1ZVVFMRij/8CgoKCgoKCgoKCgoKCgoKCgoKSouMjY6PkNHTFBUWFxgZGltcHFzdHZ2dnZ3eHh3dnRxbmpmY19aVlJOSCj/8CgoKCgoKCgoKCgoKCgoKCgoKSsvMzc7QERJTlJWWl5iZmpucXN1d3h4eHd4eHh4d3VzcGxoZGBcWFRQS0Io//AoKCgpKSkpKSkpKSkpKSkpKS0xNDg8QUVLT1RYXGBkaGxvcnR2eHl5eHh4eHh4d3Z0cW5qZmJeWlZSTUco//AoKCkpKSkpKSkpKSkpKSkpKy4yNTk9QUZLUFRZXWFlaW1wc3V2d3h4eHh4eHh4eHd1cm9rZ2NfW1dTT0oo//EoKCkqKioqKioqKioqKissLzM2Oj5CR0xRVVleYmZpbXBzdXZ3d3h4eHh4eXl5eHZzcG1pZWFdWVVRTEMo//AoKCkqKisrKysrKysrKywtMDM3Oj5CR0xRVVpeYWVpbG9ydHV2dnd3eHh4eXp5eHZ0cW5qZmJeWldTT0ko//EoKCoqKywsLCwsLCwsLC0wNDc7PkJHS1BUWVxgZGhrbnByc3R1dnd3eHh5enp5d3Vyb2tnY2BcWFRRSyj/8igoKissLC0tLS0tLS0uMTQ3Oz5CRktPU1dbXmJmaWxucHJzdHV2d3d4eXp6eXd2c3FtaWRhXVlWUk5EKP/yKCgqKywtLS4uLi4uLzE0Nzo9QUVJTVFUWFxgZGdqbW9wcnN0dXZ3eHl6enl4dnRybmpmYl5bV1RQSij/8ygoKiwsLS4uLi4uLzEzNjk8QENHS09SVlpdYWVoa21vcXN0dHV2d3h5enl4dnRyb2tnY19bWFVRTEMo//MoKCorLC0tLS0uLjAzNTg7PkJFSUxQVFhbX2JmaWtucHJzdHV2dnd5eXl4d3VzcGxnY19cWVZSTUco//QoKCorKywsLS0uMDI0Nzo9QENHSk5RVVlcYGNmaWxvcXJzdHV2d3h5eXh3dXNva2djX1xZVlJNST8o//QoKCkqKysrLCwuMTM1ODs+QURIS09TVlpdYGRnam1vcXJzdHV2d3d4eHd1cm9rZ2NfXFhVUk1JQyj/9SgoKCkqKiorLS8wMzU4Oz5CRUhMUFNXWl5hZWhrbnBxcnN0dXV2d3d3dXJuamZjX1tYVVFNSEM7KP/2KCgoKCkpKywuMDM2OTw/QkZKTVFUWFtfY2ZpbG5wcXJzdHR1dnZ2dHFtaWViXltXVFFMR0M9KP/4KCgoKCgpKy4xMzY5PD9DR0pOUVVZXWFkaGptbnBxcnNzdHR1dXRxbWhkYV1ZVlJPS0ZCPCj//CgoKCgtMDM2OTxAREdLT1NXW19iZmlrbW9wcXJyc3NzdHNwbGhjX1xYVFFNSURAOij//ygoKzAzNjo9QUVJTVFVWVxgZGdqbG5vcHFxcXJycnFva2djXlpWU09LR0I+OCj///8CKCowMzc7P0NHS09TV1peYWVoam1vcHBwcHBwcHBuamZiXVlVUU1JRUA7Nij///8DKCowNDk9QUVJTVFVWFxfY2Zpa21vb29vb29vbmxoZGBcWFRQS0dDPjkwKP///wQoLDI2Oz9DSEtPU1daXWFkZ2lsbW5ubW1tbWxqZ2NfWlZSTklFQDszKP///wYoLzQ5PUJGSk5SVVhcXmJkZ2prbGxsbGxra2llYV1ZVVBMR0M9NSj///8HKC0yNzxARUlMUFNXWlxfYmRnaWpqa2tramlnZGBcV1NOSkVANyj///8IKCkxNjtAREhLT1JVWFtdYGJlZ2hpaWlpaGdlYl5aVlFNSEM6KP///wooLzY7P0NHSk1RVFZZW15gYmRmaGhoaGdlY19cWFRPSkZAKP///wsoLzY7P0NGSUxPUlVXWlxeYGJkZWZmZWRiYF1ZVVFNSEM9KP///wsoMDc7P0NGSUtOUVNVWFpbXV9hYmNjYmFfXVpXU09KRkA4KP///wsoLzY8P0JFSEtNUFJUVldZW1xeX19fXl1cWlhUUExIQz0o////CygoLzg9QENFSEpNT1BSVFVXWFlaW1tbWllYV1RRTUlFQDoo////CSgoLywyPUFBQ0VISkxOT1FSU1VVVldXV1dWVVRTUU5KRkI9OCj///8KKDQtM0BDQkNGSEpMTU9QUVJTVFRVVVVUVFNRUE5LR0M/OzUo/8U=","tpu":3,"k":"AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A/wD/AP8A5gEFAP8A/wD/AIABCQD/AP8A/wB8AQwA/wD/AP8AegEOAP8A/wD/AHgBEAD/AP8A/wB2AREA/wD/AP8AdQESAP8A/wD/AHQBEwD/AP8A/wB0ARMAUgEFAP8A/wD/ABwBFQBRAQUA/wD/AP8AHAEVAFEBBQD/AP8A/wAcARYATwEGAP8A/wD/ABsBGAAFAQQARQEGAP8A/wD/ABsBGAAFAQQAEAEDADIBBgAFAQQA/wD/AP8AEQEbAAMBBAAQAQQACAEMAB0BDwD/AP8A/wAPASYADgEYAB0BDwD/AP8A/wAPASgACgEaAB0BDwD/AP8ArQEEAFsBTgAcARAA/wD/AK0BCwBUAU8ABwEEAA8BEwD/AP8AqwELAFQBUAAFAQYADQEVAP8A/wCmAQ8AVAFgAAQBGQD/AP8AogEYAA8BBAANAQQAKgF+AP8A/wChARsADQEEAA0BDQAOAZEA/wD/AJgBBAAFAR0ACwEIAAgBDAMCAQEDAQEBAwEBAQAHAwEBIAMBAQEDAQFwAP8A/wCXASgABQEMAAMBDAMCARYDAQEBAwQBDwMBAQEDAgEBAwEBAQMBAQYDAQFsAP8A/wCWASkABAEaAwIBIQMBAQUDAgEBAwEBAQMBARADAgFpAP8A/wCWASkAAwEYAwIBJQMBAR4DAgECAwEBYgD/AP8AlQEpAAMBFwMCAawA/wD/AJUBlAMBAVwA/wD/AJQBQwMBAVMDAQFaAP8A/wCSAUMDAgGwAP8A/wCQAUMDAgFaAwEBVgD/AP8AjwFDAwEBYAMCAVEA/wD/AI4BQgMCAWYDAgEBAwEBAQMCAUcA/wD/AI4BQQMBAXIDBQEBAwEBPQD/AP8AhwEDAAQBPwMCAXoDAgE5AP8A/wCJAQMAAwE/AwIBfQMCATcA/wD/AIkBQwMCAWYDAQEaAwEBNgD/AP8AiQFCAwIBgwMBATUA/wD/AIkBQAMCAWgDAQEdAwEBNAAMAQQA/wD/AHkBQAMBAWgDAQEeAwIBNwAGAQsA/wD/AHQBPwMBAWkDAQEgAwEBOQADAQwA/wD/AHMBPAMBAQEDAgFoAwEBIgMBAUkA/wD/AGkBRAMCAWoDAQEjAwEBSAD/AP8AZgFHAwIBaQMBASQDAgFHAP8A/wBkAUkDAgFpAwEBJgMCAUYA/wD/AAwBCgBEAVIDAgFoAwEBKQMBAUUA/wD/AAkBFgA5AVQDAgFoAwEBKgMBAUQA/wD/AAgBGQA2AVUDAgFnAwEBLQMBAUIA/wD/AAcBGgA0AVcDAgFmAwEBLwMBAUQA/wD/AAMBHAAyAVgDAQFnAwEBLwMDAUIA/wD/AAEBHgAwAVoDAgFlAwEBMgMBAUIA/wD/AAEBHgArAV8DAwFkAwEBMwMBAUEA/wD/AAEBHgAqAWIDAQFjAwEBNgMBAT8A/wD8ASIAKgFjAwEBYgMBATUDAwE+AP8A/AEjACgBZQMBAWADAQE5AwIBPwD/APkBIwAoAWUDAwGUAwEBBQMCAT4A/wD4ASQAJwFnAwMBWwMBATQDAgEIAwIBPQD/APUBJwAmAWgDAgGPAwIBCgMBAT4A/wDzASkAJQFqAwEBWAMCATMDAQEOAwEBPAD/APEBLAAbAQQABQFqAwIBVwMBATIDAgERAwEBOwD/AOsBMgAaAQUABAFrAwIBVQMCATEDAQEVAwEBOQD/AOIBBQAEATIAGgEFAAMBbQMBAVQDAQExAwIBFgMCATkA/wDhAQUABAEzABkBTgMBAScDAQGEAwIBGAMDATgA/wDgAQUAAwE0AAgBCwAGAU0DAQEoAwEBUgMBAS8DAgEcAwMBNwD/AN8BOwMBAAcBDQAFAU4DAQEnAwEBgQMCAR8DAwE2AP8A1gFBAwMBBAADAWADAQEnAwIBTwMCAS0DAgEjAwIBNgD/AMIBBQANAUEDAwEFAAMBYAMBASgDAQFPAwEBLQMCASYDAgE1AP8AwAEGAAsBQwMCAQYACAFbAwEBJwMCAU4DAgEsAwEBKgMBATUA/wC/AQYACgFDAwIBBwAIAVsDAQEoAwEBCAMBAQEDBQEBAwIBAwMBAQEDAQECAwEBMgMCAS0DAQEsAwEBNgD/ALwBBgAKAUEDBAEHAAgBWwMCASYDAwECAwYBAQMBAQYDAQEBAwIBAQMBAQMDBQFbAwIBLwMBATgA/wC5AQYACAFCAwIBbAMCASQDBAEBAwEBAQMBARoDAQEBAwMBAQMDASUDAgEsAwEBMgMBATcA/wC4AQYABwFCAwIBbQMCASMDBAElAwEBBAMEAR4DAQENAgIBHgMBATMDAQEBAwEBNgD/ALcBBgAFAUQDAgFtAwIBIgMDATIDAgEBAwQBAQMBARMDAQENAgUBGgMCATUDAQEBAwEBNAD/ALcBTgMCAW4DAgEgAwQBNwMBAQQDAQEBAwIBAgMBAQsDAQENAgYBGgMBATgDAQEBAwEBMwD/ALYBTQMCAW4DAgEgAwMBRAMCAQEDAQEWAgkBFgMCAToDAQE1AP8AsAFPAwQBbgMCAR4DBAFIAwEBAQMBAQQDAgENAgwBFAMBATsDAwE2AP8AnQEMAAMBUAMCAXADAgEdAwMBTAMBAQEDAQECAwEBDQIOARIDAgE5AwIBAwMCATUA/wCaAWADAwFwAwIBHAMDAU8DAQEBAwIBDQIPAREDAQE1AwEBAQMBAQEDAgEGAwIBNQD/AJcBYAMDAXADAgEdAwEBUwMCAQwCEgEOAwEBLwMBAQMDBQEMAwIBNQD/AJQBYAMDAXEDAgEbAwMBVQMEAQcCFAENAwEBHwMBAQMDAQEDAwIBAQMBAQEDBQEBAwEBEwMCATQA/wCSAWADAgFyAwIBGwMDAVkDAQEBAwIBBQIVAQoDAQEbAwEBAQMEAQEDAgEDAwEBAQMBAQEDAQEdAwIBNAAGAQgA/wCCAV8DAwFyAwEBGgMEAV0DAgEEAhcBCAMBARoDBAEtAwEBRAD/AH8BXgMDAXIDAgEZAwQBYAMBAQUCFgEGAwEBGgMBATEDAQEBAwEBRgD/AHoBXwMCAVwDAQEBAwMBEQMCARgDBAFjAwEBBQIWAQUDAQEWAwIBAQMBATQDAQFJAP8AdwFdAwMBWwMKAQ4DAgEXAwQBZgMBAQYCFAEDAwEBFAMBAQEDAgE4AwEBSgD/AHIBXwMEAVgDBQEFAwQBCwMDARUDAwEBAwEBagMBAQUCEgEYAwEBPQMCAUkA/wBxAV8DAgFTAwcBAQMBAQsDAgEJAwMBFAMEAW0DAQEBAwEBBQIQAQMDAQEQAwIBAQMBAT8DAgFJAP8AcAFeAwIBTQMIARQDAQEJAwIBFAMDAXEDAQEBAwEBBQINARQDAgFDAwEBSgD/AG8BXQMDAUYDCQEbAwEBBwMCARMDBAF0AwEBAQMBAQQCCwEEAwEBDQMBAQEDAQFGAwEBSQD/AG4BXgMCAUQDBgEhAwIBBgMCARADBgF3AwEBAQMBAQQCCQEOAwEBAQMCAUoDAQFJAP8AbQFeAwIBQwMDASYDAwEDAwEBEQMFAXsDAQEFAgcBAwMCAQkDAgEBAwEBSwMBAQEDAQFIAP8AbAFeAwIBQQMEASgDAQEDAwIBDwMEAX8DAgEFAgUBAwMBAQgDAgFRAwEBSQD/AG8BWgMCAUADAwEpAwIBAwMBAQ8DAwGDAwEBBQICAQQDAgEHAwIBUwMBAUkA/wBwAVcDAgFAAwMBKwMBAQIDAgENAwQBhQMBAQoDAQEFAwEBAQMBAVYDAgFIAP8AbwFXAwIBQAMCAS0DAwENAwQBhgMDAQcDAgEDAwIBWgMDAUcA/wBuAVgDAQE/AwMBLQMCAQ0DAwGKAwEBBwMBAQMDAgFdAwIBRwD/AG0BWQMBAT4DAgEuAwIBDQMCAYwDAQEFAwIBAQMCAWADAQEBAwEBRgD/AGwBWQMCAT0DAgEuAwIBCwMCAZADAQEDAwQBYwMBAUcA/wBrAVoDAQE9AwEBLgMCAQsDAwGQAwEBAQMDAWcDAgFHAP8AaQFbAwEBOwMCAS0DAwEKAwMBkwMCAWwDBAFCAP8AZgFdAwIBOQMDAS0DAgEJAwQBlgMCAXADAgEBAwEBPQD/AGUBXgMBATkDAgEuAwIBCAMDAZkDAQF0AwEBAQMCAQIDAQEBAwEBNQD/AGQBXgMCATcDAwEuAwIBBgMEAZsDAQF5AwIBAwMBATMAoQEEALYBZQMDATYDAgEvAwIBBQMDAZ0DAwF+AwEBNACdAQYAsgFpAwIBNgMCAS8DAgEDAwQBoAMCAX4DAQE3AJkBBgCwAWwDAgE1AwEBLgMCAQQDAwGjAwEBfgMCATkAlgEGAK8BbQMCATQDAgEvAwIBAwMCAaUDAgF9AwEBOgCUAQgArQFvAwEBMwMDAS4DAgEDAwIBqAMBAX0DAQE6AJEBCgCtAXADAQEzAwEBLwMCAQEDAwGpAwIBfAMCAToAjwEMAKwBcAMBATIDAgEvAwUBqwMDAXsDAQE7AHcBDQAIAQ4ArAFwAwEBMgMCAS4DBQGuAwEBfAMBATsAcQEUAAYBDgCsAXEDAQEwAwMBLgMEAbADAQF7AwIBOwBrARoAAgESAKsBcQMBATADAgEuAwMBsgMBAQEDAQF7AwIBOgBpAS8ArAFwAwEBLwMCAS0DBAG1AwIBewMBATsAZgExAKwBcAMBAS8DAgEsAwMBuAMBAXwDAQE7AGEBNgCtAW4DAQEuAwIBKwMEAboDAQF7AwIBOwBfATcArgFuAwEBLQMCASoDAwG8AwIBewMBATwAXAE6AK0BbgMBASwDAgEqAwMBvgMDAXoDAgE7AFoBOwCvAWwDAgErAwEBKwMBAcIDAQF8AwEBOwBXAT4ArgFsAwMBKQMCASkDAwHDAwEBewMCAToAVgE/AK8BbAMDASUDBAEpAwMBxAMCAXsDAwE4AFQBQQCxAWsDAgEgAwkBJwMEAcYDAQEBAwEBewMDATYAVAFCALEBagMDARsDBgEBAwEBKQMBAQEDAwHKAwEBfQMDATQAVAFCALMBagMCARgDBAEuAwUBzAMBAX4DAQE0AFABRwC4AWUDAwEVAwIBLwMEAc8DAgF+AwEBMwBPAUgAuAEFAAQBXgMBARQDAgEvAwMB0gMBAX4DAQEBAwEBMABOAUsAtwEEAAYBXgMCAREDAwEtAwQB1AMCAX4DAQEuAE8BGgMCAQIDAwErAMgBWQMBARADAgErAwUB2AMBAX0DAQEtAE4BGQMEAQUDAwEpAMgBWQMCAQ0DAgEsAwMB2wMCAXwDAQEqAFABGQMCAQoDAQEqAMcBWgMBAQ0DAgEoAwEBAQMEAd0DAQEBAwEBogBSAScDAgEoAMcBWwMBAQwDAgEnAwMB4wMBAXkDAgEjAFYBGQMBAQ8DAQEoAMYBWwMDAQoDAgEkAwUB5QMBAXgDAQEiAFgBFwMCARIDAQEmAMwBVgMDAQgDAgEhAwEBAQMEAegDAQEBAwEBdQMBASAAWwEWAwIBFQMBASUAzAFWAwIBCAMCASADBAHtAwIBcgMCASAAXAEUAwIBFwMCASQAzAFYAwEBBwMCAR4DBAHxAwIBcAMBAR8AWQEYAwIBGQMBASUAywFYAwIBBgMCAR0DBAHzAwEBAQMBAW0DAgEdAFsBFgMCARwDAQEkAMsBWQMBAQYDAgEcAwMB9wMBAWwDAQEeAFwBFQMCAR4DAQEjAMsBWgMCAQMDAgEbAwQB+QMBAYkAXAEWAwEBHwMDASIAywFbAwEBAgMCARoDAwH7AwMBaAMBAR0AXAEWAwIBIQMBASIAywFbAwIBAQMCARgDBAH+AwIBhQBaARgDAQEjAwEBIgDKAVwDAQEBAwIBFwMDAf8BAgMCAYQAWQEYAwIBJAMBASEAyQFeAwMBFgMDAf8BBQMBAWQDAQEdAFkBGQMBASUDAQEBAwEBIADIAV4DAgEXAwEB/wEJAwEBYQMBARsAXAEYAwEBKAMBASAAyAFfAwEBFQMDAf8BCwMBAV8DAQEbAFwBGAMBASkDAQEgAMcBXwMBARQDAwH/AQ4DAQFcAwEBGgBdARgDAQErAwEBHwDGAWADAgETAwIB/wEPAwEBAQMBAVoDAQEaAFsBGgMBASsDAQEfAMYBYAMCARIDAgH/ARIDAQEBAwEBVgMCARsAWgEaAwEBLQMBAR8AxQFfAwIBEgMDAf8BFAMBAQEDAQFwAFoBSgMBAR4AxQFgAwEBEgMBAf8BGAMDAVEDAgEZAFwBGgMBAS8DAgEeAMQBYAMBARADAgH/ARsDAwFpAF0BSwMCAR0AxAFfAwIBDwMCAf8BHgMEAUsDAgEZAFwBTgMBAR0AwgFgAwIBDgMDAf8BIQMDAWQAXAEaAwEBNAMBARwAwgFgAwIBDgMBAf8BJQMBAUkDAQEXAF8BGgMBATQDAgEbAMIBYAMCAQwDAwH/AScDAwFEAwIBFgBfAVEDAgEbAMABYQMCAQsDAwH/ASoDAwFYAF8BHQMBAVIAwAFhAwEBDAMCAf8BLQMEAT8DAQETAGABHQMBAVQAvwFhAwEBCwMCAf8BMQMBAQEDAQFPAGIBWQMBARgAvwFgAwIBCQMEAf8BMwMBATwDAQEQAGQBHAMCATsDAgEYAKUBeAMCAQoDAgH/ATYDAQE6AwEBDQBnAVsDAQEXAwEAnwF+AwIBCQMCAf8BOQMBATgDAQEKAGoBHQMBAT8DAQEVAwIAngF+AwIBCQMBAf8BOgMDATUDAQEKAGsBHQMBAUADAQETAwEBAgCeAX4DAgEIAwIB/wE8AwIBMwMCAQgAbAFfAwMBEQMBAQIAngF+AwEBCAMCAf8BPgMBATMDAQEIAG0BYQMBAQ8DAgEDAK4BbgMBAQcDAwH/AT8DAgEwAwIBCABtAR0DAgFDAwEBDwMBAQMArgFtAwIBBgMCAf8BQwMBATgAbQEeAwEBRQMBAQwDAgEEAK4BbQMCAQYDAgH/AUMDAgEtAwEBCABtAWUDAgELAwIBBACuAW0DAgEFAwIB/wFFAwEBKwMCAQgAbAEhAwEBRwMBAQkDAgEGAKwBbgMBAQUDAwH/AUYDAQEpAwIBBgBuASEDAgFIAwEBCAMCAQYArAFuAwIBBAMCAf8BSAMBASYDAgEHAG4BbgMBAQUDAgEHAKwBbQMCAQQDAgH/AUkDAQElAwIBCABtASMDAQFNAwEBAwMCAQcArAFtAwIBBAMCAf8BSgMBASMDAQEKAGwBJAMBAU0DAQEBAwMBCACsAW4DAQEDAwIB/wFMAwEBHAMGAQsAagEmAwEBTwMBAQEDAgEHAK0BEgADAVgDAQECAwMB/wFMAwIBFgMEARIAaQF5AwMBBgCtAQ8ABgFXAwIBAgMBAf8BTwMBARMDAQEBAwIBFQBoAScDAgFSAwIBBgCtAQsACgFXAwIBAQMCAf8BYgMCARcAaAEoAwEBVAMBAQcArQEIAA8BVAMCAQEDAQH/AVADAQEQAwIBGQBoAX0DAgEGAK4BBAASAVQDBAH/AVEDAQEMAwQBGQBpASgDAQFVAwEBBgDEAVQDAwH/AVIDAgEKAwEBHABqASgDAQFWAwEBBQDHAVADAwH/AV0DAgEcAGsBKAMBAVcDAQEEAMcBUAMDAf8BVAMBAQcDAQEeAGsBKAMBARcDAQEEAwEBOgMBAQQAyAFOAwQB/wFUAwIBBAMCAR8AawEoAwIBEgMCAQEDAQEBAwEBAQMCAQEDAQEBAwQBAQMBAQEDAQExAwEBBADIAU0DAQH/AVwDAgEdAG4BOQMCAQEDAQERAwEBAQMFAS0DAQEDAMkBSwMCAf8BVwMCAQEDAgEdAHABKAMCAQwDAQEBAwIBGgMCAQEDAgEpAwIBAgDKAUkDAgH/AVkDAwEcAHIBKQMBAQsDAQElAwQBJAMBAQIAywFIAwIB/wFZAwEBGwB1ATEDAgEBAwEBKgMBAQEDAgEhAwEBAQDMAUYDAgH/AXAAewEpAwIBBQMCATMDAwEcAwIAzQFFAwIB/wFvAHwBKgMBATwDBAEaAwEBAQDNAUMDAwH/AW8AfAEvAwIBOQMDARkDAQDNAUMDAgH/AXAAfAEqAwEBAgMCAT4DAgEXAwEAzwFBAwIB/wFaAwIBFAB8ASsDAQEBAwEBQAMCAQEDAQEVANEBPwMBAf8BcQB8ASoDAQEBAwIBQwMIAQEDAQEBAwIBCQDUATsDAgH/AVsDAQEVAHwBKwMCAVADAQEBAwMBBQDWATgDAgH/AXIAfQEqAwEBVwMBAQMA1gE4AwIB/wFbAwEBFgB9ASkDAQFZAwEBAwDZATMDAgH/AVwDAQEWAH4BKAMBAVkDAwEBANkBMwMCAf8BWwMBARcAfwGDAwIA2QEyAwMB/wFbAwEBFQCBASYDAgFcAwEA2QEyAwIB/wFxAIMBhADZATIDAgH/AVsDAQEUAIUBIwMCAV8A2AEyAwIB/wFwAIUBhADYATEDAwH/AXAAhgEhAwEBYQDYATEDAQH/AVwDAQEVAIcBIAMBAWEA2AExAwEB/wFyAIgBHwMCAWAAywE8AwIB/wFwAIsBIAMBAWEAygE8AwIB/wFcAwEBEQCOAR8DAQFhAMoBPAMCAf8BbgCPAR4DAQFhAMoBPAMCAf8BWwMBAREAkAGAANEBNQMCAf8BbACSAR0DAgFgANQBMQMCAf8BbQCTAR0DAQFhANMBMQMCAf8BawCVARwDAgFhANMBMAMDAf8BagCXARwDAQFhANMBMAMCAf8BXAMBAQ4AmAEbAwEBYQDRATIDAgH/AVsDAQEPAJgBGwMBAWEA0QEyAwIB/wFoAJwBfQDQATIDAgH/AWgAnQEZAwIBYQDPATIDAgH/AWkAnQF8AM8BMwMBAf8BWwMBAQkAogEZAwEBYQDPATIDAgH/AWQApAEYAwEBYgDPATEDAgH/AVoDAQEHAKYBGAMBAWIAzwExAwIB/wFiAKcBFwMCAWEAzwExAwEB/wFaAwEBCACoARYDAQFiANEBLwMCAf8BXQCtARYDAgFhANEBLwMBAf8BVwMBAQQAsAF5ANEBLgMCAf8BWgCyARUDAQFiANEBLgMCAf8BVAMCAQIAtAEVAwEBYgDSASwDAgH/AVQDAQEDALYBFAMBAWMA0QEsAwIB/wFSAwIBAwC3ARQDAQFjANUBKAMCAf8BUQMCAQIAugETAwEBYwDVASkDAQH/AU8DAQEEALsBFAMBAWMA1AEpAwEB/wFTALwBFAMCAWIA1QEnAwIB/wFOAwEBBAC8ARUDAQFiANUBKAMBAf8BTQMBAQUAvAF4ANUBKAMCAf8BSgMCAQYAvQEUAwEBYwDUASgDAQH/AUsDAQEHAL4BFAMBAWIA1AEoAwIB/wFIAwEBCQC+ARMDAQFjANQBKAMCAf8BUgC/ARMDAQFjANIBKgMBAf8BRwMBAQoAvwETAwEBYwDSASkDAgH/AUUDAQEMAL8BEwMBAWMA0gEpAwIB/wFDAwIBDgC+ARQDAQFjANEBKQMCAf8BVAC9AXgA0AEqAwIB/wFCAwIBEAC+ARMDAQFkAM8BKgMCAf8BQQMBARMAvgF3AM4BKwMCAf8BPwMBARUAvgESAwEBZQDNASsDAgH/AT8DAQEVAL4BEwMBAWQAywEuAwEB/wE+AwEBFgC+ARMDAQFkAMsBLwMBAf8BPAMCARYAQwEEAAQBBABvARMDAQFlAMkBMAMBAf8BOgMCARgAQgEGAAMBBABvARQDAQFkAMkBMAMBAf8BVAA/ARAAbwETAwEBZgDIATEDAQH/ATgDAQEbAD0BFgBqARQDAQFlAMgBMQMBAf8BVQA7ARkAaAEUAwIBZQDEATQDAQH/ATYDAQEeADoBHABmARQDAQFmAMQB/wGKADkBHgBkARUDAgFlAwEAwgE1AwEB/wE1AwEBHwAxAQMAAwEhAGMBewMDAMEBNgMBAf8BMgMBASEAMQEnAGMBFgMBAWQDAgEBAMEBNgMBAf8BMQMBASIAMQEoAGIBFgMCAWIDAwECAL8BNwMBAf8BLwMCASMALwEqAGIBegMCAQQAvgE3AwIBCQMBAf8BIwMBASUAJgEzAGEBFwMCAV8DBQEEAL4BOAMLAf8BIQMCAScAJAE0AGEBGAMBAV4DBQEGALwBOQMJAQEDAgH/AR8DAgEpAB8BOABgAXYDBAEKALsBOQMCAQoDAgH/ARsDAgEsABwBOgBgARkDAgFaAwMBDQC6AToDAQELAwIB/wEZAwIBLQATAUMAYAEaAwEBWAMEAQ4AuQE6AwIBDAMDAf8BFQMCATAADwFGAGABGgMBAVUDAQEBAwQBEACJAQMALAE7AwEBDQMCAf8BFAMCATYABwFKAF8BGgMBAU4DCwETAIcBBQAoAT4DAQEOAwEB/wESAwIBiQBgARkDAQFHAxEBFQCGAQUAJgFAAwIBDQMBAf8BEQMCAYsAXwEZAwEBQQMOAQEDAQEdAIUBBQAlAUIDAQENAwEB/wEQAwEBjQBgAVMDAQEBAwwBJwCFAQUAIgFEAwEBDQMCAf8BDQMCAY4AYQEXAwIBLAMBAQEDAgECAwEBAQMKAQEDAQEvAIQBBQAiAUQDAQENAwIB/wEMAwIBjwBiARcDAQEmAxMBNwCEAQUAHwFGAwEBDAMCAf8BCwMCAZEAYgEXAwEBIQMTAQEDAQE7AIMBBQAdAUgDAQEMAwIB/wEKAwIBkgBiARcDAQEdAwEBAQMFAQEDAQEBAwEBAgMCAQEDAQFEAIMBBQAcAUkDAQELAwIB/wEIAwIBlABiARgDAQEbAwUBUgCCAQUAGwFKAwEBCgMDAf8BBwMCAZUAYgEYAwEBGAMFAVUDAgCBAQUAGQFLAwEBCgMCAf8BBgMCAZcAYwEXAwEBFgMGAVYDAQECAIABBQAQAQMABgFVAwMB/wEFAwIBlwBkARcDAQEVAwMBWgMCAQIAgAEFAA8BAwAGAUsDAQEJAwIB/wEFAwEBmABmARYDAQEVAwIBXAMBAQQAfgEGAAkBWgMBAQcDAgH/AQQDAgGYAGgBKgMCAV4DAQEEAH4BBQAIAVwDAQEGAwIB/wEDAwEBmABqARUDAgERAwQBXwMBAQUAfAFoAwEBBgMCAf8BAgMCAZgAawEnAwMBYQMBAQkAeAFpAwEBBQMCAf8BAgMBAZkAawEWAwEBDgMEAWMDAQEJAHcBaQMBAQQDAgH/AQEDAQGYAG4BFgMBAQ0DAwFmAwEBCQB0AWsDAQEEAwEB/wGbAG8BFQMBAQsDBAFnAwIBCQByAWwDAQEDAwIB/wEBAwEBlAB0ARUDAQEKAwQBaQMBAQoAcQFsAwEBAwMBAf8DAQEbAwIBdwB2ARUDAQEIAwQBbAMBAQoAcAFsAwEBAgMBAf8BGwMDAXYAeAEVAwIBBgMEAW0DAgEKAG8BbAMBAQEDAgH/AwEBGQMDAXYAeQEcAwMBcAMBAQsAbQFuAwIB/gMCARgDAwF2AHwBFQMBAQUDAgFyAwEBCwBrAW4DAwH+AwEBGAMDAXcAewEaAwIBdAMCAQsAaAFwAwIB/gMBARgDAgF3AH0BGQMEAXQDAQEMAGYBcQMCAf0DAgEVAwQBdgB/ARgDAwF3AwEBDABlAXEDAgH9AwEBFQMDAXgAgAEXAwIBeQMBAQwAYwFyAwIB/AMBARQDBAF5AIABFQMCAXsDAQEOAGABcwMBAfwDAQEUAwMBewCAARUDAgF8AwIBDQBeAXMDAgH/ARADBAEUAwIBZACCAZUDAgENAA8BBABGAXYDAgH6AwIBEgMEARMDBAFeAAMBAwCCARcDAQF/AwEBDwALAQUAOAEEAAkBdwMCAfkDAQETAwMBFAMEAV8AAwEDAIMBFAMDAX8DAwERAAcBBgAiAQUADwEFAAgBeAMCAf8BDAMEARQDAwFbAAkBAwCDARMDAQEDAwIBfwMDARMAAwEGACEBCwAHAQgABgF6AwEB+QMBAREDAwEUAwQBWgCSARIDAQEDAwEBAQMCAYIDAgEBAwEBJAATAQwABgEJAAMBewMCAfcDAgEQAwQBFAMDAVsAkwERAwEBBgMDAYUDAQEBAwEBJwANAQwABQGIAwEB/wEKAwMBFAMEAVoAlQERAwEBCAMCAYYDAQHMAwIB9wMBAQ8DBAEUAwMBWgCXARADAQELAwEBhgMBAcsDAgH2AwEBDwMDARQDBAFZAJkBDAMEAQ0DAgGGAwEByQMCAfUDAQEOAwQBFAMDAVoAmwEKAwIBEQMCAYYDAQHIAwIB9AMBAQ4DBAETAwQBWACfAQcDAwEUAwEBhQMBAcgDAQH0AwIBDAMEARQDBAFYAKEBAwMCAQEDAQEBAwEBFAMDAf8BTAMCAf8BAgMEARQDAwFZAKMBAQMBAQYDAQEVAwEBgwMCAcYDAgHzAwEBDAMDARQDBAFZAKQBCAMCARUDAgH/AUgDBAHyAwEBCwMEARQDAwFaAKYBCAMBARcDAQGBAwEBwwMDAfMDAQELAwMBFAMEAVkAqQEIAwEBFgMCAYADAQHDAwIB8wMBAQoDBAEUAwMBWgCqAQgDAgEWAwMBfgMBAcIDAgHzAwIBCQMDARQDBAFbAKsBCAMBARgDAQF8AwIBwQMEAfIDAQEJAwQBFAMDAVwArQEIAwEBGAMCAf8BPQMDAfQDAQEIAwQBEwMEAVwArgEJAwEBGQMBAXgDAgG9AwYB9AMBAQcDBAEUAwQBWwCxAQgDAQEZAwMBdQMCAbADAQEDAwIBAgMJAQIDAQH8AwMBEwMEAVwAswEIAwEBGgMCAf8BIAMBAQEDAQEBAwsBAQMEAQEDAQEFAwEB8QMCAQcDAgEUAwQBWwC2AQgDAQEaAwMBcQMBAaYDAQEBAwsBFAMBAe8DAgEIAwIBEwMDAVwAtwEIAwIBGwMBAXIDAQGfAwoBAQMBAQEDAQEZAwIB9wMCARADAQEBAwQBXAC5AQgDAQEcAwIBbwMBAZwDCQEBAwEBIQMBAe0DAQEJAwIBDwMDAV4AvAEIAwEBHQMBAW8DAQGUAwEBAQMJASkDAQHrAwEBCQMDAQ0DBAFeAL0BCAMBAR0DAwFtAwEBkwMJASwDAgH0AwIBDQMEAV4AvwEHAwEBHgMDAWwDAQGSAwMBAQMBAQEDAQEwAwEB6AMCAQkDAwEMAwMBXQDDAQcDAQEfAwEB+wMBAQEDBAE2AwEB5wMBAQoDAgELAwQBXgDEAQYDAQEgAwIBagMBAY0DBQE4AwIB5QMBAQsDAgEKAwMBXgDGAQcDAQEhAwEB9QMEATwDAQHkAwIBCgMCAQcDBgFeAMgBBwMBASADAwFnAwIBiQMEATICAgEBAgEBCAMBAeIDAQELAw4BXgDLAQYDAgEgAwIBaAMBAYYDAQEBAwMBAQMBATECBwEHAwEB4QMBAQkDCwEBAwEBYADMAQcDAQEiAwEBZwMBAYQDBgEBAwIBMAIKAQUDAQHfAwIBCQMEAWgAzwEGAwEBIwMCAWQDAgGDAwMBBgMBATACDQEDAwIB3QMBAQkDAwFoANIBBQMBASMDAQEBAwEB5QMFAQcDAgEvAg4BAwMCAdsDAQEKAwIBZwDUAQYDAQEkAwMBYQMBAX0DAQEBAwYBCAMBATECDgECAwMB5AMBAWgA1gEFAwIBJQMDAV8DAQF4AwEBAQMHAQ0DAQExAgwBBAMCAdkDAQEIAwMBaADXAQUDAQEnAwEBXwMBAXUDAQEBAwUBAQMBAQ8DAwEwAgwBBQMCAeADAwFpANcBBgMBAScDAgFdAwEBcgMHAQEDAQETAwEBMgIKAQgDAQHUAwMBBgMEAWoA2AEtAwEBAQMBAVwDAQFtAwcBAQMBAQEDAQEVAwIBMwIIAQkDAgHSAwMBBwMCAWkA3AEuAwMBWgMBAWgDCgEcAwEBNAIFAQwDAQHQAwQBBwMCAWEA5QEFAwEBKgMCAVgDAQFlAwkBIQMCATMCBAEPAwEBzQMDAQgDAQFhAOgBBAMCASoDAQEBAwEBVAMCAWEDCQEmAwIBRwMBAcoDBwEBAwYBYADqAQQDAQEsAwEBVAMBAV0DAQEBAwkBKQMBAUgDAgHIAw4BXgDtAQQDAQEtAwEBUwMCAVkDAQEBAwcBLQMDAUkDAgHDAwUBaQDvAQMDAQEtAwMBUgMBAVgDBwEBAwEBLwMBAUwDAQHAAwYBaQDxAQMDAQEuAwMBUAMBAVMDCQEzAwMBTAMCAb0DAwFqAPUBMgMCAVADAgFMAwoBNwMDAU4DAgG6AwQBagD2AQIDAQExAwEBTwMCAUcDCQEBAwEBOwMDASYDAgEoAwEBuAMDAWsA+AECAwEBMQMCAU0DAgFCAwsBQAMCAScDAgEpAwIBswMFAWkA/AEBAwIBMAMEAUwDAQE9AwEBAQMJAUUDAgETAwEBEwMCASsDAgGvAwQBbAD8ATUDAwFLAwEBPAMHAQEDAQFHAwMBEgMCARQDAQEsAwMBqgMFAWoA/wABAQIDAQE0AwMBSQMCATYDCQEBAwEBSgMBARQDAgEVAwEBLAMCAagDBgFqAP8AAgECAwIBNQMDAUgDAQExAwsBTQMDARUDAQEWAwEBLQMCAaMDBgFqAP8ABQEDAwEBNgMEAUYDAQEuAwkBUwMBARcDAQEVAwIBLgMBAaEDAwEBAwEBawD/AAcBAwMBATcDAgFGAwEBKgMHAVcDAwEXAwIBFQMBAS4DAwGdAwQBbAD/AAkBAwMCATgDAgFEAwEBJwMHAVoDAgEZAwEBFAMCATADAgGZAwUBbAD/AAwBAwMBATgDAwFDAwEBJAMHAVwDAwEZAwEBFQMBATEDAgGXAwMBbAD/ABABAwMBATkDAwFjAwUBAQMBAV4DAwEaAwIBFQMBATIDAgGRAwYBbAD/ABEBAwMCATkDBAE/AwIBGgMLAV8DAwEcAwEBFQMCATIDAwGOAwQBbAD/ABUBAwMBATsDBAE+AwEBFwMHAQEDAQEDAwMBXQMCAQoDAQEUAwEBFQMBATQDBQGIAwQBbAD/ABgBAwMBATsDBwE6AwEBFgMFAQEDAQEHAwIBXAMDAQoDAQEUAwEBFQMBATUDBAGFAwYBawD/ABoBAwMCAT0DBQE5AwEBEwMFAQEDAQELAwEBWwMDAQwDAQETAwEBFQMCATUDAQECAwIBfgMBAQEDBQFuAP8AHAEDAwEBPgMIATUDAQEPAwYBEAMCAVgDBAEOAwEBEwMBARUDAQE1AwEBBAMCAXsDBQEBAwEBbgD/AB4BAwMBAUEDBwEyAwIBCwMHARMDAQFXAwMBEAMCARIDAQEWAwEBMwMBAQcDAgF2AwUBcwD/AB4BBQMBAUIDBgE8AwUBFwMBAVIDBgESAwEBEwMBARUDAgEyAwEBCAMDAXEDBQFxAP8AIwEFAwIBQwMJASsDAgEGAwYBAQMBARgDAgFQAwQBFQMBARQDAQEVAwEBMQMBAQsDAgFtAwQBdAD/ACQBBgMBAUgDBgEuAwUBAQMBAR0DAQFPAwMBFwMBARQDAgEUAwEBMQMBAQ0DAgFoAwMBdwD/ACUBBwMBAUgDAQEBAwgBJQMBAQIDBQEhAwEBSgMGARkDAQEUAwEBFAMBATADAQEQAwIBYgMEAXoA/wAmAQcDAQFLAxABEwMBAQMDAQEBAwcBJAMCAUYDAQEBAwMBHQMCARMDAQEVAwEBLwMBARIDAwFaAwUBAQMBAXwA/wAmAQcDAwFNAxABAQMDAQIDFAEmAwEBRgMFAR8DAQETAwEBFgMBAS0DAQEVAwMBUgMBAQIDBQF8AP8ALAEIAwEBVgMBAQEDGAEBAwEBAQMBASoDAQFBAwYBAQMBAQsDAQEVAwEBEwMBARUDAgErAwIBFwMDAVADBAF9AP8AMAFkAwMBAQMEAQEDAQEBAwEBNgMCAT8DAwEBAwEBDwMBARUDAQEUAwEBFQMBASsDAQEaAwMBSwMEAX0A/wA0AQkDAgFZAwEBQQMBAT0DBAETAwEBFAMBARQDAQEUAwIBKgMCARwDAgEDAwIBAwMBAQQDAQE5AwIBAQMBAQMDAQF7AP8ANQELAwEBWQMBAUEDAQE7AwQBAQMBARIDAgEUAwEBFAMBARQDAQEqAwEBHwMWAQEDAgEBAwEBAQMCASYDAQECAwEBBwMBAXQA/wA8AQoDAgFYAwIBQAMCATcDBQEDAwEBEwMBARQDAgEUAwEBFAMBASgDAgEgAwIBAwMpAQEDBAECAwIBAwMBAQcDAQELAwEBbwD/AEIBCwMCAVcDAQFAAwIBMwMIAQUDAQETAwEBFAMBARQDAQEUAwIBJwMBATcDAQEEAwEBAgMDAQIDGAEBAwEBAgMDAQ0DAQFqAP8ARgENAwIBVgMBAT8DAgEyAwQBCwMBARIDAQEVAwEBEwMBARUDAQEmAwIBVQMCAQMDAgEBAwMBdwD/AEsBDQMBAVYDAgE/AwEBMQMDAQ0DAQESAwEBFQMBARMDAgEUAwEBJgMBAXIDAQFiAP8ATwENAwIBVQMBAUADAQEuAwUBDQMBARMDAQEUAwEBFAMBARQDAgEkAwIBcgMCAWAA/wBQAQ8DAQFVAwEBQAMBASwDAwEBAwIBDQMCARIDAgEUAwEBFAMBARQDAQGZAwEBXAD/AFUBEAMBAVMDAgE/AwIBKwMCAQMDAQEOAwEBEwMBARQDAgETAwIBFAMBASIDAQF0AwIBVwD/AF0BDQMCAVMDAwE+AwEBKgMCAQUDAQEOAwEBEwMBARQDAQEUAwEBFAMBASEDAgE5AAYBBAAFAR4ABAEIAAYBRwD/AGwBDgMBAVQDAQE/AwEBJwMEAQYDAQENAwEBEwMBARUDAQEUAwEBEwMBASEDAgE4AAcBBAAFAQQACgEDAAMBCgAEAQUACQEDABYBEwAEAQMA/wCAAQ8DAQFUAwEBPQMCASYDAwEIAwEBDQMBARMDAQEUAwgBAgMDAQIDAQEEAwMBFAMBAR0DBgEqAwEBCwAfAQMAAwEEAAMBAwAEAQQAIwEQAAcBAwD/AIEBEAMBAVIDAgE9AwEBJAMEAQkDAgENAwEBEwMBAQ4DIgEBAwQBAQMDAQMDAwEYAwcBAQMGAQIDAgEMAwEBDgALAwkAHwEDAAoBBAAqARAABwEDAP8AggERAwEBUQMBAT0DAgEiAwMBCwMCAQ0DAgESAwIBCgMHAQ4DBAEBAwEBAgMeAQEDBwECAwsBBgMZAAMDBQA1AwMACgEEACIBAwAFARAABwEDAP8AggERAwMBUAMBAT0DAQEgAwQBDQMBAQ4DAQETAwEBBQMBAQEDBQEBAwEBJwMBAQIDAQEBAwEBAgMYARUDBwEBAAoDAQEBAwMAQgMEABwBHgAHAQMA/wCGAQ8DAwFOAwIBPQMBAR4DBAEPAwEBDgMBARMDAQEBAwcBAQMBAUMDAQEcABEDAQEEAEMDAwAcAR4A/wCQAREDAgFOAwEBPgMBARsDBAERAwIBDQMBARADBQEBAwEBZgASAQUAYgEQAAcBBgD/AJIBEgMCAU0DAQE9AwEBGgMEARMDAQENAwEBDQMFAQEDAQFVAAUBDgATAQUAYgEDAAgBBQAHAQUA/wCUARIDAQFOAwEBPAMBARkDAwEVAwEBDgMBAQgDBgEBAwEBLgADAQQABwEDAAYBDAAMAQgAGQEFAGIBAwAIAQUACAEEAP8AlAETAwIBTAMBATwDAgEWAwQBFgMCAQ0DAQEIAwQBFAAGARcABAEEABABCQATAQQAGQEFAGIDAQECAP8ArgEUAwIBSwMBATwDAQEVAwMBGQMBAQ4DAQEfAAYBAwAKAQkABQEEAEkBBABjAwIBAQD/AK8BFQMBAUsDAQE8AwEBEgMEARsDAQEMAwIBHwAGAQMACgEEAAoBBABJAQQA/wD/ABkBEgMDAUkDAgE7AwIBEQMCAR0DAQENAwEBFQAHAQMAEwEEAFYBBQD/AP8AGgETAwEBSgMBATwDAQEQAwIBHgMBAQ4DAQEQAAsBAwBtAQUA/wD/ABoBFAMCAUkDAQE8AwEBDgMCAR8DAgENAwIBDQB9AwEBBAD/AP8AGwEVAwEBSAMCAToDAwELAwQBIAMBAQ4DAQEMAH4DAQEEAP8A/wAcARUDAQFIAwEBOwMCAQoDAwEjAwEBDgMBAQcAggEFAP8A/wAcARUDAQFJAwIBOQMDAQcDBAElAwEBDgMBAQMAhQEFAP8A/wAdARUDAQFKAwEBOQMCAQYDBAEmAwEBDgMBAQIAhgEFAP8A/wAeARYDAQFIAwIBOQMBAQQDBAEoAwEBDgCJAQUA/wD/AB4BFwMBAUgDAQE2AwEBAwMBAQIDBAEpAwIBDQCJAQUA/wD/AB4BFwMBAUkDAQEqAwMBAwMBAQIDAQEBAwEBAwMFASwDAQEMAIoBBQD/AP8AHgEZAwEBRwMCASIDBgEDAwEBBAMBAQEDAQEBAwEBAwMEAS4DAQEJAIwBBQD/AP8AHwEaAwEBRgMBAR0DAgEBAwEBGAMCAS8DAgEIAIwBBQD/AP8AHwEbAwEBRgMBARQDAQEBAwEBAQMBAR0DBAE5AIwBBQD/AP8AHwEdAwEBRQMBARADAQEkAwIBOgCNAQUA/wD/ACABHgMBAUMDAQEMAwQBJAMCATkAjwEFAP8A/wAgASADAQFDAwEBCQMCASYDAgExAJcBBgD/AP8AIAEiAwEBQgMBAQYDAgEmAwQBMQCXAQUA/wD/ACEBJAMBAUEDAQECAwIBAQMBASYDAwEzAJcBBQD/AP8AIgEkAwIBPwMDASgDBAE0AJcBBQD/AP8AIgEpAwIBAwMCATMDAQEBAwMBJwMDATIAmwEFAP8A/wAiATQDAQEtAwIBBAMBASQDBAEyAJwBBQD/AP8AIgE3AwEBJwMCASkDBQE0AJwBBQD/AP8AIgE7AwEBIQMCASoDBQE0AJ0BBQD/AP8AIgFdAwEBKQMEATYAngEFAP8A/wAjAVsDAgEoAwMBNwCfAQUA/wD/ACMBPwMBARQDAQEBAwEBAQMEASUDBgE4AJ8BBQD/AP8AIwFBAwEBEQMCASsDBAE6AKABBQD/AP8AJAFCAwEBDAMBAS4DAwE7AKEBBQD/AP8AJAFFAwEBAgMDAS8DBgE8AKEBBQD/AP8AJAF5AwUBPgChAQUA/wD/ACUBdgMEAUEAoQEFAP8A/wAlAXUDBAFCAKEBBQD/AP8AJQF0AwMBRAChAQUA/wD/ACYBbwMGAUUAoQEFAP8A/wAmAW4DAwFJAKEBBQD/AP8AJgFtAwMBSgChAQUA/wD/ACcBbQMBAUsAoQEFAP8A/wAnAbkAoQEFAP8A/wAnAbkAoQEFAP8A/wAnAbcAowEEAP8A/wApAbYAowEEAP8A/wApAbYAowEEAP8A/wApAbcAogEEAP8A/wApAW0DAQFJAKIBBAD/AP8AKgFsAwEBSgChAQQA/wD/ACoBawMCAUoAoQEEAP8A/wAqAbgAmwEKAP8A/wApAWgDAwFOAJoBDgD/AP8AJgFkAwIBAQMBAQQDAgFKAJoBDgD/AP8AJgFhAwIBCwMCAUoAmAEOAP8A/wAmAV8DAgEPAwEBSQCYAQ4A/wD/ACYBXgMCARADAwFIAP8A/wDMAVwDAQEUAwIBSAD/AP8AywFcAwEBFQMBAUkA/wD/AMoBWgMCARcDAQFIAP8A/wDKAVkDAgEYAwEBAQMBAUcA/wD/AMkBVwMCARwDAgFGAP8A/wDKAVYDAQEdAwEBSAD/AP8AyQFVAwEBZwD/AP8AyQFUAwIBHQMBAUkA/wD/AMkBUwMBAWkA/wD/AMkBUwMBAR0DAgFKAP8A/wDKAVADAgFqAP8A/wDKAVADAQEeAwIBSwD/AP8AygFQAwEBawD/AP8AygFwAwEBSwD/AP8AywFvAwEBFAMBATYA/wD/AMsBTgMBATYDAQE1AP8A/wDMAU0DAQEgAwIBSgD/AP8AzAFvAwEBFAMBATYA/wD/AMsBTQMBASIDAQEUAwEBNQD/AP8AzAFLAwEBOQMBATQA/wD/AMwBbwMBARUDAgEzAP8A/wDNAUoDAQEgAwUBSgD/AP8AzAFKAwEBGwMBAQEDAQEBAwIBGAMBATUA/wD/AM0BSQMBARoDAwEHAwEBFAMBATUA/wD/AM4BXgMDAQEDAQEKAwIBEwMBATUA/wD/AM4BSAMBARIDAQEBAwEBEAMBARMDAQEPAwIBJAD/AP8AzgFIAwEBDgMCAQEDAQE3AwEBJgD/AP8AzQFIAwEBCwMBAQEDAgEWAwEBEwMBAQ4DAQEnAP8A/wDOAUcDAQEIAwEBAQMBARsDBQEOAwEBDQMCAScA/wD/AM4BRwMBAQYDAgElAwIBAQMEAQEDAwEOAwEBKQD/AP8AzgFHAwEBAwMBAQEDAgEfAwEBDgMBAQQDAgEBAwEBMwD/AP8AzgFJAwEBJAMBARYDAQEBAwIBAgMCASsA/wD/AM4BRwMCASQDAQEdAwEBLAD/AP8AzgFuAwEBHQMBASwA/wD/AM4BRgMBAScDAQEcAwIBKwD/AP8AzgFGAwEBJwMBAUkA/wD/AM8BRQMBAUUDAQEsAP8A/wDOAUUDAQEnAwIBHAMCASsA/wD/AM4BbgMBAR0DAQErAP8A/wDPAUUDAQEoAwEBHQMBASoA/wD/AM8BbgMBAR0DAgEqAP8A/wDPAUQDAQEoAwEBHgMBASoA/wD/AM8BRAMBASkDAQEeAwEBKgD/AP8AzwFDAwEBKQMCAR0DAgEpAP8A/wDPAW4DAQFIAP8A/wDQAYwDAQEpAP8A/wDRAUIDAQEpAwEBHgMCASkA/wD/ANABbQMBAR4DAQEpAP8A/wDRAUEDAQEqAwIBHgMBASgA/wD/ANIBiwMCASgA/wD/ANEBQAMBASsDAQEfAwEBKAD/AP8A0gFrAwIBHwMBASgA/wD/ANIBawMBAR8DAQEoAP8A/wDTAT4DAQErAwEBHwMBASkA/wD/ANMBPQMBAUwDAQEoAP8A/wDUAWkDAQEfAwIBKAD/AP8A1AFpAwEBHwMBASgA/wD/ANUBiQMBASgA/wD/ANUBZwMBAUkA/wD/ANYBZgMCAR8DAQEpAP8A/wDWAYYDAgEoAP8A/wDXATcDAQEsAwIBIAMBASgA/wD/ANgBNgMBAS0DAQEhAwEBKAD/AP8A2AE1AwEBTgMCASkA/wD/ANgBYgMCASADAQEqAP8A/wDYAWIDAQEhAwEBKQD/AP8A2gEyAwEBLAMCASEDAgEoAP8A/wDbAV8DAQEiAwEBKQD/AP8A2wEwAwEBLgMBAUwA/wD/ANwBXAMCASEDAQEqAP8A/wDdAS0DAQEuAwEBIgMBASoA/wD/AN4BWwMBASIDAQEpAP8A/wDgAVgDAQFNAP8A/wDiAVcDAQEiAwEBKQD/AP8A5AElAwEBUgMBASgA/wD/AOcBJAMBAS4DAQEiAwEBKAD/AP8A6QEiAwEBUgMBAScA/wD/AOsBIQMBAS0DAQEiAwEBKAD/AP8A7gEfAwEBLAMBAUsA/wD/APMBGgMCASsDAQEiAwEBKAD/AP8A9gEYAwEBKwMBASMDAQEnAP8A/wD8ARMDAQEqAwEBIgMCASgA/wD/APwBEgMCASkDAQEjAwEBKAD/AP8A/wABAQ8DAQEpAwIBIgMBASgA/wD/AP8AAQE5AwEBTAD/AP8A/wACATkDAQEiAwEBKAD/AP8A/wAFAQwDAQFMAwEBJwD/AP8A/wAHAQwDAQEoAwEBSgD/AP8A/wAHAQwDAgEnAwEBIgMCASYA/wD/AP8ACAEMAwEBJwMBASMDAQElAP8A/wD/AAoBDAMBAUoDAQEkAP8A/wD/AAwBCwMCASMDAQEBAwEBIwMBASMA/wD/AP8ADQEvAwEBAQMBAQEDAQEiAwEBIgD/AP8A/wAPAQsDAQEgAwIBBAMCASEDAgEhAP8A/wD/ABABCgMBAR8DAQEHAwEBAQMBAUEA/wD/AP8AEQELAwEBHAMCAQoDAQEfAwIBHwD/AP8A/wATAQsDAQEaAwIBDAMBAR8DAQEeAP8A/wD/ABUBIwMCAQ4DAgEeAwEBHQD/AP8A/wAWAQoDAQEXAwIBEAMBAR4DAgEbAP8A/wD/ABcBCgMCARQDAgETAwEBHgMBARoA/wD/AP8AGAELAwEBEwMCATIDAgEaAP8A/wD/ABgBCwMBARADAQEBAwEBNQMBARkA/wD/AP8AGgEKAwEBCwMFARgDAQEgAwEBFwD/AP8A/wAbAQsDAQEGAwQBHQMBASADAQEWAP8A/wD/AB0BCwMBAQIDAgEBAwEBAQMBAR4DAgEfAwEBFgD/AP8A/wAeAQYDBgEBAwEBJAMBASADAQEVAP8A/wD/AB4BAQMBAQEDBAEsAwEBHwMCARQA/wD/AP8AHgMCAQgDAgEoAwEBHwMBARMA/wD/AP8AHwE0AwIBHQMCARMA/wD/AP8AHwELAwEBKQMBAR4DAQETAP8A/wD/ACABCgMBASoDAQEeAwEBEgD/AP8A/wAgAQoDAQEqAwEBAQMBAR0DAQEQAP8A/wD/ACABCwMBASwDAgEsAP8A/wD/ACABDAMBAS0DAQEcAwEBDwD/AP8A/wAeAVgDAQEQAP8A/wD/AB0BDwMBAS0DAQEsAP8A/wD/ABoBQQMBARoDAQEQAP8A/wD/ABgBFAMBAUkDAQEQAP8A/wD/ABgBIgMCAR8DAQErAP8A/wD/ABgBIQMCASADAQEYAwMBEAD/AP8A/wAZAR8DAQERAwEBEAMBARgDAQESAP8A/wBO","strand":[[57.93,100.27,7],[200.17,104.86,163.04,108.28,7],[146.83,21.98,5]],"A":[2.13684620629607,-3.0914686895571464],"T":[120.2023466679376,582.4015098437578],"ox":189.59,"oy":7.71};
    let dataGrund = null;
    const byggDataGrund = () => {
      if (dataGrund) return dataGrund;
      const dx0 = DG.x0, dz0 = DG.z0, dnx = DG.nx, dnz = DG.nz, DW = dnx + 1;
      const hb = atob(DG.h), dh = new Float32Array(DW * (dnz + 1)).fill(-1.4);
      { let k = 0; for (let i = 0; i < hb.length && k < dh.length; i++) { const b = hb.charCodeAt(i); if (b === 255) { k += hb.charCodeAt(++i); } else dh[k++] = b * 0.05 - 1.4; } }
      const Hd = (x, z) => { const fx = x - dx0, fz = z - dz0; if (fx < 0 || fz < 0 || fx >= dnx || fz >= dnz) return -1.4; const i = Math.floor(fx), j = Math.floor(fz), u = fx - i, v = fz - j, k = j * DW + i; return (dh[k] * (1 - u) + dh[k + 1] * u) * (1 - v) + (dh[k + DW] * (1 - u) + dh[k + DW + 1] * u) * v; };
      // klassmask: 0 hav, 1 land, 2 park, 3 väg
      const P = DG.tpu, KW = dnx * P, KH = dnz * P, kl = new Uint8Array(KW * KH), kb = atob(DG.k);
      { let k = 0; for (let i = 0; i < kb.length; i += 2) { const v = kb.charCodeAt(i), n = kb.charCodeAt(i + 1); kl.fill(v, k, k + n); k += n; } }
      const kAt = (i, j) => (i < 0 || j < 0 || i >= KW || j >= KH) ? 0 : kl[j * KW + i];
      const duk = document.createElement('canvas'); duk.width = KW; duk.height = KH;
      const c2 = duk.getContext('2d'), bild = c2.createImageData(KW, KH), pix = bild.data;
      const hex = (h) => [parseInt(h.slice(1, 3), 16), parseInt(h.slice(3, 5), 16), parseInt(h.slice(5, 7), 16)];
      const cLag = hex('#a3cf78'), cHog = hex('#6a9e4c'), cSten = hex('#a8a293'), cSand = hex('#ecdcae'), cPark = hex('#86bf62'), cVag = hex('#eef0ec'), cBort = hex('#c3c9b6'), cBotten = hex('#d4c08a');
      const AR = DG.A[0], AI = DG.A[1], TR = DG.T[0], TI = DG.T[1];
      const utanforM = (mx, my) => Math.max(Math.min(1, Math.max(0, (my - 745) / 45)), Math.min(1, Math.max(0, (480 - mx) / 25)) * Math.min(1, Math.max(0, (my - 600) / 25)));
      const sD = (px, pz, ax, az, bx, bz) => { const ex = bx - ax, ez = bz - az, t = Math.max(0, Math.min(1, ((px - ax) * ex + (pz - az) * ez) / (ex * ex + ez * ez + 1e-9))); return Math.hypot(px - ax - t * ex, pz - az - t * ez); };
      const strandW = (x, z) => { let w = 0; DG.strand.forEach((q) => { const sg = q.length > 3, d = sg ? sD(x, z, q[0], q[1], q[2], q[3]) : Math.hypot(x - q[0], z - q[1]), r = sg ? q[4] : q[2]; w = Math.max(w, Math.min(1, Math.max(0, (r - d) / (r * 0.3)))); }); return w; };
      const mix = (a, b, t) => [a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t, a[2] + (b[2] - a[2]) * t];
      for (let j = 0; j < KH; j++) for (let i = 0; i < KW; i++) {
        const o = (j * KW + i) * 4, v = kl[j * KW + i], x = dx0 + (i + 0.5) / P, z = dz0 + (j + 0.5) / P; let c;
        if (v === 0) c = cBotten;
        else {
          const h = Hd(x, z), t = Math.min(1, Math.max(0, (h - 0.62) / 5)), n = (Math.sin(i * 0.11) * Math.cos(j * 0.09) + Math.sin(i * 0.03 + j * 0.04)) * 0.035;
          c = mix(cLag, cHog, t + n);
          let kust = 99; for (let r = 1; r <= 5 && kust > 5; r++) if (!kAt(i + r, j) || !kAt(i - r, j) || !kAt(i, j + r) || !kAt(i, j - r)) kust = r;
          const sw = kust <= 5 ? strandW(x, z) : 0;
          if (sw > 0.2 && h < 2.4) c = mix(c, cSand, Math.min(1, sw * 1.3));
          else if (kust <= 3) c = mix(c, cSten, kust === 1 ? 0.9 : kust === 2 ? 0.7 : 0.35);
          if (v === 2) c = cPark;
          if (v === 3) c = cVag;
          const f = utanforM(AR * x - AI * z + TR, AI * x + AR * z + TI) * 0.8;
          if (f > 0) c = mix(c, cBort, f);
        }
        pix[o] = c[0]; pix[o + 1] = c[1]; pix[o + 2] = c[2]; pix[o + 3] = 255;
      }
      c2.putImageData(bild, 0, 0);
      try { const d2 = document.createElement('canvas'); d2.width = KW; d2.height = KH; const e2 = d2.getContext('2d'); e2.filter = 'blur(0.6px)'; e2.drawImage(duk, 0, 0); if (e2.filter === 'blur(0.6px)') { c2.clearRect(0, 0, KW, KH); c2.drawImage(d2, 0, 0); } } catch (e) {}
      const tx = new T.CanvasTexture(duk); tx.encoding = T.sRGBEncoding; tx.anisotropy = 8;
      const gd = new T.PlaneGeometry(dnx, dnz, dnx, dnz); gd.rotateX(-Math.PI / 2);
      const ps = gd.attributes.position, uv = gd.attributes.uv;
      for (let i = 0; i < ps.count; i++) { const x = ps.getX(i) + dx0 + dnx / 2, z = ps.getZ(i) + dz0 + dnz / 2; ps.setX(i, x); ps.setZ(i, z); ps.setY(i, Hd(x, z)); uv.setXY(i, (x - dx0) / dnx, 1 - (z - dz0) / dnz); }
      gd.computeVertexNormals();
      const mesh = new T.Mesh(gd, new T.MeshStandardMaterial({ map: tx, roughness: 1 })); mesh.receiveShadow = true; mesh.visible = false; sc.add(mesh);
      dataGrund = { mesh, H: Hd }; return dataGrund;
    };
    let markAkt = null, grundAkt = 'ritad';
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
    const basStart = N0();
    // stugraden 17–39 längs vägen
    const ang = -Math.atan2(47 - 81.5, 115 - 73.5);
    for (let i = 0; i < 20; i++) { const t = i / 19; const x = 75.5 + t * 41.5, z = 83.5 - t * 34.5; hus(x + 1.6, z + 1.8, 2.6, 2.2, 1.7, '#3d4248', '#b8322a', ang); }
    [[65, 100], [65, 104], [68, 108], [68, 110.5], [69, 113], [66, 106]].forEach(([x, z]) => hus(x, z, 2.4, 2, 1.6, '#f4efe2', '#4a5058', 0));
    [[81, 106.5], [82.5, 109], [83.5, 111.5], [84.5, 114], [79, 116]].forEach(([x, z]) => hus(x, z, 2.4, 2, 1.6, '#3d4248', '#5a6168', 0.3));
    [[86, 120], [89.5, 120], [86, 123.5], [89.5, 123.5]].forEach(([x, z]) => hus(x, z, 2.6, 2.2, 1.7, '#40464d', '#6b737b', 0));
    [[77, 126], [83, 130], [84, 126]].forEach(([x, z]) => hus(x, z, 2.4, 2, 1.6, '#b8322a', '#3a3f45', 0));
    [[15, 156], [21, 154], [27, 158], [31, 160]].forEach(([x, z]) => hus(x, z, 2.4, 2, 1.6, '#b8322a', '#3a3f45', 0.2));
    const basHus = new T.Group(); sc.children.slice(basStart).forEach((o) => basHus.add(o)); sc.add(basHus);
    let s0 = N0(); hus(59.5, 107.5, 9, 5, 3.2, '#a0452f', '#4a3b33', 0.4); lada(61, 111, 10, 2.5, 0.4, '#c79a62', 0.4); samla('restaurang', 'Restaurang Havsviken', 60, 109, ['restaurang'], s0);
    s0 = N0(); hus(80.5, 99.5, 7, 4, 2.6, '#a0452f', '#3a3f45', 0.2); hus(81, 103.5, 6, 3.5, 2.4, '#a0452f', '#3a3f45', 0.2); samla('centrala', 'Servicehus Centrala', 80.7, 101.5, ['servicec'], s0);
    s0 = N0(); hus(121, 44, 8, 4, 2.6, '#a0452f', '#3a3f45', ang); samla('vastra', 'Servicehus Västra', 121, 44, ['servicev'], s0);
    s0 = N0(); hus(121.5, 128, 9, 4.5, 2.8, '#a0452f', '#3a3f45', 0.1); samla('ostra', 'Servicehus Östra', 121.5, 128, ['serviceo'], s0);
    basHus.add(hus(67, 77, 4, 4, 3.6, '#a0452f', '#3a3f45', 0));
    basHus.add(lada(62.2, 102, 3, 2.2, 1.6, '#f2f4f6', 0.3));          // Beach lounge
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
    { const ps0 = N0(); [[186, 93.5, '#2e6ea6'], [189.5, 97, '#f0b44c'], [187, 100.5, '#2e6ea6'], [52, 97.5, '#f0b44c'], [55, 101, '#2e6ea6']].forEach(([x, z, c]) => parasoll(x, z, c)); sc.children.slice(ps0).forEach((o) => basHus.add(o)); }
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
    kajaker.forEach((k) => basHus.add(k));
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
      const G = Object.keys(REG).filter((gid) => { const R = REG[gid]; return R.g.visible && (Math.abs(R.g.position.x - R.cx) > 0.05 || Math.abs(R.g.position.z - R.cz) > 0.05 || Math.abs(R.g.rotation.y) > 0.01); }).map((gid) => [REG[gid].g.position.x, REG[gid].g.position.z, radie[gid] * 0.9]);
      instLista.forEach(({ im, lista }) => { lista.forEach((tr, i) => { const dolj = G.some(([x, z, r]) => Math.hypot(tr[0] - x, tr[1] - z) < r) || (this._dolj && this._dolj(tr[0], tr[1])); oInst.position.set(tr[0], H(tr[0], tr[1]) - 0.1, tr[1]); oInst.scale.setScalar(dolj ? 0.0001 : tr[2]); oInst.rotation.set(0, tr[3] * 6.28, 0); oInst.updateMatrix(); im.setMatrixAt(i, oInst.matrix); }); im.instanceMatrix.needsUpdate = true; });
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
    // ===== Redigeringsverktyg: stugor, föremål, områden, linjer, träd och symboler =====
    // Allt som läggs till sparas som ett "tillägg" (JSON) och ritas ovanpå modellen.
    const RED = {}; this._red = RED;
    const tom = () => ({ v: 2, stugor: [], foremal: [], omr: [], linjer: [], trad: { add: [], del: [] }, ikoner: {}, lager: [], bas: {}, poi: { andra: {}, nya: [] }, nrVisa: false, underlag: { dx: 0, dz: 0, s: 1, r: 0 }, gnamn: {}, borttagna: [] });
    const rensa = (d) => {
      const t = tom(); if (!d || typeof d !== 'object') return t;
      Object.keys(t).forEach((k) => { if (d[k] !== undefined) t[k] = d[k]; });
      if (!t.trad || typeof t.trad !== 'object') t.trad = { add: [], del: [] }; t.trad.add = t.trad.add || []; t.trad.del = t.trad.del || [];
      t.ikoner = t.ikoner || {}; if (!Array.isArray(t.lager)) t.lager = []; if (!t.bas || typeof t.bas !== 'object') t.bas = {};
      if (!t.poi || typeof t.poi !== 'object') t.poi = { andra: {}, nya: [] }; t.poi.andra = t.poi.andra || {}; t.poi.nya = Array.isArray(t.poi.nya) ? t.poi.nya : [];
      if (!t.underlag || typeof t.underlag !== 'object') t.underlag = { dx: 0, dz: 0, s: 1, r: 0 };
      if (!t.gnamn || typeof t.gnamn !== 'object') t.gnamn = {}; if (!Array.isArray(t.borttagna)) t.borttagna = [];
      ['stugor', 'foremal', 'omr', 'linjer'].forEach((k) => { if (!Array.isArray(t[k])) t[k] = []; });
      return t;
    };
    const TNYCKEL = 'dragso-karta3d-tillagg-v1';
    let TL = tom();
    if (this.props.tillagg && typeof this.props.tillagg === 'object') TL = rensa(this.props.tillagg);
    else if (!this.props.paSajt) { try { TL = rensa(JSON.parse(window.localStorage.getItem(TNYCKEL) || 'null')); } catch (e) {} }
    this._tlSparad = JSON.stringify(TL);
    this.tillagg = () => JSON.parse(JSON.stringify(TL));
    const arO = this.arOsparat, msp = this.markeraSparat;
    this.arOsparat = () => arO() || JSON.stringify(TL) !== this._tlSparad;
    this.markeraSparat = () => { this._tlSparad = JSON.stringify(TL); msp(); try { window.localStorage.removeItem(LNYCKEL); } catch (e) {} };
    const LNYCKEL = 'dragso-karta3d-osparat';
    const TG = new T.Group(); sc.add(TG);
    const PRE = new T.Group(); sc.add(PRE);
    const hex = (c) => new T.Color(c);
    const MM = {}; const MT = (c) => MM[c] || (MM[c] = new T.MeshStandardMaterial({ color: c, roughness: 0.8, flatShading: true }));
    const groundY = (x, z) => Math.max(H(x, z), 0.45);
    const inPoly = (x, z, p) => inP(x, z, p);
    const polyArea = (p) => { let a = 0; for (let i = 0, j = p.length - 1; i < p.length; j = i++) a += (p[j][0] + p[i][0]) * (p[j][1] - p[i][1]); return Math.abs(a / 2); };
    const langstaVinkel = (p, sluten) => { let best = 0, ang = 0; const n = sluten ? p.length : p.length - 1; for (let i = 0; i < n; i++) { const a = p[i], b = p[(i + 1) % p.length]; const L = Math.hypot(b[0] - a[0], b[1] - a[1]); if (L > best) { best = L; ang = Math.atan2(b[1] - a[1], b[0] - a[0]); } } return ang; };
    let rseed = 1; const rr = () => { rseed = (rseed * 16807) % 2147483647; return (rseed - 1) / 2147483646; };
    const fro = (p) => { let s = 0; p.forEach(([x, z]) => { s += x * 7.13 + z * 3.71; }); rseed = Math.abs(Math.floor(s * 1000)) % 2147483646 + 1; };
    // ---- byggare ----
    const STUGA = { s: [2.2, 1.8, 1.45, 'Liten stuga'], m: [3.0, 2.2, 1.65, 'Mellanstor stuga'], l: [4.2, 2.8, 1.95, 'Stor stuga'] };
    const SFARG = { rod: ['#b8322a', '#3a3f45', '#f4efe2'], mork: ['#3d4248', '#6b737b', '#e8e2d2'], vit: ['#f4efe2', '#4a5058', '#2e6ea6'] };
    const byggStuga = (u) => {
      const [w, d, h] = STUGA[u.s] || STUGA.m, [vagg, tak, list] = SFARG[u.f] || SFARG.rod, g = new T.Group();
      const add = (geo, c, x, y, z) => { const m = new T.Mesh(geo, MT(c)); m.position.set(x, y, z); m.castShadow = true; m.receiveShadow = true; g.add(m); return m; };
      add(new T.BoxGeometry(w + 0.2, 0.9, d + 0.2), '#8f969b', 0, -0.35, 0);
      add(new T.BoxGeometry(w, h, d), vagg, 0, h / 2 + 0.1, 0);
      const s = new T.Shape(); s.moveTo(-d / 2 - 0.25, 0); s.lineTo(d / 2 + 0.25, 0); s.lineTo(0, h * 0.55); s.lineTo(-d / 2 - 0.25, 0);
      const tg = new T.ExtrudeGeometry(s, { depth: w + 0.4, bevelEnabled: false }); tg.translate(0, 0, -(w + 0.4) / 2); tg.rotateY(Math.PI / 2);
      add(tg, tak, 0, h + 0.1, 0);
      add(new T.BoxGeometry(0.5, 0.95, 0.06), '#2b2f33', -w * 0.2, 0.58, d / 2 + 0.02);
      add(new T.BoxGeometry(0.6, 0.45, 0.06), '#bfe3f5', w * 0.22, h * 0.6, d / 2 + 0.02);
      add(new T.BoxGeometry(0.68, 0.53, 0.04), list, w * 0.22, h * 0.6, d / 2 + 0.005);
      add(new T.BoxGeometry(w * 0.8, 0.12, 0.9), '#a37a48', 0, 0.12, d / 2 + 0.45);
      return g;
    };
    const FOREMAL = {
      servicehus: 'Servicehus', servicehusS: 'Litet servicehus', bastu: 'Bastu', grillkata: 'Grillkåta', cykel: 'Cykelställ', badbrygga: 'Badbrygga', husbil: 'Husbil', husvagn: 'Husvagn', husvagnF: 'Husvagn med förtält', bil: 'Bil', bank: 'Bänk', bord: 'Picknickbord', grill: 'Grillplats', flagga: 'Flaggstång', bat: 'Roddbåt', sopor: 'Sopstation', skylt: 'Skylt', gunga: 'Gunga', parasoll: 'Parasoll'
    };
    const byggForemal = (u) => {
      if (u.t && u.t.indexOf('m:') === 0) return byggModell(u.t.slice(2));
      const g = new T.Group(); const add = (geo, c, x, y, z, ry) => { const m = new T.Mesh(geo, MT(c)); m.position.set(x, y, z); if (ry) m.rotation.y = ry; m.castShadow = true; m.receiveShadow = true; g.add(m); return m; };
      const tra = '#a37a48', mork = '#6b4b2e';
      if (u.t === 'servicehus' || u.t === 'servicehusS') {
        const stor = u.t === 'servicehus', w = stor ? 6.8 : 3.8, d = stor ? 3.4 : 2.8, h = stor ? 2.5 : 2.2, nd = stor ? 4 : 2;
        add(new T.BoxGeometry(w + 0.3, 0.9, d + 0.3), '#8f969b', 0, -0.35, 0);
        add(new T.BoxGeometry(w, h, d), '#a0452f', 0, h / 2 + 0.1, 0);
        const sh = new T.Shape(); sh.moveTo(-d / 2 - 0.35, 0); sh.lineTo(d / 2 + 0.35, 0); sh.lineTo(0, h * 0.5); sh.lineTo(-d / 2 - 0.35, 0);
        const tg = new T.ExtrudeGeometry(sh, { depth: w + 0.5, bevelEnabled: false }); tg.translate(0, 0, -(w + 0.5) / 2); tg.rotateY(Math.PI / 2);
        add(tg, '#3a3f45', 0, h + 0.1, 0);
        for (let i = 0; i < nd; i++) { const x = -w / 2 + w * (i + 0.5) / nd; add(new T.BoxGeometry(0.6, 1.2, 0.06), '#f4efe2', x, 0.7, d / 2 + 0.02); add(new T.BoxGeometry(0.5, 1.1, 0.07), '#2b2f33', x, 0.68, d / 2 + 0.03); }
        [-1, 1].forEach((sd) => { add(new T.BoxGeometry(0.06, 0.5, 0.9), '#bfe3f5', sd * (w / 2 + 0.01), h * 0.62, 0); });
        add(new T.BoxGeometry(0.9, 0.45, 0.06), '#035a92', 0, h - 0.2, d / 2 + 0.05); add(new T.BoxGeometry(0.6, 0.12, 0.07), '#ffffff', 0, h - 0.2, d / 2 + 0.06);
        add(new T.BoxGeometry(w * 0.9, 0.12, 1.0), '#9aa3a8', 0, 0.12, d / 2 + 0.5);
      }
      else if (u.t === 'bil' || u.t === 'husbil' || u.t === 'husvagn' || u.t === 'husvagnF') {
        const v = u.v || 0, hjul = (x, z, r) => { const w = new T.Mesh(new T.CylinderGeometry(r, r, 0.18, 10), MT('#1f2124')); w.rotation.x = Math.PI / 2; w.position.set(x, r, z); g.add(w); };
        if (u.t === 'bil') {
          const c = ['#e8463a', '#2e6ea6', '#f4f4f4', '#40464d', '#f0b44c', '#7a8792'][v % 6];
          add(new T.BoxGeometry(1.9, 0.42, 0.85), c, 0, 0.38, 0); add(new T.BoxGeometry(1.05, 0.36, 0.78), c, -0.1, 0.76, 0); add(new T.BoxGeometry(1.07, 0.24, 0.8), '#2c4f6b', -0.1, 0.78, 0);
          [[-0.62, -0.42], [0.62, -0.42], [-0.62, 0.42], [0.62, 0.42]].forEach(([x, z]) => hjul(x, z, 0.2));
        } else if (u.t === 'husbil') {
          const rand = ['#2e6ea6', '#c0392b', '#5a6168', '#2f8a47'][v % 4];
          add(new T.BoxGeometry(3.0, 1.15, 1.15), '#f6f6f2', -0.2, 0.95, 0); add(new T.BoxGeometry(0.75, 0.75, 1.1), '#f6f6f2', 1.55, 0.72, 0); add(new T.BoxGeometry(0.06, 0.4, 0.95), '#2c4f6b', 1.93, 0.85, 0);
          add(new T.BoxGeometry(1.0, 0.45, 1.15), '#f6f6f2', 1.2, 1.55, 0); add(new T.BoxGeometry(3.02, 0.12, 1.17), rand, -0.2, 0.7, 0);
          add(new T.BoxGeometry(0.7, 0.32, 0.04), '#2c4f6b', -0.6, 1.15, 0.58); add(new T.BoxGeometry(0.5, 0.32, 0.04), '#2c4f6b', 0.5, 1.15, 0.58); add(new T.BoxGeometry(0.4, 0.8, 0.04), '#d5dadd', 0.0, 0.85, 0.58);
          [[-1.1, -0.5], [1.3, -0.5], [-1.1, 0.5], [1.3, 0.5]].forEach(([x, z]) => hjul(x, z, 0.26));
        } else {
          const kropp = ['#ffffff', '#f3f0e6', '#e8f1f8'][v % 3];
          add(new T.BoxGeometry(2.4, 1.2, 1.15), kropp, 0, 0.88, 0); add(new T.BoxGeometry(2.42, 0.1, 1.17), '#8a8f94', 0, 0.55, 0);
          add(new T.BoxGeometry(0.8, 0.35, 0.04), '#2c4f6b', -0.45, 1.08, 0.58); add(new T.BoxGeometry(0.35, 0.8, 0.04), '#d5dadd', 0.65, 0.82, 0.58); add(new T.BoxGeometry(0.06, 0.3, 0.8), '#2c4f6b', -1.21, 1.05, 0);
          const dr = new T.Mesh(new T.CylinderGeometry(0.04, 0.04, 0.9, 5), MT('#40464d')); dr.rotation.z = Math.PI / 2; dr.position.set(1.62, 0.35, 0); g.add(dr);
          hjul(0, -0.58, 0.24); hjul(0, 0.58, 0.24);
          if (u.t === 'husvagnF') { const tc = ['#8a8f94', '#b9bcc0', '#6d7378', '#c7c2b4', '#2e6ea6'][v % 5]; add(new T.BoxGeometry(2.0, 1.15, 1.25), tc, 0.05, 0.6, 1.2); add(new T.BoxGeometry(2.04, 0.08, 1.29), '#ffffff', 0.05, 1.18, 1.2); add(new T.BoxGeometry(0.5, 0.75, 0.04), '#3f4448', 0.2, 0.42, 1.84); }
        }
      }
      else if (u.t === 'bastu') { add(new T.BoxGeometry(2.6, 0.5, 2.2), '#8f969b', 0, -0.15, 0); add(new T.BoxGeometry(2.4, 1.7, 2.0), '#b07a43', 0, 0.95, 0); const sh = new T.Shape(); sh.moveTo(-1.15, 0); sh.lineTo(1.15, 0); sh.lineTo(0, 0.7); sh.lineTo(-1.15, 0); const tg = new T.ExtrudeGeometry(sh, { depth: 2.7, bevelEnabled: false }); tg.translate(0, 0, -1.35); tg.rotateY(Math.PI / 2); add(tg, '#3a3f45', 0, 1.8, 0); add(new T.CylinderGeometry(0.12, 0.12, 0.9, 6), '#333333', 0.7, 2.4, -0.4); add(new T.BoxGeometry(0.5, 1.1, 0.06), '#5b3d22', -0.5, 0.65, 1.02); add(new T.BoxGeometry(2.4, 0.1, 0.9), tra, 0, 0.15, 1.45); }
      else if (u.t === 'grillkata') { const n = 6; add(new T.CylinderGeometry(1.7, 1.7, 1.1, n), '#8b6b4a', 0, 0.55, 0); add(new T.ConeGeometry(2.0, 2.0, n), '#3a3f45', 0, 2.1, 0); add(new T.CylinderGeometry(0.12, 0.12, 0.8, 6), '#333333', 0, 3.2, 0); add(new T.BoxGeometry(0.6, 0.9, 0.08), '#2b2f33', 0, 0.45, 1.5); }
      else if (u.t === 'cykel') { add(new T.BoxGeometry(2.4, 0.06, 0.06), '#7d868d', 0, 0.45, 0); [-1.1, 1.1].forEach((x) => add(new T.BoxGeometry(0.06, 0.45, 0.06), '#7d868d', x, 0.22, 0)); [-0.7, 0, 0.7].forEach((x, i) => { const c = ['#e8463a', '#2e6ea6', '#2f8a47'][i]; [-0.35, 0.35].forEach((z) => { const w = new T.Mesh(new T.TorusGeometry(0.22, 0.03, 4, 12), MT('#1f2124')); w.position.set(x, 0.24, z); g.add(w); }); add(new T.BoxGeometry(0.05, 0.05, 0.7), c, x, 0.4, 0); add(new T.BoxGeometry(0.05, 0.3, 0.05), c, x, 0.5, 0.3); }); }
      else if (u.t === 'badbrygga') { add(new T.BoxGeometry(3.0, 0.25, 3.0), '#b48a55', 0, 0.12, 0); for (let i = 0; i < 6; i++) add(new T.BoxGeometry(0.05, 0.02, 3.02), '#7a5634', -1.25 + i * 0.5, 0.26, 0); [-0.25, 0.25].forEach((x) => add(new T.BoxGeometry(0.05, 0.9, 0.05), '#d0d4d8', x, 0.5, 1.45)); [[-1.4, -1.4], [1.4, -1.4], [-1.4, 1.4], [1.4, 1.4]].forEach(([x, z]) => add(new T.CylinderGeometry(0.18, 0.18, 0.3, 8), '#f0b44c', x, -0.05, z)); }
      else if (u.t === 'bank') { add(new T.BoxGeometry(1.6, 0.08, 0.45), tra, 0, 0.45, 0); add(new T.BoxGeometry(1.6, 0.4, 0.06), tra, 0, 0.72, -0.22); [-0.65, 0.65].forEach((x) => add(new T.BoxGeometry(0.08, 0.45, 0.4), mork, x, 0.22, 0)); }
      else if (u.t === 'bord') { add(new T.BoxGeometry(1.6, 0.08, 0.7), tra, 0, 0.75, 0); [-0.6, 0.6].forEach((z) => add(new T.BoxGeometry(1.6, 0.07, 0.3), tra, 0, 0.42, z)); [-0.6, 0.6].forEach((x) => add(new T.BoxGeometry(0.08, 0.75, 1.5), mork, x, 0.37, 0)); }
      else if (u.t === 'grill') { for (let i = 0; i < 9; i++) { const a = i * 0.698; add(new T.DodecahedronGeometry(0.22, 0), '#9aa3a8', Math.cos(a) * 0.65, 0.12, Math.sin(a) * 0.65); } add(new T.CylinderGeometry(0.45, 0.4, 0.1, 10), '#2b2f33', 0, 0.12, 0); [-0.9, 0.9].forEach((x) => add(new T.BoxGeometry(0.3, 0.35, 1.2), tra, x * 1.4, 0.18, 0)); }
      else if (u.t === 'flagga') { add(new T.CylinderGeometry(0.05, 0.07, 5, 6), '#f4f4f4', 0, 2.5, 0); add(new T.BoxGeometry(0.04, 0.7, 1.1), '#0a5fa8', 0, 4.55, 0.6); add(new T.BoxGeometry(0.05, 0.14, 1.1), '#f6c400', 0, 4.55, 0.6); add(new T.BoxGeometry(0.05, 0.7, 0.14), '#f6c400', 0, 4.55, 0.42); }
      else if (u.t === 'bat') { const sk = new T.Shape(); sk.moveTo(-1.2, 0); sk.quadraticCurveTo(-1.2, 0.55, 0, 0.55); sk.quadraticCurveTo(1.2, 0.55, 1.6, 0); sk.quadraticCurveTo(1.2, -0.55, 0, -0.55); sk.quadraticCurveTo(-1.2, -0.55, -1.2, 0); const eg = new T.ExtrudeGeometry(sk, { depth: 0.4, bevelEnabled: false }); eg.rotateX(Math.PI / 2); add(eg, '#f4f4f4', 0, 0.45, 0); add(new T.BoxGeometry(2.4, 0.06, 0.9), '#c0392b', 0.1, 0.47, 0); add(new T.BoxGeometry(0.2, 0.06, 0.9), tra, 0.2, 0.5, 0); }
      else if (u.t === 'sopor') { add(new T.BoxGeometry(2.6, 0.08, 1.1), '#7d868d', 0, 1.25, 0); [-0.85, 0, 0.85].forEach((x, i) => add(new T.BoxGeometry(0.7, 0.9, 0.7), ['#2f8a47', '#5a6168', '#2e6ea6'][i], x, 0.45, 0)); [-1.25, 1.25].forEach((x) => add(new T.BoxGeometry(0.06, 1.25, 0.06), '#5a6168', x, 0.62, -0.45)); }
      else if (u.t === 'skylt') { add(new T.CylinderGeometry(0.05, 0.05, 1.6, 6), '#5a6168', 0, 0.8, 0); add(new T.BoxGeometry(1.1, 0.6, 0.06), '#035a92', 0, 1.5, 0); add(new T.BoxGeometry(0.9, 0.08, 0.07), '#ffffff', 0, 1.55, 0); }
      else if (u.t === 'gunga') { [-1.1, 1.1].forEach((x) => { add(new T.CylinderGeometry(0.07, 0.07, 2.4, 6), '#d9473a', x, 1.1, -0.45).rotation.x = 0.38; add(new T.CylinderGeometry(0.07, 0.07, 2.4, 6), '#d9473a', x, 1.1, 0.45).rotation.x = -0.38; }); add(new T.CylinderGeometry(0.06, 0.06, 2.4, 6), '#d9473a', 0, 2.2, 0).rotation.z = Math.PI / 2; [-0.45, 0.45].forEach((x) => { add(new T.CylinderGeometry(0.02, 0.02, 1.6, 4), '#444444', x, 1.4, 0); add(new T.BoxGeometry(0.5, 0.06, 0.25), '#f0b44c', x, 0.6, 0); }); }
      else if (u.t === 'parasoll') { add(new T.CylinderGeometry(0.05, 0.05, 2.2, 5), '#666666', 0, 1.1, 0); add(new T.ConeGeometry(1.3, 0.5, 10), '#f0b44c', 0, 2.3, 0); add(new T.BoxGeometry(0.6, 0.15, 1.6), '#ffffff', 1.1, 0.2, 0.2, 0.4); }
      return g;
    };
    // draperad yta efter marken (polygon) och band (linje)
    const drapera = (p, yoff, farg) => {
      const v2 = p.map(([x, z]) => new T.Vector2(x, z)); let tri;
      try { tri = T.ShapeUtils.triangulateShape(v2, []); } catch (e) { return null; }
      const pos = [];
      const del = (a, b, c, n) => { const L = Math.max(Math.hypot(a[0] - b[0], a[1] - b[1]), Math.hypot(b[0] - c[0], b[1] - c[1]), Math.hypot(c[0] - a[0], c[1] - a[1])); if (L > 1.4 && n < 7) { const ab = [(a[0] + b[0]) / 2, (a[1] + b[1]) / 2], bc = [(b[0] + c[0]) / 2, (b[1] + c[1]) / 2], ca = [(c[0] + a[0]) / 2, (c[1] + a[1]) / 2]; del(a, ab, ca, n + 1); del(ab, b, bc, n + 1); del(ca, bc, c, n + 1); del(ab, bc, ca, n + 1); return; } [a, c, b].forEach((q) => pos.push(q[0], groundY(q[0], q[1]) + yoff, q[1])); };
      tri.forEach(([i, j, k]) => del(p[i], p[j], p[k], 0));
      const g = new T.BufferGeometry(); g.setAttribute('position', new T.Float32BufferAttribute(pos, 3)); g.computeVertexNormals();
      const nrm = g.attributes.normal; let flip = 0; for (let i = 1; i < nrm.count * 3; i += 3) if (nrm.array[i] < 0) flip++;
      if (flip > nrm.count / 2) { for (let i = 0; i < pos.length; i += 9) { for (let k = 0; k < 3; k++) { const t = pos[i + 3 + k]; pos[i + 3 + k] = pos[i + 6 + k]; pos[i + 6 + k] = t; } } g.setAttribute('position', new T.Float32BufferAttribute(pos, 3)); g.computeVertexNormals(); }
      const m = new T.Mesh(g, new T.MeshStandardMaterial({ color: farg, roughness: 1, polygonOffset: true, polygonOffsetFactor: -2, polygonOffsetUnits: -2 })); m.receiveShadow = true; return m;
    };
    const band = (p, w, yoff, farg) => {
      const P = [];
      for (let i = 1; i < p.length; i++) { const a = p[i - 1], b = p[i]; const L = Math.hypot(b[0] - a[0], b[1] - a[1]); const n = Math.max(1, Math.ceil(L / 0.6)); for (let k = (i === 1 ? 0 : 1); k <= n; k++) P.push([a[0] + (b[0] - a[0]) * k / n, a[1] + (b[1] - a[1]) * k / n]); }
      if (P.length < 2) return null;
      const vert = [], idx = [];
      for (let i = 0; i < P.length; i++) { const a = P[Math.max(0, i - 1)], b = P[Math.min(P.length - 1, i + 1)]; let dx = b[0] - a[0], dz = b[1] - a[1]; const l = Math.hypot(dx, dz) || 1; dx /= l; dz /= l; const x = P[i][0], z = P[i][1]; vert.push(x - dz * w, groundY(x - dz * w, z + dx * w) + yoff, z + dx * w, x + dz * w, groundY(x + dz * w, z - dx * w) + yoff, z - dx * w); }
      for (let i = 0; i < P.length - 1; i++) { const a = i * 2; idx.push(a, a + 2, a + 1, a + 1, a + 2, a + 3); }
      const g = new T.BufferGeometry(); g.setAttribute('position', new T.Float32BufferAttribute(vert, 3)); g.setIndex(idx); g.computeVertexNormals();
      const m = new T.Mesh(g, new T.MeshStandardMaterial({ color: farg, roughness: 1, side: T.DoubleSide, polygonOffset: true, polygonOffsetFactor: -3, polygonOffsetUnits: -3 })); m.receiveShadow = true; return m;
    };
    const byggBrygga = (p, b) => {
      const g = new T.Group(); const tra = MT('#b48a55'), mork = MT('#7a5634');
      for (let i = 1; i < p.length; i++) {
        const a = p[i - 1], c = p[i], L = Math.hypot(c[0] - a[0], c[1] - a[1]); if (L < 0.05) continue;
        const ang = Math.atan2(c[1] - a[1], c[0] - a[0]), mx = (a[0] + c[0]) / 2, mz = (a[1] + c[1]) / 2;
        const y = Math.max(1.0, H(mx, mz) + 0.3);
        const d = new T.Mesh(new T.BoxGeometry(L + b * 0.5, 0.25, b), tra); d.position.set(mx, y, mz); d.rotation.y = -ang; d.castShadow = true; d.receiveShadow = true; g.add(d);
        const n = Math.max(1, Math.floor(L / 0.6));
        for (let k = 0; k <= n; k++) { const t = k / n, x = a[0] + (c[0] - a[0]) * t, z = a[1] + (c[1] - a[1]) * t; const s = new T.Mesh(new T.BoxGeometry(0.06, 0.02, b * 1.02), mork); s.position.set(x, y + 0.13, z); s.rotation.y = -ang; g.add(s); }
        const np = Math.max(1, Math.floor(L / 2.2));
        for (let k = 0; k <= np; k++) { const t = k / np, x = a[0] + (c[0] - a[0]) * t, z = a[1] + (c[1] - a[1]) * t; [-1, 1].forEach((sd) => { const ox = -Math.sin(ang) * sd * b / 2, oz = Math.cos(ang) * sd * b / 2, gy = Math.min(H(x + ox, z + oz), 0); const st = new T.Mesh(new T.CylinderGeometry(0.1, 0.1, y - gy + 0.2, 6), mork); st.position.set(x + ox, (y + gy) / 2, z + oz); st.castShadow = true; g.add(st); }); }
      }
      return g;
    };
    const OMR = { parkering: ['Parkering', '#8f969b'], strand: ['Strand', '#ecdcae'], gras: ['Gräsyta', '#a9d77e'], grus: ['Grusplan', '#d9cfb5'], skog: ['Skog', null], husvagnar: ['Husvagnsplatser', '#b9d88f'], talt: ['Tältplatser', '#b9d88f'] };
    const OMRVAL = Object.keys(OMR).filter((k) => k !== 'skog');
    const LIN = { brygga: 'Brygga', grus: 'Grusväg', stig: 'Stig', asfalt: 'Asfaltväg', staket: 'Staket', hack: 'Häck' };
    const byggStaket = (p, hack) => {
      const g = new T.Group();
      for (let i = 1; i < p.length; i++) {
        const a = p[i - 1], c = p[i], L = Math.hypot(c[0] - a[0], c[1] - a[1]); if (L < 0.05) continue;
        const ang = Math.atan2(c[1] - a[1], c[0] - a[0]), n = Math.max(1, Math.ceil(L / (hack ? 0.8 : 1.3)));
        for (let k = 0; k <= n; k++) { if (k === 0 && i > 1) continue; const t = k / n, x = a[0] + (c[0] - a[0]) * t, z = a[1] + (c[1] - a[1]) * t, y = groundY(x, z);
          if (hack) { const m = new T.Mesh(new T.BoxGeometry(1.0, 1.0, 0.75), MT(k % 2 ? '#3f7a32' : '#467f35')); m.position.set(x, y + 0.5, z); m.rotation.y = -ang; m.castShadow = true; g.add(m); }
          else { const m = new T.Mesh(new T.BoxGeometry(0.1, 0.9, 0.1), MT('#8b6b4a')); m.position.set(x, y + 0.45, z); m.castShadow = true; g.add(m); } }
        if (!hack) [0.35, 0.72].forEach((h) => { const mx = (a[0] + c[0]) / 2, mz = (a[1] + c[1]) / 2; const m = new T.Mesh(new T.BoxGeometry(L, 0.08, 0.05), MT('#a37a48')); m.position.set(mx, groundY(mx, mz) + h, mz); m.rotation.y = -ang; m.castShadow = true; g.add(m); });
      }
      return g;
    };
    const doljYta = (o) => o.t !== 'skog';
    // fyll ett område med punkter i rader längs områdets längsta sida
    const raster = (p, dx, dz, kant) => {
      const ang = langstaVinkel(p, true), c = Math.cos(ang), s = Math.sin(ang), ut = [];
      const loc = p.map(([x, z]) => [x * c + z * s, -x * s + z * c]);
      const ux = loc.map((q) => q[0]), uz = loc.map((q) => q[1]);
      for (let a = Math.min(...ux) + dx / 2; a < Math.max(...ux); a += dx) for (let b = Math.min(...uz) + dz / 2; b < Math.max(...uz); b += dz) {
        const x = a * c - b * s, z = a * s + b * c;
        if (!inPoly(x, z, p)) continue;
        let ok = true; for (let k = 0; k < 8 && ok; k++) { const v = k * 0.785; if (!inPoly(x + Math.cos(v) * kant, z + Math.sin(v) * kant, p)) ok = false; }
        if (ok) ut.push([x, z, ang]);
      }
      return ut;
    };
    const tradGeo = { kon, klot, klot2, stam };
    let OBJ = {};
    const SKYLTTEX = {};
    const nrSkylt = (g, u, h) => {
      if (!TL.nrVisa || !u.n) return;
      const txt = String(u.n).slice(0, 6);
      if (!SKYLTTEX[txt]) { const c = document.createElement('canvas'); c.width = 128; c.height = 64; const x = c.getContext('2d'); x.fillStyle = '#ffffff'; x.strokeStyle = '#01243d'; x.lineWidth = 5; const rr2 = 14; x.beginPath(); x.moveTo(rr2 + 3, 3); x.arcTo(125, 3, 125, 61, rr2); x.arcTo(125, 61, 3, 61, rr2); x.arcTo(3, 61, 3, 3, rr2); x.arcTo(3, 3, 125, 3, rr2); x.closePath(); x.fill(); x.stroke(); x.fillStyle = '#01243d'; x.font = 'bold 38px Figtree, system-ui, sans-serif'; x.textAlign = 'center'; x.textBaseline = 'middle'; x.fillText(txt, 64, 34); const t = new T.CanvasTexture(c); t.encoding = T.sRGBEncoding; SKYLTTEX[txt] = t; }
      const s = new T.Sprite(new T.SpriteMaterial({ map: SKYLTTEX[txt], depthTest: false, transparent: true })); s.scale.set(1.8, 0.9, 1); s.position.set(0, h, 0); s.renderOrder = 3; g.add(s);
    };
    let tradExtra = [];
    const rita = () => {
      TG.children.slice().forEach((o) => { TG.remove(o); o.traverse((q) => { if (q.geometry && !q.geometry.userData.delad && !Object.values(tradGeo).includes(q.geometry)) q.geometry.dispose(); }); });
      OBJ = {};
      if (RED.original) { this.doljNara(); return; }
      tradExtra = TL.trad.add.slice();
      TL.omr.forEach((o, i) => {
        if (!o.p || o.p.length < 3) return;
        const def = OMR[o.t] || OMR.gras; const grp = new T.Group(); grp.userData.tref = { typ: 'omr', i };
        if (def[1]) { const m = drapera(o.p, o.t === 'parkering' ? 0.1 : 0.07, def[1]); if (m) grp.add(m); }
        fro(o.p);
        if (o.t === 'skog') { const n = Math.min(900, Math.round(polyArea(o.p) / 9 * TAT[(o.d || 3) - 1][0])); for (let k = 0, f = 0; k < n * 6 && f < n; k++) { const ux = o.p.map((q) => q[0]), uz = o.p.map((q) => q[1]); const x = Math.min(...ux) + rr() * (Math.max(...ux) - Math.min(...ux)), z = Math.min(...uz) + rr() * (Math.max(...uz) - Math.min(...uz)); if (!inPoly(x, z, o.p) || H(x, z) < 0.5) continue; tradExtra.push([x, z, rr() < 0.3 ? 'g' : 'l', 0.8 + rr() * 0.6]); f++; } }
        if (o.t === 'parkering') { raster(o.p, 1.5, 3.2, 0.6).forEach(([x, z, a], k) => { const y = groundY(x, z) + 0.12; const l = new T.Mesh(new T.BoxGeometry(0.06, 0.02, 2.2), MT('#ffffff')); l.position.set(x + Math.cos(a) * 0.75, y, z + Math.sin(a) * 0.75); l.rotation.y = -a; grp.add(l); if (rr() < 0.55) { const car = new T.Group(); const kc = ['#e8463a', '#2e6ea6', '#f4f4f4', '#40464d', '#f0b44c', '#7a8792'][Math.floor(rr() * 6)]; const kb = new T.Mesh(new T.BoxGeometry(0.85, 0.45, 1.9), MT(kc)); kb.position.y = 0.32; car.add(kb); const tk = new T.Mesh(new T.BoxGeometry(0.75, 0.35, 1.0), MT(kc)); tk.position.set(0, 0.7, -0.1); car.add(tk); const fo = new T.Mesh(new T.BoxGeometry(0.77, 0.25, 1.02), MT('#2c4f6b')); fo.position.set(0, 0.7, -0.1); car.add(fo); car.position.set(x, y - 0.02, z); car.rotation.y = -a; car.traverse((q) => { q.castShadow = true; }); grp.add(car); } }); }
        if (o.t === 'strand') { const n = Math.min(8, Math.max(1, Math.round(polyArea(o.p) / 45))); for (let k = 0, f = 0; k < 60 && f < n; k++) { const ux = o.p.map((q) => q[0]), uz = o.p.map((q) => q[1]); const x = Math.min(...ux) + rr() * (Math.max(...ux) - Math.min(...ux)), z = Math.min(...uz) + rr() * (Math.max(...uz) - Math.min(...uz)); if (!inPoly(x, z, o.p) || H(x, z) < 0.5) continue; const ps = byggForemal({ t: 'parasoll' }); ps.position.set(x, groundY(x, z), z); ps.rotation.y = rr() * 6.28; ps.children[1].material = MT(['#f0b44c', '#2e6ea6', '#e8463a'][f % 3]); grp.add(ps); f++; } }
        if (o.t === 'husvagnar') { raster(o.p, 3.4, 3.0, 1.0).forEach(([x, z, a]) => { if (rr() < 0.2) return; const vg = new T.Group(); const kb = new T.Mesh(new T.BoxGeometry(2.4, 1.25, 1.15), MT(['#ffffff', '#f3f0e6', '#e8f1f8'][Math.floor(rr() * 3)])); kb.position.y = 0.68; vg.add(kb); const ft = new T.Mesh(new T.BoxGeometry(2.0, 1.0, 1.1), MT(['#8a8f94', '#b9bcc0', '#6d7378', '#c7c2b4'][Math.floor(rr() * 4)])); ft.position.set(0.1, 0.5, 1.1); vg.add(ft); vg.position.set(x, groundY(x, z), z); vg.rotation.y = -a + (rr() < 0.5 ? 0 : Math.PI); vg.traverse((q) => { q.castShadow = true; }); grp.add(vg); }); }
        if (o.t === 'talt') { raster(o.p, 2.6, 2.6, 0.8).forEach(([x, z, a]) => { if (rr() < 0.25) return; const tt = new T.Mesh(new T.ConeGeometry(1.0, 1.3, 4), MT(['#ede4c8', '#d9cfae', '#f08a3c', '#2e8a5a'][Math.floor(rr() * 4)])); tt.position.set(x, groundY(x, z) + 0.65, z); tt.rotation.y = rr() * 6.28; tt.castShadow = true; grp.add(tt); }); }
        TG.add(grp); OBJ['omr:' + i] = grp;
      });
      TL.linjer.forEach((l, i) => {
        if (!l.p || l.p.length < 2) return;
        let m;
        if (l.t === 'brygga') m = byggBrygga(l.p, l.b || 1.8);
        else if (l.t === 'staket' || l.t === 'hack') m = byggStaket(l.p, l.t === 'hack');
        else m = band(l.p, l.t === 'stig' ? 0.35 : (l.b || 1.6) / 2, 0.11, l.t === 'stig' ? '#c9b48a' : l.t === 'asfalt' ? '#9aa1a6' : '#e6dcc2');
        if (!m) return; const grp = new T.Group(); grp.add(m); grp.userData.tref = { typ: 'linjer', i }; TG.add(grp); OBJ['linjer:' + i] = grp;
      });
      TL.stugor.forEach((u, i) => { const g = byggStuga(u); if (u.k && u.k !== 1) g.scale.setScalar(u.k); g.position.set(u.x, groundY(u.x, u.z) + (u.y || 0), u.z); g.rotation.y = u.r || 0; g.userData.tref = { typ: 'stugor', i }; TG.add(g); OBJ['stugor:' + i] = g; nrSkylt(g, u, (STUGA[u.s] || STUGA.m)[2] + 1.6); });
      TL.foremal.forEach((u, i) => { const g = byggForemal(u); if (u.k && u.k !== 1) g.scale.setScalar(u.k); const vat = H(u.x, u.z) < 0.4; g.position.set(u.x, ((u.t === 'bat' || u.t === 'badbrygga') && vat ? 0.25 : groundY(u.x, u.z)) + (u.y || 0), u.z); g.rotation.y = u.r || 0; g.userData.tref = { typ: 'foremal', i }; TG.add(g); OBJ['foremal:' + i] = g; nrSkylt(g, u, 2.6); });
      // träd som lagts till
      const G = tradExtra.filter((t) => t[2] === 'g'), L = tradExtra.filter((t) => t[2] !== 'g');
      const inst = (geo, lista, farger, fast) => { if (!lista.length) return; const im = new T.InstancedMesh(geo, fast ? MT(fast) : new T.MeshStandardMaterial({ roughness: 0.9, flatShading: true }), lista.length); const o = new T.Object3D(), c = new T.Color(); lista.forEach((t, k) => { o.position.set(t[0], groundY(t[0], t[1]) - 0.1, t[1]); o.scale.setScalar(t[3] || 1); o.rotation.y = (t[0] * 3.7 + t[1] * 1.3) % 6.28; o.updateMatrix(); im.setMatrixAt(k, o.matrix); if (farger) { c.set(farger[k % farger.length]); im.setColorAt(k, c); } }); im.castShadow = true; im.receiveShadow = true; TG.add(im); };
      inst(kon, G, ['#2f6b34', '#3a7d3c', '#2a5f30', '#447f3c']); inst(klot, L, ['#4f8f3c', '#5f9f45', '#467f35', '#6aa94e', '#3f7a32']); inst(klot2, L, ['#5f9f45', '#4f8f3c', '#72b055']); inst(stam, tradExtra, null, '#6b4b2e');
      this.doljNara();
    };
    const STORA = { servicehus: 5.5, servicehusS: 3.6, bastu: 2.8, grillkata: 2.8, husbil: 2.2, husvagn: 2, husvagnF: 2.4 };
    // döljer modellens träd, husvagnar och tält under områden, raderade träd och nya stugor
    this._dolj = (x, z) => {
      if (RED.original) return false;
      if (TL.bas && TL.bas.rensa) return true;
      if (TL.trad.del.some(([dx, dz, r]) => Math.hypot(x - dx, z - dz) < r)) return true;
      if (TL.omr.some((o) => doljYta(o) && o.p && o.p.length > 2 && inPoly(x, z, o.p))) return true;
      if (TL.stugor.some((u) => Math.hypot(x - u.x, z - u.z) < (STUGA[u.s] || STUGA.m)[0] * 0.7 + 1)) return true;
      if (TL.foremal.some((u) => STORA[u.t] && Math.hypot(x - u.x, z - u.z) < STORA[u.t])) return true;
      if (TL.linjer.some((l) => l.t !== 'brygga' && l.t !== 'staket' && l.t !== 'hack' && l.p && l.p.some((q, k) => k > 0 && dSeg(x, z, l.p[k - 1], q) < (l.t === 'stig' ? 1.2 : 2)))) return true;
      return false;
    };
    // ---- symboler: ändringar och nya symboler ----
    const KATF = { aktivitet: '#0277c4', service: '#01243d' };
    const ikonBas = {}; sprites.forEach((s) => { ikonBas[s.userData.p.id] = { x: s.userData.x, z: s.userData.z, grupp: s.userData.grupp, p: Object.assign({}, s.userData.p) }; });
    const flyttaIkon = (s, x, z) => { const u = s.userData; const y = Math.max(H(x, z), 0.8); u.x = x; u.z = z; u.by = y + 5; s.position.x = x; s.position.z = z; u.pole.position.set(x, y + 2.5, z); };
    const nySprite = (p) => {
      const y = Math.max(H(p.x, p.z), 0.8), by = y + 5;
      const s = new T.Sprite(new T.SpriteMaterial({ map: tex(KATF[p.kat] || KATF.aktivitet, IKON[p.ikon] || IKON.info), transparent: true, depthTest: false, sizeAttenuation: false }));
      s.center.set(0.5, 0.02); s.position.set(p.x, by, p.z); s.scale.set(0.062 * 128 / 150, 0.062, 1);
      const pole = new T.Mesh(new T.CylinderGeometry(0.12, 0.12, 5, 5), M(KATF[p.kat] || KATF.aktivitet)); pole.position.set(p.x, y + 2.5, p.z); sc.add(pole);
      s.userData = { p, by, i: sprites.length, mal: 0.062, pole, x: p.x, z: p.z, ny: true }; sc.add(s); sprites.push(s); return s;
    };
    const tvatt = (s, p) => { s.material.map = tex(KATF[p.kat] || KATF.aktivitet, IKON[p.ikon] || IKON.info); s.material.needsUpdate = true; s.userData.pole.material = M(KATF[p.kat] || KATF.aktivitet); };
    const applPoi = () => {
      // ta bort nya symboler som inte längre finns
      for (let i = sprites.length - 1; i >= 0; i--) { const s = sprites[i]; if (s.userData.ny && !TL.poi.nya.some((q) => q.id === s.userData.p.id)) { sc.remove(s); sc.remove(s.userData.pole); sprites.splice(i, 1); } }
      TL.poi.nya.forEach((q) => { let s = sprites.find((sp) => sp.userData.p.id === q.id); if (!s) s = nySprite(Object.assign({}, q)); const kat0 = s.userData.p.kat, ik0 = s.userData.p.ikon; Object.assign(s.userData.p, q); if (kat0 !== q.kat || ik0 !== q.ikon) tvatt(s, s.userData.p); flyttaIkon(s, q.x, q.z); });
      sprites.forEach((s) => { const id = s.userData.p.id, b = ikonBas[id]; if (!b) return; const o = TL.poi.andra[id] || {}; const kat0 = s.userData.p.kat; Object.assign(s.userData.p, b.p, o); if (s.userData.p.kat !== kat0) tvatt(s, s.userData.p); });
      sprites.forEach((s, i) => { s.userData.i = i; });
    };
    this.poiAlla = (bas) => { const ut = bas.map((q) => Object.assign({}, q, TL.poi.andra[q.id] || {})); TL.poi.nya.forEach((q) => ut.push(Object.assign({}, q))); return ut; };
    this.poiVersion = () => JSON.stringify(TL.poi) + TL.lager.join(',');
    const applIkoner = () => { sprites.forEach((s) => { const id = s.userData.p.id, o = TL.ikoner[id], b = ikonBas[id]; if (!b) return; if (o) { s.userData.grupp = undefined; flyttaIkon(s, o[0], o[1]); } else if (b.grupp) { s.userData.grupp = b.grupp; this.flyttaPins(b.grupp); } else flyttaIkon(s, b.x, b.z); }); };
    // ---- förrådet: platserna (symboler och fasta byggnader) som inte ligger ute på kartan ----
    const ITEMS = this.poi().filter((q) => ikonBas[q.id]).map((q) => { const gid = Object.keys(REG).find((g) => REG[g].poi.indexOf(q.id) >= 0); return { id: q.id, gid }; })
      .concat(Object.keys(REG).filter((g) => !REG[g].poi.length).map((g) => ({ id: 'g:' + g, gid: g, fast: { namn: REG[g].namn, kat: 'ovrigt' } })));
    const itemFor = (id) => { const it = ITEMS.find((i) => i.id === id); if (!it) return null; if (it.fast) return Object.assign({}, it, it.fast, TL.gnamn[it.gid] ? { namn: TL.gnamn[it.gid] } : {}); const s = sprites.find((q) => q.userData.p.id === id); const p = s ? s.userData.p : {}; return Object.assign({}, it, { namn: p.namn, kat: p.kat, ikon: p.ikon }); };
    const applLager = () => {
      const ut = new Set(TL.lager), bort = new Set(RED.original ? [] : TL.borttagna);
      Object.keys(REG).forEach((g) => { if (bort.has(g)) REG[g].g.visible = false; });
      ITEMS.forEach((it) => { const dold = ut.has(it.id) || (it.fast && bort.has(it.gid)); if (it.gid && REG[it.gid]) REG[it.gid].g.visible = !dold && !bort.has(it.gid); sprites.forEach((sp) => { if (sp.userData.p.id === it.id || (it.gid && sp.userData.grupp === it.gid && !TL.ikoner[sp.userData.p.id])) sp.userData.dold = dold; }); });
      basHus.visible = RED.original || !(TL.bas && TL.bas.rensa);
      this.synka();
    };
    this.arDold = (id) => TL.lager.indexOf(id) >= 0;
    // ---- ångra / gör om: täcker både tilläggen och modellens byggnader ----
    const bak = [], fram = [];
    const gruppLagen = () => { const o = {}; Object.keys(REG).forEach((g) => { const p = REG[g].g; o[g] = [p.position.x, p.position.z, p.rotation.y]; }); return o; };
    const snap = () => JSON.stringify({ t: TL, g: gruppLagen() });
    const aterSnap = (sn) => { const d = JSON.parse(sn); TL = rensa(d.t); Object.keys(d.g || {}).forEach((g) => { if (REG[g]) this.placera(g, d.g[g][0], d.g[g][1], d.g[g][2]); }); };
    const fore = () => { bak.push(snap()); if (bak.length > 100) bak.shift(); fram.length = 0; };
    RED.fore = fore;
    const andra = (fn) => { fore(); fn(); efter(); };
    const applGrund = () => {
      const vill = TL.bas && TL.bas.grund === 'data' && !RED.original ? 'data' : 'ritad';
      if (vill === grundAkt) return; grundAkt = vill;
      const d = vill === 'data' ? byggDataGrund() : null;
      Hfn = d ? d.H : Hritad; markAkt = d ? d.mesh : mark;
      mark.visible = !d; vagGrupp.visible = !d; if (dataGrund) dataGrund.mesh.visible = !!d;
      Object.keys(REG).forEach((g) => { const p = REG[g].g; this.placera(g, p.position.x, p.position.z, p.rotation.y); });
      try { ovForm(); } catch (e) {}
    };
    RED.applGrund = applGrund;
    const efter = () => { applGrund(); applPoi(); applIkoner(); applLager(); if (!this.props.paSajt) { try { window.localStorage.setItem(TNYCKEL, JSON.stringify(TL)); } catch (e) {} } rita(); this.spara(); uppdatera(); lokalSpara(); };
    RED.angra = () => { if (!bak.length) return; fram.push(snap()); aterSnap(bak.pop()); sel = []; efter(); };
    RED.gorom = () => { if (!fram.length) return; bak.push(snap()); aterSnap(fram.pop()); sel = []; efter(); };
    // ---- osparat arbete sparas i webbläsaren (bara på sajten, bara för redaktörer) ----
    const startLage = JSON.stringify({ l: this.props.lagen || {}, t: this.props.tillagg || {} }).length + ':' + JSON.stringify(this.props.tillagg || {}).slice(0, 200);
    let lokalTimer = 0;
    const lokalSpara = () => { if (!this.props.paSajt || !this.props.redigera) return; clearTimeout(lokalTimer); lokalTimer = setTimeout(() => { try { if (this.arOsparat()) window.localStorage.setItem(LNYCKEL, JSON.stringify({ tid: Date.now(), bas: startLage, lagen: this.lagen(), tillagg: TL })); } catch (e) {} }, 400); };
    let lokalErbjud = null;
    if (this.props.paSajt && this.props.redigera) { try { const d = JSON.parse(window.localStorage.getItem(LNYCKEL) || 'null'); if (d && d.bas === startLage && d.tillagg) lokalErbjud = d; } catch (e) {} }
    const laddaIn = (lagen, tillagg) => { fore(); TL = rensa(tillagg || {}); Object.keys(REG).forEach((g) => { const v = lagen && lagen[g], R = REG[g]; if (v && isFinite(v.x)) this.placera(g, +v.x, +v.z, +v.r || 0); else this.placera(g, R.cx, R.cz, 0); }); sel = []; efter(); };
    RED.laddaIn = laddaIn;
    // ---- läge och val ----
    let verktyg = 'valj', sel = [], punkter = [], omrTyp = 'parkering', linTyp = 'brygga', linBredd = 1.8, stFarg = 'rod', bygg = 'stuga_m', fmVar = Math.floor(Math.random() * 12), tradTyp = 'g', pensel = 3, tathet = 3;
    let visaForGott = '', forGottOk = false, lagerVal = '', visaTom = false, tomScen = true, visaGrund = '', grundEgna = false, visaMer = false, visaHjalp = false, visaVersioner = null, ovanifran = null, radTyp = 'stuga_m', radAvst = 0, nySymKat = 'aktivitet', nySymIkon = 'info';
    const TAT = [[0.3, 3.4], [0.6, 2.5], [1, 1.7], [1.6, 1.25], [2.4, 0.95]], TATN = ['Mycket gles', 'Gles', 'Normal', 'Tät', 'Mycket tät'];
    this._verktyg = 'valj';
    // byggbiblioteket
    const BYGG = [
      ['Stugor', [['stuga_s', 'Liten stuga'], ['stuga_m', 'Mellanstuga'], ['stuga_l', 'Stor stuga']]],
      ['Byggnader', [['servicehus', 'Servicehus'], ['servicehusS', 'Litet servicehus'], ['bastu', 'Bastu'], ['grillkata', 'Grillkåta'], ['sopor', 'Sopstation']]],
      ['Fordon och boende', [['husvagn', 'Husvagn'], ['husvagnF', 'Husvagn med förtält'], ['husbil', 'Husbil'], ['bil', 'Bil'], ['bat', 'Roddbåt']]],
      ['Möbler och lek', [['bank', 'Bänk'], ['bord', 'Picknickbord'], ['grill', 'Grillplats'], ['gunga', 'Gunga'], ['parasoll', 'Parasoll'], ['cykel', 'Cykelställ']]],
      ['Vatten och övrigt', [['badbrygga', 'Badbrygga'], ['flagga', 'Flaggstång'], ['skylt', 'Skylt'], ['symbol', 'Ny symbol']]]
    ];
    const BNAMN = {}; BYGG.forEach(([, l]) => l.forEach(([k, n]) => { BNAMN[k] = n; }));
    // ---- objekt från Andreas modell: läggs in som egna filer (objekt/<id>.json) och syns under Bygg ----
    const MODELLER = {}, MKAT = 'Från modellen';
    const regModell = (d) => {
      if (!d || !d.id || !/^[\w-]+$/.test(d.id)) return; const k = 'm:' + d.id;
      const fore0 = MODELLER[d.id]; if (fore0 && fore0.d.delar && !d.delar) return;
      MODELLER[d.id] = { d, geo: null }; FOREMAL[k] = d.namn || d.id; BNAMN[k] = d.namn || d.id;
      if (d.storlek) STORA[k] = Math.max(d.storlek[0], d.storlek[2]) * 0.55;
      let kat = BYGG.find((b) => b[0] === MKAT); if (!kat) { kat = [MKAT, []]; BYGG.push(kat); }
      if (!kat[1].some((q) => q[0] === k)) kat[1].push([k, d.namn || d.id]);
    };
    const modellGeo = (id) => {
      const m = MODELLER[id]; if (!m) return null; if (m.geo) return m.geo; if (!m.d.delar) { laddaModell(id); return null; }
      const q = m.d.q || 0.001, b64 = (t) => { const a = atob(t), u = new Uint8Array(a.length); for (let i = 0; i < a.length; i++) u[i] = a.charCodeAt(i); return u.buffer; };
      m.geo = m.d.delar.map((del) => {
        const pi = new Int16Array(b64(del.p)), ix = new Uint16Array(b64(del.i)), pf = new Float32Array(pi.length); for (let i = 0; i < pi.length; i++) pf[i] = pi[i] * q;
        let g = new T.BufferGeometry(); g.setAttribute('position', new T.BufferAttribute(pf, 3)); g.setIndex(new T.BufferAttribute(ix, 1)); g = g.toNonIndexed(); g.computeVertexNormals(); g.userData.delad = true;
        return { g, farg: del.farg || '#cccccc' };
      });
      return m.geo;
    };
    const byggModell = (id) => {
      const g = new T.Group(), geo = modellGeo(id);
      if (!geo) { const sz = (MODELLER[id] && MODELLER[id].d.storlek) || [2, 1.6, 2]; const b = new T.Mesh(new T.BoxGeometry(sz[0], sz[1], sz[2]), MT('#d5dde2')); b.position.y = sz[1] / 2; g.add(b); return g; }
      geo.forEach(({ g: gg, farg }) => { const m = new T.Mesh(gg, MT(farg)); m.castShadow = true; m.receiveShadow = true; g.add(m); });
      return g;
    };
    // objektfilerna hämtas först när de behövs: när de står på kartan, eller när redaktören öppnar Bygg
    const OBAS = this.props.objektUrl ? this.props.objektUrl.replace(/\/?$/, '/') : '';
    const laddar = {}; let ritaTimer = 0;
    const efterLadd = () => { clearTimeout(ritaTimer); ritaTimer = setTimeout(() => { rita(); if (this._flytt) uppdatera(); }, 60); };
    const laddaModell = (id) => {
      if (!OBAS || laddar[id] || !/^[\w-]+$/.test(id)) return; laddar[id] = 1;
      fetch(OBAS + id + '.json', { credentials: 'same-origin' }).then((r) => r.ok ? r.json() : null).then((d) => { if (d && d.delar) { d.id = id; MODELLER[id] = null; delete MODELLER[id]; regModell(d); efterLadd(); } }).catch(() => {});
    };
    const laddaAlla = () => Object.keys(MODELLER).forEach((id) => { if (!MODELLER[id].d.delar) laddaModell(id); });
    ([]).forEach(regModell);
    if (OBAS) {
      fetch(OBAS + 'index.json', { credentials: 'same-origin' }).then((r) => r.ok ? r.json() : []).then((lista) => {
        (Array.isArray(lista) ? lista : []).forEach((e) => { const d = typeof e === 'string' ? { id: e } : e; regModell(d); if (!d.namn) laddaModell(d.id); });
        TL.foremal.forEach((u) => { if (u.t && u.t.indexOf('m:') === 0) laddaModell(u.t.slice(2)); });
        efterLadd();
      }).catch(() => {});
    }
    const RADTYPER = [['stuga_s', 'Liten stuga'], ['stuga_m', 'Mellanstuga'], ['stuga_l', 'Stor stuga'], ['husvagn', 'Husvagn'], ['husvagnF', 'Husvagn med förtält'], ['husbil', 'Husbil'], ['bil', 'Bil']];
    const breddFor = (k) => k.indexOf('stuga_') === 0 ? STUGA[k.slice(6)][0] : ({ husvagn: 1.3, husvagnF: 1.5, husbil: 1.3, bil: 1.0 }[k] || 2);
    const avstFor = (k) => radAvst || +(breddFor(k) + (k.indexOf('stuga_') === 0 ? 1.4 : 2.2)).toFixed(1);
    const byggObj = (k, v) => k.indexOf('stuga_') === 0 ? byggStuga({ s: k.slice(6), f: stFarg }) : byggForemal({ t: k, v: v || 0 });
    const nyttObj = (k, x, z, r) => k.indexOf('stuga_') === 0 ? { typ: 'stugor', u: { s: k.slice(6), f: stFarg, x: +x.toFixed(2), z: +z.toFixed(2), r: +r.toFixed(3), y: 0 } } : { typ: 'foremal', u: { t: k, x: +x.toFixed(2), z: +z.toFixed(2), r: +r.toFixed(3), y: 0, v: Math.floor(Math.random() * 12) } };
    // tumnaglar till biblioteket, renderade en gång
    const TUM = {};
    const tumme = (k) => {
      const nyc = k + (k.indexOf('stuga_') === 0 ? stFarg : ''); if (TUM[nyc]) return TUM[nyc];
      if (k.indexOf('m:') === 0 && !modellGeo(k.slice(2))) return '';
      if (k === 'symbol') return '';
      try {
        const S = 112, rt = new T.WebGLRenderTarget(S, S); rt.texture.encoding = T.sRGBEncoding;
        const ts = new T.Scene(); ts.background = new T.Color('#eef5fb'); ts.add(new T.HemisphereLight('#ffffff', '#8fae7a', 0.9)); const dl = new T.DirectionalLight('#fff3dc', 0.8); dl.position.set(3, 6, 4); ts.add(dl);
        const o = byggObj(k, 1); ts.add(o); const bb = new T.Box3().setFromObject(o), c = new T.Vector3(), sz = new T.Vector3(); bb.getCenter(c); bb.getSize(sz);
        const rad = Math.max(sz.x, sz.y, sz.z) * 0.62 + 0.2, kc = new T.PerspectiveCamera(30, 1, 0.1, 200); kc.position.copy(c).add(new T.Vector3(1, 0.85, 1.25).normalize().multiplyScalar(rad / Math.tan(15 * Math.PI / 180))); kc.lookAt(c);
        const fore2 = r.getRenderTarget(); r.setRenderTarget(rt); r.render(ts, kc); const px = new Uint8Array(S * S * 4); r.readRenderTargetPixels(rt, 0, 0, S, S, px); r.setRenderTarget(fore2);
        const cn = document.createElement('canvas'); cn.width = S; cn.height = S; const x = cn.getContext('2d'), id = x.createImageData(S, S);
        for (let y = 0; y < S; y++) id.data.set(px.subarray((S - 1 - y) * S * 4, (S - y) * S * 4), y * S * 4);
        x.putImageData(id, 0, 0); TUM[nyc] = cn.toDataURL('image/png'); rt.dispose(); o.traverse((q) => { if (q.geometry && !q.geometry.userData.delad) q.geometry.dispose(); });
      } catch (e) { TUM[nyc] = ''; }
      return TUM[nyc];
    };
    // ---- markering ----
    const nyck = (f) => f.typ + ':' + (f.i !== undefined ? f.i : f.gid !== undefined ? f.gid : f.id);
    const arVald = (f) => sel.some((q) => nyck(q) === nyck(f));
    const finns = (f) => (f.typ === 'grupp' ? !!REG[f.gid] && REG[f.gid].g.visible : f.typ === 'ikon' ? sprites.some((s) => s.userData.p.id === f.id && s.visible) : !!(TL[f.typ] && TL[f.typ][f.i]));
    const valj = (lista) => { sel = lista.filter(finns); const g = sel.length === 1 && sel[0].typ === 'grupp' ? sel[0].gid : ''; if (this.state.flyttVal !== g) this.setState({ flyttVal: g, flyttNamn: g ? REG[g].namn : '' }); ritaHandtag(); uppdatera(); };
    const ikonSprite = (id) => sprites.find((s) => s.userData.p.id === id);
    const mittPa = (f) => {
      if (f.typ === 'grupp') { const R = REG[f.gid]; return [R.g.position.x, R.g.position.z, radie[f.gid] || 3]; }
      if (f.typ === 'ikon') { const s = ikonSprite(f.id); return s ? [s.userData.x, s.userData.z, 1.4] : null; }
      const u = TL[f.typ][f.i]; if (!u) return null;
      if (u.p) { const n = u.p.length, cx = u.p.reduce((s, q) => s + q[0], 0) / n, cz = u.p.reduce((s, q) => s + q[1], 0) / n; return [cx, cz, Math.max(2, ...u.p.map((q) => Math.hypot(q[0] - cx, q[1] - cz))) * 0.6]; }
      return [u.x, u.z, u.s ? (STUGA[u.s] || STUGA.m)[0] * 0.8 + 0.6 : (STORA[u.t] || 1.4)];
    };
    const namnPa = (f) => {
      if (f.typ === 'grupp') return TL.gnamn[f.gid] || REG[f.gid].namn;
      if (f.typ === 'ikon') { const s = ikonSprite(f.id); return s ? s.userData.p.namn : ''; }
      const u = TL[f.typ][f.i]; if (!u) return ''; if (u.namn) return u.namn;
      if (f.typ === 'stugor') return STUGA[u.s][3]; if (f.typ === 'foremal') return FOREMAL[u.t] || u.t; if (f.typ === 'omr') return OMR[u.t][0]; return LIN[u.t];
    };
    const rotPa = (f) => f.typ === 'grupp' ? REG[f.gid].g.rotation.y : ((TL[f.typ][f.i] || {}).r || 0);
    const kanVrida = (f) => f.typ === 'grupp' || ((f.typ === 'stugor' || f.typ === 'foremal') && TL[f.typ][f.i]);
    // ---- träffar under pekaren ----
    const satt = (e) => { const b = cv.getBoundingClientRect(); mus.set(((e.clientX - b.left) / b.width) * 2 - 1, -((e.clientY - b.top) / b.height) * 2 + 1); ray.setFromCamera(mus, cam); };
    const markPunkt = (e) => { satt(e); const h = ray.intersectObjects([markAkt || mark, hav], false); return h.length ? h[0].point : null; };
    const HND = new T.Group(); sc.add(HND);
    const plock = (e) => {
      satt(e);
      const hh = ray.intersectObjects(HND.children, false); if (hh.length) return { ref: { typ: 'hand', h: hh[0].object.userData }, pt: hh[0].point };
      const si = ray.intersectObjects(sprites.filter((s) => s.visible)); if (si.length) { const s = si[0].object, gid = s.userData.grupp; return { ref: gid && REG[gid] ? { typ: 'grupp', gid } : { typ: 'ikon', id: s.userData.p.id }, pt: si[0].point }; }
      const kand = TG.children.concat(Object.keys(REG).filter((g) => REG[g].g.visible).map((g) => REG[g].g));
      const h = ray.intersectObjects(kand, true);
      for (const q of h) { let o = q.object; while (o) { if (o.userData && o.userData.tref) return { ref: o.userData.tref, pt: q.point }; const gid = Object.keys(REG).find((k) => REG[k].g === o); if (gid) return { ref: { typ: 'grupp', gid }, pt: q.point }; o = o.parent; } }
      return null;
    };
    // handtag för hörn på markerat område eller linje
    const ritaHandtag = () => {
      HND.children.slice().forEach((o) => { HND.remove(o); o.geometry.dispose(); });
      if (sel.length !== 1 || (sel[0].typ !== 'omr' && sel[0].typ !== 'linjer')) return;
      const u = TL[sel[0].typ][sel[0].i]; if (!u || !u.p) return; const sluten = sel[0].typ === 'omr';
      u.p.forEach(([x, z], i) => { const m = new T.Mesh(new T.SphereGeometry(0.55, 12, 8), new T.MeshBasicMaterial({ color: '#ffffff', depthTest: false })); const k = new T.Mesh(new T.SphereGeometry(0.4, 12, 8), new T.MeshBasicMaterial({ color: '#035a92', depthTest: false })); m.add(k); m.position.set(x, groundY(x, z) + 0.5, z); m.renderOrder = 22; k.renderOrder = 23; m.userData = { hork: i }; HND.add(m); });
      const n = sluten ? u.p.length : u.p.length - 1;
      for (let i = 0; i < n; i++) { const a = u.p[i], b = u.p[(i + 1) % u.p.length], x = (a[0] + b[0]) / 2, z = (a[1] + b[1]) / 2; const m = new T.Mesh(new T.SphereGeometry(0.3, 10, 6), new T.MeshBasicMaterial({ color: '#f0a64a', depthTest: false })); m.position.set(x, groundY(x, z) + 0.5, z); m.renderOrder = 22; m.userData = { mitt: i + 1 }; HND.add(m); }
    };
    // förhandsvisning av punkter vid ritning
    const ritaPre = () => {
      PRE.children.slice().forEach((o) => { PRE.remove(o); if (o.geometry) o.geometry.dispose(); });
      if (!punkter.length) return;
      if (verktyg === 'rad') {
        if (!RED.musPunkt) return; const a = punkter[0], b = RED.musPunkt, L = Math.hypot(b[0] - a[0], b[1] - a[1]), st = avstFor(radTyp), n = Math.floor(L / st) + 1, ang = Math.atan2(b[1] - a[1], b[0] - a[0]);
        for (let k = 0; k < Math.min(n, 60); k++) { const x = a[0] + Math.cos(ang) * st * k, z = a[1] + Math.sin(ang) * st * k, o = byggObj(radTyp, k); o.traverse((q) => { if (q.isMesh) { q.material = q.material.clone(); q.material.transparent = true; q.material.opacity = 0.65; q.material.depthWrite = false; q.castShadow = false; } }); o.position.set(x, groundY(x, z), z); o.rotation.y = -ang + (RED.radVand ? Math.PI : 0); PRE.add(o); }
        const l = new T.Line(new T.BufferGeometry().setFromPoints([new T.Vector3(a[0], groundY(a[0], a[1]) + 0.3, a[1]), new T.Vector3(b[0], groundY(b[0], b[1]) + 0.3, b[1])]), new T.LineBasicMaterial({ color: '#f0a64a', depthTest: false })); l.renderOrder = 20; PRE.add(l);
        RED.radAntal = n; return;
      }
      const sluten = verktyg === 'omrade';
      const pts = punkter.map(([x, z]) => new T.Vector3(x, groundY(x, z) + 0.35, z)); if (RED.musPunkt) pts.push(new T.Vector3(RED.musPunkt[0], groundY(RED.musPunkt[0], RED.musPunkt[1]) + 0.35, RED.musPunkt[1])); if (sluten && pts.length > 2) pts.push(pts[0].clone());
      if (pts.length > 1) { const l = new T.Line(new T.BufferGeometry().setFromPoints(pts), new T.LineBasicMaterial({ color: '#f0a64a', depthTest: false })); l.renderOrder = 20; PRE.add(l); }
      punkter.forEach(([x, z], i) => { const m = new T.Mesh(new T.SphereGeometry(i === 0 ? 0.45 : 0.32, 10, 8), new T.MeshBasicMaterial({ color: i === 0 ? '#e8463a' : '#f0a64a', depthTest: false })); m.position.set(x, groundY(x, z) + 0.35, z); m.renderOrder = 21; PRE.add(m); });
    };
    const avsluta = () => {
      if (verktyg === 'omrade' && punkter.length >= 3) { const p = punkter.map(([x, z]) => [+x.toFixed(2), +z.toFixed(2)]); andra(() => { TL.omr.push({ t: omrTyp, p }); }); punkter = []; setVerktyg('valj'); valj([{ typ: 'omr', i: TL.omr.length - 1 }]); return; }
      else if (verktyg === 'linje' && punkter.length >= 2) { const p = punkter.map(([x, z]) => [+x.toFixed(2), +z.toFixed(2)]); andra(() => { TL.linjer.push({ t: linTyp, p, b: linTyp === 'brygga' ? linBredd : (linTyp === 'stig' ? 0.7 : 1.6) }); }); punkter = []; setVerktyg('valj'); valj([{ typ: 'linjer', i: TL.linjer.length - 1 }]); return; }
      punkter = []; ritaPre(); uppdatera();
    };
    const placeraRad = (b) => {
      const a = punkter[0], L = Math.hypot(b[0] - a[0], b[1] - a[1]), st = avstFor(radTyp), n = Math.min(60, Math.floor(L / st) + 1), ang = Math.atan2(b[1] - a[1], b[0] - a[0]), nya = [];
      andra(() => { for (let k = 0; k < n; k++) { const x = a[0] + Math.cos(ang) * st * k, z = a[1] + Math.sin(ang) * st * k, o = nyttObj(radTyp, x, z, -ang + (RED.radVand ? Math.PI : 0)); TL[o.typ].push(o.u); nya.push({ typ: o.typ, i: TL[o.typ].length - 1 }); } });
      punkter = []; ritaPre(); valj(nya);
    };
    // markeringsringar och hovring
    const ringMat = new T.MeshBasicMaterial({ color: '#f0a64a', transparent: true, opacity: 0.95, depthTest: false });
    const RINGAR = [];
    const hovRing = new T.Mesh(new T.RingGeometry(1, 1.08, 40), new T.MeshBasicMaterial({ color: '#ffffff', transparent: true, opacity: 0.85, depthTest: false })); hovRing.rotation.x = -Math.PI / 2; hovRing.renderOrder = 6; hovRing.visible = false; sc.add(hovRing);
    let hover = null;
    RED.tick = (t) => {
      if (musNy) { musNy = false; spokUppdatera(); if (verktyg === 'valj' && !rdrag && musPos) { const h = plock(musPos); hover = h && h.ref.typ !== 'hand' ? h.ref : null; cv.style.cursor = h ? (h.ref.typ === 'hand' ? 'move' : 'pointer') : ''; this._spok = !!h; } else if (verktyg === 'valj') hover = null; }
      const vis = this._flytt ? sel : [];
      while (RINGAR.length < vis.length) { const m = new T.Mesh(new T.RingGeometry(1, 1.18, 40), ringMat); m.rotation.x = -Math.PI / 2; m.renderOrder = 6; sc.add(m); RINGAR.push(m); }
      RINGAR.forEach((m, i) => { const c = i < vis.length && mittPa(vis[i]); if (c) { m.visible = true; m.position.set(c[0], groundY(c[0], c[1]) + 0.3, c[1]); m.scale.setScalar(c[2] * (1 + Math.sin(t * 3) * 0.04)); } else m.visible = false; });
      const hc = this._flytt && hover && !arVald(hover) && mittPa(hover); if (hc) { hovRing.visible = true; hovRing.position.set(hc[0], groundY(hc[0], hc[1]) + 0.25, hc[1]); hovRing.scale.setScalar(hc[2]); } else hovRing.visible = false;
      HND.visible = !!this._flytt;
      if (this._flytt || !panel.isConnected) placeraPanel();
    };
    // ---- spöke: objektet följer muspekaren innan det placeras ----
    let spok = null, spokNyckel = '', spokR = 0, musPos = null, musNy = false;
    const penselRing = new T.Mesh(new T.RingGeometry(0.94, 1, 48), new T.MeshBasicMaterial({ color: '#f0a64a', transparent: true, opacity: 0.9, depthTest: false })); penselRing.rotation.x = -Math.PI / 2; penselRing.renderOrder = 7; penselRing.visible = false; sc.add(penselRing);
    const spokBort = () => { if (spok) { sc.remove(spok); spok.traverse((q) => { if (q.material && q.material.dispose) q.material.dispose(); }); spok = null; spokNyckel = ''; } };
    const spokGom = () => { if (spok) spok.visible = false; penselRing.visible = false; this._spok = false; if (cv.style.cursor === 'none' || cv.style.cursor === 'crosshair') cv.style.cursor = ''; };
    const spokUppdatera = () => {
      if (!this._flytt || rdrag || !musPos) { spokGom(); return; }
      const placerar = verktyg === 'bygg' || (verktyg === 'lager' && lagerVal);
      if (!placerar && verktyg !== 'trad' && !(punkter.length && (verktyg === 'omrade' || verktyg === 'linje' || verktyg === 'rad')) && verktyg !== 'rad') { spokGom(); return; }
      const p = markPunkt(musPos); if (!p) { spokGom(); return; }
      if (placerar) {
        const it = verktyg === 'lager' ? itemFor(lagerVal) : null;
        const nyc = verktyg === 'lager' ? 'L' + lagerVal : bygg === 'symbol' ? 'S' + nySymKat : 'B' + bygg + stFarg + fmVar;
        if (nyc !== spokNyckel) { spokBort();
          if (it && aktivGid(it.gid)) { spok = REG[it.gid].g.clone(true); spok.visible = true; }
          else if (it || bygg === 'symbol') { const c = it ? (KATF[it.kat] || '#5a6168') : KATF[nySymKat]; spok = new T.Group(); const pin = new T.Mesh(new T.ConeGeometry(0.6, 2.2, 10), MT(c)); pin.rotation.x = Math.PI; pin.position.y = 1.1; spok.add(pin); const kul = new T.Mesh(new T.SphereGeometry(0.9, 14, 10), MT(c)); kul.position.y = 2.6; spok.add(kul); }
          else spok = byggObj(bygg, fmVar);
          spok.traverse((q) => { if (q.isMesh) { q.material = q.material.clone(); q.material.transparent = true; q.material.opacity = 0.7; q.material.depthWrite = false; q.material.depthTest = false; q.renderOrder = 15; q.castShadow = false; } }); spokNyckel = nyc; sc.add(spok); }
        const vat = H(p.x, p.z) < 0.4;
        if (it && it.gid && REG[it.gid]) { const R = REG[it.gid]; spok.position.set(p.x, R.vatten ? 0 : H(p.x, p.z) - R.y0, p.z); } else spok.position.set(p.x, (bygg === 'bat' || bygg === 'badbrygga') && vat ? 0.25 : groundY(p.x, p.z), p.z);
        spok.rotation.y = spokR; spok.visible = true; penselRing.visible = false; this._spok = true; cv.style.cursor = 'none';
      } else if (verktyg === 'trad') {
        if (spok) spok.visible = false; penselRing.visible = true; penselRing.position.set(p.x, groundY(p.x, p.z) + 0.3, p.z); penselRing.scale.setScalar(Math.max(0.6, pensel)); penselRing.material.color.set(tradTyp === 'x' ? '#e8463a' : '#f0a64a'); this._spok = true; cv.style.cursor = mellanslag ? 'grab' : 'crosshair';
      } else { if (spok) spok.visible = false; penselRing.visible = false; RED.musPunkt = [p.x, p.z]; ritaPre(); if (verktyg === 'rad') tipsTxt(); this._spok = true; cv.style.cursor = 'crosshair'; }
    };
    let sistaX = null, mellanslag = false;
    cv.addEventListener('pointermove', (e) => {
      if (e.pointerType === 'touch') return;
      if (e.shiftKey && !e.buttons && spok && spok.visible && (verktyg === 'bygg' || verktyg === 'lager')) { if (sistaX !== null) { spokR += (e.clientX - sistaX) * 0.015; spok.rotation.y = spokR; } sistaX = e.clientX; return; }
      sistaX = e.clientX; musPos = { clientX: e.clientX, clientY: e.clientY }; musNy = true;
    });
    cv.addEventListener('pointerleave', () => { musPos = null; RED.musPunkt = null; spokGom(); hover = null; if (punkter.length) ritaPre(); });
    // ---- flytta markerat ----
    const startLagen = () => sel.map((f) => { if (f.typ === 'grupp') { const p = REG[f.gid].g; return [p.position.x, p.position.z, p.rotation.y]; } if (f.typ === 'ikon') { const s = ikonSprite(f.id); return [s.userData.x, s.userData.z]; } return JSON.parse(JSON.stringify(TL[f.typ][f.i])); });
    const flyttaSel = (st, dx, dz) => {
      sel.forEach((f, i) => {
        const s0 = st[i];
        if (f.typ === 'grupp') this.placera(f.gid, s0[0] + dx, s0[1] + dz, s0[2]);
        else if (f.typ === 'ikon') { const s = ikonSprite(f.id); if (!s) return; s.userData.grupp = undefined; const x = +(s0[0] + dx).toFixed(2), z = +(s0[1] + dz).toFixed(2); flyttaIkon(s, x, z); const ny = TL.poi.nya.find((q) => q.id === f.id); if (ny) { ny.x = x; ny.z = z; } else TL.ikoner[f.id] = [x, z]; }
        else { const u = TL[f.typ][f.i], o = OBJ[nyck(f)]; if (!u) return; if (u.p) { u.p = s0.p.map(([x, z]) => [+(x + dx).toFixed(2), +(z + dz).toFixed(2)]); if (o) o.position.set(dx, 0, dz); } else { u.x = +(s0.x + dx).toFixed(2); u.z = +(s0.z + dz).toFixed(2); if (o) { o.position.x = u.x; o.position.z = u.z; o.position.y = ((u.t === 'bat' || u.t === 'badbrygga') && H(u.x, u.z) < 0.4 ? 0.25 : groundY(u.x, u.z)) + (u.y || 0); } } }
      });
    };
    const vridSel = (da) => {
      if (!sel.length) return; const cs = sel.map(mittPa).filter(Boolean); if (!cs.length) return;
      const cx = cs.reduce((s, c) => s + c[0], 0) / cs.length, cz = cs.reduce((s, c) => s + c[1], 0) / cs.length, en = sel.length === 1, co = Math.cos(-da), si = Math.sin(-da);
      const rot = (x, z) => en ? [x, z] : [cx + (x - cx) * co - (z - cz) * si, cz + (x - cx) * si + (z - cz) * co];
      sel.forEach((f) => {
        if (f.typ === 'grupp') { const g = REG[f.gid].g, [x, z] = rot(g.position.x, g.position.z); this.placera(f.gid, x, z, g.rotation.y + da); }
        else if (f.typ === 'ikon') { if (en) return; const s = ikonSprite(f.id); const [x, z] = rot(s.userData.x, s.userData.z); s.userData.grupp = undefined; flyttaIkon(s, x, z); const ny = TL.poi.nya.find((q) => q.id === f.id); if (ny) { ny.x = +x.toFixed(2); ny.z = +z.toFixed(2); } else TL.ikoner[f.id] = [+x.toFixed(2), +z.toFixed(2)]; }
        else { const u = TL[f.typ][f.i]; if (!u) return; if (u.p) { if (!en) u.p = u.p.map(([x, z]) => rot(x, z).map((v) => +v.toFixed(2))); else { const c = mittPa(f), c2 = Math.cos(-da), s2 = Math.sin(-da); u.p = u.p.map(([x, z]) => [+(c[0] + (x - c[0]) * c2 - (z - c[1]) * s2).toFixed(2), +(c[1] + (x - c[0]) * s2 + (z - c[1]) * c2).toFixed(2)]); } } else { const [x, z] = rot(u.x, u.z); u.x = +x.toFixed(2); u.z = +z.toFixed(2); u.r = +((u.r || 0) + da).toFixed(3); } }
      });
    };
    // ---- pekare ----
    let rdrag = null, rner = null, ruta2 = null;
    const rutaEl = document.createElement('div'); rutaEl.style.cssText = 'position:absolute; z-index:6; border:1.5px dashed #035a92; background:rgba(2,119,196,.08); pointer-events:none; display:none';
    cv.addEventListener('pointerdown', (e) => {
      if (!this._flytt || e.button === 2) return;
      rner = [e.clientX, e.clientY];
      if (verktyg === 'valj') {
        const h = plock(e);
        if (h && h.ref.typ === 'hand') {
          e.stopImmediatePropagation(); e.preventDefault(); const f = sel[0], u = TL[f.typ][f.i]; fore();
          if (h.ref.h.mitt !== undefined) { u.p.splice(h.ref.h.mitt, 0, [h.pt.x, h.pt.z]); rdrag = { hork: h.ref.h.mitt, id: e.pointerId, gjord: true }; rita(); ritaHandtag(); }
          else if (e.altKey || e.shiftKey) { const min = f.typ === 'omr' ? 3 : 2; if (u.p.length > min) { u.p.splice(h.ref.h.hork, 1); efter(); ritaHandtag(); } else bak.pop(); return; }
          else rdrag = { hork: h.ref.h.hork, id: e.pointerId, gjord: false };
          try { cv.setPointerCapture(e.pointerId); } catch (er) {} return;
        }
        if (h) {
          e.stopImmediatePropagation(); e.preventDefault();
          if (e.shiftKey) { if (!sel.length) valj([h.ref]); const ensam = sel.length === 1 && arVald(h.ref); rdrag = { shiftRef: h.ref, ensam, cx: e.clientX, r0: ensam && kanVrida(h.ref) ? rotPa(h.ref) : 0, id: e.pointerId, gjord: false }; try { cv.setPointerCapture(e.pointerId); } catch (er) {} return; }
          if (!arVald(h.ref)) valj([h.ref]);
          const plan = new T.Plane(new T.Vector3(0, 1, 0), -h.pt.y), p0 = new T.Vector3(); ray.ray.intersectPlane(plan, p0);
          rdrag = { flytt: true, plan, p0: p0.clone(), st: startLagen(), id: e.pointerId, gjord: false };
          try { cv.setPointerCapture(e.pointerId); } catch (er) {} return;
        }
        if (e.shiftKey) { e.stopImmediatePropagation(); e.preventDefault(); const b = rwrap.getBoundingClientRect(); ruta2 = { x0: e.clientX, y0: e.clientY, id: e.pointerId, b }; if (rutaEl.parentNode !== rwrap) rwrap.appendChild(rutaEl); try { cv.setPointerCapture(e.pointerId); } catch (er) {} return; }
        if (sel.length) valj([]);
      } else if (verktyg === 'trad' && !mellanslag) {
        e.stopImmediatePropagation(); e.preventDefault(); rdrag = { mala: true, id: e.pointerId, gjord: false }; try { cv.setPointerCapture(e.pointerId); } catch (er) {}
        fore(); malaVid(e); rita();
      }
    }, { capture: true });
    const malaVid = (e) => { const p = markPunkt(e); if (!p) return; if (tradTyp === 'x') { TL.trad.add = TL.trad.add.filter((t) => Math.hypot(t[0] - p.x, t[1] - p.z) >= pensel); TL.trad.del.push([+p.x.toFixed(2), +p.z.toFixed(2), pensel]); } else { const [tf, tav] = TAT[tathet - 1], n = Math.max(1, Math.round(pensel * pensel / 6 * tf)); for (let k = 0, f = 0; k < n * 4 && f < n; k++) { const a = Math.random() * 6.28, d = k === 0 ? 0 : Math.sqrt(Math.random()) * pensel, x = p.x + Math.cos(a) * d, z = p.z + Math.sin(a) * d; if (H(x, z) < 0.5 || TL.trad.add.some((t) => Math.hypot(t[0] - x, t[1] - z) < tav)) continue; f++; TL.trad.add.push([+x.toFixed(2), +z.toFixed(2), tradTyp, +(0.8 + Math.random() * 0.6).toFixed(2)]); } } };
    cv.addEventListener('pointermove', (e) => {
      if (ruta2 && e.pointerId === ruta2.id) { e.stopImmediatePropagation(); const b = ruta2.b, x1 = Math.min(ruta2.x0, e.clientX), y1 = Math.min(ruta2.y0, e.clientY); rutaEl.style.display = 'block'; rutaEl.style.left = (x1 - b.left) + 'px'; rutaEl.style.top = (y1 - b.top) + 'px'; rutaEl.style.width = Math.abs(e.clientX - ruta2.x0) + 'px'; rutaEl.style.height = Math.abs(e.clientY - ruta2.y0) + 'px'; ruta2.x1 = e.clientX; ruta2.y1 = e.clientY; return; }
      if (!rdrag || e.pointerId !== rdrag.id) return;
      e.stopImmediatePropagation();
      if (rdrag.mala) { malaVid(e); rdrag.gjord = true; if (!rdrag.t || performance.now() - rdrag.t > 120) { rdrag.t = performance.now(); rita(); } return; }
      if (rdrag.hork !== undefined) { const p = markPunkt(e); if (!p) return; const f = sel[0], u = TL[f.typ][f.i]; u.p[rdrag.hork] = [+p.x.toFixed(2), +p.z.toFixed(2)]; rdrag.gjord = true; const m = HND.children.find((q) => q.userData.hork === rdrag.hork); if (m) m.position.set(p.x, groundY(p.x, p.z) + 0.5, p.z); if (!rdrag.t || performance.now() - rdrag.t > 70) { rdrag.t = performance.now(); rita(); } return; }
      if (rdrag.shiftRef) {
        if (!rdrag.ensam || !kanVrida(rdrag.shiftRef) || Math.abs(e.clientX - rdrag.cx) < 3) return; if (!rdrag.gjord) { fore(); rdrag.gjord = true; }
        const f = rdrag.shiftRef, a = rdrag.r0 + (e.clientX - rdrag.cx) * 0.012; if (f.typ === 'grupp') { const g = REG[f.gid].g; this.placera(f.gid, g.position.x, g.position.z, a); } else { const u = TL[f.typ][f.i]; u.r = +a.toFixed(3); const o = OBJ[nyck(f)]; if (o) o.rotation.y = u.r; } return;
      }
      if (rdrag.flytt) {
        if (!rdrag.gjord) { fore(); rdrag.gjord = true; }
        satt(e); const p = new T.Vector3(); if (!ray.ray.intersectPlane(rdrag.plan, p)) return;
        flyttaSel(rdrag.st, p.x - rdrag.p0.x, p.z - rdrag.p0.z);
      }
    }, { capture: true });
    cv.addEventListener('pointerup', (e) => {
      const klick = rner && Math.hypot(e.clientX - rner[0], e.clientY - rner[1]) < 6; rner = null;
      if (ruta2 && e.pointerId === ruta2.id) {
        e.stopImmediatePropagation(); rutaEl.style.display = 'none'; const r2 = ruta2; ruta2 = null; if (r2.x1 === undefined) return;
        const b = cv.getBoundingClientRect(), x1 = Math.min(r2.x0, r2.x1), x2 = Math.max(r2.x0, r2.x1), y1 = Math.min(r2.y0, r2.y1), y2 = Math.max(r2.y0, r2.y1);
        const inne2 = (x, z) => { const v = new T.Vector3(x, groundY(x, z), z).project(cam), sx = b.left + (v.x + 1) / 2 * b.width, sy = b.top + (1 - v.y) / 2 * b.height; return sx >= x1 && sx <= x2 && sy >= y1 && sy <= y2; };
        const ny = sel.slice();
        ['stugor', 'foremal', 'omr', 'linjer'].forEach((typ) => TL[typ].forEach((u, i) => { const f = { typ, i }, c = mittPa(f); if (c && inne2(c[0], c[1]) && !arVald(f)) ny.push(f); }));
        Object.keys(REG).forEach((gid) => { const f = { typ: 'grupp', gid }; if (REG[gid].g.visible && inne2(REG[gid].g.position.x, REG[gid].g.position.z) && !ny.some((q) => nyck(q) === nyck(f))) ny.push(f); });
        sprites.forEach((s) => { if (!s.visible || s.userData.grupp) return; const f = { typ: 'ikon', id: s.userData.p.id }; if (inne2(s.userData.x, s.userData.z) && !ny.some((q) => nyck(q) === nyck(f))) ny.push(f); });
        valj(ny); return;
      }
      if (rdrag && e.pointerId === rdrag.id) { e.stopImmediatePropagation(); const g = rdrag.gjord, sr = rdrag.shiftRef, ens = rdrag.ensam; rdrag = null; if (g) efter(); else if (sr && !ens) valj(arVald(sr) ? sel.filter((q) => nyck(q) !== nyck(sr)) : sel.concat([sr])); ritaHandtag(); return; }
      if (!this._flytt || !klick || e.button === 2) return;
      const p = (e.shiftKey && musPos && (verktyg === 'bygg' || verktyg === 'lager')) ? markPunkt(musPos) : markPunkt(e); if (!p) return;
      if (verktyg === 'bygg') {
        if (bygg === 'symbol') { const id = 'n' + Date.now().toString(36); andra(() => { TL.poi.nya.push({ id, namn: 'Ny plats', kat: nySymKat, ikon: nySymIkon, x: +p.x.toFixed(2), z: +p.z.toFixed(2), text: '', lank: '', url: '' }); }); setVerktyg('valj'); valj([{ typ: 'ikon', id }]); return; }
        const o = nyttObj(bygg, p.x, p.z, spokR); if (o.u.v !== undefined) o.u.v = fmVar; andra(() => { TL[o.typ].push(o.u); }); fmVar = Math.floor(Math.random() * 12); spokNyckel = ''; sel = [{ typ: o.typ, i: TL[o.typ].length - 1 }]; ritaHandtag(); uppdatera();
      }
      else if (verktyg === 'omrade' || verktyg === 'linje') { const l = punkter[punkter.length - 1]; if (!l || Math.hypot(l[0] - p.x, l[1] - p.z) > 0.4) { if (verktyg === 'omrade' && punkter.length > 2 && Math.hypot(punkter[0][0] - p.x, punkter[0][1] - p.z) < 1.2) { avsluta(); return; } punkter.push([p.x, p.z]); ritaPre(); uppdatera(); } }
      else if (verktyg === 'rad') { if (!punkter.length) { punkter = [[p.x, p.z]]; RED.musPunkt = [p.x, p.z]; ritaPre(); uppdatera(); } else placeraRad([p.x, p.z]); }
      else if (verktyg === 'trad' && !mellanslag) { /* hanteras av pointerdown */ }
      else if (verktyg === 'lager' && lagerVal) placeraLager(lagerVal, p.x, p.z, spokR);
    });
    cv.addEventListener('dblclick', (e) => { if (!this._flytt || (verktyg !== 'omrade' && verktyg !== 'linje')) return; e.preventDefault(); avsluta(); });
    // ---- förrådet ----
    const tillForrad = (id) => { const it = itemFor(id); if (!it || TL.lager.indexOf(id) >= 0) return; andra(() => { TL.lager.push(id); delete TL.ikoner[id]; }); };
    RED.gruppTillForrad = (gid) => { const it = ITEMS.find((i) => i.gid === gid); if (it) { tillForrad(it.id); valj([]); } };
    const aktivGid = (gid) => !!(gid && REG[gid] && TL.borttagna.indexOf(gid) < 0);
    // tar bort en av prototypens byggnader för gott; dess symboler blir kvar som fria symboler där de stod
    const taBortForGott = (gid) => {
      if (!aktivGid(gid)) return;
      andra(() => {
        sprites.forEach((sp) => { if (sp.userData.grupp === gid && !TL.ikoner[sp.userData.p.id]) TL.ikoner[sp.userData.p.id] = [+sp.userData.x.toFixed(2), +sp.userData.z.toFixed(2)]; });
        TL.lager = TL.lager.filter((q) => q !== 'g:' + gid); TL.borttagna.push(gid);
      });
      valj([]);
    };
    RED.taBortForGott = taBortForGott;
    const placeraLager = (id, x, z, rot) => {
      const it = itemFor(id); if (!it) return;
      andra(() => { TL.lager = TL.lager.filter((q) => q !== id); if (aktivGid(it.gid)) { delete TL.ikoner[id]; REG[it.gid].g.visible = true; this.placera(it.gid, x, z, rot); } else TL.ikoner[id] = [+x.toFixed(2), +z.toFixed(2)]; });
      lagerVal = TL.lager[0] || ''; spokBort(); setVerktyg('valj');
      valj([aktivGid(it.gid) ? { typ: 'grupp', gid: it.gid } : { typ: 'ikon', id }]);
    };
    // ---- åtgärder på markerat ----
    const naraVagVinkel = (x, z) => { let best = 1e9, ang = null; VAGAR.forEach((v) => v.forEach((p, i) => { if (!i) return; const d = dSeg(x, z, v[i - 1], p); if (d < best) { best = d; ang = Math.atan2(p[1] - v[i - 1][1], p[0] - v[i - 1][0]); } })); TL.linjer.forEach((l) => { if (l.t === 'brygga' || l.t === 'staket' || l.t === 'hack') return; l.p.forEach((p, i) => { if (!i) return; const d = dSeg(x, z, l.p[i - 1], p); if (d < best) { best = d; ang = Math.atan2(p[1] - l.p[i - 1][1], p[0] - l.p[i - 1][0]); } }); }); return best < 25 ? ang : null; };
    const narmast = (r0, ang) => { const b = -ang, alt = [b, b + Math.PI / 2, b + Math.PI, b - Math.PI / 2]; return alt.reduce((x, c) => Math.abs(Math.atan2(Math.sin(c - r0), Math.cos(c - r0))) < Math.abs(Math.atan2(Math.sin(x - r0), Math.cos(x - r0))) ? c : x); };
    const taBort = () => {
      if (!sel.length) return;
      andra(() => {
        ['stugor', 'foremal', 'omr', 'linjer'].forEach((typ) => { sel.filter((f) => f.typ === typ).map((f) => f.i).sort((a, b) => b - a).forEach((i) => TL[typ].splice(i, 1)); });
        sel.forEach((f) => {
          if (f.typ === 'grupp') { const it = ITEMS.find((q) => q.gid === f.gid); if (it && TL.lager.indexOf(it.id) < 0) TL.lager.push(it.id); }
          if (f.typ === 'ikon') { if (TL.poi.nya.some((q) => q.id === f.id)) TL.poi.nya = TL.poi.nya.filter((q) => q.id !== f.id); else if (itemFor(f.id) && TL.lager.indexOf(f.id) < 0) { TL.lager.push(f.id); delete TL.ikoner[f.id]; } }
        });
      });
      valj([]);
    };
    const duplicera = () => {
      const tl = sel.filter((f) => TL[f.typ] && TL[f.typ][f.i]); if (!tl.length) return; const nya = [];
      andra(() => { tl.forEach((f) => { const c = JSON.parse(JSON.stringify(TL[f.typ][f.i])); if (c.p) c.p = c.p.map(([x, z]) => [+(x + 3).toFixed(2), +(z + 3).toFixed(2)]); else if (tl.length > 1) { c.x += 3; c.z += 3; } else { const w = c.s ? (STUGA[c.s] || STUGA.m)[0] + 1 : (STORA[c.t] ? STORA[c.t] * 1.4 : 2.2), rr3 = c.r || 0; c.x = +(c.x + Math.cos(rr3) * w).toFixed(2); c.z = +(c.z - Math.sin(rr3) * w).toFixed(2); } TL[f.typ].push(c); nya.push({ typ: f.typ, i: TL[f.typ].length - 1 }); }); });
      valj(nya);
    };
    let urklipp = null;
    const kopiera = () => { const tl = sel.filter((f) => TL[f.typ] && TL[f.typ][f.i]); if (!tl.length) return; const cs = tl.map(mittPa), cx = cs.reduce((s, c) => s + c[0], 0) / cs.length, cz = cs.reduce((s, c) => s + c[1], 0) / cs.length; urklipp = tl.map((f) => ({ typ: f.typ, u: JSON.parse(JSON.stringify(TL[f.typ][f.i])) })).map((q) => { if (q.u.p) q.u.p = q.u.p.map(([x, z]) => [x - cx, z - cz]); else { q.u.x -= cx; q.u.z -= cz; } return q; }); visaTips('Kopierat: ' + urklipp.length + ' sak' + (urklipp.length > 1 ? 'er' : '') + '. Klistra in med Ctrl+V.'); };
    const klistra = () => { if (!urklipp) return; const p = (musPos && markPunkt(musPos)) || (() => { const c = sel.length && mittPa(sel[0]); return c ? { x: c[0] + 3, z: c[1] + 3 } : { x: ctl.target.x, z: ctl.target.z }; })(); const nya = []; andra(() => { urklipp.forEach((q) => { const u = JSON.parse(JSON.stringify(q.u)); if (u.p) u.p = u.p.map(([x, z]) => [+(x + p.x).toFixed(2), +(z + p.z).toFixed(2)]); else { u.x = +(u.x + p.x).toFixed(2); u.z = +(u.z + p.z).toFixed(2); } TL[q.typ].push(u); nya.push({ typ: q.typ, i: TL[q.typ].length - 1 }); }); }); valj(nya); };
    let puffT = 0;
    const puffa = (dx, dz) => { if (!sel.length) return; if (performance.now() - puffT > 900) fore(); puffT = performance.now(); flyttaSel(startLagen(), dx, dz); rita(); this.spara(); uppdatera(); lokalSpara(); };
    const atgard = (a) => {
      if (a === 'bort') return taBort(); if (a === 'dup') return duplicera();
      if (!sel.length) return;
      if (a === 'v' || a === 'h') { andra(() => vridSel(a === 'v' ? Math.PI / 12 : -Math.PI / 12)); return; }
      if (a === 'forrad') return taBort();
      if (a === 'ater') { andra(() => { sel.filter((f) => f.typ === 'grupp').forEach((f) => { const R = REG[f.gid]; this.placera(f.gid, R.cx, R.cz, 0); }); sel.filter((f) => f.typ === 'ikon').forEach((f) => { delete TL.ikoner[f.id]; }); }); return; }
      if (a === 'vag') { andra(() => sel.forEach((f) => { const c = mittPa(f); if (!c) return; const ang = naraVagVinkel(c[0], c[1]); if (ang === null) return; if (f.typ === 'grupp') { const g = REG[f.gid].g; this.placera(f.gid, g.position.x, g.position.z, narmast(g.rotation.y, ang)); } else { const u = TL[f.typ][f.i]; if (u && !u.p) u.r = +narmast(u.r || 0, ang).toFixed(3); } })); return; }
      const f = sel[0], u = TL[f.typ] && TL[f.typ][f.i];
      if (u && u.p && a === 'typ') { andra(() => { const lista = f.typ === 'omr' ? OMRVAL : Object.keys(LIN); u.t = lista[(lista.indexOf(u.t) + 1) % lista.length]; }); return; }
      andra(() => sel.forEach((q) => { const w = TL[q.typ] && TL[q.typ][q.i]; if (!w || w.p) return;
        if (a === 'storre' || a === 'mindre') w.k = +Math.min(4, Math.max(0.25, (w.k || 1) * (a === 'storre' ? 1.1 : 1 / 1.1))).toFixed(3);
        else if (a === 'skala1') delete w.k;
        else if (a === 'upp') w.y = +((w.y || 0) + 0.25).toFixed(2); else if (a === 'rner') w.y = +((w.y || 0) - 0.25).toFixed(2); else if (a === 'noll') w.y = 0;
        else if (a === 'storlek' && w.s) { const l = ['s', 'm', 'l']; w.s = l[(l.indexOf(w.s) + 1) % 3]; }
        else if (a === 'farg' && w.s) { const l = ['rod', 'mork', 'vit']; w.f = l[(l.indexOf(w.f) + 1) % 3]; } }));
    };
    window.addEventListener('keydown', (e) => {
      if (!this._flytt) return; const tg = e.target && e.target.tagName; if (tg === 'INPUT' || tg === 'TEXTAREA' || tg === 'SELECT') return;
      const k = e.key.toLowerCase(), ctrl = e.ctrlKey || e.metaKey;
      if (k === ' ') { mellanslag = true; if (verktyg === 'trad') e.preventDefault(); return; }
      if (ctrl && k === 'z' && !e.shiftKey) { e.preventDefault(); RED.angra(); return; }
      if (ctrl && (k === 'y' || (k === 'z' && e.shiftKey))) { e.preventDefault(); RED.gorom(); return; }
      if (ctrl && k === 'c') { e.preventDefault(); kopiera(); return; }
      if (ctrl && k === 'v') { e.preventDefault(); klistra(); return; }
      if (ctrl && k === 'd') { e.preventDefault(); duplicera(); return; }
      if (ctrl && k === 'a') { e.preventDefault(); const ny = []; ['stugor', 'foremal', 'omr', 'linjer'].forEach((typ) => TL[typ].forEach((u, i) => ny.push({ typ, i }))); valj(ny); return; }
      if (k === 'enter' && punkter.length) { e.preventDefault(); avsluta(); return; }
      if (k === 'escape' && (punkter.length || sel.length || visaHjalp)) { e.preventDefault(); e.stopPropagation(); punkter = []; visaHjalp = false; ritaPre(); valj([]); return; }
      if ((k === 'backspace' || k === 'delete') && punkter.length) { e.preventDefault(); punkter.pop(); ritaPre(); uppdatera(); return; }
      if ((k === 'delete' || k === 'backspace') && sel.length) { e.preventDefault(); taBort(); return; }
      if (k.indexOf('arrow') === 0 && sel.length) { e.preventDefault(); const st = e.shiftKey ? 2 : 0.3; const a = Math.atan2(cam.position.x - ctl.target.x, cam.position.z - ctl.target.z); const f = { arrowup: [0, -1], arrowdown: [0, 1], arrowleft: [-1, 0], arrowright: [1, 0] }[k]; const c = Math.cos(a), s = Math.sin(a); puffa((f[0] * c + f[1] * s) * st, (-f[0] * s + f[1] * c) * st); return; }
      if (k === 'r' && sel.length) { e.preventDefault(); atgard(e.shiftKey ? 'v' : 'h'); return; }
      if (k === 'r' && (verktyg === 'bygg' || verktyg === 'lager')) { e.preventDefault(); spokR += (e.shiftKey ? 1 : -1) * Math.PI / 12; spokUppdatera(); return; }
      if ((k === '+' || k === '-') && sel.some((f) => (f.typ === 'stugor' || f.typ === 'foremal'))) { e.preventDefault(); atgard(k === '+' ? 'storre' : 'mindre'); return; }
      if (k === 't') { e.preventDefault(); vaxlaOvan(); return; }
      if (k === '?' || (k === '/' && e.shiftKey)) { e.preventDefault(); visaHjalp = !visaHjalp; ritaHjalp(); return; }
      const gen = { v: 'valj', b: 'bygg', o: 'omrade', l: 'linje', g: 'rad' }[k]; if (gen && !ctrl) { setVerktyg(gen); return; }
    }, true);
    window.addEventListener('keyup', (e) => { if (e.key === ' ') mellanslag = false; });
    // ---- vy ovanifrån ----
    const vaxlaOvan = () => {
      if (!ovanifran) { ovanifran = { p: cam.position.clone(), t: ctl.target.clone() }; ctl.minPolarAngle = 0; const t2 = ctl.target.clone(), d = cam.position.distanceTo(ctl.target); this._tween = { t: 0, fT: ctl.target.clone(), tT: t2, fP: cam.position.clone(), tP: new T.Vector3(t2.x, t2.y + d, t2.z + 0.01) }; }
      else { const o = ovanifran; ovanifran = null; this._tween = { t: 0, fT: ctl.target.clone(), tT: o.t, fP: cam.position.clone(), tP: o.p }; setTimeout(() => { if (!ovanifran) ctl.minPolarAngle = 0.2; }, 950); }
      uppdatera();
    };
    // ---- bild ----
    RED.bild = () => {
      const w = rwrap.clientWidth, h = rwrap.clientHeight, pr = r.getPixelRatio();
      r.setPixelRatio(Math.min(4, pr * 2)); r.setSize(w, h, false); const dolj = [hovRing, PRE, HND, penselRing].concat(RINGAR); const vis = dolj.map((o) => o.visible); dolj.forEach((o) => { o.visible = false; }); const ovv = ovMesh && ovMesh.visible; if (ovMesh) ovMesh.visible = false; r.render(sc, cam);
      let url = ''; try { url = r.domElement.toDataURL('image/png'); } catch (e) {}
      dolj.forEach((o, i) => { o.visible = vis[i]; }); if (ovMesh) ovMesh.visible = ovv; r.setPixelRatio(pr); r.setSize(w, h, false);
      if (url) { const a = document.createElement('a'); a.href = url; a.download = 'dragso-karta.png'; document.body.appendChild(a); a.click(); a.remove(); }
    };
    // ---- underlag: områdeskartan som genomskinligt lager över marken ----
    const UNDERLAG = this.props.underlagUrl || '';
    let ovVisa = false, ovTransp = 40, ovOvanpa = false, ovMesh = null, ovJustera = false;
    const ovMat = new T.MeshBasicMaterial({ transparent: true, opacity: 0.6, depthWrite: false, side: T.DoubleSide, polygonOffset: true, polygonOffsetFactor: -4, polygonOffsetUnits: -4 });
    const W0 = 229.6, H0 = 162.1, ONX = 160, ONZ = 113;
    const ovForm = () => {
      if (!ovMesh) return; const U = TL.underlag, ps = ovMesh.geometry.attributes.position, c = Math.cos(U.r || 0), s = Math.sin(U.r || 0), sk = U.s || 1;
      for (let j = 0, k = 0; j <= ONZ; j++) for (let i = 0; i <= ONX; i++, k++) { const lx = (i / ONX - 0.5) * W0 * sk, lz = (j / ONZ - 0.5) * H0 * sk, x = W0 / 2 + (U.dx || 0) + lx * c - lz * s, z = H0 / 2 + (U.dz || 0) + lx * s + lz * c; ps.setXYZ(k, x, Math.max(H(x, z), 0.4) + 0.18, z); }
      ps.needsUpdate = true; ovMesh.geometry.computeBoundingSphere();
    };
    const ovUppdatera = () => {
      if (ovVisa && !ovMesh && UNDERLAG) {
        const g = new T.PlaneGeometry(W0, H0, ONX, ONZ); g.rotateX(-Math.PI / 2);
        ovMesh = new T.Mesh(g, ovMat); ovMesh.renderOrder = -1; ovMesh.frustumCulled = false; sc.add(ovMesh); ovForm();
        new T.TextureLoader().load(UNDERLAG, (tx) => { tx.encoding = T.sRGBEncoding; tx.anisotropy = 8; ovMat.map = tx; ovMat.needsUpdate = true; });
      }
      if (ovMesh) { ovMesh.visible = ovVisa && !!this._flytt; ovMat.opacity = Math.max(0.05, 1 - ovTransp / 100); ovMat.depthTest = !ovOvanpa; ovMat.needsUpdate = true; }
    };
    // ---- versioner (sajten) ----
    const SPARA_URL = this.props.sparaUrl || '';
    const hamtaVersioner = () => { visaVersioner = 'laddar'; uppdatera(); fetch(SPARA_URL + (SPARA_URL.indexOf('?') < 0 ? '?' : '&') + 'historik=1', { credentials: 'same-origin' }).then((x) => x.json()).then((d) => { visaVersioner = (d && Array.isArray(d.versioner)) ? d.versioner : []; uppdatera(); }).catch(() => { visaVersioner = 'fel'; uppdatera(); }); };
    const oppnaVersion = (id) => { fetch(SPARA_URL + (SPARA_URL.indexOf('?') < 0 ? '?' : '&') + 'version=' + encodeURIComponent(id), { credentials: 'same-origin' }).then((x) => x.json()).then((d) => { if (d && (d.lagen || d.tillagg)) { laddaIn(d.lagen || {}, d.tillagg || {}); visaVersioner = null; visaTips('Versionen är inläst. Spara eller publicera för att använda den.'); } }).catch(() => visaTips('Kunde inte hämta versionen.')); };
    // ---- panel ----
    const rwrap = cv.parentNode;
    const panel = document.createElement('div'); panel.className = 'k3d-red';
    const mob = !!this.props.mobil;
    const STIL_FLYT = 'position:absolute; z-index:8; background:#ffffff; border-radius:12px; box-shadow:0 10px 30px rgba(1,36,61,.22); font:15px/1.35 Figtree, system-ui, sans-serif; color:#01243d; overflow:auto; overscroll-behavior:contain; display:none; ' + (mob ? 'left:12px; right:12px; bottom:12px; max-height:46%; padding:10px 12px;' : 'left:16px; top:56px; width:300px; max-height:calc(100% - 80px); padding:12px 14px;');
    const STIL_DOCK = 'position:static; background:transparent; font:15px/1.35 Figtree, system-ui, sans-serif; color:#01243d; display:none; padding:0;';
    panel.style.cssText = STIL_FLYT;
    const dockMal = () => { const d = document.querySelector('[data-red-dock]'); return d && d.offsetParent !== null ? d : null; };
    let dockad = null;
    const placeraPanel = () => { const d = this._flytt ? dockMal() : null; const mal = d || rwrap; if (panel.parentNode !== mal) mal.appendChild(panel); if (dockad !== !!d) { dockad = !!d; const disp = panel.style.display; panel.style.cssText = d ? STIL_DOCK : STIL_FLYT; panel.style.display = disp; } };
    let drarReglage = false, vantarUpd = false;
    panel.addEventListener('pointerdown', (e) => { e.stopPropagation(); if (e.target.type === 'range') { drarReglage = true; try { e.target.setPointerCapture(e.pointerId); } catch (er) {} } });
    const slapp = () => { if (!drarReglage) return; drarReglage = false; if (vantarUpd) { vantarUpd = false; uppdatera(); } };
    window.addEventListener('pointerup', slapp); window.addEventListener('pointercancel', slapp);
    if (!document.getElementById('k3d-reglage-stil')) { const st = document.createElement('style'); st.id = 'k3d-reglage-stil'; st.textContent = '.k3d-reglage{-webkit-appearance:none;appearance:none;background:transparent}.k3d-reglage::-webkit-slider-runnable-track{height:8px;border-radius:999px;background:#c9dded}.k3d-reglage::-moz-range-track{height:8px;border-radius:999px;background:#c9dded}.k3d-reglage::-webkit-slider-thumb{-webkit-appearance:none;width:24px;height:24px;margin-top:-8px;border-radius:50%;background:#035a92;border:3px solid #fff;box-shadow:0 1px 4px rgba(1,36,61,.35)}.k3d-reglage::-moz-range-thumb{width:20px;height:20px;border-radius:50%;background:#035a92;border:3px solid #fff;box-shadow:0 1px 4px rgba(1,36,61,.35)}.k3d-red button:focus-visible{outline:3px solid #f0a64a;outline-offset:1px}.k3d-red input[type=text],.k3d-red textarea{font:inherit;font-size:14px;width:100%;box-sizing:border-box;border:1px solid #c9dded;border-radius:8px;padding:7px 9px;color:#01243d;background:#fff}.k3d-red label.k3d-falt{display:block;font-size:12px;font-weight:700;color:#5d6268;margin:8px 0 3px}'; document.head.appendChild(st); }
    panel.addEventListener('wheel', (e) => e.stopPropagation());
    rwrap.appendChild(panel);
    // tips uppe på kartan, beroende på verktyg
    const tipsEl = document.createElement('p'); tipsEl.style.cssText = 'position:absolute; left:16px; top:14px; z-index:6; margin:0; max-width:calc(100% - 120px); background:#ffffff; border-radius:999px; padding:6px 14px; font:14px/1.4 Figtree, system-ui, sans-serif; color:#01243d; box-shadow:0 2px 8px rgba(1,36,61,.15); pointer-events:none; display:none';
    rwrap.appendChild(tipsEl);
    let tillfTips = '', tillfT = 0;
    const visaTips = (t) => { tillfTips = t; clearTimeout(tillfT); tillfT = setTimeout(() => { tillfTips = ''; tipsTxt(); }, 3500); tipsTxt(); };
    const tipsTxt = () => {
      if (!this._flytt) { tipsEl.style.display = 'none'; (rwrap.querySelectorAll ? rwrap.querySelectorAll(':scope > p') : []).forEach((q) => { if (q !== tipsEl) q.style.visibility = ''; }); return; }
      let t = tillfTips;
      if (!t) t = verktyg === 'valj' ? (sel.length ? 'Dra för att flytta. Shift och dra vrider. Piltangenter flyttar lite. Delete tar bort.' : 'Klicka för att markera. Shift-klick lägger till, Shift och dra på tom yta markerar flera.')
        : verktyg === 'bygg' ? (bygg === 'symbol' ? 'Klicka där den nya symbolen ska stå.' : 'Klicka för att placera. Shift och rör musen vrider, eller tryck R.')
        : verktyg === 'rad' ? (punkter.length ? 'Klicka där raden ska sluta' + (RED.radAntal ? ' (' + RED.radAntal + ' st)' : '') + '. Esc avbryter.' : 'Klicka där raden ska börja.')
        : verktyg === 'omrade' ? (punkter.length ? 'Klicka nästa hörn. Avsluta på första punkten, med dubbelklick eller Enter.' : 'Klicka ut områdets första hörn.')
        : verktyg === 'linje' ? (punkter.length ? 'Klicka nästa punkt. Dubbelklick eller Enter avslutar.' : 'Klicka där linjen ska börja.')
        : verktyg === 'trad' ? 'Klicka eller dra för att ' + (tradTyp === 'x' ? 'ta bort träd' : 'plantera') + '. Håll mellanslag för att flytta kartan.'
        : verktyg === 'lager' ? 'Klicka där platsen ska ligga. Shift och rör musen vrider.' : '';
      tipsEl.textContent = t; tipsEl.style.display = t ? 'block' : 'none';
      (rwrap.querySelectorAll ? rwrap.querySelectorAll(':scope > p') : []).forEach((q) => { if (q !== tipsEl) q.style.visibility = this._flytt ? 'hidden' : ''; });
    };
    // hjälp med kortkommandon
    const hjalpEl = document.createElement('div'); hjalpEl.style.cssText = 'position:absolute; inset:0; z-index:12; display:none; align-items:center; justify-content:center; background:rgba(1,36,61,.35)';
    rwrap.appendChild(hjalpEl);
    hjalpEl.addEventListener('pointerdown', (e) => { e.stopPropagation(); if (e.target === hjalpEl || e.target.dataset.stang !== undefined) { visaHjalp = false; ritaHjalp(); } });
    const ritaHjalp = () => {
      if (!visaHjalp) { hjalpEl.style.display = 'none'; return; }
      const rader = [['V, B, G, O, L', 'Välj, Bygg, Rad, Område, Linjer'], ['Klick', 'Markera'], ['Shift + klick', 'Lägg till eller ta bort ur markeringen'], ['Shift + dra på tom yta', 'Markera flera med en ruta'], ['Dra', 'Flytta det markerade'], ['Shift + dra', 'Vrid'], ['R / Shift + R', 'Vrid 15°'], ['Piltangenter', 'Flytta lite (Shift: mer)'], ['Delete', 'Ta bort'], ['Ctrl + C / V', 'Kopiera och klistra in'], ['Ctrl + D', 'Duplicera'], ['Ctrl + A', 'Markera allt du lagt till'], ['Ctrl + Z / Y', 'Ångra och gör om'], ['T', 'Vy ovanifrån'], ['Enter / Esc', 'Avsluta / avbryt ritning'], ['Mellanslag', 'Flytta kartan i trädläget'], ['?', 'Visa den här rutan']];
      hjalpEl.innerHTML = '<div style="background:#fff; border-radius:14px; padding:18px 22px; max-width:440px; width:calc(100% - 40px); max-height:80%; overflow:auto; font:14px/1.4 Figtree, system-ui, sans-serif; color:#01243d; box-shadow:0 20px 50px rgba(1,36,61,.3)"><div style="display:flex; align-items:center; margin-bottom:8px"><p style="margin:0; flex:1; font-weight:700; font-size:17px">Kortkommandon</p><button type="button" data-stang style="border:0; background:#eef5fb; border-radius:8px; min-height:34px; padding:0 12px; font:inherit; font-weight:700; cursor:pointer">Stäng</button></div>' + rader.map(([a, b]) => '<div style="display:flex; gap:12px; padding:5px 0; border-top:1px solid #eef2f6"><span style="flex:0 0 150px; font-family:\'IBM Plex Mono\', monospace; font-size:12.5px; color:#035a92">' + a + '</span><span>' + b + '</span></div>').join('') + '</div>';
      hjalpEl.style.display = 'flex';
    };
    const F = "font-family:Figtree, system-ui, sans-serif;";
    const SVG = { valj: 'M6 3l12 8.5-5.5 1.2L9.5 18z', bygg: 'M3 11l9-7 9 7M5.5 9.5V20h13V9.5M10 20v-5h4v5', rad: 'M3 7h4v4H3zM10 7h4v4h-4zM17 7h4v4h-4zM3 16h18', omrade: 'M4 8l7-4 9 5-3 10-11-2z', linje: 'M3 20c5-1 4-8 9-9s4-7 9-8', trad: 'M12 3l6 8h-3.5l4 6h-13l4-6H6zM12 17v4', ikon: 'M12 21s-7-6.3-7-11a7 7 0 0114 0c0 4.7-7 11-7 11zM12 7.5a2.5 2.5 0 100 5 2.5 2.5 0 000-5z',
      angra: 'M9 14L4 9l5-5M4 9h11a5 5 0 010 10h-3', gorom: 'M15 14l5-5-5-5M20 9H9a5 5 0 000 10h3', ogon: 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zM12 9a3 3 0 100 6 3 3 0 000-6z', bild: 'M4 5h16v14H4zM4 16l5-5 4 4 3-3 4 4', tom: 'M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13', vridv: 'M4 12a8 8 0 103-6.2M4 4v5h5', vridh: 'M20 12a8 8 0 11-3-6.2M20 4v5h-5', dup: 'M8 8h12v12H8zM4 16V4h12', upp: 'M12 19V5M6 11l6-6 6 6', ner: 'M12 5v14M6 13l6 6 6-6', vag: 'M9 3L6 21M15 3l3 18M12 5v3M12 11v3M12 17v3', plus: 'M12 5v14M5 12h14', ovan: 'M12 3v4M12 17v4M3 12h4M17 12h4M12 8a4 4 0 100 8 4 4 0 000-8z', mer: 'M5 12h.01M12 12h.01M19 12h.01', kopia: 'M9 9h11v11H9zM5 15H4V4h11v1', klocka: 'M12 7v5l3 2M12 3a9 9 0 100 18 9 9 0 000-18z', fraga: 'M9 9a3 3 0 115 2c-1 .8-2 1.3-2 3M12 17h.01', forrad: 'M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10' };
    const ik = (n, s) => '<svg width="' + (s || 18) + '" height="' + (s || 18) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + SVG[n] + '"></path></svg>';
    const verktygKnapp = (k, t, aktiv, kort) => '<button type="button" data-v="' + k + '" aria-pressed="' + aktiv + '" title="' + t + ' (' + kort + ')" style="' + F + 'display:flex; flex-direction:column; align-items:center; justify-content:center; gap:3px; min-height:56px; padding:6px 2px; border-radius:10px; cursor:pointer; font-size:12px; font-weight:700; line-height:1.1; ' + (aktiv ? 'background:#01243d; color:#fff; border:1px solid #01243d; box-shadow:0 3px 8px rgba(1,36,61,.25);' : 'background:#fff; color:#01243d; border:1px solid #d5e5f1;') + '">' + ik(k, 20) + '<span>' + t + '</span></button>';
    const knapp = (txt, attr, aktiv) => '<button type="button" ' + attr + ' aria-pressed="' + (aktiv ? 'true' : 'false') + '" style="' + F + 'min-height:34px; padding:0 12px; border-radius:999px; cursor:pointer; font-size:13.5px; font-weight:600; ' + (aktiv ? 'background:#035a92; color:#fff; border:1px solid #035a92;' : 'background:#fff; color:#035a92; border:1px solid #c9dded;') + '">' + txt + '</button>';
    const atg = (txt, attr, typ, ikon, av) => { const st = typ === 'fara' ? 'background:#fff; color:#a12a1f; border:1px solid #f0c3bc;' : typ === 'prim' ? 'background:#0277c4; color:#fff; border:1px solid #0277c4;' : typ === 'farafylld' ? 'background:#a12a1f; color:#fff; border:1px solid #a12a1f;' : typ === 'pa' ? 'background:#01243d; color:#fff; border:1px solid #01243d;' : typ === 'meny' ? 'background:transparent; color:#01243d; border:0; justify-content:flex-start; width:100%;' : typ === 'menyfara' ? 'background:transparent; color:#a12a1f; border:0; justify-content:flex-start; width:100%;' : 'background:#eef5fb; color:#01243d; border:1px solid #eef5fb;'; return '<button type="button" ' + attr + (av ? ' disabled' : '') + ' style="' + F + 'display:inline-flex; align-items:center; justify-content:center; gap:7px; min-height:36px; padding:0 12px; border-radius:8px; cursor:' + (av ? 'default' : 'pointer') + '; font-size:13.5px; font-weight:600; ' + st + (av ? 'opacity:.45;' : '') + '">' + (ikon ? ik(ikon, 16) : '') + (txt ? '<span>' + txt + '</span>' : '') + '</button>'; };
    const rad = (inner) => '<div style="display:flex; flex-wrap:wrap; gap:6px; margin:6px 0">' + inner + '</div>';
    const rub = (t) => '<p style="margin:14px 0 4px; font:500 11.5px/1.2 \'IBM Plex Mono\', ui-monospace, monospace; letter-spacing:.12em; color:#b35a12">' + t + '</p>';
    const underrub = (t) => '<p style="' + F + 'margin:8px 0 3px; font-size:12px; font-weight:700; color:#5d6268">' + t + '</p>';
    const tips = (t) => '<p style="' + F + 'margin:6px 0 2px; font-size:12.5px; line-height:1.4; color:#5d6268">' + t + '</p>';
    const ruta = (inner, stil) => '<div style="margin-top:6px; padding:10px 12px; border-radius:10px; ' + (stil || 'background:#f6f9fc;') + '">' + inner + '</div>';
    const VARM = 'background:#fff8ef; border:1px solid #f3d9b5;';
    const reglage = (namn, attr, min, max, steg, varde, extra) => '<label style="' + F + 'display:flex; align-items:center; gap:10px; font-size:13.5px; font-weight:600; margin:8px 0 2px">' + namn + '<input type="range" class="k3d-reglage" min="' + min + '" max="' + max + '" step="' + steg + '" value="' + varde + '" ' + attr + ' style="flex:1; min-width:0; height:32px; margin:0; accent-color:#035a92; cursor:pointer; touch-action:none">' + (extra || '') + '</label>';
    const svgIkon = (d, s) => '<svg width="' + (s || 15) + '" height="' + (s || 15) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + d.split('|').map((q) => '<path d="' + q + '"></path>').join('') + '</svg>';
    const ikonRund = (i, c, aktiv) => { const d = (i.ikon && IKON[i.ikon]) ? IKON[i.ikon] : SVG.forrad; return '<span style="flex:none; width:26px; height:26px; border-radius:50%; display:flex; align-items:center; justify-content:center; ' + (aktiv ? 'background:#fff; color:' + c + ';' : 'background:' + c + '; color:#fff;') + '">' + svgIkon(d) + '</span>'; };
    const esc = (t) => String(t == null ? '' : t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
    const bibKort = (k, n, aktiv) => { const src = tumme(k); return '<button type="button" data-bg="' + k + '" aria-pressed="' + aktiv + '" title="' + n + '" style="' + F + 'display:flex; flex-direction:column; align-items:center; gap:3px; padding:4px 2px 6px; border-radius:10px; cursor:pointer; font-size:11.5px; font-weight:600; line-height:1.15; text-align:center; ' + (aktiv ? 'background:#e1f0fb; border:2px solid #035a92; color:#01243d;' : 'background:#fff; border:1px solid #d5e5f1; color:#01243d;') + '">' + (src ? '<img src="' + src + '" alt="" width="56" height="56" style="display:block; border-radius:6px">' : '<span style="width:56px; height:56px; border-radius:6px; background:#eef5fb; display:flex; align-items:center; justify-content:center; color:#035a92">' + ik('ikon', 26) + '</span>') + '<span>' + n + '</span></button>'; };
    const uppdatera = () => {
      tipsTxt();
      if (drarReglage) { vantarUpd = true; return; }
      if (!this._flytt) { panel.style.display = 'none'; return; }
      placeraPanel(); panel.style.display = 'block';
      let h = '';
      if (lokalErbjud) h += ruta('<p style="' + F + 'margin:0 0 4px; font-weight:700">Osparat arbete hittades</p>' + tips('Från ' + new Date(lokalErbjud.tid).toLocaleString('sv-SE') + '. Vill du fortsätta där du var?') + rad(atg('Återställ', 'data-a="lokalja"', 'prim') + atg('Släng', 'data-a="lokalnej"')), VARM);
      if (TL.lager.length) {
        const ut = TL.lager.map(itemFor).filter((it) => it && !(it.gid && TL.borttagna.indexOf(it.gid) >= 0 && it.fast)), gr = [['aktivitet', 'Aktiviteter och bad', '#0277c4'], ['service', 'Service', '#01243d'], ['ovrigt', 'Övrigt', '#5a6168']];
        let inner = tips('Välj en plats och klicka på kartan där den ska ligga.');
        gr.forEach(([k, t, c]) => { const l = ut.filter((i) => i.kat === k); if (!l.length) return; inner += underrub(t) + l.map((i) => { const a = verktyg === 'lager' && lagerVal === i.id; return '<button type="button" data-lg="' + i.id + '" aria-pressed="' + a + '" style="' + F + 'display:flex; align-items:center; gap:8px; width:100%; text-align:left; border:0; border-radius:8px; padding:6px 8px; margin:1px 0; cursor:pointer; font-size:14px; ' + (a ? 'background:#01243d; color:#fff; font-weight:700;' : 'background:transparent; color:#01243d; font-weight:500;') + '">' + ikonRund(i, c, a) + '<span style="flex:1">' + esc(i.namn) + '</span>' + ik('plus', 14) + '</button>'; }).join(''); });
        inner += rad(atg('Lägg tillbaka allt på sin ursprungliga plats', 'data-a="lageralla"'));
        h += rub('ATT PLACERA · ' + ut.length + ' KVAR') + ruta(inner, VARM);
      }
      const V = [['valj', 'Välj', 'V'], ['bygg', 'Bygg', 'B'], ['rad', 'Rad', 'G'], ['omrade', 'Område', 'O'], ['linje', 'Linjer', 'L'], ['trad', 'Träd', '']];
      h += rub('VERKTYG') + '<div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:6px">' + V.map(([k, t, kk]) => verktygKnapp(k, t, verktyg === k, kk || '–')).join('') + '</div>';
      let o = '';
      if (verktyg === 'bygg') {
        o = (bygg.indexOf('stuga_') === 0 ? underrub('Färg på stugan') + rad([['rod', 'Röd'], ['mork', 'Mörk'], ['vit', 'Vit']].map(([k, t]) => knapp(t, 'data-sf="' + k + '"', stFarg === k)).join('')) : '');
        if (bygg === 'symbol') o += underrub('Kategori') + rad([['aktivitet', 'Aktiviteter och bad'], ['service', 'Service']].map(([k, t]) => knapp(t, 'data-nk="' + k + '"', nySymKat === k)).join('')) + underrub('Ikon') + '<div style="display:grid; grid-template-columns:repeat(6, 1fr); gap:4px">' + Object.keys(IKON).map((k) => '<button type="button" data-ni="' + k + '" aria-pressed="' + (nySymIkon === k) + '" title="' + k + '" style="aspect-ratio:1; border-radius:50%; cursor:pointer; display:flex; align-items:center; justify-content:center; ' + (nySymIkon === k ? 'background:' + KATF[nySymKat] + '; color:#fff; border:2px solid ' + KATF[nySymKat] + ';' : 'background:#fff; color:' + KATF[nySymKat] + '; border:1px solid #c9dded;') + '">' + svgIkon(IKON[k], 16) + '</button>').join('') + '</div>';
        o += BYGG.map(([t, l]) => underrub(t) + '<div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:6px">' + l.map(([k, n]) => bibKort(k, n, bygg === k)).join('') + '</div>').join('');
      }
      if (verktyg === 'rad') o = underrub('Vad') + rad(RADTYPER.map(([k, n]) => knapp(n, 'data-rt="' + k + '"', radTyp === k)).join('')) + (radTyp.indexOf('stuga_') === 0 ? underrub('Färg') + rad([['rod', 'Röd'], ['mork', 'Mörk'], ['vit', 'Vit']].map(([k, t]) => knapp(t, 'data-sf="' + k + '"', stFarg === k)).join('')) : '') + reglage('Avstånd', 'data-ra', 1, 10, 0.1, avstFor(radTyp), '<span data-ran style="min-width:34px; font-size:12.5px; font-weight:500; color:#5d6268">' + avstFor(radTyp) + '</span>') + rad(atg('Vänd', 'data-a="radvand"', RED.radVand ? 'pa' : '', 'vridh') + (radAvst ? atg('Standardavstånd', 'data-a="radstd"') : '')) + tips('Klicka där raden börjar och där den slutar. Varje sak blir en egen som du kan flytta efteråt. Du kan fortfarande placera för hand med Bygg.') + (punkter.length ? rad(atg('Avbryt', 'data-a="avbryt"')) : '');
      if (verktyg === 'omrade') o = rad(OMRVAL.map((k) => knapp(OMR[k][0], 'data-ot="' + k + '"', omrTyp === k)).join('')) + tips('Skog ritar du med verktyget Träd.') + (punkter.length ? rad(atg('Klar (' + punkter.length + ' punkter)', 'data-a="klar"', 'prim') + atg('Avbryt', 'data-a="avbryt"')) : '');
      if (verktyg === 'linje') o = rad(Object.keys(LIN).map((k) => knapp(LIN[k], 'data-lt="' + k + '"', linTyp === k)).join('')) + (linTyp === 'brygga' ? reglage('Bredd', 'data-lb', 1, 5, 0.2, linBredd) : '') + (punkter.length ? rad(atg('Klar (' + punkter.length + ' punkter)', 'data-a="klar"', 'prim') + atg('Avbryt', 'data-a="avbryt"')) : '');
      if (verktyg === 'trad') o = rad([['g', 'Gran'], ['l', 'Lövträd'], ['x', 'Ta bort']].map(([k, t]) => knapp(t, 'data-tt="' + k + '"', tradTyp === k)).join('')) + reglage('Pensel', 'data-tp', 1, 12, 0.5, pensel) + (tradTyp !== 'x' ? reglage('Täthet', 'data-td', 1, 5, 1, tathet, '<span data-tdn style="min-width:76px; font-size:12.5px; font-weight:500; color:#5d6268">' + TATN[tathet - 1] + '</span>') : '');
      if (o) h += ruta(o);
      // markerat
      const valda = sel.filter(finns);
      if (valda.length) {
        let m = '';
        const skalRad = (k) => '<div style="display:flex; align-items:center; gap:6px; margin:6px 0"><span style="' + F + 'font-size:13.5px; font-weight:600; min-width:96px">Storlek: ' + Math.round(k * 100) + ' %</span>' + atg('−', 'data-a="mindre" aria-label="Mindre" title="Mindre (−)"') + atg('+', 'data-a="storre" aria-label="Större" title="Större (+)"') + (Math.abs(k - 1) > 0.001 ? atg('100 %', 'data-a="skala1"') : '') + '</div>';
        if (valda.length > 1) {
          m += '<p style="' + F + 'margin:0 0 4px; font-weight:700">' + valda.length + ' markerade</p>' + rad(atg('', 'data-a="v" aria-label="Vrid åt vänster" title="Vrid åt vänster (Shift+R)"', '', 'vridv') + atg('', 'data-a="h" aria-label="Vrid åt höger" title="Vrid åt höger (R)"', '', 'vridh') + atg('Mot väg', 'data-a="vag"', '', 'vag')) + (valda.some((q) => q.typ === 'stugor' || q.typ === 'foremal') ? '<div style="display:flex; align-items:center; gap:6px; margin:6px 0"><span style="' + F + 'font-size:13.5px; font-weight:600; min-width:96px">Storlek</span>' + atg('−', 'data-a="mindre" aria-label="Mindre"') + atg('+', 'data-a="storre" aria-label="Större"') + atg('100 %', 'data-a="skala1"') + '</div>' : '') + rad(atg('Duplicera', 'data-a="dup"', '', 'dup') + atg('Ta bort', 'data-a="bort"', 'fara', 'tom'));
        } else {
          const f = valda[0];
          if (f.typ === 'grupp' || f.typ === 'ikon') {
            const s = f.typ === 'ikon' ? ikonSprite(f.id) : sprites.find((q) => q.userData.grupp === f.gid), p = s ? s.userData.p : null, ny = f.typ === 'ikon' && TL.poi.nya.some((q) => q.id === f.id);
            m += '<p style="' + F + 'margin:0 0 6px; font-weight:700; display:flex; align-items:center; gap:8px">' + (p ? ikonRund(p, KATF[p.kat] || '#5a6168', false) : '') + esc(namnPa(f)) + '</p>';
            m += rad((f.typ === 'grupp' ? atg('', 'data-a="v" aria-label="Vrid åt vänster" title="Vrid åt vänster"', '', 'vridv') + atg('', 'data-a="h" aria-label="Vrid åt höger" title="Vrid åt höger"', '', 'vridh') + atg('Mot väg', 'data-a="vag"', '', 'vag') : '') + (!ny ? atg('Ursprunglig plats', 'data-a="ater"') : ''));
            m += rad(atg(ny ? 'Ta bort' : 'Ta bort från kartan', 'data-a="bort"', 'fara', ny ? 'tom' : 'forrad'));
            if (f.typ === 'grupp') {
              m += '<label class="k3d-falt">Namn i verktyget</label><input type="text" data-un="namn" value="' + esc(TL.gnamn[f.gid] || '') + '" placeholder="' + esc(REG[f.gid].namn) + '">';
              if (visaForGott === f.gid) m += ruta('<p style="' + F + 'margin:0 0 6px; font-weight:700; color:#a12a1f">Ta bort ' + esc(namnPa(f)) + ' för gott?</p><p style="' + F + 'margin:0 0 8px; font-size:13px; color:#4a5560">Byggnaden försvinner från kartan och från <b>Att placera</b>, så att den inte går att placera ut igen. Symbolerna som hör till den ligger kvar där de står. Du kan ångra tills du stänger kartan. Efter det går den bara att få tillbaka med <b>Återställ borttagna byggnader</b> under Mer.</p>' +
                '<label style="' + F + 'display:flex; gap:8px; align-items:flex-start; font-size:13.5px; margin:0 0 8px"><input type="checkbox" data-fg ' + (forGottOk ? 'checked' : '') + ' style="margin-top:3px; accent-color:#a12a1f"> Jag förstår att byggnaden tas bort för gott</label>' +
                rad(atg('Ta bort för gott', 'data-a="forgottja"', 'farafylld', 'tom', !forGottOk) + atg('Avbryt', 'data-a="forgottnej"')), 'background:#fdf1ef; border:1px solid #f0c3bc;');
              else m += '<div style="margin-top:8px">' + atg('Ta bort för gott …', 'data-a="forgott"', 'fara', 'tom') + '</div>';
            }
            if (p) m += '<details style="margin-top:6px"' + (RED.oppenSym ? ' open' : '') + ' data-symdet><summary style="' + F + 'cursor:pointer; font-size:13.5px; font-weight:700; color:#035a92">Text och länk på kortet</summary>' +
              '<label class="k3d-falt">Namn</label><input type="text" data-pf="namn" value="' + esc(p.namn) + '">' +
              '<label class="k3d-falt">Text</label><textarea rows="3" data-pf="text">' + esc(p.text) + '</textarea>' +
              '<label class="k3d-falt">Länktext</label><input type="text" data-pf="lank" value="' + esc(p.lank) + '">' +
              '<label class="k3d-falt">Länkadress</label><input type="text" data-pf="url" value="' + esc(p.url) + '" placeholder="/sidan">' +
              underrub('Kategori') + rad([['aktivitet', 'Aktiviteter och bad'], ['service', 'Service']].map(([k, t]) => knapp(t, 'data-pk="' + k + '"', p.kat === k)).join('')) + '</details>';
          } else {
            const u = TL[f.typ][f.i];
            m += '<p style="' + F + 'margin:0 0 4px; font-weight:700">' + esc(namnPa(f)) + '</p>';
            if (u.p) m += '<label class="k3d-falt">Namn</label><input type="text" data-un="namn" value="' + esc(u.namn || '') + '" placeholder="' + esc(f.typ === 'omr' ? OMR[u.t][0] : LIN[u.t]) + '">';
            if (u.p) m += tips('Dra i de blå hörnen för att ändra formen. Klicka på en orange punkt för att lägga till ett hörn, Shift-klicka på ett hörn för att ta bort det.') + rad(atg('Byt typ', 'data-a="typ"') + atg('Duplicera', 'data-a="dup"', '', 'dup') + atg('Ta bort', 'data-a="bort"', 'fara', 'tom'));
            else {
              m += rad(atg('', 'data-a="v" aria-label="Vrid åt vänster" title="Vrid åt vänster (Shift+R)"', '', 'vridv') + atg('', 'data-a="h" aria-label="Vrid åt höger" title="Vrid åt höger (R)"', '', 'vridh') + atg('Mot väg', 'data-a="vag"', '', 'vag'));
              const stg = Math.round((u.y || 0) / 0.25);
              m += '<div style="display:flex; align-items:center; gap:6px; margin:6px 0">' + '<span style="' + F + 'font-size:13.5px; font-weight:600; min-width:96px">Höjd: ' + (stg > 0 ? '+' : '') + stg + ' steg</span>' + atg('', 'data-a="rner" aria-label="Sänk" title="Sänk"', '', 'ner') + atg('', 'data-a="upp" aria-label="Höj" title="Höj"', '', 'upp') + (stg ? atg('Marken', 'data-a="noll"') : '') + '</div>';
              if (u.s) m += underrub('Storlek') + rad([['s', 'Liten'], ['m', 'Mellan'], ['l', 'Stor']].map(([k, t]) => knapp(t, 'data-us="' + k + '"', u.s === k)).join('')) + underrub('Färg') + rad([['rod', 'Röd'], ['mork', 'Mörk'], ['vit', 'Vit']].map(([k, t]) => knapp(t, 'data-uf="' + k + '"', u.f === k)).join(''));
              m += skalRad(u.k || 1);
              m += '<label class="k3d-falt">Namn</label><input type="text" data-un="namn" value="' + esc(u.namn || '') + '" placeholder="' + esc(f.typ === 'stugor' ? STUGA[u.s][3] : (FOREMAL[u.t] || u.t)) + '">';
              m += '<label class="k3d-falt">Nummer' + (TL.nrVisa ? '' : ' (visas när nummer är påslaget under Mer)') + '</label><input type="text" data-un value="' + esc(u.n || '') + '" placeholder="t.ex. 17">';
              m += rad(atg('Duplicera', 'data-a="dup"', '', 'dup') + atg('Ta bort', 'data-a="bort"', 'fara', 'tom'));
            }
          }
        }
        h += rub('MARKERAT') + ruta(m, VARM);
      } else if (verktyg === 'valj') h += ruta(tips('Klicka på en byggnad, en symbol eller något du har lagt till. Shift-klick markerar flera, och Shift och dra på tom yta markerar med en ruta.'));
      // grundkarta
      {
        const GRUNDER = [['prototyp', 'Prototypen', 'Ritad ö med alla byggnader, träd och stugor.'], ['ritad', 'Ritad ö, tom', 'Samma ö och vägar, utan byggnader och träd.'], ['data', 'Höjddata, tom', 'Riktiga höjder och vägar ur kartdatan, kusten efter områdeskartan.']];
        const nu = TL.bas && (TL.bas.grund === 'data' || TL.bas.grund === 'ritad') ? TL.bas.grund : 'prototyp';
        let gk = GRUNDER.map(([k, n, t]) => '<button type="button" data-a="grund:' + k + '" aria-pressed="' + (nu === k) + '" style="' + F + 'display:flex; gap:10px; align-items:flex-start; width:100%; text-align:left; padding:8px 10px; margin-top:6px; border-radius:10px; cursor:pointer; ' + (nu === k ? 'background:#e8f2fa; border:2px solid #035a92;' : 'background:#fff; border:1px solid #d5e5f1;') + '"><span style="flex:none; width:16px; height:16px; margin-top:2px; border-radius:50%; box-sizing:border-box; ' + (nu === k ? 'border:5px solid #035a92;' : 'border:2px solid #9fb6c8;') + '"></span><span><span style="display:block; font-size:14px; font-weight:700; color:#01243d">' + n + '</span><span style="display:block; font-size:12.5px; line-height:1.35; color:#5d6268">' + t + '</span></span></button>').join('');
        if (visaGrund) {
          const namn = (GRUNDER.find((q) => q[0] === visaGrund) || [])[1];
          gk += ruta('<p style="' + F + 'margin:0 0 6px; font-weight:700">Byt till ' + namn + '?</p><p style="' + F + 'margin:0 0 8px; font-size:13px; color:#4a5560">' + (visaGrund === 'prototyp' ? 'Alla byggnader, träd och platser läggs tillbaka på kartan.' : 'Platserna och byggnaderna läggs i <b>Att placera</b>, så att du kan bygga från grunden.') + ' Du kan ångra.</p>' +
            '<label style="' + F + 'display:flex; gap:8px; align-items:flex-start; font-size:13.5px; margin:0 0 8px"><input type="checkbox" data-ge ' + (grundEgna ? 'checked' : '') + ' style="margin-top:3px; accent-color:#a12a1f"> Ta också bort det jag har lagt till</label>' +
            rad(atg('Byt grundkarta', 'data-a="grundja"', 'prim') + atg('Avbryt', 'data-a="grundnej"')), 'background:#fff8ec; border:1px solid #f3d9ae; margin-top:8px;');
        }
        h += rub('GRUNDKARTA') + gk;
      }
      // underlag
      if (UNDERLAG) {
        let u2 = rad(atg(ovVisa ? 'Dölj områdeskartan' : 'Visa områdeskartan', 'data-a="ov"', ovVisa ? 'pa' : '', 'bild'));
        if (ovVisa) {
          u2 += reglage('Transparens', 'data-ovt', 0, 95, 5, ovTransp, '<span data-ovtn style="min-width:38px; font-size:12.5px; font-weight:500; color:#5d6268">' + ovTransp + ' %</span>') + '<label style="' + F + 'display:flex; gap:8px; align-items:center; font-size:13.5px; margin:6px 0 0"><input type="checkbox" data-ovo ' + (ovOvanpa ? 'checked' : '') + ' style="accent-color:#035a92"> Visa ovanpå träd och hus</label>' + rad(atg('Justera läge', 'data-a="ovjust"', ovJustera ? 'pa' : ''));
          if (ovJustera) { const b = (t, a, tt) => atg(t, 'data-oj="' + a + '" title="' + tt + '"'); u2 += '<div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:4px; margin-top:4px">' + b('←', 'v', 'Flytta åt vänster') + b('→', 'h', 'Flytta åt höger') + b('↑', 'u', 'Flytta uppåt') + b('↓', 'n', 'Flytta nedåt') + b('−', 'mindre', 'Mindre') + b('+', 'storre', 'Större') + b('↺', 'rv', 'Vrid') + b('↻', 'rh', 'Vrid') + '</div>' + rad(atg('Nollställ', 'data-oj="noll"')) + tips('Flyttar och vrider bara bilden, inte kartan. Läget sparas.'); }
        } else u2 += tips('Lägg områdeskartan som ett genomskinligt lager, som hjälp när du placerar. Syns bara för dig.');
        h += rub('UNDERLAG') + ruta(u2);
      }
      // sidfot och Mer-meny
      h += '<div style="margin-top:14px; padding-top:10px; border-top:1px solid #dbe6ee; display:grid; grid-template-columns:1fr 1fr; gap:6px">' + atg('Ångra', 'data-a="angra" title="Ctrl+Z"', '', 'angra', !bak.length) + atg('Gör om', 'data-a="gorom" title="Ctrl+Y"', '', 'gorom', !fram.length) + atg('Ovanifrån', 'data-a="ovan" title="T"', ovanifran ? 'pa' : '', 'ovan') + atg(RED.original ? 'Visa ändringar' : 'Visa original', 'data-a="orig"', RED.original ? 'pa' : '', 'ogon') + '</div>';
      h += '<div style="margin-top:6px">' + atg('Mer', 'data-a="mer" aria-expanded="' + visaMer + '"', visaMer ? 'pa' : '', 'mer') + '</div>';
      if (visaMer) {
        let mm = atg('Spara bild', 'data-a="bild"', 'meny', 'bild') + atg('Kopiera data', 'data-a="kopdata"', 'meny', 'kopia') + (SPARA_URL ? atg('Tidigare versioner', 'data-a="versioner"', 'meny', 'klocka') : '') + atg(TL.nrVisa ? 'Dölj nummer på stugor' : 'Visa nummer på stugor', 'data-a="nr"', 'meny', 'ikon') + atg('Återställ alla symboler', 'data-a="ikonreset"', 'meny', 'ikon') + atg('Återställ byggnadernas lägen', 'data-a="grupper"', 'meny', 'vridv') + (TL.borttagna.length ? atg('Återställ borttagna byggnader (' + TL.borttagna.length + ')', 'data-a="aterbort"', 'meny', 'vridv') : '') + atg('Kortkommandon', 'data-a="hjalp"', 'meny', 'fraga') + '<div style="height:1px; background:#f0c3bc; margin:4px 0"></div>' + atg('Töm kartan …', 'data-a="tom"', 'menyfara', 'tom');
        h += ruta(mm, 'background:#fff; border:1px solid #d5e5f1; padding:4px;');
        if (visaVersioner) { let vv = ''; if (visaVersioner === 'laddar') vv = tips('Hämtar …'); else if (visaVersioner === 'fel') vv = tips('Kunde inte hämta versionerna. Servern behöver stöd för det, se README.'); else if (!visaVersioner.length) vv = tips('Inga tidigare versioner.'); else vv = visaVersioner.slice(0, 30).map((v) => '<div style="display:flex; align-items:center; gap:8px; padding:4px 0; border-top:1px solid #eef2f6"><span style="flex:1; font-size:13px">' + esc(v.tid) + (v.status === 'utkast' ? ' · utkast' : '') + (v.av ? ' · ' + esc(v.av) : '') + '</span>' + atg('Öppna', 'data-ver="' + esc(v.id) + '"') + '</div>').join(''); h += ruta('<p style="' + F + 'margin:0 0 4px; font-weight:700">Tidigare versioner</p>' + vv); }
      }
      if (visaTom) h += ruta('<p style="' + F + 'margin:0 0 6px; font-weight:700">Töm kartan?</p><p style="' + F + 'margin:0 0 8px; font-size:13px; color:#4a5560">Allt du lagt till tas bort, och alla platser och byggnader som finns i dag läggs i <b>Att placera</b> överst i panelen. Där kan du placera ut dem igen, var och en en gång. Du kan ångra.</p>' +
        '<label style="' + F + 'display:flex; gap:8px; align-items:flex-start; font-size:13.5px; margin:0 0 8px"><input type="checkbox" data-ts ' + (tomScen ? 'checked' : '') + ' style="margin-top:3px; accent-color:#a12a1f"> Ta också bort träd, stugor, husvagnar och tält som hör till grundkartan</label>' +
        rad(atg('Töm kartan', 'data-a="tomja"', 'farafylld', 'tom') + atg('Avbryt', 'data-a="tomnej"')) + rad(atg('Återställ kartan som den var från början', 'data-a="original"')), 'background:#fdf1ef; border:1px solid #f0c3bc;');
      const fokus = document.activeElement && panel.contains(document.activeElement) ? (document.activeElement.dataset.pf || (document.activeElement.dataset.un !== undefined ? 'un:' + document.activeElement.dataset.un : '')) : '';
      panel.innerHTML = h;
      if (fokus) { const el = panel.querySelector(fokus.indexOf('un:') === 0 ? '[data-un="' + fokus.slice(3) + '"]' : '[data-pf="' + fokus + '"]'); if (el) { el.focus(); const n = el.value.length; try { el.setSelectionRange(n, n); } catch (er) {} } }
    };
    // redigera symbolens text utan att rita om panelen för varje tangent
    panel.addEventListener('toggle', (e) => { if (e.target.dataset && e.target.dataset.symdet !== undefined) RED.oppenSym = e.target.open; }, true);
    let textFore = false;
    panel.addEventListener('focusin', (e) => { if (e.target.dataset.pf || e.target.dataset.un !== undefined) textFore = false; });
    panel.addEventListener('input', (e) => {
      const d = e.target.dataset;
      if (d.pf || d.un !== undefined) {
        if (!textFore) { fore(); textFore = true; }
        const f = sel[0]; if (!f) return;
        if (d.un !== undefined) { const fl = d.un || 'n', v = e.target.value; if (f.typ === 'grupp') { if (v.trim()) TL.gnamn[f.gid] = v; else delete TL.gnamn[f.gid]; } else { const u = TL[f.typ] && TL[f.typ][f.i]; if (u) { if (v.trim() || fl === 'n') u[fl] = v; else delete u[fl]; if (fl === 'n' && TL.nrVisa) rita(); } } }
        else { const s = f.typ === 'ikon' ? ikonSprite(f.id) : sprites.find((q) => q.userData.grupp === f.gid); if (!s) return; const id = s.userData.p.id, ny = TL.poi.nya.find((q) => q.id === id); if (ny) ny[d.pf] = e.target.value; else { TL.poi.andra[id] = TL.poi.andra[id] || {}; TL.poi.andra[id][d.pf] = e.target.value; } applPoi(); this.setState({ andrad: Date.now() }); }
        lokalSpara(); return;
      }
      if (d.ts !== undefined) tomScen = e.target.checked;
      if (d.ge !== undefined) grundEgna = e.target.checked;
      if (d.fg !== undefined) { forGottOk = e.target.checked; uppdatera(); }
      if (d.ovt !== undefined) { ovTransp = +e.target.value; const sp = panel.querySelector('[data-ovtn]'); if (sp) sp.textContent = ovTransp + ' %'; ovUppdatera(); }
      if (d.ovo !== undefined) { ovOvanpa = e.target.checked; ovUppdatera(); }
      if (d.lb !== undefined) linBredd = +e.target.value;
      if (d.tp !== undefined) pensel = +e.target.value;
      if (d.td !== undefined) { tathet = +e.target.value; const sp = panel.querySelector('[data-tdn]'); if (sp) sp.textContent = TATN[tathet - 1]; }
      if (d.ra !== undefined) { radAvst = +e.target.value; const sp = panel.querySelector('[data-ran]'); if (sp) sp.textContent = radAvst; ritaPre(); tipsTxt(); }
    });
    panel.addEventListener('focusout', (e) => { if (e.target.dataset.pf || e.target.dataset.un !== undefined) { textFore = false; this.spara(); setTimeout(() => { if (!panel.contains(document.activeElement) || !(document.activeElement.dataset.pf || document.activeElement.dataset.un !== undefined)) uppdatera(); }, 350); } });
    panel.addEventListener('click', (e) => {
      const b = e.target.closest('button'); if (!b) return; const d = b.dataset;
      if (d.v) { setVerktyg(d.v); return; }
      if (d.bg) { bygg = d.bg; spokBort(); if (verktyg !== 'bygg') setVerktyg('bygg'); else uppdatera(); return; }
      if (d.sf) { stFarg = d.sf; spokBort(); uppdatera(); ritaPre(); return; }
      if (d.rt) { radTyp = d.rt; radAvst = 0; ritaPre(); uppdatera(); return; }
      if (d.nk) { nySymKat = d.nk; spokBort(); uppdatera(); return; }
      if (d.ni) { nySymIkon = d.ni; uppdatera(); return; }
      if (d.ot) { omrTyp = d.ot; uppdatera(); return; }
      if (d.lt) { linTyp = d.lt; uppdatera(); return; }
      if (d.tt) { tradTyp = d.tt; uppdatera(); return; }
      if (d.us || d.uf) { andra(() => sel.forEach((f) => { const u = TL[f.typ] && TL[f.typ][f.i]; if (u && u.s) { if (d.us) u.s = d.us; if (d.uf) u.f = d.uf; } })); return; }
      if (d.pk) { const f = sel[0], s = f && (f.typ === 'ikon' ? ikonSprite(f.id) : sprites.find((q) => q.userData.grupp === f.gid)); if (!s) return; const id = s.userData.p.id; andra(() => { const ny = TL.poi.nya.find((q) => q.id === id); if (ny) ny.kat = d.pk; else { TL.poi.andra[id] = TL.poi.andra[id] || {}; TL.poi.andra[id].kat = d.pk; } }); return; }
      if (d.lg) { lagerVal = d.lg; spokBort(); if (verktyg !== 'lager') setVerktyg('lager'); else uppdatera(); return; }
      if (d.ver) { oppnaVersion(d.ver); return; }
      if (d.oj) { andra(() => { const U = TL.underlag, st = 1; if (d.oj === 'v') U.dx = +((U.dx || 0) - st).toFixed(2); else if (d.oj === 'h') U.dx = +((U.dx || 0) + st).toFixed(2); else if (d.oj === 'u') U.dz = +((U.dz || 0) - st).toFixed(2); else if (d.oj === 'n') U.dz = +((U.dz || 0) + st).toFixed(2); else if (d.oj === 'mindre') U.s = +((U.s || 1) * 0.99).toFixed(4); else if (d.oj === 'storre') U.s = +((U.s || 1) * 1.01).toFixed(4); else if (d.oj === 'rv') U.r = +((U.r || 0) + 0.005).toFixed(4); else if (d.oj === 'rh') U.r = +((U.r || 0) - 0.005).toFixed(4); else if (d.oj === 'noll') TL.underlag = { dx: 0, dz: 0, s: 1, r: 0 }; }); ovForm(); return; }
      const a = d.a; if (!a) return;
      if (a === 'klar') avsluta(); else if (a === 'avbryt') { punkter = []; ritaPre(); uppdatera(); }
      else if (a === 'angra') RED.angra(); else if (a === 'gorom') RED.gorom();
      else if (a === 'ovan') vaxlaOvan();
      else if (a === 'orig') { RED.original = !RED.original; TG.visible = !RED.original; applGrund(); applIkoner(); applLager(); rita(); uppdatera(); }
      else if (a === 'mer') { visaMer = !visaMer; if (!visaMer) visaVersioner = null; uppdatera(); }
      else if (a === 'bild') RED.bild();
      else if (a === 'kopdata') { const txt = JSON.stringify({ lagen: this.lagen(), tillagg: TL }, null, 1); try { navigator.clipboard.writeText(txt).then(() => visaTips('Kartans data är kopierad.'), () => visaTips('Kunde inte kopiera.')); } catch (er) { visaTips('Kunde inte kopiera.'); } }
      else if (a === 'versioner') hamtaVersioner();
      else if (a === 'nr') andra(() => { TL.nrVisa = !TL.nrVisa; });
      else if (a === 'hjalp') { visaHjalp = true; ritaHjalp(); }
      else if (a === 'grupper') andra(() => { Object.keys(REG).forEach((g) => { const R = REG[g], S = R.start || { x: R.cx, z: R.cz, r: 0 }; this.placera(g, S.x, S.z, S.r); }); });
      else if (a === 'ov') { ovVisa = !ovVisa; ovUppdatera(); uppdatera(); }
      else if (a === 'ovjust') { ovJustera = !ovJustera; uppdatera(); }
      else if (a === 'radvand') { RED.radVand = !RED.radVand; ritaPre(); uppdatera(); }
      else if (a === 'radstd') { radAvst = 0; ritaPre(); uppdatera(); }
      else if (a === 'ikonreset') andra(() => { TL.ikoner = {}; });
      else if (a === 'lageralla') { andra(() => { TL.lager.slice().forEach((id) => { const it = itemFor(id); if (it && it.gid && REG[it.gid]) { const R = REG[it.gid]; this.placera(it.gid, R.cx, R.cz, 0); } delete TL.ikoner[id]; }); TL.lager = []; }); setVerktyg('valj'); }
      else if (a === 'lokalja') { const dd = lokalErbjud; lokalErbjud = null; laddaIn(dd.lagen || {}, dd.tillagg || {}); }
      else if (a === 'lokalnej') { lokalErbjud = null; try { window.localStorage.removeItem(LNYCKEL); } catch (er) {} uppdatera(); }
      else if (a === 'tom') { visaTom = !visaTom; uppdatera(); }
      else if (a === 'tomnej') { visaTom = false; uppdatera(); }
      else if (a === 'forgott') { visaForGott = sel[0] && sel[0].gid || ''; forGottOk = false; uppdatera(); }
      else if (a === 'forgottnej') { visaForGott = ''; uppdatera(); }
      else if (a === 'forgottja') { const g = visaForGott; visaForGott = ''; if (forGottOk) taBortForGott(g); forGottOk = false; }
      else if (a === 'aterbort') { visaMer = false; andra(() => { TL.borttagna = []; }); }
      else if (a.indexOf('grund:') === 0) { const k = a.slice(6), nu = TL.bas && (TL.bas.grund === 'data' || TL.bas.grund === 'ritad') ? TL.bas.grund : 'prototyp'; visaGrund = k === nu ? '' : k; grundEgna = false; uppdatera(); }
      else if (a === 'grundnej') { visaGrund = ''; uppdatera(); }
      else if (a === 'grundja') { const k = visaGrund; visaGrund = ''; sel = []; andra(() => { if (grundEgna) { const poi = TL.poi, ul = TL.underlag, nr = TL.nrVisa, gn = TL.gnamn, bt = TL.borttagna; Object.assign(TL, tom()); TL.poi = poi; TL.underlag = ul; TL.nrVisa = nr; TL.gnamn = gn; TL.borttagna = bt; } if (k === 'prototyp') { TL.bas = {}; TL.lager = []; } else { TL.bas = { rensa: true, grund: k }; TL.lager = ITEMS.map((i) => i.id); } }); }
      else if (a === 'tomja') { visaTom = false; visaMer = false; andra(() => { const poi = TL.poi, ul = TL.underlag, gn = TL.gnamn, bt = TL.borttagna; Object.assign(TL, tom()); TL.poi = poi; TL.underlag = ul; TL.gnamn = gn; TL.borttagna = bt; TL.lager = ITEMS.map((i) => i.id); TL.bas = Object.assign(tomScen ? { rensa: true } : {}, TL.bas.grund ? { grund: TL.bas.grund } : {}); }); valj([]); lagerVal = TL.lager[0]; setVerktyg('lager'); }
      else if (a === 'original') { visaTom = false; visaMer = false; andra(() => { Object.assign(TL, tom()); Object.keys(REG).forEach((g) => this.placera(g, REG[g].cx, REG[g].cz, 0)); }); valj([]); setVerktyg('valj'); }
      else atgard(a);
    });
    const setVerktyg = (v) => { verktyg = v; this._verktyg = v; if (v === 'bygg') laddaAlla(); if (v === 'lager' && !lagerVal) lagerVal = TL.lager[0] || ''; punkter = []; RED.musPunkt = null; RED.radAntal = 0; spokBort(); spokGom(); hover = null; ritaPre(); if (v !== 'valj') { sel = []; ritaHandtag(); if (this.state.flyttVal) this.setState({ flyttVal: '', flyttNamn: '' }); } musNy = true; uppdatera(); };
    RED.visa = (on) => {
      if (!on) { punkter = []; ritaPre(); sel = []; ritaHandtag(); spokBort(); spokGom(); hover = null; visaHjalp = false; ritaHjalp(); if (ovanifran) vaxlaOvan(); }
      ovUppdatera(); uppdatera();
    };
    RED.upd = () => {};
    RED.rita = rita;
    applGrund(); applPoi(); applIkoner(); applLager(); rita(); uppdatera();
    // ===== slut på redigeringsverktyget =====
    // klick och hovring
    const ray = new T.Raycaster(), mus = new T.Vector2();
    let ned = null;
    const traff = (e) => { const b = cv.getBoundingClientRect(); mus.set(((e.clientX - b.left) / b.width) * 2 - 1, -((e.clientY - b.top) / b.height) * 2 + 1); ray.setFromCamera(mus, cam); const h = ray.intersectObjects(sprites.filter((s) => s.visible)); return h.length ? h[0].object : null; };
    const grupper = () => Object.keys(REG).filter((gid) => REG[gid].g.visible).map((gid) => REG[gid].g);
    const vilkenGrupp = (obj) => { while (obj) { const gid = Object.keys(REG).find((k) => REG[k].g === obj); if (gid) return gid; obj = obj.parent; } return null; };
    const golv = new T.Plane(new T.Vector3(0, 1, 0), 0), pkt = new T.Vector3();
    let drag = null;
    cv.addEventListener('pointerdown', (e) => {
      if (!this._flytt || e.button === 2 || this._red) return;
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
    cv.addEventListener('pointermove', (e) => { if (this._spok) return; if (e.pointerType === 'mouse') cv.style.cursor = traff(e) ? 'pointer' : (e.buttons ? 'grabbing' : 'grab'); });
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
      if (this._red) this._red.tick(t);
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
  flyttlage(on) { this._flytt = on; if (this._red) this._red.visa(on); this.setState({ flytt: on, flyttVal: '', flyttNamn: '', val: '' }); }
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
      rs[p.id] = (v ? 'background:#e1f0fb; font-weight:700' : 'background:transparent') + (this.arDold && this.arDold(p.id) ? '; display:none' : '');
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
      flyttKnapp: this.state.flytt ? 'Klar' : 'Redigera kartan',
      flyttPressed: this.state.flytt ? 'true' : 'false',
      togglaFlytt: () => this.flyttlage(!this.state.flytt),
      vridV: () => this.vrid(-15), vridH: () => this.vrid(15),
      aterstallVal: () => this.aterstall(this.state.flyttVal),
      forradVal: () => { if (this._red && this.state.flyttVal) this._red.gruppTillForrad(this.state.flyttVal); },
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
  function laddaCss() { if (document.querySelector('link[data-k3d]')) return; var l = document.createElement('link'); l.rel = 'stylesheet'; l.href = BAS + 'karta3d.css' + VER; l.setAttribute('data-k3d', ''); document.head.appendChild(l); }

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

  /* ---- mobil: fliken följer med sidan upp och blir en kartikon i menyn (Mattias 2026-12-06) ----
     Fliken börjar mitt på första skärmen och rullar med sidan. När den når sidhuvudet glider den under ZON px rullning in
     på kartknappens plats i sidhuvudet (före Boka); sedan visas knappen och fliken göms. Rullar man ner går det baklänges. */
  var menyKnapp = null;
  if (flik) (function () {
    var huvud = document.querySelector('.site-head');
    var verktyg = huvud && huvud.querySelector('.head-tools');
    if (!verktyg) return;
    menyKnapp = el('button', 'k3d-menyknapp', ikon('karta', 20));
    menyKnapp.type = 'button';
    menyKnapp.setAttribute('aria-label', 'Områdeskarta 3D');
    menyKnapp.setAttribute('aria-haspopup', 'dialog');
    menyKnapp.setAttribute('aria-controls', 'k3d-panel');
    verktyg.insertBefore(menyKnapp, verktyg.querySelector('.btn-boka'));

    var mobil = window.matchMedia('(max-width: 899px)');
    var text = flik.querySelector('span');
    var ZON = 90, MAL = 40, GAP = 12;
    var start = 0, flikB = 0, flikH = 0, bredd = 0, klar = false, vantar = false;
    function lerp(a, b, t) { return a + (b - a) * t; }
    function aterstall() {
      flik.removeAttribute('style'); text.removeAttribute('style');
      flik.classList.remove('k3d-flyttar', 'k3d-i-menyn');
      menyKnapp.classList.remove('k3d-synlig'); menyKnapp.removeAttribute('style');
    }
    function matt() {
      aterstall();
      flikB = flik.offsetWidth; flikH = flik.offsetHeight;
      start = Math.round(window.innerHeight / 2 - flikH / 2);
      bredd = document.documentElement.clientWidth;
    }
    function placera() {
      vantar = false;
      if (!klar || !mobil.matches) return;
      var hb = huvud.getBoundingClientRect().bottom;
      var top = start - window.scrollY;
      var p = Math.min(1, Math.max(0, (hb - top) / ZON));
      var e = p * p * (3 - 2 * p);
      menyKnapp.style.width = (MAL * e) + 'px';
      menyKnapp.style.marginRight = (GAP * e - GAP) + 'px';
      menyKnapp.classList.toggle('k3d-synlig', p >= 1);
      flik.classList.toggle('k3d-i-menyn', p >= 1);
      flik.classList.toggle('k3d-flyttar', p > 0);
      if (p <= 0) {
        flik.style.cssText = 'top:' + top + 'px;transform:none';
        text.removeAttribute('style');
        return;
      }
      var r = menyKnapp.getBoundingClientRect();
      var rv = lerp(10, MAL / 2, e), rh = lerp(0, MAL / 2, e);
      flik.style.cssText = 'top:' + lerp(hb, r.top, e) + 'px;left:' + lerp(bredd - flikB, r.left, e) + 'px;right:auto;transform:none;' +
        'width:' + lerp(flikB, MAL, e) + 'px;min-width:0;height:' + lerp(flikH, MAL, e) + 'px;' +
        'border-radius:' + rv + 'px ' + rh + 'px ' + rh + 'px ' + rv + 'px;box-shadow:0 4px 16px rgba(1,36,61,' + (0.22 * (1 - e)) + ')';
      text.style.cssText = e < 0.5 ? 'opacity:' + (1 - 2 * e) : 'display:none';
    }
    function begar() { if (!vantar) { vantar = true; requestAnimationFrame(placera); } }
    function borja() { klar = true; if (mobil.matches) { matt(); placera(); } }
    window.addEventListener('scroll', begar, { passive: true });
    // Bara när bredden ändras: adressfältet som fälls ihop ändrar höjden, och då ska fliken inte hoppa.
    window.addEventListener('resize', function () { if (klar && mobil.matches && document.documentElement.clientWidth !== bredd) { matt(); placera(); } });
    var bytt = function () { if (!klar) return; if (mobil.matches) { matt(); placera(); } else aterstall(); };
    if (mobil.addEventListener) mobil.addEventListener('change', bytt); else mobil.addListener(bytt);
    menyKnapp.addEventListener('click', function () { oppna(); });
    // Måtten först när stilmallen (laddas av skriptet) och typsnitten finns.
    var lank = document.querySelector('link[data-k3d]');
    if (lank && !lank.sheet) lank.addEventListener('load', borja); else borja();
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { if (klar && mobil.matches) { matt(); placera(); } });
  })();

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
      (REDIGERA ? '<div class="k3d-redbar"><p class="k3d-redbar-rubrik">REDIGERAR KARTAN</p><p class="k3d-flytt-status" role="status" aria-live="polite"></p><span class="k3d-redbar-luft"></span>' +
        (SPARA_URL ? '<button type="button" data-f="utkast" class="k3d-redbar-utkast" title="Sparas men syns bara för redaktörer">Spara utkast</button><button type="button" data-f="spara" class="k3d-flytt-spara" title="Sparas och syns för alla besökare">Publicera</button>' : '') + '<button type="button" data-f="klar" class="k3d-redbar-klar">Klar</button></div>' : '') +
    '</div>' +
    '<div class="k3d-kropp">' +
      '<aside class="k3d-lista" id="k3d-lista" aria-label="Alla platser">' +
        (REDIGERA ? '<div class="k3d-red-dock" data-red-dock></div>' : '') +
      '</aside>' +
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
        (REDIGERA ? '<button type="button" class="k3d-flytt-knapp" aria-pressed="false">Redigera kartan</button>' +
          '' : '') +
      '</div>' +
    '</div>';
  document.body.appendChild(panel);

  var $ = function (s) { return panel.querySelector(s); };
  var chipsEl = $('.k3d-chips'), listaEl = $('.k3d-lista'), kortEl = $('.k3d-kort'), duk = $('.k3d-duk');
  var listaKnapp = $('.k3d-lista-knapp');

  [['alla', 'Allt'], ['aktivitet', 'Aktiviteter och bad'], ['service', 'Service']].forEach(function (c) {
    var b = el('button', 'k3d-chip', c[1]); b.type = 'button'; b.dataset.kat = c[0]; chipsEl.appendChild(b);
  });
  function aktuella() {
    if (!komp || !komp.poi) return POI;
    return komp.poi().map(function (q) { var b = POI.find(function (x) { return x.id === q.id; }) || {}; return Object.assign({}, b, q, { url: q.url ? q.url : (b.url || ''), lank: q.lank || b.lank || 'Läs mer', text: q.text != null ? q.text : (b.text || '') }); });
  }
  var listVer = '';
  function byggLista() {
    var ver = komp && komp.poiVersion ? komp.poiVersion() : '0'; if (ver === listVer) return; listVer = ver;
    listaEl.querySelectorAll('.k3d-grupp').forEach(function (g) { g.remove(); });
    var lista = aktuella();
    ['aktivitet', 'service'].forEach(function (k) {
      var g = el('div', 'k3d-grupp'); g.dataset.kat = k;
      g.appendChild(el('p', 'k3d-grupp-rubrik', KAT[k].toUpperCase()));
      lista.filter(function (p) { return p.kat === k; }).forEach(function (p) {
        var b = el('button', 'k3d-rad', '<span class="k3d-prick" style="background:' + FARG[k] + '">' + ikon(p.ikon, 16) + '</span><span>' + String(p.namn).replace(/</g, '&lt;') + '</span>');
        b.type = 'button'; b.dataset.id = p.id; g.appendChild(b);
      });
      listaEl.appendChild(g);
    });
  }
  byggLista();

  var komp = null, tillstand = { val: '', kat: 'alla' }, oppen = false, senastFokus = null, laddning = null;

  function rita() {
    chipsEl.querySelectorAll('.k3d-chip').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.kat === tillstand.kat ? 'true' : 'false'); });
    byggLista();
    listaEl.querySelectorAll('.k3d-grupp').forEach(function (g) { g.hidden = !(tillstand.kat === 'alla' || g.dataset.kat === tillstand.kat); });
    listaEl.querySelectorAll('.k3d-rad').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.id === tillstand.val ? 'true' : 'false'); b.hidden = !!(komp && komp.arDold && komp.arDold(b.dataset.id)); });
    var p = aktuella().find(function (q) { return q.id === tillstand.val; });
    if (!p) { kortEl.hidden = true; kortEl.innerHTML = ''; return; }
    kortEl.innerHTML =
      '<div class="k3d-kort-topp"><div><p class="k3d-kort-kat" style="color:' + (p.kat === 'aktivitet' ? '#0270b8' : '#035a92') + '">' + KAT[p.kat].toUpperCase() + '</p><h3>' + p.namn + '</h3></div>' +
      '<button type="button" class="k3d-kort-stang" aria-label="Stäng">' + ikon('stang', 18) + '</button></div>' +
      '<p class="k3d-kort-text">' + String(p.text || '').replace(/</g, '&lt;') + '</p>' +
      (p.url ? '<a class="k3d-kort-lank" href="' + p.url + '">' + p.lank + '</a>' : '');
    kortEl.hidden = false;
  }
  function satt(s) {
    if (s.kat && s.kat !== tillstand.kat) {
      var p = aktuella().find(function (q) { return q.id === tillstand.val; });
      if (p && s.kat !== 'alla' && p.kat !== s.kat) s.val = '';
    }
    Object.assign(tillstand, s);
    if (komp) komp.setState(Object.assign({}, tillstand)); else rita();
  }

  var UTKAST = REDIGERA && CFG.utkast && typeof CFG.utkast === 'object' && (CFG.utkast.lagen || CFG.utkast.tillagg) ? CFG.utkast : null;
  var START = UTKAST ? { lagen: UTKAST.lagen || {}, tillagg: UTKAST.tillagg || {} } : { lagen: (CFG.lagen && typeof CFG.lagen === 'object') ? CFG.lagen : undefined, tillagg: (CFG.tillagg && typeof CFG.tillagg === 'object') ? CFG.tillagg : undefined };
  function starta() {
    if (laddning) return laddning;
    laddning = (window.THREE && window.THREE.OrbitControls ? Promise.resolve() :
      laddaSkript(BAS + 'vendor/three.min.js').then(function () { return laddaSkript(BAS + 'vendor/OrbitControls.js'); }))
      .then(function () {
        komp = new Component({ mobil: window.matchMedia('(max-width: 899px)').matches, paSajt: true, objektUrl: CFG.objekt === false ? '' : BAS + 'objekt/', underlagUrl: CFG.underlag === false ? '' : BAS + (typeof CFG.underlag === 'string' ? CFG.underlag : 'karta3d-underlag.jpg'), lagen: START.lagen, tillagg: START.tillagg, redigera: REDIGERA, sparaUrl: REDIGERA ? SPARA_URL : '' });
        komp.state = { val: tillstand.val, kat: tillstand.kat, fel: false };
        komp.onState = function (st) {
          tillstand.val = st.val; tillstand.kat = st.kat;
          if (REDIGERA) { visaStatus(); var fn = null; if (fn) fn.innerHTML = st.flyttVal ? '<b>' + st.flyttNamn + '</b>' : 'Byggnaderna som redan finns i kartan flyttar du genom att dra i dem. Shift och dra vrider.'; var rad = panel.querySelector('.k3d-flytt-rad'); if (rad) rad.hidden = !st.flyttVal; }
          if (st.fel) { $('.k3d-fel').hidden = false; }
          rita();
        };
        komp.starta(duk);
        rita();
        $('.k3d-laddar').hidden = true;
        if (komp.state.fel) $('.k3d-fel').hidden = false;
      })
      .catch(function () { $('.k3d-laddar').hidden = true; $('.k3d-fel').hidden = false; });
    return laddning;
  }

  var sparStatus = '', sparFel = false, sparar = false, harUtkast = !!UTKAST;
  function osparat() { return !!(REDIGERA && komp && komp.arOsparat && komp.arOsparat()); }
  function visaStatus() {
    var s = $('.k3d-flytt-status'); if (!s) return;
    var txt = sparar ? 'Sparar …' : (sparFel ? sparStatus : (osparat() ? 'Osparade ändringar' : (sparStatus || (harUtkast ? 'Du redigerar ett opublicerat utkast' : ''))));
    s.textContent = txt; s.classList.toggle('k3d-flytt-fel', !!sparFel && !sparar);
    var b = panel.querySelector('.k3d-flytt-spara'); if (b) b.disabled = sparar || (!osparat() && !harUtkast); var bu = panel.querySelector('.k3d-redbar-utkast'); if (bu) bu.disabled = sparar || !osparat();
  }
  function sparaLagen(status) {
    if (!komp || !SPARA_URL || sparar) return;
    sparar = true; sparFel = false; visaStatus();
    var lagen = komp.lagen(), tillagg = komp.tillagg ? komp.tillagg() : undefined;
    fetch(SPARA_URL, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CFG.csrf || '' }, body: JSON.stringify({ lagen: lagen, tillagg: tillagg, status: status || 'publicerad' }) })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { return { r: r, d: d }; }); })
      .then(function (x) {
        sparar = false;
        if (x.r.ok && x.d && x.d.ok) { komp.markeraSparat(); sparFel = false; sparStatus = status === 'utkast' ? 'Utkast sparat (syns inte för besökare)' : 'Publicerat'; harUtkast = status === 'utkast'; }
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
    if (menyKnapp) menyKnapp.setAttribute('aria-expanded', 'true');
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
    if (menyKnapp) menyKnapp.setAttribute('aria-expanded', 'false');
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
    var fk = $('.k3d-flytt-knapp');
    var vaxla = function (on) { if (!komp) return; panel.classList.toggle('k3d-redigerar', on); if (on) { panel.classList.remove('k3d-visa-lista'); } komp.flyttlage(on); fk.setAttribute('aria-pressed', on ? 'true' : 'false'); visaStatus(); (on ? panel.querySelector('.k3d-redbar-klar') : fk).focus(); };
    fk.addEventListener('click', function () { vaxla(!komp._flytt); });
    panel.querySelector('.k3d-redbar').addEventListener('click', function (e) {
      var b = e.target.closest('button'); if (!b || !komp) return; var f = b.dataset.f;
      if (f === 'spara') sparaLagen('publicerad'); else if (f === 'utkast') sparaLagen('utkast'); else if (f === 'klar') vaxla(false);
    });
  }
  window.addEventListener('popstate', function () { if (oppen && location.hash !== '#karta') stang(true); else if (!oppen && location.hash === '#karta') oppna(false); });
  if (location.hash === '#karta') oppna(false);

  window.DragsoKarta3D = Object.assign(CFG, { oppna: oppna, stang: stang, open: oppna, close: stang, _komp: function () { return komp; } });
})();
