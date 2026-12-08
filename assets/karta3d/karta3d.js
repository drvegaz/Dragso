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

  /* ---- språk: svenska (standard), engelska, tyska. Väljs med CFG.sprak eller <html lang>. ---- */
  var SPRAK = String(CFG.sprak || document.documentElement.lang || 'sv').slice(0, 2).toLowerCase();
  if (SPRAK !== 'en' && SPRAK !== 'de') SPRAK = 'sv';
  var TXT = {
    sv: { flik: 'Områdeskarta 3D', etikett: 'OMRÅDESKARTA', rubrik: 'Hitta på Dragsö', visa: 'Visa', alla: 'Allt', aktivitet: 'Aktiviteter och bad', service: 'Service', lista: 'Lista', stang: 'Stäng kartan', allaPlatser: 'Alla platser', tipsD: 'Dra för att flytta. Högerklicka och dra för att vrida. Scrolla för att zooma.', tipsM: 'Dra för att flytta. Två fingrar vrider och zoomar.', laddar: 'Laddar kartan …', fel: '3D-kartan kunde inte visas på den här enheten. Listan visar alla platser.', duk: '3D-karta över Dragsö. Använd listan för att välja en plats.', zin: 'Zooma in', zut: 'Zooma ut', hem: 'Visa hela ön', sok: 'Sök t.ex. bastu eller stuga 12', sokEtikett: 'Sök på kartan', ingen: 'Inga träffar', vyer: 'Gå till', vOversikt: 'Översikt', vStranden: 'Stranden', vLek: 'Lekplatsen', vBryggan: 'Bryggan', dela: 'Kopiera länk', delad: 'Länken är kopierad', norr: 'Norr', stangKort: 'Stäng', stuga: 'Stuga ', lasMer: 'Läs mer' },
    en: { flik: 'Area map 3D', etikett: 'AREA MAP', rubrik: 'Find your way around Dragsö', visa: 'Show', alla: 'All', aktivitet: 'Activities and swimming', service: 'Services', lista: 'List', stang: 'Close the map', allaPlatser: 'All places', tipsD: 'Drag to move. Right-click and drag to rotate. Scroll to zoom.', tipsM: 'Drag to move. Use two fingers to rotate and zoom.', laddar: 'Loading the map …', fel: 'The 3D map could not be shown on this device. The list shows all places.', duk: '3D map of Dragsö. Use the list to pick a place.', zin: 'Zoom in', zut: 'Zoom out', hem: 'Show the whole island', sok: 'Search, e.g. sauna or cabin 12', sokEtikett: 'Search the map', ingen: 'No results', vyer: 'Go to', vOversikt: 'Overview', vStranden: 'The beach', vLek: 'Playground', vBryggan: 'The pier', dela: 'Copy link', delad: 'Link copied', norr: 'North', stangKort: 'Close', stuga: 'Cabin ', lasMer: 'Read more' },
    de: { flik: 'Geländekarte 3D', etikett: 'GELÄNDEKARTE', rubrik: 'Orientierung auf Dragsö', visa: 'Anzeigen', alla: 'Alles', aktivitet: 'Aktivitäten und Baden', service: 'Service', lista: 'Liste', stang: 'Karte schließen', allaPlatser: 'Alle Orte', tipsD: 'Ziehen zum Verschieben. Rechtsklick und ziehen zum Drehen. Scrollen zum Zoomen.', tipsM: 'Ziehen zum Verschieben. Mit zwei Fingern drehen und zoomen.', laddar: 'Karte wird geladen …', fel: 'Die 3D-Karte kann auf diesem Gerät nicht angezeigt werden. Die Liste zeigt alle Orte.', duk: '3D-Karte von Dragsö. Wählen Sie einen Ort in der Liste.', zin: 'Hineinzoomen', zut: 'Herauszoomen', hem: 'Ganze Insel anzeigen', sok: 'Suchen, z. B. Sauna, Hütte 12', sokEtikett: 'Auf der Karte suchen', ingen: 'Keine Treffer', vyer: 'Gehe zu', vOversikt: 'Übersicht', vStranden: 'Strand', vLek: 'Spielplatz', vBryggan: 'Steg', dela: 'Link kopieren', delad: 'Link kopiert', norr: 'Norden', stangKort: 'Schließen', stuga: 'Hütte ', lasMer: 'Mehr erfahren' }
  };
  function t(k) { return (TXT[SPRAK] && TXT[SPRAK][k]) || TXT.sv[k] || k; }
  /* Översättning av platsernas namn och texter. Texter som redaktörer ändrat i verktyget visas som de skrevs. */
  var TR = {
    en: {
      reception: ['Reception', 'Check-in and questions. Monday to Friday 08:00–16:30, closed on weekends.', 'Contact and opening hours'],
      restaurang: ['Restaurant Havsviken and shop', 'Food with a view of the water, and the shop. Close to the playground and the mini golf.', 'Restaurant and shop'],
      sandstranden: ['The sandy beach', 'The campsite’s sandy beach with a swimming jetty, halfway between the cabins, the restaurant and the rentals.', ''],
      uthyrning: ['Kayak, SUP and pedal boat', 'Rented at the beach. A full day can be booked in advance; for a few hours, ask at reception.', 'Rentals and prices'],
      bastuflotte: ['The sauna raft', 'Wood-fired sauna and hot tub out on the water, for up to 11 people.', 'Sauna raft'],
      minigolf: ['Adventure mini golf', '18 holes with Karlskrona’s World Heritage in miniature.', 'Adventure mini golf'],
      lekplatsen: ['The playground', 'In the middle of the campsite, close to the restaurant and the mini golf.', ''],
      skattjakt: ['The treasure hunt', 'The trail runs through the forest to the troll. Captain Grim’s treasure, from age 5.', 'Treasure hunt'],
      klippbad: ['The rock swimming spot', 'Smooth rocks on the north side, with evening sun and a view of the archipelago.', ''],
      ostrastranden: ['The east beach', 'A calmer beach at the far end of the east side, near the tent pitches.', ''],
      'lekplats-ostra': ['Playground at the east beach', 'By the sandy beach on the east side.', ''],
      jacuzzi: ['Hot tub', 'Outdoors by the east service building.', ''],
      fotboll: ['Football pitch', 'With a basketball hoop.', ''],
      bryggan: ['The pier', 'Boat berths on the south side.', ''],
      skargardsbaten: ['The archipelago boat', 'Hop-on hop-off to town in summer, SEK 32.', 'Archipelago traffic'],
      servicev: ['Service building West', 'Toilets, showers, washing machine, tumble dryer and kitchen.', ''],
      servicec: ['Service building Central', 'Toilets, showers and kitchen.', ''],
      serviceo: ['Service building East', 'Toilets, showers, sauna, laundry room, dishwashing room and kitchen.', ''],
      tomningv: ['Motorhome emptying, West', 'Grey and black water.', ''],
      tomningo: ['Motorhome emptying, East', 'Grey and black water.', ''],
      ladda: ['EV charging', 'At the Central building, near the Beach Lounge.', ''],
      pentre: ['Parking at the entrance', 'For arrivals and visitors.', ''],
      pvastra: ['Parking West', 'Close to the pitches on the west side.', ''],
      ptalt: ['Tent pitch parking', 'For tent pitches T1–T6 on the east side.', ''],
      samling: ['Assembly point', 'Everyone goes here in case of fire or other alarm.', '']
    },
    de: {
      reception: ['Rezeption', 'Check-in und Fragen. Montag bis Freitag 08:00–16:30, am Wochenende geschlossen.', 'Kontakt und Öffnungszeiten'],
      restaurang: ['Restaurant Havsviken und Laden', 'Essen mit Blick aufs Wasser, und der Laden. In der Nähe von Spielplatz und Minigolf.', 'Restaurant und Laden'],
      sandstranden: ['Sandstrand', 'Der Sandstrand des Campingplatzes mit Badesteg, zwischen den Hütten, dem Restaurant und dem Verleih.', ''],
      uthyrning: ['Kajak, SUP und Tretboot', 'Verleih am Strand. Ein ganzer Tag kann vorab gebucht werden; für ein paar Stunden fragen Sie an der Rezeption.', 'Verleih und Preise'],
      bastuflotte: ['Saunafloß', 'Holzbefeuerte Sauna und Badefass auf dem Wasser, für bis zu 11 Personen.', 'Saunafloß'],
      minigolf: ['Abenteuer-Minigolf', '18 Bahnen mit dem Welterbe von Karlskrona im Miniaturformat.', 'Abenteuer-Minigolf'],
      lekplatsen: ['Spielplatz', 'Mitten auf dem Platz, nahe Restaurant und Minigolf.', ''],
      skattjakt: ['Schatzsuche', 'Der Pfad führt durch den Wald zum Troll. Kapitän Grims Schatz, ab 5 Jahren.', 'Schatzsuche'],
      klippbad: ['Badefelsen', 'Glatte Felsen an der Nordseite, mit Abendsonne und Blick auf die Schären.', ''],
      ostrastranden: ['Oststrand', 'Ein ruhigerer Strand am Ende der Ostseite, nahe den Zeltplätzen.', ''],
      'lekplats-ostra': ['Spielplatz am Oststrand', 'Am Sandstrand auf der Ostseite.', ''],
      jacuzzi: ['Whirlpool', 'Im Freien beim östlichen Servicehaus.', ''],
      fotboll: ['Fußballplatz', 'Mit Basketballkorb.', ''],
      bryggan: ['Steg', 'Bootsliegeplätze auf der Südseite.', ''],
      skargardsbaten: ['Schärenboot', 'Hop-on-Hop-off in die Stadt im Sommer, 32 SEK.', 'Schärenverkehr'],
      servicev: ['Servicehaus West', 'Toiletten, Duschen, Waschmaschine, Trockner und Küche.', ''],
      servicec: ['Servicehaus Mitte', 'Toiletten, Duschen und Küche.', ''],
      serviceo: ['Servicehaus Ost', 'Toiletten, Duschen, Sauna, Waschraum, Spülraum und Küche.', ''],
      tomningv: ['Wohnmobil-Entsorgung West', 'Grau- und Schwarzwasser.', ''],
      tomningo: ['Wohnmobil-Entsorgung Ost', 'Grau- und Schwarzwasser.', ''],
      ladda: ['E-Auto-Ladeplatz', 'Beim Servicehaus Mitte, nahe der Beach Lounge.', ''],
      pentre: ['Parkplatz am Eingang', 'Für Anreise und Besucher.', ''],
      pvastra: ['Parkplatz West', 'Nahe den Stellplätzen auf der Westseite.', ''],
      ptalt: ['Parkplatz Zeltplätze', 'Für die Zeltplätze T1–T6 im Osten.', ''],
      samling: ['Sammelplatz', 'Hierher gehen alle bei Feuer oder anderem Alarm.', '']
    }
  };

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
    if (this._io) this._io.disconnect();
    if (this._vis) document.removeEventListener('visibilitychange', this._vis);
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
    const tryck = !!(window.matchMedia && window.matchMedia('(pointer: coarse)').matches);
    const svag = tryck && ((navigator.deviceMemory || 4) <= 4 || (navigator.hardwareConcurrency || 4) <= 4);
    r.setPixelRatio(Math.min(tryck ? 1.5 : 2, window.devicePixelRatio || 1));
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
    sol.shadow.mapSize.set(svag ? 1024 : 2048, svag ? 1024 : 2048);
    const sca = sol.shadow.camera; sca.left = -150; sca.right = 150; sca.top = 120; sca.bottom = -120; sca.near = 10; sca.far = 400;
    sol.shadow.bias = -0.0006;
    sc.add(sol); sc.add(sol.target);
    // geografi (kartans pixlar / 10)
    const ISL = [[-6.0, 115.0], [15.0, 111.2], [30.0, 108.2], [42.0, 106.2], [47.5, 104.0], [52.5, 98.5], [56.0, 90.0], [58.5, 80.0], [55.5, 75.5], [49.5, 71.5], [45.5, 66.0], [43.2, 56.0], [44.0, 45.0], [43.2, 36.0], [47.0, 30.2], [56.0, 28.2], [65.0, 27.2], [72.2, 29.2], [79.0, 32.2], [86.0, 29.6], [93.0, 23.8], [101.0, 19.6], [111.0, 18.0], [121.0, 19.0], [130.0, 16.8], [140.0, 15.0], [146.2, 12.8], [152.2, 14.0], [160.0, 17.0], [170.0, 15.8], [177.0, 17.0], [184.0, 19.8], [191.0, 23.0], [197.5, 26.2], [204.0, 30.2], [209.5, 36.2], [212.5, 43.2], [214.0, 50.5], [212.0, 60.0], [208.5, 70.0], [201.0, 81.5], [195.0, 87.2], [189.5, 90.5], [190.0, 93.5], [198.5, 94.5], [207.5, 92.8], [216.0, 94.0], [215.0, 99.5], [208.0, 108.5], [198.0, 118.2], [185.0, 128.2], [172.0, 135.2], [160.0, 139.2], [145.0, 140.4], [130.0, 141.2], [110.0, 142.0], [90.0, 142.4], [70.0, 141.4], [53.0, 143.2], [43.0, 146.2], [37.5, 152.2], [33.0, 158.0], [31.0, 210.0], [-6.0, 210.0]], LITEN = [[152.0, 210.0], [156.0, 153.0], [166.0, 148.5], [180.0, 148.0], [193.0, 152.0], [201.0, 158.0], [203.0, 210.0]], VAGAR = [[[97.68, 46.3], [97.68, 46.21]], [[97.68, 46.3], [97.77, 46.3]], [[97.68, 46.3], [93.66, 47.45]], [[71.75, 74.91], [71.85, 74.91]], [[71.75, 74.91], [71.75, 75.0]], [[144.27, 40.47], [141.11, 39.99], [130.49, 39.99]], [[72.9, 107.72], [76.05, 103.42]], [[72.9, 107.72], [72.8, 107.72]], [[72.9, 107.72], [72.8, 107.82]], [[55.58, 117.67], [55.58, 117.57]], [[55.58, 117.67], [55.49, 117.67]], [[55.58, 117.67], [55.58, 117.57]], [[91.17, 134.32], [85.24, 134.32]], [[62.76, 114.8], [63.33, 114.99], [64.19, 116.23], [71.18, 116.43]], [[79.79, 134.7], [79.69, 133.93], [78.83, 132.4], [75.67, 128.29]], [[79.79, 134.7], [79.79, 134.79]], [[79.79, 134.7], [79.88, 134.79]], [[41.23, 123.79], [41.14, 123.79]], [[41.23, 123.79], [41.14, 123.79]], [[102.08, 34.82], [102.08, 34.73]], [[102.08, 34.82], [102.17, 34.73]], [[71.27, 116.43], [71.27, 116.33]], [[71.27, 116.43], [71.18, 116.43]], [[71.27, 116.43], [71.27, 116.52]], [[126.57, 130.01], [126.76, 132.31]], [[140.15, 123.12], [138.14, 124.08]], [[43.91, 136.13], [44.01, 136.04]], [[43.91, 136.13], [43.34, 136.13]], [[43.91, 136.13], [44.01, 136.13]], [[138.05, 33.67], [137.57, 33.96], [133.93, 33.77], [131.92, 34.06], [127.14, 35.3]], [[121.4, 39.32], [121.4, 39.22]], [[121.4, 39.32], [121.5, 39.32]], [[121.4, 39.32], [121.4, 39.41]], [[51.09, 121.02], [51.56, 123.89], [50.99, 125.8], [49.94, 127.71], [47.64, 129.82], [43.34, 131.92], [42.95, 132.5]], [[79.4, 111.74], [79.4, 111.64]], [[79.4, 111.74], [79.4, 111.64]], [[66.01, 42.38], [66.01, 42.48]], [[14.73, 130.78], [14.64, 130.78]], [[14.73, 130.78], [14.83, 130.78]], [[14.73, 130.78], [14.73, 130.87]], [[101.22, 48.6], [104.56, 44.2], [105.33, 42.67], [105.23, 38.65], [105.62, 36.64], [105.42, 36.07], [104.66, 35.49]], [[101.22, 48.6], [101.12, 48.6]], [[101.22, 48.6], [101.12, 48.69]], [[63.81, 135.56], [63.71, 135.46]], [[63.81, 135.56], [63.71, 135.56]], [[63.81, 135.56], [71.75, 135.46]], [[172.87, 107.62], [167.42, 111.64], [162.92, 114.42]], [[18.18, 136.42], [18.66, 137.47], [19.8, 138.53], [21.72, 141.49]], [[85.14, 134.22], [85.14, 133.26], [86.2, 130.3]], [[85.14, 134.22], [85.05, 134.32]], [[85.14, 134.22], [85.14, 134.32]], [[85.14, 134.22], [85.24, 134.32]], [[84.95, 124.65], [84.95, 124.75]], [[84.95, 124.65], [85.05, 124.75]], [[120.16, 130.2], [123.89, 128.96], [124.46, 128.19]], [[70.12, 99.3], [72.23, 98.92], [74.14, 99.02], [74.72, 99.3]], [[70.12, 99.3], [70.03, 99.3]], [[70.12, 99.3], [70.12, 99.4]], [[41.14, 123.79], [38.17, 124.75], [35.88, 124.75], [25.35, 127.81], [19.9, 129.05], [14.83, 130.78]], [[56.25, 136.04], [56.35, 135.94]], [[56.25, 136.04], [56.35, 136.04]], [[56.25, 136.04], [56.25, 136.13]], [[71.75, 69.45], [72.42, 67.64], [72.23, 64.48], [71.85, 63.43], [71.08, 62.76], [69.36, 62.66]], [[92.03, 47.45], [91.36, 43.72], [90.31, 43.72]], [[92.03, 47.45], [91.94, 47.55]], [[92.03, 47.45], [92.03, 47.55]], [[92.03, 47.45], [92.03, 47.55]], [[63.71, 135.46], [63.71, 134.41], [62.76, 132.4], [59.98, 128.86], [57.97, 125.71]], [[63.71, 135.46], [63.62, 135.56]], [[63.71, 135.46], [63.71, 135.56]], [[66.01, 42.38], [65.91, 42.38]], [[66.01, 42.38], [66.01, 42.48]], [[88.97, 59.5], [91.46, 58.84]], [[101.12, 48.6], [101.02, 48.6]], [[101.12, 48.6], [101.12, 48.69]], [[111.36, 132.59], [111.45, 132.5]], [[111.36, 132.59], [106.38, 132.88], [96.24, 134.12], [92.32, 134.22]], [[111.36, 132.59], [111.45, 132.59]], [[122.45, 39.22], [122.45, 39.13]], [[122.45, 39.22], [122.36, 39.22]], [[80.17, 65.53], [75.96, 69.84]], [[70.03, 99.3], [70.12, 99.4]], [[69.26, 62.57], [67.92, 61.42], [66.01, 58.84], [64.96, 57.88], [63.71, 55.96], [63.62, 55.1], [60.65, 51.37], [60.65, 49.94], [63.04, 47.07]], [[69.26, 62.57], [69.26, 62.66]], [[69.26, 62.57], [69.36, 62.66]], [[16.55, 143.31], [12.91, 144.07]], [[102.27, 51.37], [102.27, 51.28]], [[102.27, 51.37], [102.27, 51.28]], [[71.75, 135.46], [71.85, 135.37]], [[71.75, 135.46], [71.85, 135.46]], [[101.02, 48.6], [100.55, 48.5], [98.73, 46.69], [97.77, 46.3]], [[101.02, 48.6], [101.12, 48.69]], [[58.17, 115.09], [57.02, 113.94], [56.16, 113.94], [55.87, 114.23], [55.39, 113.94], [55.3, 113.17], [55.87, 111.83]], [[87.34, 125.61], [87.25, 125.61]], [[87.34, 125.61], [87.25, 125.71]], [[0.19, 135.08], [5.74, 133.65], [13.39, 130.87], [14.64, 130.78]], [[85.24, 134.32], [85.14, 134.32]], [[131.25, 133.36], [128.1, 133.07], [126.85, 132.4]], [[28.89, 146.94], [29.94, 145.32]], [[79.88, 134.79], [79.79, 134.79]], [[79.88, 134.79], [85.05, 134.32]], [[50.23, 137.47], [50.13, 137.47]], [[50.23, 137.47], [56.25, 136.13]], [[50.23, 137.47], [50.13, 137.57]], [[56.35, 135.94], [55.77, 133.93], [53.48, 130.87], [52.23, 128.67]], [[56.35, 135.94], [56.35, 136.04]], [[56.35, 135.94], [56.44, 136.04]], [[141.49, 134.12], [131.83, 133.65]], [[87.25, 125.61], [87.15, 125.61]], [[87.25, 125.61], [87.25, 125.71]], [[89.93, 126.85], [89.93, 126.95]], [[89.93, 126.85], [90.02, 126.95]], [[90.02, 126.95], [89.93, 126.95]], [[90.02, 126.95], [90.6, 127.81], [91.74, 128.29], [97.68, 129.53], [102.84, 129.63], [110.02, 129.05], [112.5, 129.25], [116.14, 130.11], [116.43, 130.39], [117.67, 130.39]], [[59.7, 135.75], [63.62, 135.56]], [[111.45, 132.5], [111.45, 132.59]], [[111.45, 132.5], [111.55, 132.59]], [[72.71, 108.2], [72.71, 108.1]], [[72.71, 108.2], [72.8, 108.1]], [[72.71, 108.2], [72.42, 108.87], [72.42, 111.07], [71.27, 116.33]], [[126.76, 132.31], [126.66, 132.4]], [[126.76, 132.31], [126.76, 132.4]], [[126.76, 132.31], [126.85, 132.4]], [[80.84, 106.48], [79.88, 108.01]], [[85.14, 134.32], [85.05, 134.32]], [[79.79, 134.79], [79.4, 135.08], [75.39, 135.46], [71.94, 135.46]], [[126.85, 132.4], [126.76, 132.4]], [[50.13, 137.47], [47.83, 133.74], [46.49, 132.31]], [[50.13, 137.47], [50.13, 137.57]], [[84.95, 124.75], [85.05, 124.75]], [[84.95, 124.75], [84.47, 124.94], [83.23, 124.65], [82.94, 124.27], [78.64, 122.17], [74.43, 119.39], [71.27, 116.52]], [[66.11, 125.71], [71.27, 133.07], [71.85, 134.51], [71.85, 135.37]], [[167.42, 104.18], [159.0, 110.3]], [[95.76, 56.25], [92.61, 58.45]], [[117.48, 37.41], [116.23, 36.83], [114.42, 35.01], [114.8, 33.1], [116.81, 31.38]], [[121.4, 39.41], [121.5, 39.32]], [[72.8, 107.72], [72.32, 107.34], [71.75, 103.7], [70.41, 100.74], [70.12, 99.4]], [[72.8, 107.72], [72.8, 107.82]], [[55.49, 117.67], [55.58, 117.57]], [[55.49, 117.67], [52.52, 118.34], [51.37, 118.15], [50.03, 118.44]], [[71.75, 75.0], [71.85, 74.91]], [[71.75, 75.0], [71.65, 75.77], [70.12, 78.06], [69.07, 80.36], [67.44, 86.67], [67.25, 88.87]], [[14.73, 130.87], [14.64, 130.78]], [[14.73, 130.87], [14.83, 130.78]], [[20.09, 142.35], [17.41, 143.21]], [[71.18, 116.43], [71.27, 116.33]], [[71.18, 116.43], [71.27, 116.52]], [[87.63, 126.85], [87.25, 125.71]], [[87.63, 126.85], [87.63, 126.95]], [[87.63, 126.85], [87.73, 126.95]], [[87.73, 126.95], [87.63, 126.95]], [[87.73, 126.95], [89.93, 126.95]], [[63.91, 46.21], [64.77, 45.73], [65.15, 44.77], [65.91, 44.01], [66.01, 42.48]], [[72.8, 108.01], [72.8, 107.82]], [[72.8, 108.01], [72.71, 108.1]], [[72.8, 108.01], [72.8, 108.1]], [[72.8, 108.01], [72.9, 108.1]], [[56.25, 136.13], [56.35, 136.04]], [[72.9, 108.1], [72.8, 108.1]], [[63.71, 135.56], [63.62, 135.56]], [[71.85, 135.37], [71.85, 135.46]], [[71.85, 135.37], [71.94, 135.46]], [[92.03, 47.55], [91.94, 47.55]], [[66.01, 42.48], [65.91, 42.38]], [[21.72, 141.49], [21.72, 141.59]], [[21.72, 141.49], [21.81, 141.59]], [[43.62, 123.79], [43.62, 123.89]], [[43.62, 123.79], [43.72, 123.89]], [[69.36, 62.66], [69.26, 62.66]], [[65.91, 42.38], [62.76, 40.18], [61.61, 39.8], [59.89, 39.8], [58.64, 40.47], [56.35, 42.67], [55.3, 43.05], [51.85, 43.34]], [[93.56, 39.03], [94.81, 40.37], [97.68, 46.21]], [[152.49, 24.3], [149.62, 22.86], [148.67, 22.77], [135.27, 26.88], [133.26, 26.79], [128.77, 25.54]], [[67.25, 88.87], [67.25, 88.97]], [[67.25, 88.87], [67.35, 88.97]], [[122.36, 39.22], [122.45, 39.13]], [[122.36, 39.22], [121.5, 39.32]], [[45.92, 139.0], [47.45, 138.91], [49.84, 137.95], [50.13, 137.57]], [[97.68, 46.21], [97.77, 46.3]], [[12.34, 147.52], [16.93, 147.14], [17.6, 146.66]], [[44.01, 136.04], [44.01, 136.13]], [[71.85, 74.91], [72.52, 74.62], [75.77, 70.22]], [[79.88, 108.01], [78.35, 107.91], [77.87, 107.62], [75.96, 107.82]], [[128.29, 25.26], [125.23, 25.54]], [[56.44, 136.04], [56.35, 136.04]], [[56.44, 136.04], [58.36, 135.85]], [[58.74, 54.15], [60.27, 58.45], [60.75, 59.12], [61.32, 61.61], [61.7, 61.99]], [[121.4, 39.22], [121.5, 39.32]], [[128.48, 126.57], [136.9, 124.56]], [[102.17, 34.73], [102.08, 34.73]], [[111.55, 132.59], [111.45, 132.59]], [[111.55, 132.59], [125.42, 132.79], [126.66, 132.4]], [[87.15, 125.61], [85.05, 124.75]], [[87.15, 125.61], [87.25, 125.71]], [[71.94, 135.46], [71.85, 135.46]], [[126.76, 132.4], [126.66, 132.4]], [[21.81, 141.59], [21.72, 141.59]], [[43.72, 123.89], [43.62, 123.89]], [[67.35, 88.97], [67.25, 88.97]], [[72.8, 108.1], [72.71, 108.1]], [[68.59, 97.29], [67.44, 95.19], [67.16, 94.04], [66.97, 90.21], [67.25, 88.97]], [[93.66, 47.45], [92.13, 47.55]], [[70.7, 72.23], [71.75, 69.45]], [[76.05, 103.42], [76.15, 103.03]], [[91.17, 134.32], [92.32, 134.22]], [[100.35, 33.77], [102.08, 34.82]], [[138.14, 124.08], [136.9, 124.56]], [[51.09, 121.02], [50.8, 118.34]], [[104.66, 35.49], [102.17, 34.73]], [[83.8, 123.7], [83.13, 124.46]], [[120.16, 130.2], [120.16, 132.69]], [[74.72, 99.3], [75.58, 99.59]], [[71.75, 69.45], [70.7, 72.23]], [[91.46, 58.84], [92.61, 58.45]], [[92.32, 134.22], [91.17, 134.32]], [[75.96, 69.84], [75.77, 70.22]], [[68.98, 97.68], [68.59, 97.29]], [[63.04, 47.07], [63.91, 46.21]], [[16.55, 143.31], [17.41, 143.21]], [[80.07, 110.11], [79.4, 111.64]], [[131.25, 133.36], [131.83, 133.65]], [[52.23, 128.67], [50.13, 127.43]], [[131.83, 133.65], [131.25, 133.36]], [[118.72, 38.08], [117.48, 37.41]], [[117.67, 130.39], [120.16, 130.2]], [[59.7, 135.75], [58.36, 135.85]], [[46.49, 132.31], [45.63, 130.97]], [[92.61, 58.45], [91.46, 58.84]], [[117.48, 37.41], [118.72, 38.08]], [[20.09, 142.35], [21.72, 141.59]], [[17.41, 143.21], [16.55, 143.31]], [[63.91, 46.21], [63.04, 47.07]], [[128.77, 25.54], [128.29, 25.26]], [[75.77, 70.22], [75.96, 69.84]], [[75.96, 107.82], [74.24, 106.09]], [[128.29, 25.26], [128.77, 25.54]], [[58.36, 135.85], [59.7, 135.75]], [[136.9, 124.56], [138.14, 124.08]], [[76.15, 103.03], [76.05, 103.42]], [[75.58, 99.59], [74.72, 99.3]], [[68.59, 97.29], [68.98, 97.68]], [[-40.0, 129.2], [30.0, 125.0]]], STIGAR = [[[179.57,89.64],[177.27,92.32],[174.59,94.33]],[[166.27,100.83],[170.76,97.68]],[[186.36,83.9],[183.11,86.1],[180.52,88.49]],[[188.56,82.37],[190.28,81.13],[191.33,79.21],[192.58,75.48],[193.15,71.37]],[[189.23,37.6],[190.19,37.79],[193.25,39.7],[199.27,40.18],[203.77,41.71],[206.07,42.95]],[[207.41,44.39],[210.66,46.4],[213.62,47.64]],[[155.55,112.31],[154.41,109.92],[154.41,108.1],[155.84,106.0],[157.95,104.66]],[[206.16,63.24],[210.56,61.04],[212.95,56.83],[216.88,53.09],[217.07,52.43],[216.69,51.28],[214.2,48.22]],[[183.2,63.43],[188.56,64.38],[190.76,65.34],[191.81,66.39]],[[161.77,47.45],[162.82,49.84],[164.26,51.28],[168.95,53.86],[171.43,55.96],[174.97,57.88],[179.47,61.61],[183.11,63.43]],[[198.32,68.4],[198.13,68.98],[196.4,70.41],[193.25,71.27]],[[164.74,100.64],[170.19,97.1]],[[163.4,101.22],[158.04,104.56]]], FALT = [[58.0, 130.0, 15.0, 5.8, -4, "c"], [170.0, 106.2, 15.0, 5.2, -32, "c"], [64.0, 139.8, 23.0, 2.0, -2, "c"], [57.5, 61.5, 3.4, 10.5, 8, "c"], [61.0, 34.5, 9.5, 6.2, 0, "t"], [130.0, 32.2, 7.0, 2.4, 0, "c"], [160.0, 127.2, 7.0, 2.6, -12, "t"], [86.0, 41.0, 4.5, 3.0, 0, "c"], [130.0, 136.8, 27.0, 1.8, -3, "c"], [149.0, 23.2, 30.0, 2.4, -9, "c"], [90.0, 35.5, 13.0, 4.0, -18, "c"], [60.0, 52.5, 4.0, 7.0, 10, "c"], [78.0, 92.5, 8.5, 11.8, 10, "c"], [136.0, 129.8, 20.0, 3.0, -6, "c"], [77.0, 52.5, 11.0, 8.5, 0, "c"], [129.0, 38.5, 12.0, 4.6, -8, "c"], [101.0, 42.0, 9.0, 6.0, -10, "c"], [150.5, 125.0, 3.0, 2.2, 0, "c"], [104.5, 129.5, 6.0, 1.8, -4, "c"], [69.0, 69.0, 2.2, 3.0, 0, "c"], [150.0, 101.0, 4.0, 3.0, -30, "c"]], SKOG = [[88.0, 47.0], [115.0, 47.0], [133.0, 36.0], [152.0, 30.0], [180.0, 25.0], [203.0, 42.0], [206.0, 65.0], [188.0, 88.0], [156.0, 98.0], [130.0, 115.0], [112.0, 121.0], [93.0, 116.0], [83.0, 96.0], [80.0, 76.0]];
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
    // slitage: avstånd till närmaste väg och stig, rastrerat en gång (billigare än att fråga varje hörn mot alla vägar)
    const slit = new Float32Array(GW * GH).fill(99);
    { const dS = (px, pz, a, b) => { const dx = b[0] - a[0], dz = b[1] - a[1]; const t = Math.max(0, Math.min(1, ((px - a[0]) * dx + (pz - a[1]) * dz) / (dx * dx + dz * dz + 1e-9))); return Math.hypot(px - a[0] - t * dx, pz - a[1] - t * dz); };
      const rast = (v, bredd, fakt) => { for (let n = 1; n < v.length; n++) { const a = v[n - 1], b = v[n]; const i1 = Math.max(0, Math.floor(Math.min(a[0], b[0]) - x0 - 3)), i2 = Math.min(GW - 1, Math.ceil(Math.max(a[0], b[0]) - x0 + 3)), j1 = Math.max(0, Math.floor(Math.min(a[1], b[1]) - z0 - 3)), j2 = Math.min(GH - 1, Math.ceil(Math.max(a[1], b[1]) - z0 + 3));
        for (let j = j1; j <= j2; j++) for (let i = i1; i <= i2; i++) { const e = (dS(x0 + i, z0 + j, a, b) - bredd) * fakt, k = j * GW + i; if (e < slit[k]) slit[k] = e; } } };
      VAGAR.forEach((v) => rast(v, 0.62, 1)); STIGAR.forEach((v) => rast(v, 0.26, 1.6)); }
    const g = new T.PlaneGeometry(nx, nz, nx, nz); g.rotateX(-Math.PI / 2);
    const pos = g.attributes.position, col = new Float32Array(pos.count * 3);
    const cSlit = new T.Color('#b5a873'), cVat = new T.Color('#cdb784'), cSten = new T.Color('#a8a293'), cGron = new T.Color('#93cb6c'), cMork = new T.Color('#6aa64d'), cSand = new T.Color('#ecdcae'), cBotten = new T.Color('#d4c08a'), tmp = new T.Color();
    for (let i = 0; i < pos.count; i++) {
      const x = pos.getX(i) + x0 + nx / 2, z = pos.getZ(i) + z0 + nz / 2;
      const h = H(x, z);
      pos.setX(i, x); pos.setZ(i, z); pos.setY(i, h);
      const sw = sandW[Math.round(z - z0) * GW + Math.round(x - x0)] || 0;
      if (h < 0) tmp.copy(cBotten);
      else if (sw > 0.25 && h < 2.5) tmp.copy(cSand);
      else if (H(x + 1.6, z) < 0 || H(x - 1.6, z) < 0 || H(x, z + 1.6) < 0 || H(x, z - 1.6) < 0) tmp.copy(cSten).lerp(cGron, (Math.sin(x * 3.1) * Math.cos(z * 2.7) + 1) * 0.12);
      else { tmp.copy(cGron).lerp(cMork, Math.min(1, kulle(x, z) / 12) * 0.7 + (Math.sin(x * 0.7) * Math.cos(z * 0.6) + 1) * 0.08); const e = slit[Math.round(z - z0) * GW + Math.round(x - x0)]; if (e < 1.6) tmp.lerp(cSlit, (1 - Math.max(0, e) / 1.6) * 0.5); }
      if (sw > 0.25 && h >= 0 && h < 0.95) tmp.lerp(cVat, Math.min(1, (0.95 - h) / 0.45) * 0.55);
      col[i * 3] = tmp.r; col[i * 3 + 1] = tmp.g; col[i * 3 + 2] = tmp.b;
    }
    g.setAttribute('color', new T.BufferAttribute(col, 3));
    const aMork = new Float32Array(pos.count).fill(1); g.setAttribute('aMork', new T.BufferAttribute(aMork, 1)); // mörkare under träd och vid husgrunder, räknas i doljNara
    g.computeVertexNormals();
    const mark = new T.Mesh(g, new T.MeshStandardMaterial({ vertexColors: true, roughness: 1 }));
    mark.receiveShadow = true; sc.add(mark);
    // vägar
    const vagGrupp = new T.Group(); sc.add(vagGrupp);
    const vagM = new T.MeshStandardMaterial({ color: '#6a7176', roughness: 0.9, polygonOffset: true, polygonOffsetFactor: -2, polygonOffsetUnits: -2 }), stigM = new T.MeshStandardMaterial({ color: '#c9b277', roughness: 1, polygonOffset: true, polygonOffsetFactor: -1, polygonOffsetUnits: -1 });
    const dSeg = (px, pz, a, b) => { const dx = b[0] - a[0], dz = b[1] - a[1]; const t = Math.max(0, Math.min(1, ((px - a[0]) * dx + (pz - a[1]) * dz) / (dx * dx + dz * dz + 1e-9))); return Math.hypot(px - a[0] - t * dx, pz - a[1] - t * dz); };
    const naraVag = (x, z, m) => VAGAR.some((v) => v.some((p, i) => i > 0 && dSeg(x, z, v[i - 1], p) < m)) || STIGAR.some((v) => v.some((p, i) => i > 0 && dSeg(x, z, v[i - 1], p) < m * 0.6));
    const ritaBand = (v, w, mat, lyft) => {
      const P = [], N = [];
      for (let i = 1; i < v.length; i++) { const a = v[i - 1], b = v[i]; const L = Math.hypot(b[0] - a[0], b[1] - a[1]); const n = Math.max(1, Math.ceil(L)); for (let k = (i === 1 ? 0 : 1); k <= n; k++) P.push([a[0] + (b[0] - a[0]) * k / n, a[1] + (b[1] - a[1]) * k / n]); }
      const vert = [];
      for (let i = 0; i < P.length; i++) {
        const a = P[Math.max(0, i - 1)], b = P[Math.min(P.length - 1, i + 1)];
        let dx = b[0] - a[0], dz = b[1] - a[1]; const l = Math.hypot(dx, dz) || 1; dx /= l; dz /= l;
        const x = P[i][0], z = P[i][1];
        const y1 = Math.max(H(x - dz * w, z + dx * w), 0.5) + lyft, y2 = Math.max(H(x + dz * w, z - dx * w), 0.5) + lyft;
        vert.push(x - dz * w, y1, z + dx * w, x + dz * w, y2, z - dx * w);
      }
      const idx = [];
      for (let i = 0; i < P.length - 1; i++) { const a = i * 2; idx.push(a, a + 2, a + 1, a + 1, a + 2, a + 3); }
      const vg = new T.BufferGeometry(); vg.setAttribute('position', new T.Float32BufferAttribute(vert, 3)); vg.setIndex(idx); vg.computeVertexNormals();
      const m = new T.Mesh(vg, mat); m.receiveShadow = true; vagGrupp.add(m);
    };
    VAGAR.forEach((v) => ritaBand(v, 0.62, vagM, 0.12));
    STIGAR.forEach((v) => ritaBand(v, 0.26, stigM, 0.1));
    // ---- grundkarta "höjddata": kartdatans höjder och vägar, kusten anpassad efter områdeskartan (byggs först när den behövs) ----
    const DG = null;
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
    // stenar och grästuvor (eget slumptal, så att träd och tält inte flyttar sig)
    { let fro = 912367; const slump = () => { fro |= 0; fro = (fro + 0x6D2B79F5) | 0; let q = Math.imul(fro ^ (fro >>> 15), 1 | fro); q = (q + Math.imul(q ^ (q >>> 7), 61 | q)) ^ q; return ((q ^ (q >>> 14)) >>> 0) / 4294967296; };
      const stenar = [], tuvor = [], maxSten = tryck ? 130 : 260, maxTuva = tryck ? 600 : 1400;
      for (let n = 0; n < 40000 && (stenar.length < maxSten || tuvor.length < maxTuva); n++) {
        const x = x0 + 2 + slump() * (nx - 4), z = z0 + 2 + slump() * (nz - 4), k = Math.round(z - z0) * GW + Math.round(x - x0), h = H(x, z), r1 = slump(), r2 = slump();
        if (h < 0.5 || !inne[k] || strandV(x, z) > 0.05 || upptaget(x, z)) continue;
        if (stenar.length < maxSten) { const kust = dIn[k] < 3.5, skog = inP(x, z, SKOG); if ((kust ? r1 < 0.5 : r1 < (skog ? 0.05 : 0.015)) && !naraVag(x, z, 1.4) && !iFalt(x, z, 0.5)) { stenar.push([x, z, kust ? 0.6 + r2 * 1.5 : 0.4 + r2 * 0.8, slump()]); continue; } }
        if (tuvor.length < maxTuva && h > 0.8 && dIn[k] > 1.5 && r1 < 0.55 && slit[k] > 0.5 && !iFalt(x, z, 0.3)) tuvor.push([x, z, 0.7 + r2 * 0.6, slump()]);
      }
      const stenGeo = new T.DodecahedronGeometry(1, 0); stenGeo.scale(1, 0.3, 0.72); stenGeo.translate(0, 0.08, 0);
      const stenIm = mkInst(stenGeo, new T.MeshStandardMaterial({ roughness: 0.95, flatShading: true }), stenar, ['#7a766d', '#858075', '#706d66', '#8c867a', '#7f7a72']); stenIm.castShadow = false;
      // tuva: fem smala strån i solfjäder, mörkare nertill
      const tv = [], tc = [];
      for (let b = 0; b < 5; b++) { const a = b / 5 * Math.PI * 2 + 0.3, lu = 0.12 + (b % 2) * 0.06, hh = 0.42 + (b % 3) * 0.12, cx = Math.cos(a), cz = Math.sin(a);
        tv.push(-cz * 0.05, 0, cx * 0.05, cz * 0.05, 0, -cx * 0.05, cx * lu, hh, cz * lu); tc.push(0.55, 0.62, 0.55, 0.55, 0.62, 0.55, 1, 1, 1); }
      const tuvGeo = new T.BufferGeometry(); tuvGeo.setAttribute('position', new T.Float32BufferAttribute(tv, 3)); tuvGeo.setAttribute('color', new T.Float32BufferAttribute(tc, 3)); tuvGeo.computeVertexNormals();
      const tuvMat = new T.MeshStandardMaterial({ roughness: 1, side: T.DoubleSide, vertexColors: true }); tuvMat.userData.snoP = 1;
      tuvMat.onBeforeCompile = (sh) => { Object.assign(sh.uniforms, { uTid: GTID, uSno: SNO, uHost: HOST, uVar: VAR });
        sh.vertexShader = 'uniform float uTid;\n' + sh.vertexShader.replace('#include <begin_vertex>', '#include <begin_vertex>\n#ifdef USE_INSTANCING\n vec2 ip = vec2(instanceMatrix[3][0], instanceMatrix[3][2]);\n#else\n vec2 ip = vec2(0.0);\n#endif\n float sv = sin(uTid * 1.7 + ip.x * 0.31 + ip.y * 0.23) * 0.5 + sin(uTid * 2.9 + ip.x * 0.7) * 0.25;\n transformed.x += sv * 0.14 * position.y; transformed.z += sv * 0.07 * position.y;');
        sh.fragmentShader = 'uniform float uSno;\nuniform float uHost;\nuniform float uVar;\n' + sh.fragmentShader.replace('#include <color_fragment>', '#include <color_fragment>\n diffuseColor.rgb = mix(diffuseColor.rgb, diffuseColor.rgb * vec3(1.3, 0.95, 0.55), uHost * 0.75);\n diffuseColor.rgb = mix(diffuseColor.rgb, diffuseColor.rgb * vec3(0.95, 1.1, 0.85), uVar * 0.5);\n diffuseColor.rgb = mix(diffuseColor.rgb, vec3(0.86, 0.9, 0.92), uSno * 0.7);'); };
      tuvMat.customProgramCacheKey = () => 'tuva';
      const tuvIm = mkInst(tuvGeo, tuvMat, tuvor, ['#6fa84e', '#7cb457', '#5f9a45', '#88bb5e']); tuvIm.castShadow = false;
      this._detaljer = { stenar: stenar.length, tuvor: tuvor.length };
    }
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
    // fönster som lyser när det är mörkt (tre varianter så att inte alla lyser lika starkt)
    const FONLJUS = ['#ffcf7a', '#ffdca0', '#ffc062'].map((c) => new T.MeshStandardMaterial({ color: '#3c4248', emissive: c, emissiveIntensity: 0, roughness: 0.4 }));
    const fonMat = (x, z, y) => FONLJUS[[0, 0, 1, 1, 2][Math.abs(Math.floor(x * 7.13 + z * 3.31 + (y || 0) * 5.7)) % 5]];
    const hus = (x, z, w, d, h, vagg, tak, rot) => {
      const gr = new T.Group();
      const b = new T.Mesh(new T.BoxGeometry(w, h, d), M(vagg)); b.position.y = h / 2; b.castShadow = true; b.receiveShadow = true; gr.add(b);
      const s = new T.Shape(); s.moveTo(-w / 2 - 0.2, 0); s.lineTo(w / 2 + 0.2, 0); s.lineTo(0, h * 0.6); s.lineTo(-w / 2 - 0.2, 0);
      const tg = new T.ExtrudeGeometry(s, { depth: d + 0.4, bevelEnabled: false }); tg.translate(0, 0, -(d + 0.4) / 2);
      const t = new T.Mesh(tg, M(tak)); t.position.y = h; t.castShadow = true; gr.add(t);
      [-1, 1].forEach((sz) => [-0.22, 0.22].forEach((fx) => { const f = new T.Mesh(new T.BoxGeometry(Math.min(0.45, w * 0.2), Math.min(0.4, h * 0.3), 0.04), fonMat(x + fx * w, z + sz, sz)); f.position.set(fx * w, h * 0.55, sz * (d / 2 + 0.02)); gr.add(f); }));
      gr.position.set(x, Math.max(H(x, z), 0.6), z); gr.rotation.y = rot || 0; sc.add(gr); return gr;
    };
    const lada = (x, z, w, d, h, c, rot) => { const b = new T.Mesh(new T.BoxGeometry(w, h, d), M(c)); b.position.set(x, Math.max(H(x, z), 0.6) + h / 2, z); b.rotation.y = rot || 0; b.castShadow = true; b.receiveShadow = true; sc.add(b); return b; };
    const basStart = N0();
    // stugraden 17–39 längs vägen
    const ang = -Math.atan2(-33, 39);
    for (let i = 0; i < 20; i++) { const t = i / 19; const x = 72.6 + t * 39, z = 81.6 - t * 33; hus(x, z, 2.6, 2.2, 1.7, '#3d4248', '#b8322a', ang); }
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
    samla('torn', 'Kärleksträdet', 178.4, 19.3, [], s0); // inåt land från klippkanten där tornet stod (177, 17)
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
    const MM = {}; const MT = (c) => MM[c] || (MM[c] = new T.MeshStandardMaterial({ color: c, roughness: 0.8, flatShading: true }));
    // modeller och färger för föremål som finns i flera utföranden
    const VARIANTER = {
      bil: { modeller: [['sedan', 'Sedan'], ['kombi', 'Kombi'], ['suv', 'SUV']], farger: [['vit', 'Vit', '#ececea'], ['silver', 'Silver', '#b9bec3'], ['rod', 'Röd', '#c8402e'], ['bla', 'Blå', '#2e6ea6'], ['svart', 'Svart', '#2b2e31'], ['gul', 'Gul', '#f0b44c'], ['gron', 'Grön', '#3f7f52']] },
      husbil: { modeller: [['alkov', 'Alkov'], ['integrerad', 'Integrerad'], ['van', 'Campervan']], farger: [['bla', 'Blå', '#2e6ea6'], ['rod', 'Röd', '#c0392b'], ['gra', 'Grå', '#6d7378'], ['gron', 'Grön', '#2f8a47'], ['beige', 'Beige', '#b8a27a']] },
      husvagn: { modeller: [['klassisk', 'Klassisk'], ['liten', 'Liten'], ['stor', 'Stor']], farger: [['vit', 'Vit', '#f6f6f2', '#9aa0a5'], ['creme', 'Creme', '#d9bf86', '#8a6a3a'], ['ljusbla', 'Ljusblå', '#8fb6d9', '#2e5f8f'], ['rod', 'Röd rand', '#f6f6f2', '#c0392b'], ['retro', 'Retro', '#c9a463', '#4f7a62']] },
      husvagnF: { modeller: [['klassisk', 'Klassisk'], ['liten', 'Liten'], ['stor', 'Stor']], farger: [['gra', 'Grått tält', '#8a8f94'], ['beige', 'Beige tält', '#c7b896'], ['bla', 'Blått tält', '#4f86c6'], ['gron', 'Grönt tält', '#6f9a6a'], ['orange', 'Orange tält', '#e98a3c']] },
      talt: { modeller: [['kupol', 'Kupoltält'], ['tunnel', 'Tunneltält'], ['a', 'A-tält'], ['stort', 'Familjetält']], farger: [['gron', 'Grön', '#cdea6a'], ['turkos', 'Turkos', '#7fb5a4'], ['orange', 'Orange', '#ffb347'], ['rod', 'Röd', '#e05a47'], ['bla', 'Blå', '#4f86c6'], ['gul', 'Gul', '#f2d14b']] }
    };
    // ===== Egna ritade modeller (efter Andreas objekt, men byggda från grunden) =====
    const RITAT = (() => {
      const MD = {}; const MDS = (c) => MD[c] || (MD[c] = new T.MeshStandardMaterial({ color: c, roughness: 0.8, flatShading: true, side: T.DoubleSide }));
      const C = { rod: '#b8432c', rodLjus: '#c8583f', vit: '#f4f3ef', tak: '#7f807c', takMork: '#3b3d40', takOr: '#f0995a', glas: '#3c4248', tra: '#d2b07a', traMork: '#8a6c47', betong: '#a3a7aa', svart: '#1f2124', dack: '#e2cb9c' };
      const mk = (g, geo, c, x, y, z, ry, ds) => { const m = new T.Mesh(geo, c.isMaterial ? c : ds ? MDS(c) : MT(c)); m.position.set(x || 0, y || 0, z || 0); if (ry) m.rotation.y = ry; m.castShadow = true; m.receiveShadow = true; g.add(m); return m; };
      const box = (g, w, h, d, c, x, y, z, ry) => mk(g, new T.BoxGeometry(w, h, d), c, x, y, z, ry);
      const cyl = (g, rt, rb, h, c, x, y, z, seg) => mk(g, new T.CylinderGeometry(rt, rb, h, seg || 8), c, x, y, z);
      // sadeltak: nock längs x, bredd d (tvärs nocken), längd L
      const sadel = (g, L, d, H, c, x, y, z, ry) => { const s = new T.Shape(); s.moveTo(-d / 2, 0); s.lineTo(d / 2, 0); s.lineTo(0, H); s.lineTo(-d / 2, 0); const tg = new T.ExtrudeGeometry(s, { depth: L, bevelEnabled: false }); tg.translate(0, 0, -L / 2); tg.rotateY(Math.PI / 2); const p = new T.Group(); p.position.set(x, y, z); p.rotation.y = ry || 0; mk(p, tg, c); g.add(p); return p; };
      // valmtak: rektangel w×d, nock längs x
      const valmGeo = (w, d, H) => { const r = Math.max(0, (w - d) / 2); const v = [-w / 2, 0, -d / 2, w / 2, 0, -d / 2, w / 2, 0, d / 2, -w / 2, 0, d / 2, -r, H, 0, r, H, 0];
        const ix = [0, 4, 1, 4, 5, 1, 1, 5, 2, 2, 5, 3, 5, 4, 3, 3, 4, 0]; let gg = new T.BufferGeometry(); gg.setAttribute('position', new T.Float32BufferAttribute(v, 3)); gg.setIndex(ix); gg = gg.toNonIndexed(); gg.computeVertexNormals(); return gg; };
      const valm = (g, w, d, H, c, x, y, z, ry) => mk(g, valmGeo(w, d, H), c, x, y, z, ry, true);
      // fönster med vit karm och spröjs, på en vägg med normal n ('z+','z-','x+','x-')
      const fonster = (g, n, a, y, b, w, h, karm) => { const k = karm || C.vit, t = 0.04, ax = n[0] === 'z'; const s = n[1] === '+' ? 1 : -1;
        const pos = (o) => ax ? [a, y, b + s * o] : [b + s * o, y, a];
        const p1 = pos(0.015), p2 = pos(0.035);
        box(g, ax ? w + 0.1 : t, h + 0.1, ax ? t : w + 0.1, k, ...p1); box(g, ax ? w : t, h, ax ? t : w, fonMat(a, b, y), ...p2);
        const p3 = pos(0.05); box(g, ax ? 0.035 : 0.02, h, ax ? 0.02 : 0.035, k, ...p3); };
      const dorr = (g, n, a, b, w, h, c) => { const ax = n[0] === 'z', s = n[1] === '+' ? 1 : -1; const p = ax ? [a, h / 2 + 0.12, b + s * 0.025] : [b + s * 0.025, h / 2 + 0.12, a];
        box(g, ax ? w + 0.1 : 0.04, h + 0.06, ax ? 0.04 : w + 0.1, C.vit, ...p); const p2 = ax ? [a, h / 2 + 0.12, b + s * 0.045] : [b + s * 0.045, h / 2 + 0.12, a]; box(g, ax ? w : 0.04, h, ax ? 0.04 : w, c || '#5d6a72', ...p2); };
      // en byggnadskropp: sockel, väggar, vita knutar, takfot och tak
      const kropp = (g, o) => { const { w, d, h } = o, x = o.x || 0, z = o.z || 0, y0 = o.y0 === undefined ? 0.12 : o.y0, ov = o.ov === undefined ? 0.22 : o.ov;
        const p = new T.Group(); p.position.set(x, 0, z); p.rotation.y = o.ry || 0; g.add(p);
        box(p, w + 0.12, 0.5, d + 0.12, o.sockel || C.betong, 0, y0 - 0.25, 0);
        box(p, w, h, d, o.vagg || C.rod, 0, y0 + h / 2, 0);
        [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([a, b]) => box(p, 0.09, h, 0.09, o.knut || C.vit, a * (w / 2 + 0.005), y0 + h / 2, b * (d / 2 + 0.005)));
        box(p, w + 0.04, 0.07, d + 0.04, o.knut || C.vit, 0, y0 + h - 0.035, 0);
        const th = o.takH || d * 0.32;
        if (o.valm) valm(p, w + ov * 2, d + ov * 2, th, o.tak || C.tak, 0, y0 + h, 0);
        else sadel(p, w + ov * 2, d + ov * 2, th, o.tak || C.tak, 0, y0 + h, 0);
        return p; };
      const dack = (g, w, d, x, z, y, rackSidor, c) => { const p = new T.Group(); p.position.set(x, 0, z); g.add(p); const yy = y || 0.18;
        box(p, w, 0.1, d, c || C.dack, 0, yy, 0); for (let i = -w / 2 + 0.25; i < w / 2; i += 0.3) box(p, 0.02, 0.01, d, '#c9b07f', i, yy + 0.055, 0);
        box(p, w, yy, d * 0.98, C.traMork, 0, yy / 2 - 0.05, 0).scale.set(0.98, 1, 1);
        (rackSidor || '').split('').forEach((s) => { const L = s === 'f' || s === 'b' ? w : d, n = Math.max(2, Math.round(L / 0.7));
          for (let i = 0; i <= n; i++) { const t = -L / 2 + L * i / n; const px = s === 'f' || s === 'b' ? t : (s === 'l' ? -w / 2 + 0.04 : w / 2 - 0.04), pz = s === 'f' ? d / 2 - 0.04 : s === 'b' ? -d / 2 + 0.04 : t; box(p, 0.06, 0.45, 0.06, C.tra, px, yy + 0.27, pz); }
          const rx = s === 'f' || s === 'b' ? 0 : (s === 'l' ? -w / 2 + 0.04 : w / 2 - 0.04), rz = s === 'f' ? d / 2 - 0.04 : s === 'b' ? -d / 2 + 0.04 : 0;
          [0.48, 0.28].forEach((hh) => box(p, s === 'f' || s === 'b' ? L : 0.05, 0.05, s === 'f' || s === 'b' ? 0.05 : L, C.tra, rx, yy + hh, rz)); });
        return p; };
      const stol = (g, x, z, ry) => { const p = new T.Group(); p.position.set(x, 0, z); p.rotation.y = ry || 0; g.add(p); box(p, 0.28, 0.04, 0.28, C.vit, 0, 0.42, 0); box(p, 0.28, 0.3, 0.04, C.vit, 0, 0.6, -0.13); [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([a, b]) => box(p, 0.03, 0.42, 0.03, C.vit, a * 0.12, 0.21, b * 0.12)); };
      const bord = (g, x, z) => { box(g, 0.6, 0.04, 0.6, C.vit, x, 0.62, z); cyl(g, 0.03, 0.03, 0.6, C.vit, x, 0.32, z, 6); };
      const hjul = (g, x, z, r) => { const w = mk(g, new T.CylinderGeometry(r, r, 0.16, 12), C.svart, x, r, z); w.rotation.x = Math.PI / 2; const nav = mk(g, new T.CylinderGeometry(r * 0.55, r * 0.55, 0.17, 10), '#b7bcc0', x, r, z); nav.rotation.x = Math.PI / 2; };
      const profil = (g, pts, bredd, c, z) => { const s = new T.Shape(); s.moveTo(pts[0][0], pts[0][1]); pts.slice(1).forEach((q) => s.lineTo(q[0], q[1])); const e = new T.ExtrudeGeometry(s, { depth: bredd, bevelEnabled: true, bevelThickness: 0.04, bevelSize: 0.04, bevelSegments: 1 }); e.translate(0, 0, -bredd / 2 + (z || 0)); return mk(g, e, c); };
      const R = {};
      const anim = (o, t, extra) => { o.userData.anim = Object.assign({ t, fas: Math.random() * 6.28 }, extra || {}); return o; };
      // rök: några puffar som stiger och tonas bort
      R.rok = (x, y, z, n, s, op) => { const p = new T.Group(); p.position.set(x, y, z); for (let i = 0; i < (n || 5); i++) { const m = new T.Mesh(new T.SphereGeometry(0.3 * (s || 1), 7, 5), new T.MeshStandardMaterial({ color: '#f2f2f2', transparent: true, opacity: 0, depthWrite: false, roughness: 1 })); p.add(m); } return anim(p, 'rok', op ? { s: s || 1, op } : { s: s || 1 }); };
      // ---------- byggnader ----------
      R.reception = () => { const g = new T.Group();
        kropp(g, { w: 3.6, d: 1.9, h: 1.05, tak: C.takOr, x: -0.45 });
        // veranda med tak på kortsidan
        dack(g, 1.1, 1.9, 1.85, 0, 0.18, 'fbr'); sadel(g, 1.25, 2.34, 0.6, C.takOr, 1.85, 1.17, 0);
        [[2.33, 0.88], [2.33, -0.88]].forEach(([x, z]) => box(g, 0.08, 0.98, 0.08, C.vit, x, 0.7, z));
        [-1.6, -0.75, 0.6].forEach((a) => fonster(g, 'z+', a, 0.72, 0.95, 0.5, 0.42));
        dorr(g, 'z+', -0.08, 0.95, 0.46, 0.78, '#4c5a63');
        box(g, 0.9, 0.22, 0.04, C.vit, -0.08, 1.04, 0.99); box(g, 0.7, 0.05, 0.045, '#b8432c', -0.08, 1.04, 1.0);
        [-1.2, 0.2].forEach((a) => fonster(g, 'z-', a, 0.72, -0.95, 0.5, 0.42));
        box(g, 0.7, 0.08, 0.5, C.dack, -0.08, 0.06, 1.2); return g; };
      R.kiosk = () => { const g = new T.Group();
        kropp(g, { w: 4.0, d: 2.0, h: 1.1, tak: C.takOr, x: -0.6, z: -1.2 });
        kropp(g, { w: 2.0, d: 2.6, h: 1.0, tak: C.takOr, x: 1.6, z: 0.7, ry: Math.PI / 2 });
        [-2.1, -1.5, -0.9, -0.3].forEach((a) => fonster(g, 'z+', a, 0.75, -0.2, 0.42, 0.42));
        // luckan med markis
        box(g, 0.9, 0.5, 0.04, '#3d4247', 1.6, 0.75, 2.0); box(g, 1.0, 0.04, 0.5, '#f4f3ef', 1.6, 1.08, 2.25).rotation.x = 0.35; box(g, 1.0, 0.06, 0.25, C.tra, 1.6, 0.52, 2.12);
        fonster(g, 'x+', 0.4, 0.75, 2.6, 0.5, 0.42); dorr(g, 'x-', 1.3, 0.6, 0.42, 0.78);
        dack(g, 2.6, 1.0, -0.8, 0.5, 0.14, 'f'); bord(g, -1.5, 0.5); bord(g, -0.3, 0.5); return g; };
      R.servicehus1 = () => { const g = new T.Group();
        kropp(g, { w: 7.0, d: 2.2, h: 1.1, tak: '#9c9c98', vagg: C.rod });
        box(g, 3.0, 1.1, 0.02, C.vit, 1.5, 0.67, 1.115);
        [-3.0, -2.3, -1.6, -0.9].forEach((a) => dorr(g, 'z+', a, 1.1, 0.4, 0.78, '#6c7a83'));
        [0.6, 1.4, 2.2, 3.0].forEach((a) => fonster(g, 'z+', a, 0.78, 1.1, 0.45, 0.36));
        [-2.5, -1, 0.5, 2].forEach((a) => fonster(g, 'z-', a, 0.8, -1.1, 0.4, 0.3));
        dack(g, 7.6, 0.9, 0, 1.6, 0.14, 'f'); return g; };
      R.servicehusC = () => { const g = new T.Group();
        const o = { h: 1.0, tak: C.takMork, vagg: C.rod, takH: 0.45 };
        kropp(g, Object.assign({ w: 6.2, d: 1.6, z: -2.6 }, o));
        kropp(g, Object.assign({ w: 4.4, d: 1.6, x: -2.3, z: 0.6, ry: Math.PI / 2 }, o));
        kropp(g, Object.assign({ w: 4.4, d: 1.6, x: 2.3, z: 0.6, ry: Math.PI / 2 }, o));
        [-1.6, -0.5, 0.6, 1.7].forEach((a, i) => i % 2 ? fonster(g, 'z+', a, 0.75, -1.8, 0.36, 0.34) : dorr(g, 'z+', a, -1.8, 0.38, 0.74, '#3d4247'));
        [-0.6, 0.6, 1.8].forEach((a, i) => { (i === 1 ? dorr(g, 'x+', a, -1.5, 0.38, 0.74, '#3d4247') : fonster(g, 'x+', a, 0.75, -1.5, 0.36, 0.34)); (i === 1 ? dorr(g, 'x-', a, 1.5, 0.38, 0.74, '#3d4247') : fonster(g, 'x-', a, 0.75, 1.5, 0.36, 0.34)); });
        return g; };
      R.bodilshus = () => { const g = new T.Group();
        kropp(g, { w: 3.4, d: 2.3, h: 1.15, tak: '#55585b', z: -0.6 });
        fonster(g, 'z+', -1.0, 0.8, 0.55, 0.5, 0.44); fonster(g, 'z+', 1.0, 0.8, 0.55, 0.5, 0.44); dorr(g, 'z+', 0, 0.55, 0.44, 0.82);
        fonster(g, 'x+', -0.6, 0.8, 1.7, 0.5, 0.44); fonster(g, 'x-', -0.6, 0.8, -1.7, 0.5, 0.44);
        dack(g, 4.2, 1.6, 0, 1.45, 0.2, 'flr'); bord(g, -1.0, 1.45); stol(g, -1.35, 1.45, Math.PI / 2); stol(g, -0.65, 1.45, -Math.PI / 2); stol(g, -1.0, 1.85, Math.PI);
        return g; };
      const stuga = (o) => { const g = new T.Group(); const { w, d } = o;
        kropp(g, { w, d, h: o.h, tak: o.tak || C.tak, vagg: o.vagg || C.rod, valm: o.valm });
        dorr(g, 'z+', o.dx || -w * 0.22, d / 2, 0.42, 0.78, o.dorrC);
        fonster(g, 'z+', w * 0.2, 0.7, d / 2, 0.5, 0.4); if (w > 2.6) fonster(g, 'z+', -w * 0.42, 0.7, d / 2, 0.36, 0.36);
        fonster(g, 'x+', 0, 0.7, w / 2, 0.42, 0.36); fonster(g, 'z-', 0, 0.7, -d / 2, 0.5, 0.36);
        if (o.farstu) { sadel(g, 0.9, 0.8, 0.28, o.tak || C.tak, o.dx || -w * 0.22, 1.1, d / 2 + 0.3, Math.PI / 2); box(g, 0.7, 0.1, 0.5, C.dack, o.dx || -w * 0.22, 0.08, d / 2 + 0.3); }
        if (o.altan) dack(g, w * 0.9, 0.9, 0, d / 2 + 0.47, 0.16, o.altan);
        return g; };
      R.fyrbadd = () => stuga({ w: 2.0, d: 1.6, h: 0.95, vagg: C.rodLjus, dorrC: '#9fcfe8', altan: 'l', dx: -0.45 });
      R.infartstuga = () => stuga({ w: 2.8, d: 2.0, h: 1.1, farstu: true });
      R.infartstuga2 = () => stuga({ w: 3.5, d: 2.4, h: 1.15, valm: true, farstu: true, dx: 0.6 });
      R.rovfaglarna = () => { const g = stuga({ w: 2.8, d: 2.3, h: 1.15, dx: -0.5 }); g.children[0].position.x = -0.4; g.children.slice(1).forEach((c) => { c.position.x -= 0.4; });
        dack(g, 1.4, 2.3, 1.6, 0, 0.18, 'fbr'); sadel(g, 1.5, 2.7, 0.5, C.tak, 1.6, 1.27, 0); [[2.25, 1.05], [2.25, -1.05]].forEach(([x, z]) => box(g, 0.08, 1.05, 0.08, C.vit, x, 0.75, z));
        bord(g, 1.6, 0); stol(g, 1.6, 0.45, Math.PI); stol(g, 1.6, -0.45, 0); return g; };
      // ---------- aktiviteter ----------
      R.minigolf = () => { const g = new T.Group(); const W = 10, D = 6;
        box(g, W, 0.16, D, '#eee3bf', 0, 0.02, 0);
        for (let i = 0; i <= 10; i++) { const x = -W / 2 + W * i / 10; box(g, 0.08, 0.5, 0.08, C.traMork, x, 0.3, -D / 2); box(g, 0.08, 0.5, 0.08, C.traMork, x, 0.3, D / 2); }
        for (let i = 0; i <= 6; i++) { const z = -D / 2 + D * i / 6; box(g, 0.08, 0.5, 0.08, C.traMork, -W / 2, 0.3, z); box(g, 0.08, 0.5, 0.08, C.traMork, W / 2, 0.3, z); }
        [[W, 0, -D / 2], [W, 0, D / 2]].forEach(([L, x, z]) => box(g, L, 0.05, 0.05, C.tra, x, 0.48, z)); [-W / 2, W / 2].forEach((x) => box(g, 0.05, 0.05, D, C.tra, x, 0.48, 0));
        const bana = (x, z, L, ry, kant) => { const p = new T.Group(); p.position.set(x, 0, z); p.rotation.y = ry; g.add(p); box(p, L, 0.06, 0.55, '#7fb23a', 0, 0.13, 0); box(p, L + 0.1, 0.12, 0.06, kant, 0, 0.16, 0.3); box(p, L + 0.1, 0.12, 0.06, kant, 0, 0.16, -0.3); box(p, 0.06, 0.12, 0.66, kant, L / 2 + 0.05, 0.16, 0); box(p, 0.06, 0.12, 0.66, kant, -L / 2 - 0.05, 0.16, 0);
          cyl(p, 0.07, 0.07, 0.02, C.svart, L / 2 - 0.3, 0.17, 0, 10); cyl(p, 0.012, 0.012, 0.4, C.vit, L / 2 - 0.3, 0.36, 0, 4); box(p, 0.14, 0.09, 0.01, '#d7472a', L / 2 - 0.23, 0.52, 0); return p; };
        bana(-3.0, -1.9, 3.2, 0, '#d7472a'); bana(-3.2, 0.2, 2.6, 0.5, '#f2c94c'); bana(-0.4, -1.2, 2.8, -0.9, '#d7472a'); bana(0.4, 1.5, 3.0, 0.2, '#f2c94c');
        bana(3.1, -1.8, 2.6, 0.3, '#d7472a'); bana(3.3, 0.6, 2.4, 1.3, '#f2c94c'); bana(-2.6, 2.1, 2.2, -0.2, '#d7472a');
        // väderkvarn
        const vk = new T.Group(); vk.position.set(1.2, 0, -0.3); g.add(vk); cyl(vk, 0.35, 0.5, 1.2, '#7a5536', 0, 0.7, 0, 8); mk(vk, new T.ConeGeometry(0.42, 0.45, 8), '#2e2a26', 0, 1.52, 0);
        { const nav = new T.Group(); nav.position.set(0, 1.15, 0.5); vk.add(nav); [0, 1, 2, 3].forEach((i) => { const b = box(nav, 0.12, 0.9, 0.02, '#e9e1c8', 0, 0, 0); b.geometry.translate(0, 0.45, 0); b.rotation.z = i * Math.PI / 2; }); anim(nav, 'snurra'); }
        // litet hus som hinder och en bro
        kropp(g, { w: 0.9, d: 0.7, h: 0.55, vagg: '#ece3a7', tak: '#c0392b', x: -1.0, z: 0.9, takH: 0.3, ov: 0.08 });
        const bro = new T.Mesh(new T.TorusGeometry(0.45, 0.07, 6, 12, Math.PI), MT('#d7472a')); bro.position.set(2.2, 0.15, 1.6); g.add(bro);
        [[0.2, 2.4], [-4.2, -0.6], [4.4, 2.3]].forEach(([x, z]) => mk(g, new T.DodecahedronGeometry(0.28, 0), '#a3a3a3', x, 0.25, z));
        // kassa
        kropp(g, { w: 1.2, d: 0.9, h: 0.8, vagg: '#c6c6c6', tak: '#2b2b2b', x: 4.1, z: -2.3, takH: 0.25, ov: 0.1 }); fonster(g, 'z+', 4.1, 0.6, -1.85, 0.5, 0.3);
        return g; };
      R.lekplats = () => { const g = new T.Group();
        box(g, 5.0, 0.1, 4.0, '#d9834a', 0, 0.05, 0);
        const torn = (x, z, h, takC) => { const p = new T.Group(); p.position.set(x, 0, z); g.add(p);
          [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([a, b]) => cyl(p, 0.06, 0.06, h + 0.9, '#5fc9d1', a * 0.5, (h + 0.9) / 2, b * 0.5, 6));
          box(p, 1.15, 0.1, 1.15, '#ff7a1a', 0, h, 0); [[0, 0.55, 1.0, 0.05], [0, -0.55, 1.0, 0.05]].forEach(([xx, zz, w, d]) => box(p, w, 0.4, d, '#ffc600', xx, h + 0.25, zz));
          box(p, 0.05, 0.4, 1.0, '#ffc600', -0.55, h + 0.25, 0);
          mk(p, new T.ConeGeometry(0.85, 0.7, 4), takC, 0, h + 1.25, 0, Math.PI / 4); return p; };
        torn(-1.3, -0.6, 1.2, '#ffc600'); torn(1.3, 0.2, 1.5, '#ff7a1a');
        // bro mellan tornen
        const bro = new T.Group(); bro.position.set(0, 1.35, -0.2); bro.rotation.y = -Math.atan2(0.8, 2.6) ; g.add(bro); box(bro, 1.6, 0.06, 0.6, C.tra, 0, 0, 0); [0.3, -0.3].forEach((z) => box(bro, 1.6, 0.05, 0.04, '#5fc9d1', 0, 0.4, z)); for (let i = -0.7; i <= 0.7; i += 0.35) [0.3, -0.3].forEach((z) => cyl(bro, 0.02, 0.02, 0.4, '#5fc9d1', i, 0.2, z, 4));
        // rak rutschkana
        const rk = new T.Group(); rk.position.set(-1.3, 0, 0.75); g.add(rk); const rb = box(rk, 0.55, 0.06, 1.8, '#ffc600', 0, 0.62, 0.35); rb.rotation.x = 0.62; [0.29, -0.29].forEach((x) => { const s = box(rk, 0.05, 0.16, 1.8, '#ffb000', x, 0.7, 0.35); s.rotation.x = 0.62; });
        // spiralrutschkana
        class Spir extends T.Curve { getPoint(t, o) { o = o || new T.Vector3(); const a = t * Math.PI * 1.6; return o.set(Math.cos(a) * 0.7, 1.5 - t * 1.35, Math.sin(a) * 0.7); } }
        const sp = mk(g, new T.TubeGeometry(new Spir(), 40, 0.22, 6, false), '#ff7a1a', 2.0, 0, 1.3, 0, true); sp.scale.set(1, 1, 1);
        // klätterväggar och sandlåda
        const kv = box(g, 1.0, 1.1, 0.08, '#46b365', 1.3, 0.85, -0.55); kv.rotation.x = -0.35; for (let i = 0; i < 6; i++) mk(g, new T.SphereGeometry(0.05, 5, 4), ['#ff7a1a', '#ffc600', '#d7472a'][i % 3], 1.0 + (i % 3) * 0.3, 0.5 + Math.floor(i / 3) * 0.45, -0.66 - Math.floor(i / 3) * 0.16);
        box(g, 1.3, 0.2, 1.3, C.tra, -1.6, 0.1, -1.4); box(g, 1.1, 0.21, 1.1, '#efdca8', -1.6, 0.11, -1.4);
        return g; };
      R.lekplats2 = () => { const g = new T.Group();
        box(g, 3.3, 0.12, 3.3, '#b9bdbf', 0, 0.06, 0); box(g, 3.0, 0.16, 3.0, '#a9adb0', 0, 0.08, 0); box(g, 2.8, 0.2, 2.8, '#f1e6c0', 0, 0.1, 0);
        const lt = '#d8b98c', p = [[-0.9, -0.5], [0, -0.5], [-0.9, 0.4], [0, 0.4], [0.9, -0.5], [0.9, 0.4]];
        p.forEach(([x, z]) => box(g, 0.12, 1.6, 0.12, lt, x, 0.9, z));
        box(g, 0.98, 0.08, 0.98, C.tra, -0.45, 0.9, -0.05); [-0.5, 0.4].forEach((z) => box(g, 1.9, 0.1, 0.1, lt, 0, 1.68, z));
        box(g, 0.9, 0.35, 0.04, '#b92610', -0.45, 1.15, -0.5); box(g, 0.04, 0.35, 0.9, '#b92610', -0.9, 1.15, -0.05);
        const rk = box(g, 0.45, 0.05, 1.5, '#b8bec2', -0.45, 0.6, 0.95); rk.rotation.x = 0.55; [0.24, -0.24].forEach((x) => { const s = box(g, 0.04, 0.12, 1.5, '#b92610', -0.45 + x, 0.66, 0.95); s.rotation.x = 0.55; });
        // ringar och gunga mellan de högra stolparna
        [-0.25, 0.15].forEach((z, i) => { const pv = new T.Group(); pv.position.set(0.9, 1.65, z); g.add(pv); cyl(pv, 0.01, 0.01, 0.6, '#555', 0, -0.3, 0, 4); const rr = new T.Mesh(new T.TorusGeometry(0.08, 0.02, 5, 10), MT('#ff7a1a')); rr.position.set(0, -0.65, 0); pv.add(rr); anim(pv, 'gung', { amp: 0.15, fas: i * 2 }); });
        { const pv = new T.Group(); pv.position.set(0.45, 1.66, -0.05); g.add(pv); box(pv, 0.3, 0.05, 0.14, C.svart, 0, -1.1, 0); [-0.12, 0.12].forEach((x) => cyl(pv, 0.008, 0.008, 1.1, '#555', x, -0.55, 0, 4)); anim(pv, 'gung'); }
        box(g, 0.9, 0.08, 0.04, lt, 0.45, 1.68, -0.05);
        return g; };
      R.dansbana = () => { const g = new T.Group(); const r = 2.6;
        mk(g, new T.CylinderGeometry(r, r, 0.28, 8), '#ead39f', 0, 0.12, 0, Math.PI / 8); mk(g, new T.CylinderGeometry(r - 0.15, r - 0.15, 0.01, 8), '#e2c68c', 0, 0.265, 0, Math.PI / 8);
        for (let i = 0; i < 8; i++) { const a = i * Math.PI / 4 + Math.PI / 8 + Math.PI / 8, x = Math.cos(a) * (r - 0.1) * 0.924, z = Math.sin(a) * (r - 0.1) * 0.924; box(g, 0.1, 0.6, 0.1, C.traMork, Math.cos(a) * (r - 0.12), 0.55, Math.sin(a) * (r - 0.12));
          if (i === 6) continue; const a2 = a + Math.PI / 4, mx = (Math.cos(a) + Math.cos(a2)) / 2 * (r - 0.12), mz = (Math.sin(a) + Math.sin(a2)) / 2 * (r - 0.12), L = 2 * (r - 0.12) * Math.sin(Math.PI / 8);
          [0.8, 0.55].forEach((y) => { const b = box(g, L, 0.06, 0.06, C.traMork, mx, y, mz); b.rotation.y = -(a + Math.PI / 8) + Math.PI / 2; }); }
        return g; };
      R.bubbelpool = () => { const g = new T.Group(); const W = 4.0, Dd = 3.6, pw = 2.4, pd = 1.8;
        box(g, W, 0.3, (Dd - pd) / 2, C.dack, 0, 0.15, -(pd / 2 + (Dd - pd) / 4)); box(g, W, 0.3, (Dd - pd) / 2, C.dack, 0, 0.15, pd / 2 + (Dd - pd) / 4);
        box(g, (W - pw) / 2, 0.3, pd, C.dack, -(pw / 2 + (W - pw) / 4), 0.15, 0); box(g, (W - pw) / 2, 0.3, pd, C.dack, pw / 2 + (W - pw) / 4, 0.15, 0);
        box(g, pw, 0.1, pd, '#f4f4f4', 0, 0.02, 0); const v = box(g, pw - 0.1, 0.02, pd - 0.1, '#62d3e0', 0, 0.22, 0); v.material = new T.MeshStandardMaterial({ color: '#62d3e0', roughness: 0.15, metalness: 0.1 });
        [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([a, b]) => box(g, 0.3, 0.06, 0.3, '#f4f4f4', a * (pw / 2 - 0.15), 0.27, b * (pd / 2 - 0.15)));
        for (let i = 0; i <= 5; i++) { const x = -W / 2 + 0.05 + (W - 0.1) * i / 5; box(g, 0.07, 0.6, 0.07, C.tra, x, 0.6, -Dd / 2 + 0.05); }
        box(g, W, 0.05, 0.05, C.tra, 0, 0.88, -Dd / 2 + 0.05); for (let i = 0; i <= 4; i++) box(g, 0.07, 0.6, 0.07, C.tra, -W / 2 + 0.05, 0.6, -Dd / 2 + 0.05 + (Dd - 0.1) * i / 4); box(g, 0.05, 0.05, Dd, C.tra, -W / 2 + 0.05, 0.88, 0);
        box(g, 0.8, 0.12, 0.35, C.dack, 1.2, 0.06, Dd / 2 + 0.17);
        const bu = new T.Group(); bu.position.y = 0.24; g.add(bu); for (let i = 0; i < 14; i++) { const b = mk(bu, new T.SphereGeometry(0.05 + (i % 3) * 0.02, 6, 4), '#ffffff', (Math.random() - 0.5) * (pw - 0.5), 0, (Math.random() - 0.5) * (pd - 0.5)); b.castShadow = false; } anim(bu, 'bubbla');
        return g; };
      R.troll = () => { const g = new T.Group();
        mk(g, new T.DodecahedronGeometry(1.6, 0), '#9aa3a8', 0.3, 0.3, 0.2).scale.set(1.5, 0.4, 1.2);
        const figur = (x, z, s, troja, ry) => { const p = new T.Group(); p.position.set(x, 0.55, z); p.scale.setScalar(s); p.rotation.y = ry; g.add(p);
          [-0.35, 0.35].forEach((a) => { cyl(p, 0.28, 0.32, 0.9, '#5d4632', a, 0.45, 0, 8); mk(p, new T.SphereGeometry(0.34, 8, 6), '#e7caaf', a, 0.05, 0.18).scale.set(1, 0.5, 1.5); });
          mk(p, new T.SphereGeometry(1.0, 10, 8), troja, 0, 1.65, 0).scale.set(1, 1.05, 0.9);
          [-1, 1].forEach((a) => { const arm = cyl(p, 0.2, 0.26, 1.1, troja, a * 0.95, 1.5, 0.1, 7); arm.rotation.z = a * 0.5; mk(p, new T.SphereGeometry(0.22, 7, 5), '#e7caaf', a * 1.2, 1.0, 0.15); });
          mk(p, new T.SphereGeometry(0.75, 10, 8), '#e9d6bd', 0, 3.05, 0.05);
          const nasa = mk(p, new T.SphereGeometry(0.28, 8, 6), '#e3c4a6', 0, 2.95, 0.85); nasa.scale.set(1, 1, 1.9);
          [-1, 1].forEach((a) => { mk(p, new T.SphereGeometry(0.2, 7, 5), '#e3c4a6', a * 0.75, 3.05, 0).scale.set(0.6, 1.2, 0.6); mk(p, new T.SphereGeometry(0.08, 6, 4), C.svart, a * 0.25, 3.25, 0.66); });
          for (let i = 0; i < 9; i++) { const a = i * Math.PI * 2 / 9, h = mk(p, new T.ConeGeometry(0.16, 0.7, 5), '#7a4a2a', Math.cos(a) * 0.4, 3.65, Math.sin(a) * 0.4); h.rotation.set(Math.sin(a) * 0.9, 0, -Math.cos(a) * 0.9); }
          return p; };
        anim(figur(-0.4, -0.2, 1.25, '#7fa69c', 0.4), 'andas', { s: 1.25 }); anim(figur(1.5, 1.0, 0.65, '#d9a7a0', -0.3), 'andas', { s: 0.65 }); return g; };
      R.gunga = () => { const g = new T.Group(); const c = '#d9473a';
        [-1.1, 1.1].forEach((x) => { cyl(g, 0.07, 0.07, 2.4, c, x, 1.1, -0.45).rotation.x = 0.38; cyl(g, 0.07, 0.07, 2.4, c, x, 1.1, 0.45).rotation.x = -0.38; });
        cyl(g, 0.06, 0.06, 2.4, c, 0, 2.2, 0).rotation.z = Math.PI / 2;
        [-0.45, 0.45].forEach((x, i) => { const pv = new T.Group(); pv.position.set(x, 2.2, 0); g.add(pv); [-0.2, 0.2].forEach((dx) => cyl(pv, 0.015, 0.015, 1.6, '#444444', dx, -0.8, 0, 4)); box(pv, 0.5, 0.06, 0.25, '#f0b44c', 0, -1.6, 0); anim(pv, 'gung', { fas: i * 1.9 }); });
        return g; };
      R.fotboll = () => { const g = new T.Group();
        box(g, 13, 0.14, 8.4, '#e8dcb5', 0, 0.05, 0); box(g, 12, 0.12, 7.5, '#6fb556', 0, 0.1, 0);
        for (let i = -5; i <= 5; i += 2) box(g, 1.0, 0.005, 7.5, '#64a84d', i, 0.165, 0);
        const L = (w, d, x, z) => box(g, w, 0.02, d, '#ffffff', x, 0.17, z);
        L(11.4, 0.1, 0, -3.45); L(11.4, 0.1, 0, 3.45); L(0.1, 7, -5.65, 0); L(0.1, 7, 5.65, 0); L(0.1, 7, 0, 0);
        [-1, 1].forEach((s) => { L(0.1, 3.2, s * 4.4, 0); L(1.25, 0.1, s * 5.0, 1.6); L(1.25, 0.1, s * 5.0, -1.6); });
        const ring = new T.Mesh(new T.TorusGeometry(1.1, 0.05, 4, 28), MT('#ffffff')); ring.rotation.x = Math.PI / 2; ring.position.y = 0.17; g.add(ring);
        [-1, 1].forEach((s) => { const x = s * 5.75; [-0.95, 0.95].forEach((z) => cyl(g, 0.06, 0.06, 1.1, '#ffffff', x, 0.7, z, 6)); const rb = cyl(g, 0.06, 0.06, 2.0, '#ffffff', x, 1.25, 0, 6); rb.rotation.x = Math.PI / 2;
          const nat = box(g, 0.6, 1.0, 1.9, '#e9eef1', x + s * 0.32, 0.7, 0); nat.material = new T.MeshStandardMaterial({ color: '#ffffff', transparent: true, opacity: 0.35 }); });
        const korg = new T.Group(); korg.position.set(7.0, 0, -3.0); g.add(korg); cyl(korg, 0.08, 0.08, 3.0, '#40464d', 0, 1.5, 0, 6); box(korg, 0.07, 0.85, 1.2, '#ffffff', -0.15, 2.85, 0); const kr = new T.Mesh(new T.TorusGeometry(0.24, 0.035, 4, 12), MT('#e8463a')); kr.rotation.x = Math.PI / 2; kr.position.set(-0.43, 2.55, 0); korg.add(kr);
        mk(g, new T.IcosahedronGeometry(0.14, 1), '#ffffff', 1.2, 0.3, 0.6);
        return g; };
      // kärleksträdet: järnstång av kedjor med två klot av ringar, fullt med hänglås (efter foto från platsen)
      R.karlekstrad = () => { const g = new T.Group(), JARN = new T.MeshStandardMaterial({ color: '#2b2622', roughness: 0.55, metalness: 0.5 });
        const hall = mk(g, new T.DodecahedronGeometry(1, 0), '#8c877d', 0, -0.05, 0); hall.scale.set(1.5, 0.2, 1.15); hall.position.y = -0.08; hall.material.flatShading = true; // granithällen
        box(g, 0.42, 0.04, 0.34, JARN, 0, 0.17, 0);
        [[0.045, 0], [-0.03, 0.04], [-0.03, -0.04]].forEach(([x, z]) => mk(g, new T.CylinderGeometry(0.035, 0.035, 3.0, 5), JARN, x, 1.68, z)); // tre kedjor bredvid varandra
        const lasP = []; // var låsen hänger: [x, y, z]
        const ring = (r, x, y, z, rx, ry, n) => { const t = new T.Mesh(new T.TorusGeometry(r, 0.016, 3, 26), JARN); t.position.set(x, y, z); t.rotation.set(rx, ry, 0); t.castShadow = true; g.add(t); t.updateMatrix();
          for (let i = 0; i < n; i++) { const a = i / n * Math.PI * 2 + (rx + ry) * 0.7, v = new T.Vector3(Math.cos(a) * r, Math.sin(a) * r, 0).applyMatrix4(t.matrix); lasP.push([v.x, v.y - 0.045, v.z]); } };
        const klot = (y, r) => { [0, Math.PI / 3, Math.PI * 2 / 3].forEach((ry) => ring(r, 0, y, 0, 0, ry, 16)); ring(r, 0, y, 0, Math.PI / 2, 0, 36); ring(r * 0.72, 0, y + r * 0.69, 0, Math.PI / 2, 0, 12); ring(r * 0.72, 0, y - r * 0.69, 0, Math.PI / 2, 0, 12); };
        klot(1.45, 0.55); klot(2.5, 0.52);
        ring(0.18, 0, 3.2, 0, 0, 0, 6);
        for (let i = 0; i < 70; i++) { const y = 0.3 + (i / 70) * 2.9, a = i * 2.4; lasP.push([Math.cos(a) * 0.08, y, Math.sin(a) * 0.08]); } // lås längs kedjorna
        for (let i = 0; i < 26; i++) { const a = i * 2.4, y = 3.28 + (i % 6) * 0.05; lasP.push([Math.cos(a) * 0.09, y, Math.sin(a) * 0.09]); } // klungan i toppen
        box(g, 0.34, 0.2, 0.02, '#1c1f24', 0, 1.42, 0.07); // skylten
        const lasGeo = new T.BoxGeometry(0.06, 0.07, 0.025); lasGeo.translate(0, -0.02, 0);
        const im = new T.InstancedMesh(lasGeo, new T.MeshStandardMaterial({ roughness: 0.45, metalness: 0.25 }), lasP.length), o = new T.Object3D(), FARG = ['#d4ad52', '#e3c26a', '#bf9440', '#a89a74', '#c9ccd0', '#d4ad52', '#e3c26a', '#e66a98', '#cf4a3c', '#4a7fc6', '#cfa64c', '#b3b8bd'], fc = new T.Color();
        lasP.forEach(([x, y, z], i) => { o.position.set(x, y, z); o.rotation.set(0, Math.atan2(x, z) + Math.sin(i * 7.1) * 0.5, Math.sin(i * 3.3) * 0.25); o.updateMatrix(); im.setMatrixAt(i, o.matrix); im.setColorAt(i, fc.set(FARG[(i * 7) % FARG.length])); });
        im.castShadow = true; g.add(im);
        return g; };
      R.utsiktstorn = () => { const g = new T.Group(); const H = 8.5, tr = '#8a6c47';
        [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([a, b]) => { const ben = box(g, 0.22, H + 0.4, 0.22, tr, a * 1.05, H / 2, b * 1.05); ben.rotation.z = -a * 0.06; ben.rotation.x = b * 0.06; });
        for (let y = 1.6; y < H; y += 2.2) { const k = 1.05 - y * 0.012 - 0.0; [[0, 1], [0, -1]].forEach(([, b]) => box(g, 2.2, 0.1, 0.1, tr, 0, y, b * k)); [1, -1].forEach((a) => box(g, 0.1, 0.1, 2.2, tr, a * k, y, 0)); }
        // trappa i sicksack
        for (let i = 0; i < 4; i++) { const tp = box(g, 0.5, 0.06, 2.4, C.tra, (i % 2 ? 0.45 : -0.45), 1.1 + i * 2.0, 0); tp.rotation.x = (i % 2 ? -1 : 1) * 0.72; }
        box(g, 2.6, 0.18, 2.6, C.tra, 0, H, 0);
        [[0, 1.25, 2.6, 0.06], [0, -1.25, 2.6, 0.06]].forEach(([x, z, w, d]) => { box(g, w, 0.06, d, tr, x, H + 0.9, z); box(g, w, 0.06, d, tr, x, H + 0.5, z); }); [1.25, -1.25].forEach((x) => { box(g, 0.06, 0.06, 2.6, tr, x, H + 0.9, 0); box(g, 0.06, 0.06, 2.6, tr, x, H + 0.5, 0); });
        [[-1, -1], [1, -1], [-1, 1], [1, 1]].forEach(([a, b]) => box(g, 0.12, 1.8, 0.12, tr, a * 1.22, H + 0.9, b * 1.22));
        mk(g, new T.ConeGeometry(2.1, 1.0, 4), '#55585b', 0, H + 2.3, 0, Math.PI / 4);
        return g; };
      R.bastuflotte = () => { const g = new T.Group(); const fl = new T.Group(); g.add(fl);
        box(fl, 7, 0.25, 4, C.dack, 0, 0.12, 0); for (let i = -3.2; i <= 3.2; i += 0.4) box(fl, 0.03, 0.01, 4, '#c9b07f', i, 0.255, 0);
        [[-3.2, -1.7], [3.2, -1.7], [-3.2, 1.7], [3.2, 1.7], [0, -1.7], [0, 1.7]].forEach(([x, z]) => cyl(fl, 0.25, 0.25, 0.5, '#5b6064', x, -0.15, z, 10));
        kropp(fl, { w: 3.0, d: 2.6, h: 1.8, vagg: '#9b6a3e', tak: C.takMork, knut: '#6b4b2e', x: -1.6, y0: 0.25, takH: 0.6, sockel: '#9b6a3e' });
        fonster(fl, 'x+', 0.5, 1.3, -0.1, 0.4, 0.3, '#6b4b2e'); dorr(fl, 'x+', -0.6, -0.1, 0.5, 1.1, '#6b4b2e');
        cyl(fl, 0.13, 0.13, 1.0, '#2b2b2b', -2.4, 3.05, 0.6, 6); fl.add(R.rok(-2.4, 3.6, 0.6, 5, 1.3));
        const tn = cyl(fl, 0.85, 0.85, 0.8, '#6b4b2e', 2.0, 0.65, 0.4, 16); cyl(fl, 0.78, 0.78, 0.02, '#62d3e0', 2.0, 1.07, 0.4, 16); fl.add(R.rok(2.0, 1.15, 0.4, 4, 0.55, 0.28)); // vattnet ovanför locket (låg i samma höjd och flimrade), och lite ånga
        // badstege
        [-0.25, 0.25].forEach((dz) => { const b = box(fl, 0.05, 1.3, 0.05, '#c7ccd0', 3.55, -0.1, dz); b.rotation.z = 0.25; }); [0, 0.35, 0.7].forEach((y) => box(fl, 0.05, 0.04, 0.5, '#c7ccd0', 3.55 + 0.08 - y * 0.25, -0.5 + y, 0));
        [1.0, 1.8].forEach((x) => box(fl, 0.5, 0.35, 0.5, '#6b4b2e', x, 0.45, -1.4));
        anim(fl, 'guppa'); return g; };
      R.kajakstall = () => { const g = new T.Group(); const tr = '#8a6c47';
        [-1.2, 1.2].forEach((x) => { box(g, 0.12, 1.5, 0.12, tr, x, 0.75, -0.4); box(g, 0.12, 1.5, 0.12, tr, x, 0.75, 0.4); [0.45, 0.95, 1.45].forEach((y) => box(g, 0.1, 0.08, 1.0, tr, x, y, 0)); });
        const kajak = (y, c) => { const m = mk(g, new T.SphereGeometry(1, 10, 6), c, 0, y + 0.13, 0); m.scale.set(1.6, 0.14, 0.24); const s = mk(g, new T.CylinderGeometry(0.16, 0.16, 0.05, 10), '#2b2e31', 0.2, y + 0.26, 0); };
        kajak(0.5, '#e8463a'); kajak(1.0, '#f0b44c'); kajak(1.5, '#2e6ea6');
        [['#f4f3ef', -0.5], ['#62c3d0', 0.5]].forEach(([c, z]) => { const b = box(g, 0.08, 2.4, 0.55, c, 1.8, 1.15, z); b.rotation.z = -0.12; });
        box(g, 0.9, 0.7, 0.06, '#f4f3ef', -2.0, 1.1, 0.6); cyl(g, 0.04, 0.04, 1.0, tr, -2.0, 0.5, 0.6, 5); box(g, 0.7, 0.12, 0.07, '#0277c4', -2.0, 1.25, 0.6);
        return g; };
      R.skargardsbat = () => { const g = new T.Group(); const b = new T.Group(); g.add(b);
        const plan = (L, B, nos) => { const s = new T.Shape(); s.moveTo(-L / 2, -B / 2 * 0.8); s.quadraticCurveTo(-L / 2 - 0.3, 0, -L / 2, B / 2 * 0.8); s.lineTo(L / 2 - nos, B / 2); s.quadraticCurveTo(L / 2 - nos * 0.3, B / 2 * 0.7, L / 2, 0); s.quadraticCurveTo(L / 2 - nos * 0.3, -B / 2 * 0.7, L / 2 - nos, -B / 2); s.lineTo(-L / 2, -B / 2 * 0.8); return s; };
        const lager = (L, B, nos, h, y, c) => { const e = new T.ExtrudeGeometry(plan(L, B, nos), { depth: h, bevelEnabled: false }); e.rotateX(-Math.PI / 2); return mk(b, e, c, 0, y, 0); };
        lager(11, 3.4, 2.6, 1.0, -0.6, '#f4f5f6'); lager(11.06, 3.46, 2.6, 0.32, 0.25, '#0b4f8a'); lager(10.6, 3.2, 2.4, 0.08, 0.57, '#d9c39a');
        // salong med fönster
        box(b, 7.0, 1.2, 2.7, '#f6f7f8', -0.6, 1.2, 0); box(b, 6.6, 0.42, 2.74, '#2c4f6b', -0.6, 1.35, 0);
        for (let i = 0; i < 9; i++) [1.375, -1.375].forEach((z) => box(b, 0.08, 0.44, 0.02, '#f6f7f8', -3.7 + i * 0.78, 1.35, z));
        box(b, 7.6, 0.1, 3.0, '#e9edf0', -0.7, 1.85, 0);
        [1.48, -1.48].forEach((z) => { box(b, 6.8, 0.06, 0.05, '#ffffff', -1.0, 2.25, z); for (let i = 0; i < 12; i++) box(b, 0.04, 0.4, 0.04, '#ffffff', -4.3 + i * 0.58, 2.05, z); });
        box(b, 0.05, 0.06, 2.96, '#ffffff', -4.4, 2.25, 0);
        // styrhytt
        box(b, 1.6, 0.9, 2.0, '#f6f7f8', 2.0, 2.35, 0); box(b, 1.64, 0.32, 2.04, '#2c4f6b', 2.0, 2.5, 0); box(b, 1.9, 0.1, 2.3, '#0b4f8a', 2.0, 2.85, 0);
        // skorsten som ryker
        cyl(b, 0.32, 0.36, 1.1, '#1f2124', 0.5, 2.4, 0, 12); cyl(b, 0.335, 0.335, 0.22, '#f4f5f6', 0.5, 2.55, 0, 12); cyl(b, 0.34, 0.34, 0.1, '#0b4f8a', 0.5, 2.55, 0, 12);
        b.add(R.rok(0.5, 3.05, 0, 6, 1.5));
        // mast med flagga i aktern och livbojar
        cyl(b, 0.04, 0.05, 2.0, '#f4f5f6', -4.9, 1.6, 0, 6); const fl = new T.Group(); fl.position.set(-4.9, 2.35, 0); b.add(fl); box(fl, 0.9, 0.55, 0.02, '#2a6ebb', -0.45, 0, 0); box(fl, 0.9, 0.11, 0.03, '#f2c230', -0.45, 0, 0); box(fl, 0.11, 0.55, 0.034, '#f2c230', -0.6, 0, 0); anim(fl, 'vaj');
        [-2.4, 0.6].forEach((x) => [1.39, -1.39].forEach((z) => { const lb = new T.Mesh(new T.TorusGeometry(0.2, 0.06, 6, 12), MT('#ff6a1a')); lb.position.set(x, 0.95, z * 1.005); b.add(lb); }));
        // passagerare på soldäcket
        for (let i = 0; i < 7; i++) { const x = -3.9 + i * 0.85, z = (i % 2 ? 0.7 : -0.6); cyl(b, 0.13, 0.15, 0.42, ['#e8463a', '#2e6ea6', '#f0b44c', '#ffffff', '#40464d', '#46b365'][i % 6], x, 2.12, z, 6); mk(b, new T.SphereGeometry(0.11, 6, 4), '#e7caaf', x, 2.42, z); }
        anim(b, 'guppa'); return g; };
      R.beachlounge = () => { const g = new T.Group(); const W = 8.5, D = 6.5;
        // sandyta med rundade hörn
        { const s = new T.Shape(), rr0 = 1.2; s.moveTo(-W / 2 + rr0, -D / 2); s.lineTo(W / 2 - rr0, -D / 2); s.quadraticCurveTo(W / 2, -D / 2, W / 2, -D / 2 + rr0); s.lineTo(W / 2, D / 2 - rr0); s.quadraticCurveTo(W / 2, D / 2, W / 2 - rr0, D / 2); s.lineTo(-W / 2 + rr0, D / 2); s.quadraticCurveTo(-W / 2, D / 2, -W / 2, D / 2 - rr0); s.lineTo(-W / 2, -D / 2 + rr0); s.quadraticCurveTo(-W / 2, -D / 2, -W / 2 + rr0, -D / 2);
          const e = new T.ExtrudeGeometry(s, { depth: 0.5, bevelEnabled: false }); e.rotateX(-Math.PI / 2); mk(g, e, '#c9ad7d', 0, -0.36, 0); }
        // silvrig husvagn (airstream) med lucka mot loungen
        const hv = new T.Group(); hv.position.set(-1.8, 0, -1.9); g.add(hv);
        const silver = new T.MeshStandardMaterial({ color: '#dfe3e6', metalness: 0.55, roughness: 0.22, flatShading: false });
        const kr = new T.Mesh(new T.CapsuleGeometry(0.62, 1.9, 8, 16), silver); kr.rotation.z = Math.PI / 2; kr.scale.set(1, 1, 0.8); kr.position.y = 0.95; kr.castShadow = true; hv.add(kr);
        box(hv, 2.6, 0.04, 1.04, '#b9bec2', 0, 0.62, 0); cyl(hv, 0.07, 0.07, 0.25, '#c8cdd1', 0.6, 1.62, 0, 8);
        box(hv, 1.5, 0.5, 0.06, '#2b2f33', 0.0, 1.0, 0.49); box(hv, 1.6, 0.04, 0.4, '#c8cdd1', 0.0, 1.32, 0.66).rotation.x = -0.5; box(hv, 1.5, 0.05, 0.2, '#c8cdd1', 0, 0.74, 0.56);
        for (let i = 0; i < 4; i++) mk(hv, new T.CylinderGeometry(0.035, 0.035, 0.12, 6), ['#e8463a', '#f0b44c', '#ffffff', '#2e6ea6'][i], -0.45 + i * 0.3, 0.86, 0.52);
        hjul(hv, -0.2, 0.5, 0.2); hjul(hv, -0.2, -0.5, 0.2);
        // trädäck med disk och menyskyltar
        box(hv, 2.8, 0.12, 0.9, C.tra, 0, 0.1, 0.95); box(hv, 2.6, 0.55, 0.12, '#d2a96a', 0, 0.42, 0.66);
        [-0.9, -0.3, 0.3, 0.9].forEach((x) => { box(hv, 0.42, 0.34, 0.02, '#f4f3ef', x, 0.45, 0.73); box(hv, 0.46, 0.38, 0.015, '#d4302a', x, 0.45, 0.725); });
        // kylboxar
        [[-3.6, -1.2], [-3.6, -0.4]].forEach(([x, z]) => { box(g, 0.75, 0.55, 0.6, '#d4302a', x, 0.3, z); box(g, 0.77, 0.08, 0.62, '#f4f3ef', x, 0.45, z); });
        // solsegel mellan stolpar
        { const s = new T.Shape(); s.moveTo(0, 0); s.lineTo(4.2, 0.9); s.lineTo(1.0, 3.2); s.lineTo(0, 0); const sg = mk(g, new T.ShapeGeometry(s), '#ece6d6', -3.2, 2.6, -0.6, 0, true); sg.rotation.x = -Math.PI / 2 + 0.15; sg.rotation.z = -0.25;
          [[-3.2, -0.6, 2.7], [1.0, -1.6, 3.1], [-2.6, 2.5, 2.5]].forEach(([x, z, h]) => cyl(g, 0.05, 0.06, h, '#8a6c47', x, h / 2, z, 6)); }
        // picknickbord i mörkt trä
        const bord2 = (x, z, ry) => { const p = new T.Group(); p.position.set(x, 0, z); p.rotation.y = ry; g.add(p); const m = '#5d4d40';
          box(p, 1.7, 0.07, 0.6, m, 0, 0.62, 0); [-0.48, 0.48].forEach((dz) => box(p, 1.7, 0.06, 0.24, m, 0, 0.36, dz));
          [-0.65, 0.65].forEach((dx) => { [-1, 1].forEach((s) => { const b2 = box(p, 0.07, 0.75, 0.07, m, dx, 0.32, s * 0.28); b2.rotation.x = s * 0.45; }); box(p, 0.07, 0.06, 1.2, m, dx, 0.33, 0); }); };
        bord2(-0.6, 0.4, 0.05); bord2(0.4, 1.7, -0.08);
        // lastpallssoffor med kuddar
        const pall = (p, w, d, y) => { box(p, w, 0.05, d, '#d8b678', 0, y + 0.13, 0); box(p, w, 0.05, d, '#d8b678', 0, y + 0.01, 0); [-1, 0, 1].forEach((k) => box(p, 0.1, 0.09, d, '#c9a466', k * (w / 2 - 0.05), y + 0.07, 0)); };
        const soffa = (x, z, ry, w, kudde) => { const p = new T.Group(); p.position.set(x, 0, z); p.rotation.y = ry; g.add(p);
          pall(p, w, 0.8, 0); pall(p, w, 0.8, 0.15); box(p, w, 0.5, 0.12, '#d8b678', 0, 0.55, -0.36);
          box(p, w - 0.05, 0.14, 0.7, kudde, 0, 0.38, 0.03); for (let i = 0; i < Math.round(w / 0.55); i++) { const k = box(p, 0.5, 0.36, 0.12, i % 2 ? '#e8eef5' : kudde, -w / 2 + 0.3 + i * 0.55, 0.62, -0.25); k.rotation.x = -0.15; } return p; };
        soffa(1.8, -1.6, 0.25, 1.6, '#f1f3f4'); soffa(3.1, -0.6, -0.9, 1.6, '#cfe0ee'); soffa(3.0, 1.9, -2.1, 1.2, '#f1f3f4');
        { const p = new T.Group(); p.position.set(2.5, 0, 0.4); g.add(p); pall(p, 0.9, 0.7, 0); pall(p, 0.9, 0.7, 0.15); }
        // förvaringslåda
        box(g, 0.9, 0.8, 0.7, '#9aa6b2', 3.7, 0.4, 2.6); box(g, 0.95, 0.06, 0.75, '#7d8994', 3.7, 0.82, 2.6);
        // repstaket runt om, öppning mot vägen
        const stolp = []; for (let i = 0; i <= 12; i++) { const t = i / 12, a = t * Math.PI * 2; if (t > 0.70 && t < 0.80) continue; stolp.push([Math.cos(a) * (W / 2 - 0.15) * 1.0, Math.sin(a) * (D / 2 - 0.15)]); }
        stolp.forEach(([x, z]) => cyl(g, 0.05, 0.06, 0.95, '#8a6c47', x, 0.45, z, 6));
        for (let i = 1; i < stolp.length; i++) { const [ax, az] = stolp[i - 1], [bx, bz] = stolp[i]; if (Math.hypot(bx - ax, bz - az) > 3) continue;
          const c3 = new T.QuadraticBezierCurve3(new T.Vector3(ax, 0.82, az), new T.Vector3((ax + bx) / 2, 0.55, (az + bz) / 2), new T.Vector3(bx, 0.82, bz)); mk(g, new T.TubeGeometry(c3, 8, 0.035, 5, false), '#d9c08a'); }
        return g; };
      // ---------- tält ----------
      const talt = (c, w, d, h) => { const g = new T.Group();
        const dm = mk(g, new T.SphereGeometry(1, 12, 5, 0, Math.PI * 2, 0, Math.PI / 2), c, 0, 0.02, 0, 0, true); dm.scale.set(w / 2, h, d / 2);
        const dz = d / 2 * (1 - 0.57), dy = h * 0.82, L = Math.hypot(dz, dy), o = new T.Shape(); o.moveTo(-0.34, 0); o.lineTo(0.34, 0); o.lineTo(0, L * 0.85); o.lineTo(-0.34, 0);
        const og = mk(g, new T.ShapeGeometry(o), '#202326', 0, 0.03, d / 2 * 1.07, 0, true); og.rotation.x = -Math.atan2(dz, dy);
        const ad = Math.atan2(d, w), rd = 1 / Math.sqrt(Math.pow(Math.cos(ad) / (w / 2), 2) + Math.pow(Math.sin(ad) / (d / 2), 2));
        [ad, -ad].forEach((a) => { const t = new T.Mesh(new T.TorusGeometry(1, 0.025, 4, 18, Math.PI), MT('#202326')); t.scale.set(rd * 1.01, h * 1.01, 1); t.rotation.y = a; g.add(t); });
        box(g, w * 1.02, 0.04, d * 1.02, '#2b2e31', 0, 0.02, 0).scale.set(1, 1, 1);
        return g; };
      const vRes = (typ, u) => { const V = VARIANTER[typ], n = V.farger.length; const m = V.modeller.some((q) => q[0] === (u && u.m)) ? u.m : V.modeller[0][0]; let f = u && u.f; if (!V.farger.some((q) => q[0] === f)) f = V.farger[(((u && u.v) || 0) % n + n) % n][0]; return { m, f: V.farger.find((q) => q[0] === f) }; };
      R.talt = (u) => { const { m, f } = vRes('talt', u), c = f[2];
        if (m === 'kupol') return talt(c, 2.2, 2.0, 1.3);
        if (m === 'stort') { const g = talt(c, 3.0, 2.6, 1.55); const fo = mk(g, new T.SphereGeometry(1, 10, 4, 0, Math.PI, 0, Math.PI / 2), c, 0, 0.02, 1.25, Math.PI / 2, true); fo.scale.set(0.9, 1.0, 0.7); fo.rotation.y = -Math.PI / 2; return g; }
        const g = new T.Group();
        if (m === 'tunnel') { const L = 2.4, r0 = 0.62; const sh = new T.Shape(); sh.absarc(0, 0, r0, 0, Math.PI, false); sh.lineTo(r0, 0); const e = new T.ExtrudeGeometry(sh, { depth: L, bevelEnabled: false, curveSegments: 10 }); e.translate(0, 0, -L / 2); e.rotateY(Math.PI / 2); mk(g, e, c, 0, 0.02, 0, 0, true);
          [-L / 2 + 0.05, 0, L / 2 - 0.05].forEach((x) => { const bg = new T.Mesh(new T.TorusGeometry(r0 + 0.01, 0.022, 4, 14, Math.PI), MT('#202326')); bg.position.set(x, 0.02, 0); bg.rotation.y = Math.PI / 2; g.add(bg); });
          const lu = mk(g, new T.CircleGeometry(r0 * 0.7, 12, 0, Math.PI), '#202326', L / 2 + 0.012, 0.03, 0, Math.PI / 2, true); box(g, L, 0.03, r0 * 2.05, '#2b2e31', 0, 0.015, 0); return g; }
        // a-tält
        const s = new T.Shape(); s.moveTo(-0.7, 0); s.lineTo(0.7, 0); s.lineTo(0, 1.05); s.lineTo(-0.7, 0); const e = new T.ExtrudeGeometry(s, { depth: 2.0, bevelEnabled: false }); e.translate(0, 0, -1.0); e.rotateY(Math.PI / 2); mk(g, e, c, 0, 0.02, 0, 0, true);
        const o2 = new T.Shape(); o2.moveTo(-0.32, 0); o2.lineTo(0.32, 0); o2.lineTo(0, 0.75); o2.lineTo(-0.32, 0); const og = mk(g, new T.ShapeGeometry(o2), '#202326', 1.011, 0.03, 0, Math.PI / 2, true);
        cyl(g, 0.018, 0.018, 1.2, '#202326', 1.03, 0.6, 0, 4); cyl(g, 0.018, 0.018, 1.2, '#202326', -1.03, 0.6, 0, 4); box(g, 2.1, 0.03, 1.5, '#2b2e31', 0, 0.015, 0); return g; };
      R.talt1 = () => R.talt({ m: 'kupol', f: 'gron' }); R.talt2 = () => R.talt({ m: 'kupol', f: 'turkos' }); R.talt3 = () => R.talt({ m: 'kupol', f: 'orange' });
      // ---------- fordon ----------
      R.bil = (u) => { const g = new T.Group(); const { m, f } = vRes('bil', u), c = f[2];
        const P = { sedan: [[-0.95, 0.18], [0.95, 0.18], [0.98, 0.42], [0.55, 0.5], [0.25, 0.8], [-0.45, 0.82], [-0.75, 0.52], [-0.98, 0.48]], kombi: [[-0.98, 0.18], [0.98, 0.18], [1.0, 0.42], [0.58, 0.5], [0.3, 0.82], [-0.92, 0.84], [-0.98, 0.52]], suv: [[-1.0, 0.24], [1.0, 0.24], [1.03, 0.56], [0.68, 0.64], [0.42, 1.02], [-0.94, 1.04], [-1.0, 0.62]] }[m];
        const B = m === 'suv' ? 0.86 : 0.78, hr = m === 'suv' ? 0.22 : 0.18, wy = m === 'suv' ? 0.84 : 0.66; profil(g, P, B, c);
        const fram = m === 'suv' ? 0.56 : 0.41; box(g, 0.02, 0.24, B - 0.12, C.glas, fram, wy, 0).rotation.z = 0.75; if (m === 'sedan') box(g, 0.02, 0.22, B - 0.12, C.glas, -0.6, wy, 0).rotation.z = -0.8; else box(g, 0.02, 0.22, B - 0.12, C.glas, -0.96, wy, 0);
        [B / 2 + 0.04, -B / 2 - 0.04].forEach((z) => { box(g, 0.5, 0.2, 0.02, C.glas, 0.0, wy, z); box(g, m === 'sedan' ? 0.3 : 0.5, 0.18, 0.02, C.glas, m === 'sedan' ? -0.42 : -0.55, wy, z); });
        if (m === 'suv') box(g, 1.1, 0.04, B - 0.2, '#2b2e31', -0.25, 1.08, 0);
        [B / 2, -B / 2].forEach((z) => { box(g, 0.04, 0.06, 0.12, '#f7f3d8', 0.99, (P[2][1] + P[1][1]) / 2, z * 0.7); box(g, 0.04, 0.06, 0.14, '#d4302a', -1.0, (P[0][1] + P[P.length - 1][1]) / 2 + 0.1, z * 0.75); });
        [[-0.6, B / 2 + 0.02], [0.6, B / 2 + 0.02], [-0.6, -B / 2 - 0.02], [0.6, -B / 2 - 0.02]].forEach(([x, z]) => hjul(g, x, z, hr)); return g; };
      R.husbil = (u) => { const g = new T.Group(); const { m, f } = vRes('husbil', u), c = f[2];
        if (m === 'van') { profil(g, [[-1.2, 0.26], [1.15, 0.26], [1.22, 0.58], [1.08, 1.12], [0.85, 1.3], [-1.15, 1.32], [-1.2, 1.2]], 1.15, c); box(g, 2.25, 0.08, 1.24, '#f4f3ef', -0.1, 0.78, 0); box(g, 2.0, 0.12, 1.1, '#f4f3ef', -0.2, 1.4, 0);
          box(g, 0.02, 0.3, 0.95, C.glas, 1.15, 0.95, 0).rotation.z = 0.35; [0.62, -0.62].forEach((z) => { box(g, 0.3, 0.26, 0.02, C.glas, 0.75, 1.0, z); box(g, 0.5, 0.26, 0.02, C.glas, 0.1, 1.0, z); box(g, 0.5, 0.26, 0.02, C.glas, -0.6, 1.0, z); });
          [[-0.75, 0.55], [0.75, 0.55], [-0.75, -0.55], [0.75, -0.55]].forEach(([x, z]) => hjul(g, x, z, 0.22)); return g; }
        if (m === 'integrerad') profil(g, [[-1.5, 0.3], [1.5, 0.3], [1.56, 0.62], [1.3, 1.2], [1.0, 1.52], [-1.45, 1.54], [-1.5, 1.4]], 1.3, '#f2f2ef');
        else profil(g, [[-1.5, 0.3], [1.45, 0.3], [1.5, 0.62], [1.2, 0.75], [1.0, 1.05], [0.95, 1.5], [0.7, 1.55], [-1.45, 1.55], [-1.5, 1.4]], 1.3, '#f2f2ef');
        box(g, 3.0, 0.1, 1.42, '#8f969b', -0.02, 0.62, 0); box(g, 2.4, 0.07, 1.42, c, -0.3, 1.2, 0); box(g, 3.02, 0.05, 1.42, c, -0.02, 0.72, 0);
        if (m === 'integrerad') box(g, 0.02, 0.45, 1.15, C.glas, 1.43, 0.98, 0).rotation.z = 0.68; else box(g, 0.02, 0.3, 1.1, C.glas, 1.13, 0.9, 0).rotation.z = 0.9;
        [0.71, -0.71].forEach((z) => { box(g, 0.35, 0.25, 0.02, C.glas, 0.95, 0.88, z); box(g, 0.55, 0.3, 0.02, C.glas, -0.2, 1.0, z); box(g, 0.35, 0.3, 0.02, C.glas, -1.0, 1.0, z); });
        dorr(g, 'z+', 0.4, 0.69, 0.34, 0.8, '#e5e7e8'); [0.45, -0.45].forEach((z) => box(g, 0.04, 0.12, 0.12, '#d4302a', -1.53, 0.6, z));
        [[-0.95, 0.6], [0.9, 0.6], [-0.95, -0.6], [0.9, -0.6]].forEach(([x, z]) => hjul(g, x, z, 0.25)); return g; };
      R.husvagn = (u) => { const g = new T.Group(); const { m, f } = vRes('husvagn', u), kr = f[2], rand = f[3];
        const P = { klassisk: [[-1.25, 0.32], [1.15, 0.32], [1.3, 0.55], [1.3, 0.95], [1.1, 1.35], [-1.15, 1.35], [-1.25, 1.2]], liten: [[-0.9, 0.32], [0.85, 0.32], [0.98, 0.55], [0.98, 0.9], [0.72, 1.22], [-0.72, 1.24], [-0.9, 1.02]], stor: [[-1.65, 0.32], [1.5, 0.32], [1.68, 0.55], [1.68, 1.0], [1.45, 1.45], [-1.55, 1.45], [-1.65, 1.3]] }[m];
        const L0 = P[0][0], L1 = P[3][0], B = m === 'stor' ? 1.25 : m === 'liten' ? 1.05 : 1.15; profil(g, P, B, kr);
        box(g, L1 - L0 - 0.15, 0.08, B + 0.1, rand, (L0 + L1) / 2, 0.62, 0); box(g, L1 - L0 - 0.35, 0.05, B + 0.1, '#c0c6cb', (L0 + L1) / 2 - 0.05, P[4][1] - 0.27, 0);
        box(g, 0.02, 0.28, B - 0.35, C.glas, L1 - 0.08, P[3][1] + 0.15, 0).rotation.z = 0.6;
        [B / 2 + 0.05, -B / 2 - 0.05].forEach((z) => { box(g, m === 'liten' ? 0.4 : 0.6, 0.28, 0.02, C.glas, L0 * 0.4, 0.95, z); box(g, 0.3, 0.25, 0.02, C.glas, L1 * 0.55, 0.95, z); if (m === 'stor') box(g, 0.45, 0.28, 0.02, C.glas, L0 * 0.8, 0.95, z); });
        dorr(g, 'z+', 0.15, B / 2 + 0.03, 0.32, 0.78, '#e5e7e8');
        const dr = mk(g, new T.CylinderGeometry(0.035, 0.035, 0.9, 5), '#40464d', L1 + 0.35, 0.36, 0); dr.rotation.z = Math.PI / 2; box(g, 0.08, 0.3, 0.08, '#40464d', L1 + 0.75, 0.2, 0);
        (m === 'stor' ? [-0.35, 0.15] : [-0.1]).forEach((x) => { hjul(g, x, B / 2 + 0.06, 0.24); hjul(g, x, -B / 2 - 0.06, 0.24); }); return g; };
      R.husvagnF = (u) => { const { m, f } = vRes('husvagnF', u); const g = R.husvagn({ m, f: 'vit' }); const tc = f[2], L = m === 'stor' ? 2.6 : m === 'liten' ? 1.6 : 2.0, B = m === 'stor' ? 1.25 : m === 'liten' ? 1.05 : 1.15;
        box(g, L, 1.1, 1.25, tc, -0.1, 0.6, B / 2 + 0.65); box(g, L + 0.04, 0.08, 1.29, '#ffffff', -0.1, 1.17, B / 2 + 0.65); box(g, 0.6, 0.8, 0.02, '#3f4448', 0.15, 0.48, B / 2 + 1.28); box(g, 0.5, 0.35, 0.02, C.glas, -0.6, 0.75, B / 2 + 1.28); return g; };
      // ---------- vatten och övrigt ----------
      R.kanot = (u) => { const g = new T.Group(); const c = ['#c8402e', '#2f7d5b', '#f0b44c', '#a7adb2'][(u.v || 0) % 4]; const L = 1.9, B = 0.44, Dj = 0.24, N = 16, M = 8;
        const v = [], ix = [];
        for (let i = 0; i <= N; i++) { const t = i / N, x = (t - 0.5) * L, f = Math.pow(Math.max(0, 1 - Math.pow(2 * t - 1, 2)), 0.7), lyft = Math.pow(2 * t - 1, 6) * 0.1;
          for (let j = 0; j <= M; j++) { const a = Math.PI * j / M; v.push(x, Dj - Math.sin(a) * Dj * Math.max(0.15, f) + lyft, Math.cos(a) * B / 2 * f); } }
        for (let i = 0; i < N; i++) for (let j = 0; j < M; j++) { const a = i * (M + 1) + j, b = a + M + 1; ix.push(a, b, a + 1, a + 1, b, b + 1); }
        const hg = new T.BufferGeometry(); hg.setAttribute('position', new T.Float32BufferAttribute(v, 3)); hg.setIndex(ix); hg.computeVertexNormals();
        mk(g, hg, c, 0, 0.02, 0, 0, true);
        [-1, 1].forEach((s) => { const pts = []; for (let i = 0; i <= N; i++) { const t = i / N, f = Math.pow(Math.max(0, 1 - Math.pow(2 * t - 1, 2)), 0.7); pts.push(new T.Vector3((t - 0.5) * L, Dj + 0.02 + Math.pow(2 * t - 1, 6) * 0.1, s * B / 2 * f)); } mk(g, new T.TubeGeometry(new T.CatmullRomCurve3(pts), 24, 0.018, 4, false), '#7a5536'); });
        [-0.45, 0, 0.45].forEach((x) => box(g, 0.08, 0.025, B * 0.92 * Math.pow(1 - Math.pow(2 * x / L, 2), 0.7), C.tra, x, Dj, 0));
        anim(g, 'guppa');
        const pd = new T.Group(); pd.position.set(0.1, Dj + 0.05, 0); pd.rotation.y = 0.5; g.add(pd); cyl(pd, 0.015, 0.015, 1.1, '#c9a46a', 0, 0, 0, 5).rotation.z = Math.PI / 2; box(pd, 0.25, 0.015, 0.1, '#c9a46a', 0.6, 0, 0);
        return g; };
      R.parasoll = () => { const g = new T.Group(); const r = 0.85, h = 0.32, y = 1.75;
        cyl(g, 0.03, 0.03, y, C.vit, 0, y / 2, 0, 6); cyl(g, 0.22, 0.25, 0.08, C.vit, 0, 0.04, 0, 10);
        for (let i = 0; i < 8; i++) { const c = i % 2 ? C.vit : '#ff8a1e'; mk(g, new T.ConeGeometry(r, h, 1, 1, true, i * Math.PI / 4, Math.PI / 4), c, 0, y + h / 2, 0, 0, true); mk(g, new T.CylinderGeometry(r, r, 0.12, 1, 1, true, i * Math.PI / 4, Math.PI / 4), c, 0, y - 0.06, 0, 0, true); }
        cyl(g, 0.04, 0.04, 0.1, C.vit, 0, y + h + 0.03, 0, 6); return g; };
      R.flagga = () => { const g = new T.Group(); const H = 4.6;
        cyl(g, 0.05, 0.08, H, C.vit, 0, H / 2, 0, 8); mk(g, new T.SphereGeometry(0.1, 8, 6), '#f2c230', 0, H + 0.08, 0); cyl(g, 0.25, 0.3, 0.12, C.betong, 0, 0.06, 0, 8);
        const f = new T.Group(); f.position.set(0.05, H - 0.42, 0); g.add(f); anim(f, 'vaj'); box(f, 1.0, 0.62, 0.02, '#2a6ebb', 0.5, 0, 0); box(f, 1.0, 0.12, 0.03, '#f2c230', 0.5, 0, 0); box(f, 0.12, 0.62, 0.034, '#f2c230', 0.38, 0, 0);
        return g; };
      return R;
    })();
    const RNAMN = { reception: 'Receptionen', kiosk: 'Kiosk', servicehus1: 'Servicehus med altan', servicehusC: 'Servicehus C', bodilshus: 'Bodils hus', fyrbadd: 'Stuga fyrbädd', infartstuga: 'Stuga vid infarten', infartstuga2: 'Stor stuga vid infarten', rovfaglarna: 'Stuga Rovfåglarna', minigolf: 'Minigolf', lekplats: 'Lekplats med torn', lekplats2: 'Lekplats i trä', dansbana: 'Dansbana', bubbelpool: 'Bubbelpool', troll: 'Trollen', talt1: 'Tält, grönt', talt2: 'Tält, turkos', talt3: 'Tält, orange', kanot: 'Kanot', talt: 'Tält', fotboll: 'Fotbollsplan', utsiktstorn: 'Utsiktstorn', karlekstrad: 'Kärleksträd', bastuflotte: 'Bastuflotte', kajakstall: 'Kajakställ', skargardsbat: 'Skärgårdsbåt', beachlounge: 'Beach lounge' };
    // äldre föremål från de omgjorda filerna (m:<id>) ritas nu med de egna modellerna
    const MGAMMAL = { servicehus_c: 'servicehusC', bodils_hus: 'bodilshus', bil_gra: 'bil', stuga_fyrbadd: 'fyrbadd', stuga_infart: 'infartstuga', stuga_infart2: 'infartstuga2', stuga_rovfaglarna: 'rovfaglarna' };
    // ---- prototypens byggnader: service tas bort, bad och aktivitet byts mot de egna modellerna ----
    ['restaurang', 'centrala', 'vastra', 'ostra', 'reception', 'tomningv', 'tomningo', 'ladda', 'bryggan', 'pentre', 'pvastra', 'ptalt'].forEach((gid) => { if (REG[gid]) { sc.remove(REG[gid].g); delete REG[gid]; } });
    const BASANIM = [];
    const BYT = { minigolf: ['minigolf', 0], lekplatsen: ['lekplats', 0.25], lekostra: ['lekplats2', 0.5], jacuzzi: ['bubbelpool', 0], troll: ['troll', -0.6], fotboll: ['fotboll', 0.15], torn: ['karlekstrad', 0], bastuflotte: ['bastuflotte', 0], baten: ['skargardsbat', Math.PI / 2, 0.15] };
    Object.keys(BYT).forEach((gid) => { const R = REG[gid]; if (!R) return; R.g.children.slice().forEach((c) => R.g.remove(c)); const m = RITAT[BYT[gid][0]]({ v: 0 }); m.position.y = BYT[gid][2] !== undefined ? BYT[gid][2] : R.vatten ? 0.42 : R.y0; m.rotation.y = BYT[gid][1]; R.g.add(m); R.alltidDolj = true; m.traverse((o) => { if (o.userData.anim) BASANIM.push(o); }); });
    // nya byggnader för platser som saknade en
    const nyGrupp = (id, namn, cx, cz, poi, typ, ry, sk) => { const g = new T.Group(); g.position.set(cx, 0, cz); const y0 = H(cx, cz), m = RITAT[typ]({ v: 0 }); m.position.y = y0; m.rotation.y = ry || 0; if (sk) m.scale.setScalar(sk); g.add(m); sc.add(g); m.traverse((o) => { if (o.userData.anim) BASANIM.push(o); }); REG[id] = { g, namn, poi, cx, cz, y0, vatten: false, alltidDolj: true }; };
    nyGrupp('uthyrning', 'Kajak, SUP och trampbåt', 65.5, 93.5, ['uthyrning'], 'kajakstall', 0.6);
    nyGrupp('lekplats2', 'Lekplats', 62.5, 85.5, ['lekplats2'], 'lekplats2', 0.3);
    nyGrupp('beachlounge', 'Beach lounge', 60.2, 101.6, [], 'beachlounge', 0.35, 0.68);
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
    this.placera = (gid, x, z, r) => { const R = REG[gid]; if (!R) return; R.g.position.set(x, (R.vatten ? 0 : H(x, z) - R.y0) + (R.hy || 0), z); R.g.rotation.y = r; this.flyttaPins(gid); };
    const satHojd = (gid, hy) => { const R = REG[gid]; if (!R) return; R.hy = +(+hy || 0).toFixed(2); this.placera(gid, R.g.position.x, R.g.position.z, R.g.rotation.y); };
    const NYCKEL = 'dragso-karta3d-lagen-v2';
    this.lagen = () => { const o = {}; Object.keys(REG).forEach((gid) => { const R = REG[gid]; const dx = R.g.position.x - R.cx, dz = R.g.position.z - R.cz, r = R.g.rotation.y; if (Math.abs(dx) > 0.01 || Math.abs(dz) > 0.01 || Math.abs(r) > 0.001 || R.hy) { o[gid] = { x: +R.g.position.x.toFixed(2), z: +R.g.position.z.toFixed(2), r: +r.toFixed(3) }; if (R.hy) o[gid].y = R.hy; } }); return o; };
    this.spara = () => { if (this.doljNara) this.doljNara(); this.setState({ andrad: Date.now() }); };
    this.arOsparat = () => Object.keys(REG).some((gid) => { const R = REG[gid], S = R.start || { x: R.cx, z: R.cz, r: 0 }; return Math.abs(R.g.position.x - S.x) > 0.01 || Math.abs(R.g.position.z - S.z) > 0.01 || Math.abs(R.g.rotation.y - S.r) > 0.001; });
    this.markeraSparat = () => { Object.keys(REG).forEach((gid) => { const R = REG[gid]; R.start = { x: R.g.position.x, z: R.g.position.z, r: R.g.rotation.y }; }); this.setState({ andrad: Date.now() }); };
    const ringen = new T.Mesh(new T.RingGeometry(1, 1.25, 40), new T.MeshBasicMaterial({ color: '#f0a64a', transparent: true, opacity: 0.9, depthTest: false })); ringen.rotation.x = -Math.PI / 2; ringen.visible = false; ringen.renderOrder = 5; sc.add(ringen);
    const radie = {}; Object.keys(REG).forEach((gid) => { const b = new T.Box3().setFromObject(REG[gid].g); const sz = new T.Vector3(); b.getSize(sz); radie[gid] = Math.max(2, Math.hypot(sz.x, sz.z) / 2 + 0.6); });
    this._ringen = ringen; this._radie = radie;
    // göm träd, husvagnar och tält som hamnar under ett flyttat objekt
    const oInst = new T.Object3D();
    this.doljNara = () => {
      const G = Object.keys(REG).filter((gid) => { const R = REG[gid]; return R.g.visible && (R.alltidDolj || Math.abs(R.g.position.x - R.cx) > 0.05 || Math.abs(R.g.position.z - R.cz) > 0.05 || Math.abs(R.g.rotation.y) > 0.01); }).map((gid) => [REG[gid].g.position.x, REG[gid].g.position.z, radie[gid] * 0.9]);
      const synliga = [];
      instLista.forEach(({ im, lista }) => { lista.forEach((tr, i) => { const dolj = G.some(([x, z, r]) => Math.hypot(tr[0] - x, tr[1] - z) < r) || (this._dolj && this._dolj(tr[0], tr[1])); if (!dolj && lista === tradP) synliga.push(tr); oInst.position.set(tr[0], H(tr[0], tr[1]) - 0.1, tr[1]); oInst.scale.setScalar(dolj ? 0.0001 : tr[2]); oInst.rotation.set(0, tr[3] * 6.28, 0); oInst.updateMatrix(); im.setMatrixAt(i, oInst.matrix); }); im.instanceMatrix.needsUpdate = true; });
      // mörkare mark under träden och runt husgrunderna
      aMork.fill(1);
      const mork = (cx, cz, r0, r1, st) => { const i1 = Math.max(0, Math.floor(cx - x0 - r1)), i2 = Math.min(GW - 1, Math.ceil(cx - x0 + r1)), j1 = Math.max(0, Math.floor(cz - z0 - r1)), j2 = Math.min(GH - 1, Math.ceil(cz - z0 + r1));
        for (let j = j1; j <= j2; j++) for (let i = i1; i <= i2; i++) { const d = Math.hypot(x0 + i - cx, z0 + j - cz); if (d >= r1) continue; const f = d <= r0 ? 1 : 1 - (d - r0) / (r1 - r0), k = j * GW + i; aMork[k] = Math.min(aMork[k], 1 - st * f * f); } };
      synliga.forEach((tr) => mork(tr[0], tr[1], 0.8 * tr[2], 2.9 * tr[2], 0.2));
      Object.keys(REG).forEach((gid) => { const R = REG[gid]; if (!R.g.visible || R.vatten) return; const r = radie[gid] || 3; mork(R.g.position.x, R.g.position.z, r * 0.45, r * 0.95 + 1, 0.16); });
      try { TL.stugor.forEach((u) => mork(u.x, u.z, 1.2, 3.4, 0.16)); } catch (e) {}
      mark.geometry.attributes.aMork.needsUpdate = true;
    };
    const BAS_LAGEN = { minigolf: { x: 54.77, z: 128.28, r: 0 }, lekplatsen: { x: 69.88, z: 122.59, r: 2.316 }, lekostra: { x: 192.41, z: 103.79, r: 0 }, baten: { x: 94.09, z: 169.12, r: -4.704 } };
    // På sajten kommer lägena från sajtens inställningar (props.lagen). Saknas de helt används BAS_LAGEN.
    const PA_SAJT = !!this.props.paSajt;
    const L = this.props.lagen;
    const START = (L && typeof L === 'object') ? L : BAS_LAGEN;
    Object.keys(REG).forEach((gid) => { const R = REG[gid], v = START[gid]; const ok = v && isFinite(v.x) && isFinite(v.z); R.start = ok ? { x: +v.x, z: +v.z, r: +v.r || 0, y: +v.y || 0 } : { x: R.cx, z: R.cz, r: 0, y: 0 }; R.hy = R.start.y; if (ok) this.placera(gid, R.start.x, R.start.z, R.start.r); });
    this.doljNara();
    // ===== Redigeringsverktyg: stugor, föremål, områden, linjer, träd och symboler =====
    // Allt som läggs till sparas som ett "tillägg" (JSON) och ritas ovanpå modellen.
    const RED = {}; this._red = RED;
    const tom = () => ({ v: 2, stugor: [], foremal: [], omr: [], linjer: [], trad: { add: [], del: [] }, ikoner: {}, lager: [], bas: {}, poi: { andra: {}, nya: [] }, nrVisa: false, underlag: { dx: 0, dz: 0, s: 1, r: 0 }, gnamn: {}, borttagna: [], pk: 0, vg: 0, las: 0, tema: null, julp: 0, hwp: 0, pap: 0 });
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
    // parkeringarna är ytor: läggs in en gång, sedan kan de ändras som andra ytor
    const PARK = [[34, 143, 15, 5], [68, 71, 7.5, 4.8], [160, 122, 6, 4.8]];
    const laggTillP = () => { if (TL.pk) return; TL.pk = 1; PARK.forEach(([x, z, w, d]) => TL.omr.push({ t: 'parkering', p: [[x - w / 2, z - d / 2], [x + w / 2, z - d / 2], [x + w / 2, z + d / 2], [x - w / 2, z + d / 2]].map(([a, b]) => [+a.toFixed(2), +b.toFixed(2)]) })); };
    // grundkartans vägar och stigar blir vanliga linjer som kan ändras (märkta g: 1 så att Töm kartan låter dem vara)
    const laggTillV = () => { if (TL.vg) return; TL.vg = 1; const r2 = (p) => p.map(([x, z]) => [+(+x).toFixed(2), +(+z).toFixed(2)]);
      VAGAR.forEach((v) => { if (v.length > 1) TL.linjer.push({ t: 'asfalt', p: r2(v), b: 1.24, g: 1 }); }); STIGAR.forEach((v) => { if (v.length > 1) TL.linjer.push({ t: 'stig', p: r2(v), g: 1 }); }); };
    laggTillP(); laggTillV();
    this._tlSparad = JSON.stringify(TL);
    this.tillagg = () => JSON.parse(JSON.stringify(TL));
    const arO = this.arOsparat, msp = this.markeraSparat;
    this.arOsparat = () => arO() || JSON.stringify(TL) !== this._tlSparad;
    this.markeraSparat = () => { this._tlSparad = JSON.stringify(TL); msp(); try { window.localStorage.removeItem(LNYCKEL); } catch (e) {} };
    const LNYCKEL = 'dragso-karta3d-osparat';
    const TG = new T.Group(); sc.add(TG);
    const PRE = new T.Group(); sc.add(PRE);
    const hex = (c) => new T.Color(c);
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
      const add = (geo, c, x, y, z) => { const m = new T.Mesh(geo, c.isMaterial ? c : MT(c)); m.position.set(x, y, z); m.castShadow = true; m.receiveShadow = true; g.add(m); return m; };
      add(new T.BoxGeometry(w + 0.2, 0.9, d + 0.2), '#8f969b', 0, -0.35, 0);
      add(new T.BoxGeometry(w, h, d), vagg, 0, h / 2 + 0.1, 0);
      const s = new T.Shape(); s.moveTo(-d / 2 - 0.25, 0); s.lineTo(d / 2 + 0.25, 0); s.lineTo(0, h * 0.55); s.lineTo(-d / 2 - 0.25, 0);
      const tg = new T.ExtrudeGeometry(s, { depth: w + 0.4, bevelEnabled: false }); tg.translate(0, 0, -(w + 0.4) / 2); tg.rotateY(Math.PI / 2);
      add(tg, tak, 0, h + 0.1, 0);
      add(new T.BoxGeometry(0.5, 0.95, 0.06), '#2b2f33', -w * 0.2, 0.58, d / 2 + 0.02);
      add(new T.BoxGeometry(0.6, 0.45, 0.06), fonMat(u.x || 0, u.z || 0), w * 0.22, h * 0.6, d / 2 + 0.02);
      add(new T.BoxGeometry(0.68, 0.53, 0.04), list, w * 0.22, h * 0.6, d / 2 + 0.005);
      add(new T.BoxGeometry(w * 0.8, 0.12, 0.9), '#a37a48', 0, 0.12, d / 2 + 0.45);
      return g;
    };
    const FOREMAL = {
      servicehus: 'Servicehus', servicehusS: 'Litet servicehus', bastu: 'Bastu', grillkata: 'Grillkåta', cykel: 'Cykelställ', badbrygga: 'Badbrygga', husbil: 'Husbil', husvagn: 'Husvagn', husvagnF: 'Husvagn med förtält', bil: 'Bil', bank: 'Bänk', bord: 'Picknickbord', grill: 'Grillplats', flagga: 'Flaggstång', bat: 'Roddbåt', sopor: 'Sopstation', skylt: 'Skylt', gunga: 'Gunga', parasoll: 'Parasoll'
    };
    Object.assign(FOREMAL, RNAMN, { julgran: 'Julgran', snogubbe: 'Snögubbe', pumpa: 'Pumpa', pumpahog: 'Pumpor och halm', spoke: 'Spöke', paskris: 'Påskris', paskagg: 'Påskägg', paskhare: 'Påskhare' });
    ['reception', 'husbil', 'husvagn', 'kanot', 'kiosk', 'lekplats', 'lekplats2', 'minigolf', 'parasoll', 'bil_gra', 'bodils_hus', 'bubbelpool', 'dansbana', 'flagga', 'stuga_fyrbadd', 'stuga_infart', 'stuga_infart2', 'stuga_rovfaglarna', 'talt1', 'talt2', 'talt3', 'troll', 'servicehus_c', 'servicehus1'].forEach((id) => { FOREMAL['m:' + id] = FOREMAL[MGAMMAL[id] || id]; });
    const ROKPOS = { bastu: [0.7, 2.95, -0.4, 5, 1], grillkata: [0, 3.65, 0, 5, 1], grill: [0, 0.3, 0, 4, 0.7] };
    const byggForemal = (u) => { if (u.t === 'julgran') return julgranObj(); if (u.t === 'snogubbe') return snogubbeObj(); if (HOSTMODELL[u.t]) return HOSTMODELL[u.t](); if (PASKMODELL[u.t]) return PASKMODELL[u.t](); const g = byggForemal0(u); const rp = ROKPOS[u.t]; if (rp) g.add(RITAT.rok(rp[0], rp[1], rp[2], rp[3], rp[4])); if (u.t === 'bat') g.userData.anim = { t: 'guppa', fas: Math.random() * 6.28 }; return g; };
    const byggForemal0 = (u) => {
      if (u.t && u.t.indexOf('m:') === 0) { const id = u.t.slice(2), k = MGAMMAL[id] || id; return RITAT[k] ? RITAT[k](u) : byggModell(id); }
      if (RITAT[u.t]) return RITAT[u.t](u);
      const g = new T.Group(); const add = (geo, c, x, y, z, ry) => { const m = new T.Mesh(geo, c.isMaterial ? c : MT(c)); m.position.set(x, y, z); if (ry) m.rotation.y = ry; m.castShadow = true; m.receiveShadow = true; g.add(m); return m; };
      const tra = '#a37a48', mork = '#6b4b2e';
      if (u.t === 'servicehus' || u.t === 'servicehusS') {
        const stor = u.t === 'servicehus', w = stor ? 6.8 : 3.8, d = stor ? 3.4 : 2.8, h = stor ? 2.5 : 2.2, nd = stor ? 4 : 2;
        add(new T.BoxGeometry(w + 0.3, 0.9, d + 0.3), '#8f969b', 0, -0.35, 0);
        add(new T.BoxGeometry(w, h, d), '#a0452f', 0, h / 2 + 0.1, 0);
        const sh = new T.Shape(); sh.moveTo(-d / 2 - 0.35, 0); sh.lineTo(d / 2 + 0.35, 0); sh.lineTo(0, h * 0.5); sh.lineTo(-d / 2 - 0.35, 0);
        const tg = new T.ExtrudeGeometry(sh, { depth: w + 0.5, bevelEnabled: false }); tg.translate(0, 0, -(w + 0.5) / 2); tg.rotateY(Math.PI / 2);
        add(tg, '#3a3f45', 0, h + 0.1, 0);
        for (let i = 0; i < nd; i++) { const x = -w / 2 + w * (i + 0.5) / nd; add(new T.BoxGeometry(0.6, 1.2, 0.06), '#f4efe2', x, 0.7, d / 2 + 0.02); add(new T.BoxGeometry(0.5, 1.1, 0.07), '#2b2f33', x, 0.68, d / 2 + 0.03); }
        [-1, 1].forEach((sd) => { add(new T.BoxGeometry(0.06, 0.5, 0.9), fonMat(sd, w), sd * (w / 2 + 0.01), h * 0.62, 0); });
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
      const m = new T.Mesh(g, new T.MeshStandardMaterial({ color: farg, roughness: 1, polygonOffset: true, polygonOffsetFactor: -2, polygonOffsetUnits: -2 })); m.material.userData.snoK = 0.55; m.receiveShadow = true; return m;
    };
    const band = (p, w, yoff, farg) => {
      const P = [];
      for (let i = 1; i < p.length; i++) { const a = p[i - 1], b = p[i]; const L = Math.hypot(b[0] - a[0], b[1] - a[1]); const n = Math.max(1, Math.ceil(L / 0.6)); for (let k = (i === 1 ? 0 : 1); k <= n; k++) P.push([a[0] + (b[0] - a[0]) * k / n, a[1] + (b[1] - a[1]) * k / n]); }
      if (P.length < 2) return null;
      const vert = [], idx = [];
      for (let i = 0; i < P.length; i++) { const a = P[Math.max(0, i - 1)], b = P[Math.min(P.length - 1, i + 1)]; let dx = b[0] - a[0], dz = b[1] - a[1]; const l = Math.hypot(dx, dz) || 1; dx /= l; dz /= l; const x = P[i][0], z = P[i][1]; vert.push(x - dz * w, groundY(x - dz * w, z + dx * w) + yoff, z + dx * w, x + dz * w, groundY(x + dz * w, z - dx * w) + yoff, z - dx * w); }
      for (let i = 0; i < P.length - 1; i++) { const a = i * 2; idx.push(a, a + 2, a + 1, a + 1, a + 2, a + 3); }
      const g = new T.BufferGeometry(); g.setAttribute('position', new T.Float32BufferAttribute(vert, 3)); g.setIndex(idx); g.computeVertexNormals();
      const m = new T.Mesh(g, new T.MeshStandardMaterial({ color: farg, roughness: 1, side: T.DoubleSide, polygonOffset: true, polygonOffsetFactor: -3, polygonOffsetUnits: -3 })); m.material.userData.snoK = 0.4; m.receiveShadow = true; return m;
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
    const OMR = { parkering: ['Parkering', '#3a3e41'], strand: ['Strand', '#ecdcae'], gras: ['Gräsyta', '#709644'], grus: ['Grusplan', '#d9cfb5'], skog: ['Skog', null], husvagnar: ['Husvagnsplatser', '#7b9e50'], talt: ['Tältplatser', '#7b9e50'] };
    const OMRVAL = Object.keys(OMR).filter((k) => k !== 'skog');
    const LIN = { brygga: 'Brygga', grus: 'Grusväg', stig: 'Stig', asfalt: 'Asfaltväg', staket: 'Staket', hack: 'Häck' };
    const HACKGEO = new T.IcosahedronGeometry(1, 1); HACKGEO.userData.delad = true;
    const byggStaket = (p, hack) => {
      const g = new T.Group();
      for (let i = 1; i < p.length; i++) {
        const a = p[i - 1], c = p[i], L = Math.hypot(c[0] - a[0], c[1] - a[1]); if (L < 0.05) continue;
        const ang = Math.atan2(c[1] - a[1], c[0] - a[0]), n = Math.max(1, Math.ceil(L / (hack ? 0.85 : 1.3)));
        for (let k = 0; k <= n; k++) { if (k === 0 && i > 1) continue; const t = k / n, x = a[0] + (c[0] - a[0]) * t, z = a[1] + (c[1] - a[1]) * t, y = groundY(x, z);
          if (hack) { if (k < n || i === p.length - 1) { const HG = ['#3f7a32', '#4a8a3a', '#447f35', '#56953f', '#3a7230']; for (let q = 0; q < 2; q++) { const t2 = (k + q * 0.5) / n; if (t2 > 1) continue; const xx = a[0] + (c[0] - a[0]) * t2, zz = a[1] + (c[1] - a[1]) * t2, yy = groundY(xx, zz); const sj = Math.sin(xx * 12.9 + zz * 7.3); const bm = new T.Mesh(HACKGEO, MT(HG[Math.abs(Math.floor(sj * 10)) % 5])); const rs = 0.44 + sj * 0.05; bm.scale.set(rs * 1.2, rs * (1.05 + sj * 0.1), rs); bm.position.set(xx - Math.sin(ang) * sj * 0.05, yy + 0.66 + sj * 0.05, zz + Math.cos(ang) * sj * 0.05); bm.rotation.set(sj, sj * 3 - ang, 0); bm.castShadow = true; g.add(bm); if (q === 0) [-1, 1].forEach((sd) => { const sb = new T.Mesh(HACKGEO, MT(HG[(Math.abs(Math.floor(sj * 10)) + 2 + sd) % 5])); sb.scale.set(0.42, 0.36, 0.3); sb.position.set(xx - Math.sin(ang) * sd * 0.2, yy + 0.32, zz + Math.cos(ang) * sd * 0.2); sb.rotation.y = sj * 2; sb.castShadow = true; g.add(sb); }); } } }
          else { const m = new T.Mesh(new T.BoxGeometry(0.1, 0.9, 0.1), MT('#8b6b4a')); m.position.set(x, y + 0.45, z); m.castShadow = true; g.add(m); } }
        if (hack) { const mx = (a[0] + c[0]) / 2, mz = (a[1] + c[1]) / 2; const kb = new T.Mesh(new T.BoxGeometry(L + 0.3, 0.62, 0.62), MT('#3d7530')); kb.position.set(mx, groundY(mx, mz) + 0.31, mz); kb.rotation.y = -ang; kb.castShadow = true; kb.receiveShadow = true; g.add(kb); }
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
    // ---- innehåll i ytor: platser, gräs, häck ----
    const VARIANT = { talt: [['blandat', 'Blandade tält'], ['stora', 'Familjetält'], ['tom', 'Bara platser']], husvagnar: [['blandat', 'Blandat'], ['husvagnar', 'Husvagnar'], ['husbilar', 'Husbilar'], ['tom', 'Bara platser']] };
    const slump = (k, m) => { const V = VARIANTER[k]; return { m: m || V.modeller[Math.floor(rr() * V.modeller.length)][0], f: V.farger[Math.floor(rr() * V.farger.length)][0] }; };
    const pad = (grp, x, z, a, w, d, c, h) => { const m = new T.Mesh(new T.BoxGeometry(w, 0.05, d), MT(c)); m.position.set(x, groundY(x, z) + (h || 0.1), z); m.rotation.y = -a; m.receiveShadow = true; grp.add(m); return m; };
    const sattUt = (grp, o, x, z, ry, sk) => { o.position.set(x, groundY(x, z), z); o.rotation.y = ry; if (sk) o.scale.setScalar(sk); grp.add(o); return o; };
    const elstolpe = (grp, x, z) => { const y = groundY(x, z); const b = new T.Mesh(new T.BoxGeometry(0.16, 0.55, 0.16), MT('#e9ecee')); b.position.set(x, y + 0.28, z); b.castShadow = true; grp.add(b); const t = new T.Mesh(new T.BoxGeometry(0.2, 0.08, 0.2), MT('#2e6ea6')); t.position.set(x, y + 0.59, z); grp.add(t); };
    const tunneltalt = (c) => { const g = new T.Group(); const m = new T.Mesh(new T.CylinderGeometry(0.55, 0.55, 1.6, 10, 1, false, 0, Math.PI), new T.MeshStandardMaterial({ color: c, roughness: 0.9, flatShading: true, side: T.DoubleSide })); m.rotation.z = Math.PI / 2; m.rotation.y = Math.PI / 2; m.position.y = 0.02; m.castShadow = true; g.add(m); const o = new T.Mesh(new T.CircleGeometry(0.5, 10, 0, Math.PI), MT('#202326')); o.position.set(0.8, 0.02, 0); o.rotation.y = Math.PI / 2; g.add(o); return g; };
    const stolPar = (grp, x, z, a) => { [-0.25, 0.25].forEach((o) => { const c = new T.Mesh(new T.BoxGeometry(0.22, 0.04, 0.22), MT(['#2e6ea6', '#e8463a', '#46b365'][Math.floor(rr() * 3)])); const xx = x + Math.cos(a) * o, zz = z + Math.sin(a) * o; c.position.set(xx, groundY(xx, zz) + 0.25, zz); grp.add(c); }); };
    const GRASM = {}; const grasMat = (k) => GRASM[k] || (GRASM[k] = new T.MeshStandardMaterial({ color: '#ffffff', roughness: 1, flatShading: true }));
    const grasGeo = (() => { const a = new T.ConeGeometry(0.05, 0.32, 3); a.translate(0, 0.16, 0); return a; })(), blomGeo = new T.IcosahedronGeometry(0.05, 0); grasGeo.userData.delad = true; blomGeo.userData.delad = true;
    const grasFyll = (grp, p) => {
      const n = Math.min(3500, Math.round(polyArea(p) * 9)); if (n < 1) return;
      const ux = p.map((q) => q[0]), uz = p.map((q) => q[1]), x0 = Math.min(...ux), x1 = Math.max(...ux), z0 = Math.min(...uz), z1 = Math.max(...uz);
      const im = new T.InstancedMesh(grasGeo, grasMat('g'), n), bl = new T.InstancedMesh(blomGeo, grasMat('b'), Math.ceil(n / 14)); const o = new T.Object3D(), c = new T.Color(); let f = 0, fb = 0;
      const GR = ['#4f8a2e', '#5c9636', '#447d28', '#64a03c', '#548f30'], BL = ['#ffffff', '#f6d743', '#f3a6c8', '#c9b6f2'];
      for (let k = 0; k < n * 4 && f < n; k++) { const x = x0 + rr() * (x1 - x0), z = z0 + rr() * (z1 - z0); if (!inPoly(x, z, p)) continue; const y = groundY(x, z) + 0.06;
        o.position.set(x, y, z); o.rotation.set((rr() - 0.5) * 0.5, rr() * 6.28, (rr() - 0.5) * 0.5); o.scale.set(1, 0.6 + rr() * 0.9, 1); o.updateMatrix(); im.setMatrixAt(f, o.matrix); c.set(GR[Math.floor(rr() * GR.length)]); im.setColorAt(f, c); f++;
        if (fb < bl.count && rr() < 0.07) { o.position.set(x + 0.05, y + 0.2 + rr() * 0.1, z); o.rotation.set(0, 0, 0); o.scale.setScalar(1); o.updateMatrix(); bl.setMatrixAt(fb, o.matrix); c.set(BL[Math.floor(rr() * BL.length)]); bl.setColorAt(fb, c); fb++; } }
      im.count = f; bl.count = fb; im.receiveShadow = true; grp.add(im); if (fb) grp.add(bl);
    };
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
      OBJ = {}; vagGrupp.visible = RED.original || !TL.vg;
      if (RED.original) { this.doljNara(); return; }
      tradExtra = TL.trad.add.slice();
      TL.omr.forEach((o, i) => {
        if (!o.p || o.p.length < 3) return;
        const def = OMR[o.t] || OMR.gras; const grp = new T.Group(); grp.userData.tref = { typ: 'omr', i };
        if (def[1]) { const m = drapera(o.p, o.t === 'parkering' ? 0.1 : 0.07, def[1]); if (m) grp.add(m); }
        fro(o.p);
        if (o.t === 'skog') { const n = Math.min(900, Math.round(polyArea(o.p) / 9 * TAT[(o.d || 3) - 1][0])); for (let k = 0, f = 0; k < n * 6 && f < n; k++) { const ux = o.p.map((q) => q[0]), uz = o.p.map((q) => q[1]); const x = Math.min(...ux) + rr() * (Math.max(...ux) - Math.min(...ux)), z = Math.min(...uz) + rr() * (Math.max(...uz) - Math.min(...uz)); if (!inPoly(x, z, o.p) || H(x, z) < 0.5) continue; tradExtra.push([x, z, rr() < 0.3 ? 'g' : 'l', 0.8 + rr() * 0.6]); f++; } }
        if (o.t === 'parkering') { raster(o.p, 1.5, 3.4, 0.6).forEach(([x, z, a]) => { const y = groundY(x, z) + 0.12; const l = new T.Mesh(new T.BoxGeometry(0.06, 0.02, 2.4), MT('#ffffff')); l.position.set(x + Math.cos(a) * 0.75, y, z + Math.sin(a) * 0.75); l.rotation.y = -a; grp.add(l);
            if (rr() < 0.6) sattUt(grp, RITAT.bil(slump('bil')), x, z, -a + Math.PI / 2 + (rr() < 0.5 ? 0 : Math.PI), 0.95); }); }
        if (o.t === 'gras') grasFyll(grp, o.p);
        if (o.t === 'strand') { const n = Math.min(8, Math.max(1, Math.round(polyArea(o.p) / 45))); for (let k = 0, f = 0; k < 60 && f < n; k++) { const ux = o.p.map((q) => q[0]), uz = o.p.map((q) => q[1]); const x = Math.min(...ux) + rr() * (Math.max(...ux) - Math.min(...ux)), z = Math.min(...uz) + rr() * (Math.max(...uz) - Math.min(...uz)); if (!inPoly(x, z, o.p) || H(x, z) < 0.5) continue; sattUt(grp, RITAT.parasoll(), x, z, rr() * 6.28); f++; } }
        if (o.t === 'husvagnar') { const v = o.v || 'blandat'; raster(o.p, 3.6, 3.6, 1.0).forEach(([x, z, a], k) => {
            pad(grp, x, z, a, 3.2, 3.0, k % 2 ? '#76643e' : '#827047'); elstolpe(grp, x + Math.cos(a) * 1.5 - Math.sin(a) * 1.3, z + Math.sin(a) * 1.5 + Math.cos(a) * 1.3);
            if (v === 'tom' || rr() < 0.15) return; const r0 = rr(), typ = v === 'husvagnar' ? (r0 < 0.5 ? 'husvagn' : 'husvagnF') : v === 'husbilar' ? 'husbil' : (r0 < 0.35 ? 'husvagn' : r0 < 0.7 ? 'husvagnF' : 'husbil');
            sattUt(grp, RITAT[typ](slump(typ, typ === 'husbil' ? undefined : (rr() < 0.6 ? 'klassisk' : rr() < 0.5 ? 'liten' : 'stor'))), x - Math.sin(a) * (typ === 'husvagnF' ? -0.5 : 0), z + Math.cos(a) * (typ === 'husvagnF' ? -0.5 : 0), -a + (typ === 'husvagnF' ? 0 : (rr() < 0.5 ? 0 : Math.PI)), typ === 'husbil' ? 0.85 : 0.95); }); }
        if (o.t === 'talt') { const v = o.v || 'blandat', st = v === 'stora' ? 3.4 : 2.7; raster(o.p, st, st, 0.8).forEach(([x, z, a], k) => {
            pad(grp, x, z, a, st - 0.25, st - 0.25, (k + Math.floor(k / 7)) % 2 ? '#5f883a' : '#709647', 0.08);
            if (v === 'tom' || rr() < 0.2) return; const r0 = rr(), ry = -a + Math.floor(rr() * 4) * Math.PI / 2;
            if (v === 'stora') { sattUt(grp, RITAT.talt(slump('talt', 'stort')), x, z, ry, 0.95); stolPar(grp, x + Math.cos(-ry + Math.PI / 2) * 1.4, z + Math.sin(-ry + Math.PI / 2) * 1.4, -ry); }
            else sattUt(grp, RITAT.talt(slump('talt', ['kupol', 'tunnel', 'a'][Math.floor(r0 * 3)])), x, z, ry, 0.8); }); }
        TG.add(grp); OBJ['omr:' + i] = grp;
      });
      TL.linjer.forEach((l, i) => {
        if (!l.p || l.p.length < 2) return;
        let m;
        if (l.t === 'brygga') m = byggBrygga(l.p, l.b || 1.8);
        else if (l.t === 'staket' || l.t === 'hack') m = byggStaket(l.p, l.t === 'hack');
        else m = band(l.p, l.t === 'stig' ? 0.26 : (l.b || 1.24) / 2, l.t === 'stig' ? 0.1 : 0.12, l.t === 'stig' ? '#c9b277' : l.t === 'asfalt' ? '#6a7176' : '#b9a878');
        if (!m) return; const grp = new T.Group(); grp.add(m); grp.userData.tref = { typ: 'linjer', i }; TG.add(grp); OBJ['linjer:' + i] = grp;
      });
      TL.stugor.forEach((u, i) => { const g = byggStuga(u); if (u.k && u.k !== 1) g.scale.setScalar(u.k); g.position.set(u.x, groundY(u.x, u.z) + (u.y || 0), u.z); g.rotation.y = u.r || 0; g.userData.tref = { typ: 'stugor', i }; TG.add(g); OBJ['stugor:' + i] = g; nrSkylt(g, u, (STUGA[u.s] || STUGA.m)[2] + 1.6); });
      TL.foremal.forEach((u, i) => { if ((JULT[u.t] && !temaNu().jul) || (HWT[u.t] && !temaNu().hw) || (PAST[u.t] && !temaNu().pask)) return; const g = byggForemal(u); if (u.k && u.k !== 1) g.scale.setScalar(u.k); const vat = H(u.x, u.z) < 0.4; g.position.set(u.x, ((u.t === 'bat' || u.t === 'badbrygga' || u.t === 'kanot' || u.t === 'm:kanot' || u.t === 'bastuflotte' || u.t === 'skargardsbat') && vat ? 0.25 : groundY(u.x, u.z)) + (u.y || 0), u.z); g.rotation.y = u.r || 0; g.userData.tref = { typ: 'foremal', i }; TG.add(g); OBJ['foremal:' + i] = g; nrSkylt(g, u, 2.6); });
      // träd som lagts till
      const G = tradExtra.filter((t) => t[2] === 'g'), L = tradExtra.filter((t) => t[2] !== 'g');
      const inst = (geo, lista, farger, fast) => { if (!lista.length) return; const im = new T.InstancedMesh(geo, fast ? MT(fast) : new T.MeshStandardMaterial({ roughness: 0.9, flatShading: true }), lista.length); const o = new T.Object3D(), c = new T.Color(); lista.forEach((t, k) => { o.position.set(t[0], groundY(t[0], t[1]) - 0.1, t[1]); o.scale.setScalar(t[3] || 1); o.rotation.y = (t[0] * 3.7 + t[1] * 1.3) % 6.28; o.updateMatrix(); im.setMatrixAt(k, o.matrix); if (farger) { c.set(farger[k % farger.length]); im.setColorAt(k, c); } }); im.castShadow = true; im.receiveShadow = true; TG.add(im); };
      inst(kon, G, ['#2f6b34', '#3a7d3c', '#2a5f30', '#447f3c']); inst(klot, L, ['#4f8f3c', '#5f9f45', '#467f35', '#6aa94e', '#3f7a32']); inst(klot2, L, ['#5f9f45', '#4f8f3c', '#72b055']); inst(stam, tradExtra, null, '#6b4b2e');
      ANIM.length = 0; BASANIM.forEach((o) => { const a = o.userData.anim; if (a.t === 'guppa' && a.y0 === undefined) a.y0 = o.position.y; ANIM.push(o); }); TG.updateMatrixWorld(true); const wp = new T.Vector3(); TG.traverse((o) => { const a = o.userData.anim; if (!a) return; if (a.t === 'guppa') { a.y0 = o.position.y; o.getWorldPosition(wp); if (H(wp.x, wp.z) >= 0.4) return; } ANIM.push(o); });
      this.doljNara(); applTema();
    };
    const ANIM = [];
    const animera = (t) => {
      ANIM.forEach((o) => { const a = o.userData.anim, f = a.fas;
        if (a.t === 'gung') o.rotation.x = Math.sin(t * 1.6 + f) * (a.amp || 0.35);
        else if (a.t === 'snurra') o.rotation.z = t * 1.3 + f;
        else if (a.t === 'vaj') { o.rotation.y = Math.sin(t * 2.6 + f) * 0.22; o.scale.x = 0.9 + Math.sin(t * 4.2 + f) * 0.1; }
        else if (a.t === 'rok') { const n = o.children.length; o.children.forEach((p, i) => { const q = (t * 0.32 + i / n + f) % 1; p.position.set(q * 0.7 * a.s, q * 3.2 * a.s, Math.sin(q * 6 + i) * 0.1); p.scale.setScalar(0.5 + q * 1.6); p.material.opacity = (a.op || 0.6) * (1 - q) * Math.min(1, q * 6); }); }
        else if (a.t === 'bubbla') o.children.forEach((p, i) => { p.position.y = Math.abs(Math.sin(t * 2.6 + i * 1.7 + f)) * 0.07; p.scale.setScalar(0.7 + Math.abs(Math.sin(t * 3.1 + i)) * 0.5); });
        else if (a.t === 'andas') { o.scale.set(a.s, a.s * (1 + Math.sin(t * 1.4 + f) * 0.025), a.s); o.rotation.z = Math.sin(t * 0.7 + f) * 0.03; }
        else if (a.t === 'svava') { o.position.y = 0.9 + Math.sin(t * 1.4 + f) * 0.25; o.rotation.y = Math.sin(t * 0.6 + f) * 0.4; }
        else if (a.t === 'guppa') { o.position.y = a.y0 + Math.sin(t * 1.5 + f) * 0.06; o.rotation.z = Math.sin(t * 1.1 + f) * 0.04; }
      });
    };
    // ===== Tema: sommar, vinter och juldekorationer (manuellt eller efter datum) =====
    const JULGRON = new T.MeshStandardMaterial({ color: '#2f6b34', roughness: 0.8, flatShading: true }); JULGRON.userData.snoK = 0.25;
    const SNO = { value: 0 }, HOST = { value: 0 }, VAR = { value: 0 };
    const snoPatch = (o) => { const m = o.material; if (!m || !m.isMeshStandardMaterial || m.userData.snoP || m.userData.nosno) return; m.userData.snoP = 1;
      const k = (m.userData.snoK === undefined ? 1 : m.userData.snoK).toFixed(2), lo = (o.geometry === kon ? 0.22 : 0.3).toFixed(2), lov = (o.geometry === klot || o.geometry === klot2) ? 1 : 0, gran = o.geometry === kon || m === JULGRON ? 1 : 0;
      m.onBeforeCompile = (sh) => { sh.uniforms.uSno = SNO; sh.uniforms.uHost = HOST; sh.uniforms.uVar = VAR;
        sh.vertexShader = 'varying vec3 vSnoN;\nvarying vec3 vTemaP;\n' + sh.vertexShader.replace('#include <defaultnormal_vertex>', '#include <defaultnormal_vertex>\n vec3 snoN = objectNormal;\n vec4 tp = vec4(0.0, 0.0, 0.0, 1.0);\n#ifdef USE_INSTANCING\n snoN = mat3(instanceMatrix) * snoN;\n tp = instanceMatrix * tp;\n#endif\n vSnoN = normalize(mat3(modelMatrix) * snoN);\n vTemaP = (modelMatrix * tp).xyz;');
        sh.fragmentShader = 'uniform float uSno;\nuniform float uHost;\nuniform float uVar;\nvarying vec3 vSnoN;\nvarying vec3 vTemaP;\n' + sh.fragmentShader.replace('#include <color_fragment>', '#include <color_fragment>\n' +
          (lov ? ' float hr = fract(sin(dot(floor(vTemaP.xz * 3.0), vec2(12.9898, 78.233))) * 43758.5453);\n vec3 hc = hr < 0.3 ? vec3(0.78, 0.22, 0.05) : hr < 0.62 ? vec3(0.9, 0.42, 0.04) : hr < 0.88 ? vec3(0.85, 0.62, 0.06) : diffuseColor.rgb;\n diffuseColor.rgb = mix(diffuseColor.rgb, hc * (0.7 + diffuseColor.g * 0.6), uHost);\n vec3 vc = hr < 0.16 ? vec3(1.0, 0.72, 0.84) : hr < 0.26 ? vec3(0.98, 0.95, 0.96) : diffuseColor.rgb * vec3(0.95, 1.12, 0.78) + vec3(0.04, 0.05, 0.0);\n diffuseColor.rgb = mix(diffuseColor.rgb, vc, uVar);\n'
            : gran ? '' : ' float gr = clamp((diffuseColor.g - max(diffuseColor.r, diffuseColor.b)) * 5.0, 0.0, 1.0);\n diffuseColor.rgb = mix(diffuseColor.rgb, diffuseColor.rgb * vec3(1.18, 0.92, 0.62), gr * uHost * 0.6);\n diffuseColor.rgb = mix(diffuseColor.rgb, diffuseColor.rgb * vec3(0.92, 1.08, 0.82), gr * uVar * 0.6);\n') +
          ' float snoF = smoothstep(' + lo + ', ' + lo + ' + 0.4, normalize(vSnoN).y) * uSno * ' + k + ';\n diffuseColor.rgb = mix(diffuseColor.rgb, vec3(0.93, 0.95, 0.98), snoF);'); };
      m.customProgramCacheKey = () => 'tema' + k + lo + lov + gran; m.needsUpdate = true; };
    hav.material.userData.nosno = 1;
    // ---- levande mark och vatten: allt räknas i shadern, inga texturer ----
    const GTID = { value: 0 }, MOLN = { value: (tryck || lugn) ? 0 : 0.13 }, GLIT = { value: 0 };
    const BRUS = 'float h21(vec2 p) { return fract(sin(dot(p, vec2(127.1, 311.7))) * 43758.5453); }\nfloat vn(vec2 p) { vec2 i = floor(p), f = fract(p); f = f * f * (3.0 - 2.0 * f); return mix(mix(h21(i), h21(i + vec2(1.0, 0.0)), f.x), mix(h21(i + vec2(0.0, 1.0)), h21(i + vec2(1.0, 1.0)), f.x), f.y); }\n';
    mark.material.userData.snoP = 1; // egen patch, temat hanteras här
    mark.material.onBeforeCompile = (sh) => { Object.assign(sh.uniforms, { uSno: SNO, uHost: HOST, uVar: VAR, uTid: GTID, uMoln: MOLN });
      sh.vertexShader = 'attribute float aMork;\nvarying float vMork;\nvarying vec3 vMP;\nvarying vec3 vNW;\nvarying float vDist;\n' + sh.vertexShader.replace('#include <project_vertex>', '#include <project_vertex>\n vMP = (modelMatrix * vec4(transformed, 1.0)).xyz; vNW = normalize(mat3(modelMatrix) * objectNormal); vMork = aMork; vDist = -mvPosition.z;');
      sh.fragmentShader = 'uniform float uSno;\nuniform float uHost;\nuniform float uVar;\nuniform float uTid;\nuniform float uMoln;\nvarying float vMork;\nvarying vec3 vMP;\nvarying vec3 vNW;\nvarying float vDist;\n' + BRUS + sh.fragmentShader.replace('#include <color_fragment>', `#include <color_fragment>
 vec3 c = diffuseColor.rgb;
 float gr = clamp((c.g - max(c.r, c.b)) * 5.0, 0.0, 1.0);
 float n1 = vn(vMP.xz / 22.0) * 0.65 + vn(vMP.xz / 9.0 + 7.3) * 0.35;
 float fin = vn(vMP.xz / 1.3) - 0.5;
 float nara = 1.0 - smoothstep(60.0, 170.0, vDist);
 c = mix(c, c * mix(vec3(1.1, 1.04, 0.78), vec3(0.82, 1.0, 0.86), n1), gr * 0.9);
 c *= 1.0 + fin * 0.16 * nara * (0.35 + gr * 0.65);
 float ny = normalize(vNW).y;
 c = mix(c, vec3(0.62, 0.6, 0.55) * (0.92 + fin * 0.25), smoothstep(0.8, 0.6, ny) * step(0.6, vMP.y) * 0.8);
 float hv = vMP.y - 0.4;
 float vg = 0.1 + 0.07 * sin(uTid * 1.1 + vn(vMP.xz / 6.0) * 6.28 + vMP.x * 0.05);
 c *= 1.0 - 0.22 * (1.0 - smoothstep(vg, vg + 0.18, hv)) * step(0.0, hv);
 c = mix(c, vec3(0.95, 0.97, 0.98), smoothstep(0.045, 0.0, abs(hv - vg)) * 0.6 * step(0.0, hv));
 c *= vMork;
 c = mix(c, c * vec3(1.18, 0.92, 0.62), gr * uHost * (0.4 + 0.4 * n1));
 c = mix(c, vec3(0.7, 0.36, 0.08) * (0.85 + fin), smoothstep(0.74, 0.86, vn(vMP.xz / 1.3 + 3.1)) * smoothstep(0.45, 0.7, vn(vMP.xz / 14.0 + 5.0)) * gr * uHost * 0.6);
 c = mix(c, c * vec3(0.92, 1.08, 0.82), gr * uVar * 0.6);
 { vec2 q = vMP.xz / 0.7; float hr = h21(floor(q)); float grp = smoothstep(0.55, 0.78, vn(vMP.xz / 12.0 + 11.0));
   if (hr > 1.0 - 0.3 * grp) { float pr = smoothstep(0.24, 0.12, length(fract(q) - 0.5)); vec3 fc = hr > 0.97 ? vec3(1.0, 0.9, 0.3) : hr > 0.92 ? vec3(1.0, 0.72, 0.84) : vec3(0.97, 0.97, 1.0); c = mix(c, fc, pr * gr * uVar * nara); } }
 c = mix(c, vec3(0.93, 0.95, 0.98), smoothstep(0.3, 0.7, ny) * uSno * (0.82 + 0.18 * n1));
 c *= 1.0 - uMoln * smoothstep(0.55, 0.78, vn((vMP.xz + vec2(uTid * 1.6, uTid * 0.7)) / 70.0));
 diffuseColor.rgb = c;`); };
    mark.material.customProgramCacheKey = () => 'mark2'; mark.material.needsUpdate = true;
    hav.material.onBeforeCompile = (sh) => { Object.assign(sh.uniforms, { uTid: GTID, uGlit: GLIT });
      sh.vertexShader = 'varying vec3 vHP;\nvarying float vHD;\n' + sh.vertexShader.replace('#include <project_vertex>', '#include <project_vertex>\n vHP = (modelMatrix * vec4(transformed, 1.0)).xyz; vHD = -mvPosition.z;');
      sh.fragmentShader = 'uniform float uTid;\nuniform float uGlit;\nvarying vec3 vHP;\nvarying float vHD;\n' + BRUS + sh.fragmentShader.replace('#include <color_fragment>', `#include <color_fragment>
 float r1 = vn(vHP.xz / 9.0 + vec2(uTid * 0.25, uTid * 0.12)), r2 = vn(vHP.xz / 3.5 - vec2(uTid * 0.18, -uTid * 0.3));
 diffuseColor.rgb *= 0.95 + (r1 * 0.6 + r2 * 0.4) * 0.1;`).replace('#include <emissivemap_fragment>', `#include <emissivemap_fragment>
 { vec2 gq = vHP.xz / 1.1; vec2 gc = floor(gq); float ph = h21(gc); float tw = pow(max(0.0, sin(uTid * 2.6 + ph * 40.0)), 24.0);
   float gl = tw * step(0.9, h21(gc + 19.1)) * smoothstep(0.2, 0.0, length(fract(gq) - 0.5)) * (1.0 - smoothstep(140.0, 320.0, vHD)) * uGlit;
   totalEmissiveRadiance += vec3(1.0, 0.97, 0.88) * gl * 1.8; }`); };
    hav.material.customProgramCacheKey = () => 'hav2'; hav.material.needsUpdate = true;
    const hemi = sc.children.find((o) => o.isHemisphereLight);
    // snöfall
    let snofall = null; const SN = tryck ? 900 : 2600;
    const byggSnofall = () => { const g = new T.BufferGeometry(), a = new Float32Array(SN * 3); for (let i = 0; i < SN; i++) { a[i * 3] = -30 + Math.random() * 280; a[i * 3 + 1] = Math.random() * 60; a[i * 3 + 2] = -10 + Math.random() * 200; } g.setAttribute('position', new T.BufferAttribute(a, 3));
      const sm = new T.PointsMaterial({ color: '#ffffff', size: 0.45, transparent: true, opacity: 0.9, depthWrite: false }); // flingorna faller i vertex-shadern, så processorn gör inget per bildruta
      sm.onBeforeCompile = (sh) => { sh.uniforms.uTid = GTID; sh.vertexShader = 'uniform float uTid;\n' + sh.vertexShader.replace('#include <begin_vertex>', '#include <begin_vertex>\n float sp = 2.0 + fract(sin(position.x * 12.9898 + position.z * 78.233) * 43758.5453) * 1.4;\n transformed.y = mod(position.y - uTid * sp, 60.0);\n transformed.x += sin(uTid * 0.8 + position.z) * 0.6;'); };
      sm.customProgramCacheKey = () => 'snofall';
      snofall = new T.Points(g, sm); snofall.frustumCulled = false; sc.add(snofall); };
    // juldekorationer
    const JUL = new T.Group(); sc.add(JUL);
    const LAMPF = ['#ff4a3d', '#ffd23f', '#3fd2ff', '#7dff6a', '#ff8ae0'].map((c) => new T.MeshStandardMaterial({ color: c, emissive: c, emissiveIntensity: 1, roughness: 0.4 }));
    const lampGeo = new T.SphereGeometry(0.075, 6, 4);
    const julgranObj = () => { const g = new T.Group();
      [[1.6, 2.0, 1.6], [1.25, 1.7, 2.6], [0.85, 1.4, 3.5]].forEach(([r, h, y]) => { const k = new T.Mesh(new T.ConeGeometry(r, h, 8), JULGRON); k.position.y = y; k.castShadow = true; g.add(k); });
      const st = new T.Mesh(new T.CylinderGeometry(0.2, 0.25, 0.8, 6), MT('#6b4b2e')); st.position.y = 0.4; g.add(st);
      const stj = new T.Mesh(new T.OctahedronGeometry(0.32, 0), new T.MeshStandardMaterial({ color: '#ffd23f', emissive: '#ffb400', emissiveIntensity: 0.9 })); stj.position.y = 4.4; g.add(stj);
      { const ims = LAMPF.map((m) => new T.InstancedMesh(lampGeo, m, 10)), nr = [0, 0, 0, 0, 0], lm = new T.Matrix4(); // fem ritanrop i stället för 46
        for (let i = 0; i < 46; i++) { const t = i / 46, y = 1.1 + t * 3.0, r = 1.55 * (1 - t * 0.8) + 0.05, a = t * 6.28 * 4.5, f = i % 5; lm.makeTranslation(Math.cos(a) * r, y, Math.sin(a) * r); ims[f].setMatrixAt(nr[f]++, lm); }
        ims.forEach((im, f) => { im.count = nr[f]; im.instanceMatrix.needsUpdate = true; g.add(im); }); }
      [[0.9, 0.5, '#c0392b'], [-0.7, 0.8, '#2e6ea6'], [0.2, -1.0, '#f0b44c']].forEach(([px, pz, c]) => { const p = new T.Mesh(new T.BoxGeometry(0.45, 0.35, 0.45), MT(c)); p.position.set(px, 0.18, pz); g.add(p); const bd = new T.Mesh(new T.BoxGeometry(0.47, 0.08, 0.1), MT('#ffffff')); bd.position.set(px, 0.36, pz); g.add(bd); });
      return g; };
    const snogubbeObj = () => { const g = new T.Group(); const vit = MT('#f6f8fa');
      [[0.55, 0.5], [0.4, 1.25], [0.28, 1.8]].forEach(([r, y]) => { const s = new T.Mesh(new T.SphereGeometry(r, 10, 8), vit); s.position.y = y; s.castShadow = true; g.add(s); });
      const n = new T.Mesh(new T.ConeGeometry(0.06, 0.3, 6), MT('#ff7a1a')); n.rotation.x = Math.PI / 2; n.position.set(0, 1.8, 0.38); g.add(n);
      const ha = new T.Mesh(new T.CylinderGeometry(0.2, 0.22, 0.32, 10), MT('#1f2124')); ha.position.y = 2.18; g.add(ha); const br = new T.Mesh(new T.CylinderGeometry(0.32, 0.32, 0.04, 12), MT('#1f2124')); br.position.y = 2.03; g.add(br);
      const ha2 = new T.Mesh(new T.TorusGeometry(0.3, 0.07, 6, 12), MT('#c0392b')); ha2.rotation.x = Math.PI / 2; ha2.position.y = 1.55; g.add(ha2); return g; };
    const JULHUS = { reception: 1, kiosk: 1, servicehus1: 1, servicehusC: 1, bodilshus: 1, fyrbadd: 1, infartstuga: 1, infartstuga2: 1, rovfaglarna: 1, servicehus: 1, servicehusS: 1, bastu: 1, grillkata: 1 };
    const ljusslinga = (o, ut) => { const ry = o.rotation.y; o.rotation.y = 0; o.updateMatrixWorld(true); const bb = new T.Box3().setFromObject(o); o.rotation.y = ry; o.updateMatrixWorld(true); if (bb.isEmpty()) return;
      const Mg = new T.Matrix4().compose(o.position, new T.Quaternion().setFromAxisAngle(new T.Vector3(0, 1, 0), ry), new T.Vector3(1, 1, 1)), lm = new T.Matrix4(); const y = bb.min.y + (bb.max.y - bb.min.y) * 0.5 - o.position.y, x0 = bb.min.x - o.position.x - 0.05, x1 = bb.max.x - o.position.x + 0.05, z0 = bb.min.z - o.position.z - 0.05, z1 = bb.max.z - o.position.z + 0.05;
      let k = 0; [[x0, z1, x1, z1], [x1, z1, x1, z0], [x1, z0, x0, z0], [x0, z0, x0, z1]].forEach(([ax, az, bx, bz]) => { const L = Math.hypot(bx - ax, bz - az), n = Math.max(2, Math.round(L / 0.32)); for (let i = 0; i < n; i++) { const t = i / n; lm.makeTranslation(ax + (bx - ax) * t, y - Math.sin(t * Math.PI * Math.max(1, Math.round(L / 1.5))) ** 2 * 0.12, az + (bz - az) * t); ut[k++ % 5].push(Mg.clone().multiply(lm)); } }); };
    const byggJul = () => {
      JUL.children.slice().forEach((c) => JUL.remove(c));
      const ut = [[], [], [], [], []]; // en grupp per lampfärg: fem ritanrop i stället för ett per lampa
      Object.keys(OBJ).forEach((k) => { const [typ, i] = k.split(':'); const u = TL[typ] && TL[typ][+i]; if (!u) return; if (typ === 'stugor' || (typ === 'foremal' && JULHUS[u.t])) ljusslinga(OBJ[k], ut); });
      ut.forEach((lista, f) => { if (!lista.length) return; const im = new T.InstancedMesh(lampGeo, LAMPF[f], lista.length); lista.forEach((m, i) => im.setMatrixAt(i, m)); im.instanceMatrix.needsUpdate = true; im.userData.snoP = 1; JUL.add(im); });
    };
    const JULT = { julgran: 1, snogubbe: 1 };
    const laggTillJul = () => { if (TL.julp) return; TL.julp = 1; const land = (x, z) => H(x, z) > 0.7, ut = [];
      const poiPos = (id) => { const sp = sprites.find((q) => q.userData.p.id === id); return sp ? [sp.userData.x, sp.userData.z] : null; };
      [['reception', 3.5, 2, 1], ['pentre', 0, 6, 1.3], ['servicec', -3, 2.5, 0.9], ['restaurang', 3, -2, 1]].forEach(([id, dx, dz, k]) => { const q = poiPos(id); if (q && land(q[0] + dx, q[1] + dz)) ut.push({ t: 'julgran', x: +(q[0] + dx).toFixed(2), z: +(q[1] + dz).toFixed(2), r: 0, y: 0, k }); });
      [['lekplatsen', 4, 3], ['lekostra', -4, 2], ['minigolf', 0, 6], ['lekplats2', 3, -3]].forEach(([gid, dx, dz], i) => { const R = REG[gid]; if (!R || !R.g.visible) return; const x = R.g.position.x + dx, z = R.g.position.z + dz; if (land(x, z)) ut.push({ t: 'snogubbe', x: +x.toFixed(2), z: +z.toFixed(2), r: +(i * 0.7).toFixed(2), y: 0 }); });
      ut.forEach((u) => TL.foremal.push(u)); };
    const HWT = { pumpa: 1, pumpahog: 1, spoke: 1 };
    const PUMPGLOD = new T.MeshStandardMaterial({ color: '#ffcc55', emissive: '#ff9a1a', emissiveIntensity: 1.3 });
    const pumpaObj = (s, ry) => { const g = new T.Group(); const sk = s || 1;
      for (let i = 0; i < 8; i++) { const a = i * Math.PI / 4, b = new T.Mesh(new T.SphereGeometry(0.3, 10, 8), MT('#e8731a')); b.scale.set(0.55, 0.8, 1); b.position.set(Math.cos(a) * 0.17, 0.27, Math.sin(a) * 0.17); b.rotation.y = -a; b.castShadow = true; g.add(b); }
      const st = new T.Mesh(new T.CylinderGeometry(0.035, 0.05, 0.16, 5), MT('#4f6b2a')); st.position.y = 0.56; st.rotation.z = 0.25; g.add(st);
      const ogon = (x) => { const t = new T.Mesh(new T.ConeGeometry(0.07, 0.09, 3), PUMPGLOD); t.rotation.set(Math.PI / 2, 0, Math.PI); t.position.set(x, 0.36, 0.43); g.add(t); }; ogon(-0.11); ogon(0.11);
      const mun = new T.Mesh(new T.BoxGeometry(0.26, 0.06, 0.04), PUMPGLOD); mun.position.set(0, 0.2, 0.43); g.add(mun);
      g.scale.setScalar(sk); g.rotation.y = ry || 0; return g; };
    const HOSTMODELL = {
      pumpa: () => pumpaObj(1.3),
      pumpahog: () => { const g = new T.Group(); const hb = new T.Mesh(new T.BoxGeometry(1.2, 0.6, 0.7), MT('#d8b764')); hb.position.y = 0.3; hb.castShadow = true; g.add(hb); [0.18, 0.43].forEach((y) => { const b = new T.Mesh(new T.BoxGeometry(1.22, 0.04, 0.72), MT('#a8843e')); b.position.y = y; g.add(b); });
        [[-0.3, 0.6, 0, 1.1], [0.3, 0.6, 0.05, 0.9], [0.95, 0, 0.3, 1.3], [-0.9, 0, 0.25, 0.8], [0.5, 0, 0.6, 0.7]].forEach(([x, y, z, k], i) => { const p0 = pumpaObj(k, i * 0.4 - 0.4); p0.position.set(x, y, z); g.add(p0); });
        const fs = new T.Group(); fs.position.set(-0.2, 0.6, -0.15); g.add(fs); for (let i = 0; i < 5; i++) { const st = new T.Mesh(new T.CylinderGeometry(0.03, 0.05, 1.3, 5), MT('#c9a24a')); st.position.set((i - 2) * 0.07, 0.6, 0); st.rotation.z = (i - 2) * 0.08; fs.add(st); } return g; },
      spoke: () => { const g = new T.Group(); const sv = new T.Group(); sv.position.y = 0.9; g.add(sv); const mt = new T.MeshStandardMaterial({ color: '#f6f8fb', emissive: '#c9d4ff', emissiveIntensity: 0.35, transparent: true, opacity: 0.9 });
        const hu = new T.Mesh(new T.SphereGeometry(0.45, 12, 10), mt); hu.position.y = 1.0; sv.add(hu); const kr = new T.Mesh(new T.ConeGeometry(0.55, 1.2, 12, 1, true), mt); kr.position.y = 0.45; sv.add(kr);
        for (let i = 0; i < 6; i++) { const a = i * Math.PI / 3, f = new T.Mesh(new T.ConeGeometry(0.14, 0.3, 5), mt); f.rotation.x = Math.PI; f.position.set(Math.cos(a) * 0.45, -0.25, Math.sin(a) * 0.45); sv.add(f); }
        [-0.15, 0.15].forEach((x) => { const o = new T.Mesh(new T.SphereGeometry(0.07, 6, 5), MT('#1f2124')); o.position.set(x, 1.05, 0.41); sv.add(o); }); const mu = new T.Mesh(new T.SphereGeometry(0.09, 6, 5), MT('#1f2124')); mu.scale.set(1, 1.4, 0.5); mu.position.set(0, 0.85, 0.42); sv.add(mu);
        sv.userData.anim = { t: 'svava', fas: Math.random() * 6.28 }; return g; }
    };
    const laggTillHw = () => { if (TL.hwp) return; TL.hwp = 1; const land = (x, z) => H(x, z) > 0.7, ut = [];
      const poiPos = (id) => { const sp = sprites.find((q) => q.userData.p.id === id); return sp ? [sp.userData.x, sp.userData.z] : null; };
      [['reception', 2.5, 2.5, 'pumpahog'], ['restaurang', 2.5, -1.5, 'pumpahog'], ['servicec', -2.5, 2, 'pumpa'], ['servicev', 2, 2, 'pumpa'], ['serviceo', -2, 2, 'pumpa'], ['skattjakt', -3, 3, 'spoke'], ['lekplatsen', 3.5, -2.5, 'pumpa']].forEach(([id, dx, dz, t]) => { const q = poiPos(id); if (q && land(q[0] + dx, q[1] + dz)) ut.push({ t, x: +(q[0] + dx).toFixed(2), z: +(q[1] + dz).toFixed(2), r: 0, y: 0 }); });
      const R = REG.torn; if (R) ut.push({ t: 'spoke', x: +(R.g.position.x + 2).toFixed(2), z: +(R.g.position.z + 2).toFixed(2), r: 0, y: 0 });
      ut.forEach((u) => TL.foremal.push(u)); };
    // ---- påsk ----
    const PAST = { paskris: 1, paskagg: 1, paskhare: 1 };
    const FJADF = ['#ff5aa8', '#ffd23f', '#43c6ff', '#7ee05a', '#b46bff', '#ff8a3d'];
    const PASKMODELL = {
      paskris: () => { const g = new T.Group(); const kr = new T.Mesh(new T.CylinderGeometry(0.32, 0.24, 0.55, 12), MT('#e9e2d2')); kr.position.y = 0.28; kr.castShadow = true; g.add(kr); const rd = new T.Mesh(new T.TorusGeometry(0.31, 0.03, 5, 14), MT('#ffd23f')); rd.rotation.x = Math.PI / 2; rd.position.y = 0.48; g.add(rd);
        for (let i = 0; i < 9; i++) { const a = i * 0.7, l = 1.6 + (i % 3) * 0.35, ri = new T.Group(); ri.position.y = 0.5; ri.rotation.set(Math.sin(a) * 0.35, a, Math.cos(a) * 0.35); g.add(ri); const k = new T.Mesh(new T.CylinderGeometry(0.012, 0.025, l, 4), MT('#6b4b3a')); k.position.y = l / 2; ri.add(k);
          for (let j = 0; j < 3; j++) { const f = new T.Mesh(new T.SphereGeometry(0.09, 6, 4), MT(FJADF[(i + j * 2) % FJADF.length])); f.scale.set(0.5, 1.4, 0.5); f.position.set(Math.sin(j * 2.1) * 0.08, l * (0.45 + j * 0.2), Math.cos(j * 2.1) * 0.08); ri.add(f); } }
        return g; },
      paskagg: () => { const g = new T.Group(); [[0, 0, 1.0, 0], [0.75, 0.35, 0.7, 2], [-0.6, 0.45, 0.6, 4]].forEach(([x, z, k, f]) => { const e = new T.Group(); e.position.set(x, 0, z); e.scale.setScalar(k); e.rotation.z = (x ? 0.15 : 0); g.add(e);
          const b = new T.Mesh(new T.SphereGeometry(0.5, 14, 10), MT(FJADF[f])); b.scale.set(1, 1.35, 1); b.position.y = 0.66; b.castShadow = true; e.add(b);
          [0.42, 0.68, 0.95].forEach((y, i) => { const r = new T.Mesh(new T.TorusGeometry(0.5 * Math.sqrt(Math.max(0.05, 1 - Math.pow((y - 0.66) / 0.675, 2))) + 0.005, 0.045, 5, 18), MT(i === 1 ? '#ffffff' : FJADF[(f + 3) % FJADF.length])); r.rotation.x = Math.PI / 2; r.position.y = y; e.add(r); }); }); return g; },
      paskhare: () => { const g = new T.Group(); const v = MT('#f1ece4'), r = MT('#f3b6c6');
        const kr = new T.Mesh(new T.SphereGeometry(0.42, 12, 10), v); kr.scale.set(0.9, 1.05, 0.85); kr.position.y = 0.45; kr.castShadow = true; g.add(kr);
        const hu = new T.Mesh(new T.SphereGeometry(0.27, 12, 10), v); hu.position.set(0, 1.0, 0.08); hu.castShadow = true; g.add(hu);
        [-1, 1].forEach((s0) => { const o = new T.Mesh(new T.SphereGeometry(0.08, 8, 6), v); o.scale.set(1, 3.6, 0.55); o.position.set(s0 * 0.11, 1.42, 0.02); o.rotation.z = -s0 * 0.15; g.add(o); const oi = new T.Mesh(new T.SphereGeometry(0.05, 8, 6), r); oi.scale.set(1, 3.4, 0.4); oi.position.set(s0 * 0.11, 1.42, 0.05); oi.rotation.z = -s0 * 0.15; g.add(oi);
          const og = new T.Mesh(new T.SphereGeometry(0.035, 6, 5), MT('#1f2124')); og.position.set(s0 * 0.1, 1.05, 0.31); g.add(og); const fo = new T.Mesh(new T.SphereGeometry(0.13, 8, 6), v); fo.scale.set(1, 0.6, 1.6); fo.position.set(s0 * 0.18, 0.08, 0.2); g.add(fo); });
        const n = new T.Mesh(new T.SphereGeometry(0.04, 6, 5), r); n.position.set(0, 0.98, 0.34); g.add(n); const sv = new T.Mesh(new T.SphereGeometry(0.12, 8, 6), MT('#ffffff')); sv.position.set(0, 0.3, -0.38); g.add(sv);
        const kg = new T.Group(); kg.position.set(0.32, 0.25, 0.25); g.add(kg); const ko = new T.Mesh(new T.CylinderGeometry(0.2, 0.15, 0.2, 10, 1, true), new T.MeshStandardMaterial({ color: '#c9a466', side: T.DoubleSide })); kg.add(ko); [0, 1, 2].forEach((i) => { const e = new T.Mesh(new T.SphereGeometry(0.07, 8, 6), MT(FJADF[i * 2])); e.scale.set(1, 1.3, 1); e.position.set(-0.07 + i * 0.07, 0.12, (i % 2) * 0.05); kg.add(e); });
        return g; }
    };
    const laggTillPask = () => { if (TL.pap) return; TL.pap = 1; const land = (x, z) => H(x, z) > 0.7, ut = [];
      const poiPos = (id) => { const sp = sprites.find((q) => q.userData.p.id === id); return sp ? [sp.userData.x, sp.userData.z] : null; };
      [['reception', 2.5, 2.5, 'paskris'], ['restaurang', 2.5, -1.5, 'paskris'], ['servicec', -2.5, 2, 'paskris'], ['lekplatsen', -1, 4.5, 'paskagg'], ['minigolf', -3, 4, 'paskagg'], ['lekplats-ostra', -3, 3, 'paskhare'], ['sandstranden', 3, 3, 'paskhare']].forEach(([id, dx, dz, t]) => { const q = poiPos(id); if (q && land(q[0] + dx, q[1] + dz)) ut.push({ t, x: +(q[0] + dx).toFixed(2), z: +(q[1] + dz).toFixed(2), r: 0, y: 0 }); });
      ut.forEach((u) => TL.foremal.push(u)); };
    // fjärilar (påsk), byggs som fladdermössen men färgglada och lägre
    const FJARIL = new T.Group(); FJARIL.visible = false; sc.add(FJARIL);
    for (let i = 0; i < 18; i++) { const g = new T.Group(); const c = FJADF[i % FJADF.length]; [-1, 1].forEach((s0) => { const w = new T.Mesh(new T.BufferGeometry().setAttribute('position', new T.Float32BufferAttribute([0, 0, -0.12, s0 * 0.35, 0.02, -0.2, s0 * 0.3, 0, 0.15, 0, 0, -0.12, s0 * 0.3, 0, 0.15, 0, 0, 0.1], 3)), new T.MeshStandardMaterial({ color: c, side: T.DoubleSide })); w.geometry.computeVertexNormals(); g.add(w); g.userData['v' + s0] = w; });
      g.userData.f = { cx: 40 + Math.random() * 150, cz: 50 + Math.random() * 100, r: 2 + Math.random() * 5, h: 1.6 + Math.random() * 2.5, v: 0.25 + Math.random() * 0.35, fas: Math.random() * 6.28 }; FJARIL.add(g); }
    // påskdagen enligt den gregorianska kalendern
    const paskdag = (Y) => { const a = Y % 19, b = Math.floor(Y / 100), c = Y % 100, d = Math.floor(b / 4), e = b % 4, f = Math.floor((b + 8) / 25), g = Math.floor((b - f + 1) / 3), h = (19 * a + b - d - g + 15) % 30, i = Math.floor(c / 4), k = c % 4, l = (32 + 2 * e + 2 * i - h - k) % 7, m = Math.floor((a + 11 * h + 22 * l) / 451), mo = Math.floor((h + l - 7 * m + 114) / 31), da = ((h + l - 7 * m + 114) % 31) + 1; return new Date(Y, mo - 1, da); };
    const iPaskveckan = (d) => { const E = paskdag(d.getFullYear()), dag = new Date(d.getFullYear(), d.getMonth(), d.getDate()); return dag >= new Date(E.getFullYear(), E.getMonth(), E.getDate() - 7) && dag <= new Date(E.getFullYear(), E.getMonth(), E.getDate() + 1); };
    // fladdermöss och fallande löv
    const FLADD = new T.Group(); FLADD.visible = false; sc.add(FLADD);
    const fladdermus = () => { const g = new T.Group(); const m = MT('#1b1b22'); const k = new T.Mesh(new T.SphereGeometry(0.22, 6, 5), m); k.scale.set(1, 0.8, 1.4); g.add(k);
      [-1, 1].forEach((s0) => { const w = new T.Mesh(new T.BufferGeometry().setAttribute('position', new T.Float32BufferAttribute([0, 0, -0.2, s0 * 1.0, 0.1, -0.05, s0 * 0.7, 0, 0.25, 0, 0, -0.2, s0 * 0.7, 0, 0.25, 0, 0, 0.2], 3)), new T.MeshStandardMaterial({ color: '#1b1b22', side: T.DoubleSide })); w.geometry.computeVertexNormals(); g.add(w); g.userData['v' + s0] = w; }); return g; };
    for (let i = 0; i < 14; i++) { const b = fladdermus(); b.userData.f = { cx: 60 + Math.random() * 120, cz: 40 + Math.random() * 100, r: 6 + Math.random() * 14, h: 14 + Math.random() * 10, v: 0.3 + Math.random() * 0.4, fas: Math.random() * 6.28 }; FLADD.add(b); }
    let lov = null; const LN = tryck ? 300 : 700;
    const byggLov = () => { const g = new T.BufferGeometry(), a = new Float32Array(LN * 3), c = new Float32Array(LN * 3); const F3 = [[0.85, 0.35, 0.08], [0.93, 0.6, 0.1], [0.7, 0.2, 0.08]]; for (let i = 0; i < LN; i++) { a[i * 3] = -30 + Math.random() * 280; a[i * 3 + 1] = Math.random() * 25; a[i * 3 + 2] = -10 + Math.random() * 200; const f = F3[i % 3]; c.set(f, i * 3); }
      g.setAttribute('position', new T.BufferAttribute(a, 3)); g.setAttribute('color', new T.BufferAttribute(c, 3)); const lm2 = new T.PointsMaterial({ size: 0.5, vertexColors: true, transparent: true, opacity: 0.95, depthWrite: false }); // löven faller i vertex-shadern
      lm2.onBeforeCompile = (sh) => { sh.uniforms.uTid = GTID; sh.vertexShader = 'uniform float uTid;\n' + sh.vertexShader.replace('#include <begin_vertex>', '#include <begin_vertex>\n float sp = 1.2 + fract(sin(position.x * 12.9898 + position.z * 78.233) * 43758.5453) * 1.4;\n transformed.y = mod(position.y - uTid * sp, 25.0);\n transformed.x += sin(uTid * 1.3 + position.z) * 1.5;\n transformed.z += cos(uTid * 0.9 + position.x) * 1.2;'); };
      lm2.customProgramCacheKey = () => 'lovfall';
      lov = new T.Points(g, lm2); lov.frustumCulled = false; sc.add(lov); };
    const mmdd = (s) => { const m = /^(\d{1,2})-(\d{1,2})$/.exec(s || ''); return m ? +m[1] * 100 + +m[2] : 0; };
    const iPeriod = (fr, ti, d) => { const a = mmdd(fr), b = mmdd(ti), x = (d.getMonth() + 1) * 100 + d.getDate(); if (!a || !b) return false; return a <= b ? x >= a && x <= b : x >= a || x <= b; };
    const TSTD = { lage: 'sommar', jul: false, vf: '12-01', vt: '02-28', jf: '12-01', jt: '01-06', hf: '9-15', ht: '11-30', hw: false, wf: '10-25', wt: '11-02', mk: 0, ml: 'manuell', mx: 85, pa: false, pd: 'pask', pf: '4-1', pt: '4-14', sf: '3-15', st: '5-31', sl: 'klocka' };
    const temaInst = () => Object.assign({}, TSTD, TL.tema || {});
    // solens höjd och riktning vid Dragsö (grader), enligt NOAA:s förenklade formler. Campingen ligger på 56,1732 N, 15,5675 E.
    const solPos = (d) => { const rad = Math.PI / 180, lat = 56.1732 * rad, lon = 15.5675; const dag = (Date.UTC(d.getUTCFullYear(), d.getUTCMonth(), d.getUTCDate()) - Date.UTC(d.getUTCFullYear(), 0, 0)) / 864e5, h = d.getUTCHours() + d.getUTCMinutes() / 60 + d.getUTCSeconds() / 3600;
      const g = 2 * Math.PI / 365 * (dag - 1 + (h - 12) / 24), decl = 0.006918 - 0.399912 * Math.cos(g) + 0.070257 * Math.sin(g) - 0.006758 * Math.cos(2 * g) + 0.000907 * Math.sin(2 * g) - 0.002697 * Math.cos(3 * g) + 0.00148 * Math.sin(3 * g);
      const eqt = 229.18 * (0.000075 + 0.001868 * Math.cos(g) - 0.032077 * Math.sin(g) - 0.014615 * Math.cos(2 * g) - 0.040849 * Math.sin(2 * g)), ha = ((h * 60 + eqt + 4 * lon) / 4 - 180) * rad;
      const hojd = Math.asin(Math.max(-1, Math.min(1, Math.sin(lat) * Math.sin(decl) + Math.cos(lat) * Math.cos(decl) * Math.cos(ha))));
      const az = Math.atan2(-Math.sin(ha), Math.tan(decl) * Math.cos(lat) - Math.sin(lat) * Math.cos(ha)); // från norr, medurs mot öster
      return { h: hojd / rad, az: (az / rad + 360) % 360 }; };
    const solHojd = (d) => solPos(d).h;
    let provTid = null; // förhandsvisning av klockslag i redigeringsläget (timmar), sparas inte
    let provDag = null; // förhandsvisning av datum (dag 1-365), sparas inte
    const nuTid = () => { const d = new Date(); if (provDag !== null) { d.setMonth(0, provDag); } if (provTid !== null) d.setHours(Math.floor(provTid), Math.round((provTid % 1) * 60), 0, 0); return d; };
    const morkNu = (t) => t.ml === 'sol' ? Math.max(0, Math.min(1, (4 - solHojd(nuTid())) / 14)) * Math.max(0, Math.min(100, +t.mx || 0)) / 100 : Math.max(0, Math.min(100, +t.mk || 0)) / 100;
    // ---- solen följer klockan: norr = scenens +x, öster = +z ----
    const NORR = { x: 1, z: 0 }, OSTER = { x: 0, z: 1 }, SOLGOLV = 10, SOLMITT = new T.Vector3(105, 0, 90);
    const solDag = {}; // soluppgång och solnedgång per dag (minuter efter midnatt, lokal tid)
    const solUppNed = (d) => { const nyck = d.getFullYear() + '-' + d.getMonth() + '-' + d.getDate(); if (solDag[nyck]) return solDag[nyck];
      const t = new Date(d); let upp = null, ned = null, forr = null, max = -90;
      for (let m = 0; m <= 1440; m += 2) { t.setHours(0, m, 0, 0); const hh = solHojd(t) + 0.833; max = Math.max(max, hh - 0.833); if (forr !== null) { if (forr < 0 && hh >= 0 && upp === null) upp = m; if (forr >= 0 && hh < 0) ned = m - 2; } forr = hh; } // 0,833° = ljusbrytning och solens radie, som i almanackan
      return (solDag[nyck] = { upp: upp === null ? 360 : upp, ned: ned === null ? 1080 : ned, max }); };
    const solLjus = { lag: 0, styrka: 1 }; let solNyck = '';
    const solLage = () => {
      const t = temaInst(); let az, el;
      if (t.sl === 'fast') { az = 216; el = 61; } else { // fast = samma läge som solen hade innan den följde klockan
        let d = nuTid(); const p = solPos(d);
        if (p.h < 0) { const un = solUppNed(d), m = d.getHours() * 60 + d.getMinutes(), mal = new Date(d); const mitt = (un.upp + un.ned) / 2; mal.setHours(0, (m < mitt ? un.upp : un.ned), 0, 0); if (m >= un.upp && m <= un.ned) mal.setTime(d.getTime()); d = mal; }
        const q = solPos(d); az = q.az; el = Math.max(SOLGOLV, q.h);
      }
      const nyck = az.toFixed(1) + '/' + el.toFixed(1); if (nyck === solNyck) return false; solNyck = nyck;
      const ar = az * Math.PI / 180, er = el * Math.PI / 180, R = 260;
      const hx = Math.cos(ar) * NORR.x + Math.sin(ar) * OSTER.x, hz = Math.cos(ar) * NORR.z + Math.sin(ar) * OSTER.z;
      sol.position.set(SOLMITT.x + hx * Math.cos(er) * R, Math.sin(er) * R, SOLMITT.z + hz * Math.cos(er) * R); sol.target.position.copy(SOLMITT); sol.target.updateMatrixWorld();
      // skuggkameran omsluter hela kartan sedd från solen, så långa skuggor inte klipps
      sol.updateMatrixWorld(); const cam2 = sol.shadow.camera; cam2.position.copy(sol.position); cam2.lookAt(SOLMITT); cam2.updateMatrixWorld();
      const inv = cam2.matrixWorldInverse, v = new T.Vector3(); let x1 = 1e9, x2 = -1e9, y1 = 1e9, y2 = -1e9, z1 = 1e9, z2 = -1e9;
      [-45, 255].forEach((x) => [-15, 195].forEach((z) => [-3, 32].forEach((y) => { v.set(x, y, z).applyMatrix4(inv); x1 = Math.min(x1, v.x); x2 = Math.max(x2, v.x); y1 = Math.min(y1, v.y); y2 = Math.max(y2, v.y); z1 = Math.min(z1, -v.z); z2 = Math.max(z2, -v.z); })));
      cam2.left = x1; cam2.right = x2; cam2.bottom = y1; cam2.top = y2; cam2.near = Math.max(1, z1 - 5); cam2.far = z2 + 5; cam2.updateProjectionMatrix();
      const lag = Math.max(0, Math.min(1, (24 - el) / (24 - SOLGOLV))); // 0 = hög sol, 1 = vid golvet
      sol.shadow.normalBias = 0.04 + lag * 0.12; sol.shadow.bias = -0.0004 - lag * 0.0004;
      solLjus.lag = lag; solLjus.styrka = 1 + lag * 0.15; solLjus.az = az; solLjus.el = el;
      return true; };
    this._solLage = () => Object.assign({}, solLjus, { x: sol.position.x, y: sol.position.y, z: sol.position.z });
    const temaNu = () => { const t = temaInst(), nu = provDag !== null ? nuTid() : new Date(), au = t.lage === 'auto'; const vinter = t.lage === 'vinter' || (au && iPeriod(t.vf, t.vt, nu)); const host = !vinter && (t.lage === 'host' || (au && iPeriod(t.hf, t.ht, nu))); const var_ = !vinter && !host && (t.lage === 'var' || (au && iPeriod(t.sf, t.st, nu))); const jul = !!t.jul && (au ? iPeriod(t.jf, t.jt, nu) : t.lage === 'vinter'); const hw = !!t.hw && (au ? iPeriod(t.wf, t.wt, nu) : t.lage === 'host'); const pask = !!t.pa && (au ? (t.pd === 'egna' ? iPeriod(t.pf, t.pt, nu) : iPaskveckan(nu)) : t.lage === 'var'); return { vinter, host, var: var_, jul, hw, pask, mk: morkNu(t) }; };
    RED.temaNu = temaNu;
    let temaAkt = '';
    const blanda = (a, b, t) => new T.Color(a).lerp(new T.Color(b), t);
    let ljusAkt = '';
    const ljus = (vinter, host, m, var_) => { solLage(); const n = (vinter ? 'v' : host ? 'h' : var_ ? 'r' : 's') + m.toFixed(3) + '/' + solNyck; if (n === ljusAkt) return; ljusAkt = n;
      const himmel = vinter ? '#dbe6ee' : host ? '#e9dcc4' : var_ ? '#d9f1ff' : '#cdeefc', natt = '#1c2140';
      sc.background.copy(blanda(himmel, natt, m * 0.92)); sc.fog.color.copy(sc.background);
      hav.material.color.copy(blanda(vinter ? '#7fb1cc' : host ? '#4a95c0' : '#4fb0e4', '#1d3550', m * 0.8));
      if (hemi) { hemi.color.copy(blanda('#ffffff', '#7d86c9', m)); hemi.groundColor.copy(blanda(vinter ? '#b9c7cf' : host ? '#8a7a4f' : '#6f9c4f', '#2a3046', m * 0.6)); hemi.intensity = (vinter ? 0.8 : 0.7) * (1 + solLjus.lag * 0.3) * (1 - m * 0.8); if (solLjus.lag > 0 && m < 0.5) hemi.color.lerp(new T.Color('#ffe6cc'), solLjus.lag * 0.35 * (1 - m * 2)); }
      sol.color.copy(blanda(vinter ? '#eef3ff' : host ? '#ffe2b8' : '#fff3dc', vinter ? '#ffc996' : '#ff9e4f', solLjus.lag * 0.85).lerp(new T.Color('#9fb0ff'), m)); sol.intensity = (vinter ? 0.8 : host ? 0.9 : 0.95) * solLjus.styrka * (1 - m * 0.75);
      PUMPGLOD.emissiveIntensity = 0.6 + m * 1.6; RED.mork = m;
      GLIT.value = (lugn || vinter || host) ? 0 : Math.max(0, Math.min(1, (solLjus.el - 30) / 12)) * Math.max(0, 1 - m * 6) * (var_ ? 0.6 : 1);
      const fl = Math.max(0, Math.min(1, (m - 0.15) / 0.45)); FONLJUS.forEach((mt, i) => { mt.emissiveIntensity = fl * [1.25, 0.95, 0.15][i]; }); };
    const applTema = () => {
      const { vinter, host, var: var_, jul, hw, pask, mk } = RED.original ? { vinter: false, host: false, var: false, jul: false, hw: false, pask: false, mk: 0 } : temaNu();
      if (vinter || host || var_) sc.traverse((o) => { if (o.isMesh || o.isInstancedMesh) snoPatch(o); });
      SNO.value = vinter ? 1 : 0; HOST.value = host ? 1 : 0; VAR.value = var_ ? 1 : 0;
      const nyckel = (vinter ? 'v' : host ? 'h' : var_ ? 'r' : 's') + (jul ? 'j' : '') + (hw ? 'w' : '') + (pask ? 'p' : '');
      if (nyckel !== temaAkt) { temaAkt = nyckel;
        if (vinter && !snofall && !lugn) byggSnofall(); if (snofall) snofall.visible = vinter;
        if (host && !lov && !lugn) byggLov(); if (lov) lov.visible = host;
        FLADD.visible = hw && !lugn; FJARIL.visible = (pask || var_) && !lugn; }
      ljus(vinter, host, mk, var_);
      JUL.visible = jul; if (jul) byggJul(); else JUL.children.slice().forEach((c) => JUL.remove(c));
    };
    let solKoll = 0;
    RED.applTema = applTema;
    const temaTick = (t) => {
      if (t - solKoll > 20 && !RED.original) { solKoll = t; const ti = temaInst(); if (ti.ml === 'sol' || ti.sl !== 'fast') { const n = temaNu(); ljus(n.vinter, n.host, n.mk, n.var); } }
      if (FJARIL.visible) FJARIL.children.forEach((b) => { const f = b.userData.f, a = t * f.v + f.fas; b.position.set(f.cx + Math.cos(a) * f.r + Math.sin(t * 1.9 + f.fas) * 0.8, f.h + Math.sin(t * 2.3 + f.fas) * 0.5, f.cz + Math.sin(a) * f.r); b.rotation.y = -a; const w = Math.sin(t * 18 + f.fas) * 0.9; b.userData['v-1'].rotation.z = -w; b.userData.v1.rotation.z = w; });
      if (FLADD.visible) FLADD.children.forEach((b) => { const f = b.userData.f, a = t * f.v + f.fas; b.position.set(f.cx + Math.cos(a) * f.r, f.h + Math.sin(t * 1.7 + f.fas) * 1.2, f.cz + Math.sin(a) * f.r); b.rotation.y = -a; const w = Math.sin(t * 14 + f.fas) * 0.7; b.userData['v-1'].rotation.z = -w; b.userData.v1.rotation.z = w; });
      if (JUL.visible && !lugn) LAMPF.forEach((m, i) => { m.emissiveIntensity = (0.55 + 0.6 * Math.max(0, Math.sin(t * 2.2 + i * 1.3))) * (0.8 + (RED.mork || 0) * 1.2); });
    };
    const STORA = { servicehus: 5.5, servicehusS: 3.6, bastu: 2.8, grillkata: 2.8, husbil: 2.2, husvagn: 2, husvagnF: 2.4, reception: 3.2, kiosk: 3.6, servicehus1: 4.4, servicehusC: 4.4, bodilshus: 3, fyrbadd: 1.8, infartstuga: 2.2, infartstuga2: 2.6, rovfaglarna: 2.6, minigolf: 6.2, lekplats: 3.4, lekplats2: 2.4, dansbana: 3, bubbelpool: 2.8, troll: 2.6, beachlounge: 4.6, fotboll: 7, utsiktstorn: 2, kajakstall: 2, bastuflotte: 3.5, skargardsbat: 5, julgran: 1.8, snogubbe: 0.8, pumpa: 0.6, pumpahog: 1.4, spoke: 0.8, paskris: 0.8, paskagg: 1.2, paskhare: 0.7, talt1: 1.4, talt2: 1.3, talt3: 1.3, talt: 1.4 };
    Object.keys(STORA).forEach((k) => { if (STORA['m:' + k] === undefined) STORA['m:' + k] = STORA[k]; }); Object.keys(MGAMMAL).forEach((id) => { STORA['m:' + id] = STORA[MGAMMAL[id]]; });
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
    // sökindex: platser, numrerade stugor och namngivna byggnader med nuvarande läge (x, z)
    const slugg = (v) => String(v).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    this.slugg = slugg;
    this.sokIndex = () => {
      const ut = [];
      this.poi().forEach((q) => { if (TL.lager.indexOf(q.id) >= 0) return; const sp = sprites.find((s) => s.userData.p.id === q.id); const x = sp ? sp.userData.x : q.x, z = sp ? sp.userData.z : q.z; if (isFinite(x) && isFinite(z)) ut.push({ typ: 'poi', id: q.id, slug: slugg(q.id), x, z }); });
      TL.stugor.forEach((u) => { const nr = String(u.n || '').trim(); if (nr && isFinite(u.x) && isFinite(u.z)) ut.push({ typ: 'stuga', nr, namn: 'Stuga ' + nr, slug: 'stuga-' + slugg(nr), x: u.x, z: u.z }); });
      Object.keys(REG).forEach((gid) => { const R = REG[gid]; if (R.poi.length || !R.g.visible || TL.borttagna.indexOf(gid) >= 0) return; const namn = TL.gnamn[gid] || R.namn; if (namn) ut.push({ typ: 'grupp', namn, slug: slugg(namn), x: R.g.position.x, z: R.g.position.z }); });
      return ut;
    };
    // pulserande ring som visar var ett sökresultat ligger
    let markRing = null, markT0 = -1;
    this.markera = (x, z) => {
      if (!markRing) { markRing = new T.Mesh(new T.RingGeometry(2.2, 2.9, 40), new T.MeshBasicMaterial({ color: '#ffb02e', transparent: true, depthTest: false, side: T.DoubleSide })); markRing.rotation.x = -Math.PI / 2; markRing.renderOrder = 12; sc.add(markRing); }
      markRing.position.set(x, Math.max(H(x, z), 0.6) + 0.5, z); markRing.visible = true; markT0 = -1;
    };
    this._markTick = (t) => { if (!markRing || !markRing.visible) return; if (markT0 < 0) markT0 = t; const a = t - markT0; if (a > 5) { markRing.visible = false; return; } markRing.scale.setScalar(1 + 0.22 * Math.sin(a * 6)); markRing.material.opacity = Math.min(1, (5 - a) * 0.8); };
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
    const gruppLagen = () => { const o = {}; Object.keys(REG).forEach((g) => { const p = REG[g].g; o[g] = [p.position.x, p.position.z, p.rotation.y, REG[g].hy || 0]; }); return o; };
    const snap = () => JSON.stringify({ t: TL, g: gruppLagen() });
    const aterSnap = (sn) => { const d = JSON.parse(sn); TL = rensa(d.t); Object.keys(d.g || {}).forEach((g) => { if (REG[g]) { REG[g].hy = d.g[g][3] || 0; this.placera(g, d.g[g][0], d.g[g][1], d.g[g][2]); } }); };
    const fore = () => { bak.push(snap()); if (bak.length > 100) bak.shift(); fram.length = 0; };
    RED.fore = fore;
    const andra = (fn) => { fore(); fn(); efter(); };
    const applGrund = () => {
      const vill = 'ritad';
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
    const laddaIn = (lagen, tillagg) => { fore(); TL = rensa(tillagg || {}); laggTillP(); laggTillV(); Object.keys(REG).forEach((g) => { const v = lagen && lagen[g], R = REG[g]; R.hy = v && isFinite(v.x) ? +v.y || 0 : 0; if (v && isFinite(v.x)) this.placera(g, +v.x, +v.z, +v.r || 0); else this.placera(g, R.cx, R.cz, 0); }); sel = []; efter(); };
    RED.laddaIn = laddaIn;
    // ---- läge och val ----
    let verktyg = 'valj', sel = [], punkter = [], omrTyp = 'parkering', linTyp = 'brygga', linBredd = 1.8, stFarg = 'rod', bygg = 'stuga_m', fmVar = Math.floor(Math.random() * 12), tradTyp = 'g', pensel = 3, tathet = 3;
    let visaForGott = '', forGottOk = false, lagerVal = '', visaTom = false, tomScen = true, visaGrund = '', grundEgna = false, visaMer = false, visaHjalp = false, visaVersioner = null, ovanifran = null, radTyp = 'stuga_m', radAvst = 0, radVinkel = 0, nySymKat = 'aktivitet', nySymIkon = 'info';
    const TAT = [[0.3, 3.4], [0.6, 2.5], [1, 1.7], [1.6, 1.25], [2.4, 0.95]], TATN = ['Mycket gles', 'Gles', 'Normal', 'Tät', 'Mycket tät'];
    this._verktyg = 'valj';
    // byggbiblioteket
    const BYGG = [
      ['Stugor', [['stuga_s', 'Liten stuga'], ['stuga_m', 'Mellanstuga'], ['stuga_l', 'Stor stuga'], ['fyrbadd', 'Stuga fyrbädd'], ['infartstuga', 'Stuga vid infarten'], ['infartstuga2', 'Stor stuga vid infarten'], ['rovfaglarna', 'Stuga Rovfåglarna']]],
      ['Byggnader', [['reception', 'Receptionen'], ['kiosk', 'Kiosk'], ['servicehus1', 'Servicehus med altan'], ['servicehusC', 'Servicehus C'], ['bodilshus', 'Bodils hus'], ['servicehus', 'Servicehus'], ['servicehusS', 'Litet servicehus'], ['bastu', 'Bastu'], ['grillkata', 'Grillkåta'], ['sopor', 'Sopstation']]],
      ['Lek och aktiviteter', [['lekplats', 'Lekplats med torn'], ['lekplats2', 'Lekplats i trä'], ['minigolf', 'Minigolf'], ['dansbana', 'Dansbana'], ['bubbelpool', 'Bubbelpool'], ['troll', 'Trollen'], ['beachlounge', 'Beach lounge'], ['fotboll', 'Fotbollsplan'], ['utsiktstorn', 'Utsiktstorn'], ['karlekstrad', 'Kärleksträd'], ['kajakstall', 'Kajakställ'], ['gunga', 'Gunga']]],
      ['Fordon och boende', [['husvagn', 'Husvagn'], ['husvagnF', 'Husvagn med förtält'], ['husbil', 'Husbil'], ['bil', 'Bil'], ['talt', 'Tält'], ['bat', 'Roddbåt']]],
      ['Möbler', [['bank', 'Bänk'], ['bord', 'Picknickbord'], ['grill', 'Grillplats'], ['parasoll', 'Parasoll'], ['cykel', 'Cykelställ']]],
      ['Jul', [['julgran', 'Julgran'], ['snogubbe', 'Snögubbe']]],
      ['Halloween', [['pumpa', 'Pumpa'], ['pumpahog', 'Pumpor och halm'], ['spoke', 'Spöke']]],
      ['Påsk', [['paskris', 'Påskris'], ['paskagg', 'Påskägg'], ['paskhare', 'Påskhare']]],
      ['Vatten och övrigt', [['kanot', 'Kanot'], ['bastuflotte', 'Bastuflotte'], ['skargardsbat', 'Skärgårdsbåt'], ['badbrygga', 'Badbrygga'], ['flagga', 'Flaggstång'], ['skylt', 'Skylt'], ['symbol', 'Ny symbol']]]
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
    const RADTYPER = [['stuga_s', 'Liten stuga'], ['stuga_m', 'Mellanstuga'], ['stuga_l', 'Stor stuga'], ['husvagn', 'Husvagn'], ['husvagnF', 'Husvagn med förtält'], ['husbil', 'Husbil'], ['bil', 'Bil'], ['talt', 'Tält']];
    const breddFor = (k) => k.indexOf('stuga_') === 0 ? STUGA[k.slice(6)][0] : ({ husvagn: 1.3, husvagnF: 1.5, husbil: 1.3, bil: 1.0 }[k] || 2);
    // objektets mått [längd längs egen x, bredd längs egen z] för avståndet i en rad
    const MATT = { husvagn: [3.4, 1.3], husvagnF: [3.4, 2.7], husbil: [3.1, 1.4], bil: [2.0, 0.9], talt: [2.0, 1.8] };
    const mattFor = (k) => k.indexOf('stuga_') === 0 ? [STUGA[k.slice(6)][0], STUGA[k.slice(6)][1] + 0.9] : (MATT[k] || [2, 2]);
    const radStd = (k) => (MATT[k] && k !== 'talt') ? Math.PI / 2 : 0;
    const avstFor = (k) => { if (radAvst) return radAvst; const [L, B] = mattFor(k), c = Math.abs(Math.cos(radVinkel)), sn = Math.abs(Math.sin(radVinkel)); return +(c * L + sn * B + (k.indexOf('stuga_') === 0 ? 1.4 : 0.9)).toFixed(1); };
    radVinkel = radStd(radTyp);
    // modell och färg: valet i verktyget, och vilken typ ett befintligt föremål hör till
    const VALT = {};
    const valt = (k) => VALT[k] || (VALT[k] = { m: VARIANTER[k].modeller[0][0], f: 'blandat' });
    const fargFor = (k, f, v) => { const L = VARIANTER[k].farger; return f === 'blandat' || !f ? L[((v || 0) % L.length + L.length) % L.length][0] : f; };
    const typVar = (t) => { if (!t) return null; t = t.replace(/^m:/, ''); t = MGAMMAL[t] || t; if (/^talt[123]$/.test(t)) t = 'talt'; return VARIANTER[t] ? t : null; };
    const GAMLAT = { talt1: ['kupol', 'gron'], talt2: ['kupol', 'turkos'], talt3: ['kupol', 'orange'] };
    const varAv = (u) => { const k = typVar(u.t); if (!k) return null; const g = GAMLAT[u.t.replace(/^m:/, '')]; const V = VARIANTER[k]; const m = u.m && V.modeller.some((q) => q[0] === u.m) ? u.m : g ? g[0] : V.modeller[0][0]; const f = u.f && V.farger.some((q) => q[0] === u.f) ? u.f : g ? g[1] : fargFor(k, '', u.v); return { k, m, f }; };
    const byggObj = (k, v) => k.indexOf('stuga_') === 0 ? byggStuga({ s: k.slice(6), f: stFarg }) : VARIANTER[k] ? byggForemal({ t: k, v: v || 0, m: valt(k).m, f: fargFor(k, valt(k).f, v) }) : byggForemal({ t: k, v: v || 0 });
    const nyttObj0 = (k, x, z, r) => k.indexOf('stuga_') === 0 ? { typ: 'stugor', u: { s: k.slice(6), f: stFarg, x: +x.toFixed(2), z: +z.toFixed(2), r: +r.toFixed(3), y: 0 } } : { typ: 'foremal', u: { t: k, x: +x.toFixed(2), z: +z.toFixed(2), r: +r.toFixed(3), y: 0, v: Math.floor(Math.random() * 12) } };
    const nyttObj = (k, x, z, r, v) => { const o = nyttObj0(k, x, z, r); if (v !== undefined && o.u.v !== undefined) o.u.v = v; if (VARIANTER[k]) { o.u.m = valt(k).m; o.u.f = fargFor(k, valt(k).f, o.u.v); } return o; };
    // tumnaglar till biblioteket, renderade en gång
    const TUM = {};
    const tumme = (k, storlek, vinkel) => {
      const nyc = k + (k.indexOf('stuga_') === 0 ? stFarg : '') + (storlek ? ':' + storlek + ':' + vinkel : ''); if (TUM[nyc]) return TUM[nyc];
      if (k.indexOf('m:') === 0 && !modellGeo(k.slice(2))) return '';
      if (k === 'symbol') return '';
      try {
        const S = storlek || 112, rt = new T.WebGLRenderTarget(S, S); rt.texture.encoding = T.sRGBEncoding;
        const ts = new T.Scene(); ts.background = new T.Color('#eef5fb'); ts.add(new T.HemisphereLight('#ffffff', '#8fae7a', 0.9)); const dl = new T.DirectionalLight('#fff3dc', 0.8); dl.position.set(3, 6, 4); ts.add(dl);
        const o = byggObj(k, 1); ts.add(o); const bb = new T.Box3().setFromObject(o), c = new T.Vector3(), sz = new T.Vector3(); bb.getCenter(c); bb.getSize(sz);
        const rad = Math.max(sz.x, sz.y, sz.z) * 0.62 + 0.2, kc = new T.PerspectiveCamera(30, 1, 0.1, 200); kc.position.copy(c).add((vinkel ? new T.Vector3(...vinkel) : new T.Vector3(1, 0.85, 1.25)).normalize().multiplyScalar(rad / Math.tan(15 * Math.PI / 180))); kc.lookAt(c);
        const fore2 = r.getRenderTarget(); r.setRenderTarget(rt); r.render(ts, kc); const px = new Uint8Array(S * S * 4); r.readRenderTargetPixels(rt, 0, 0, S, S, px); r.setRenderTarget(fore2);
        const cn = document.createElement('canvas'); cn.width = S; cn.height = S; const x = cn.getContext('2d'), id = x.createImageData(S, S);
        for (let y = 0; y < S; y++) id.data.set(px.subarray((S - 1 - y) * S * 4, (S - y) * S * 4), y * S * 4);
        x.putImageData(id, 0, 0); TUM[nyc] = cn.toDataURL('image/png'); rt.dispose(); o.traverse((q) => { if (q.geometry && !q.geometry.userData.delad) q.geometry.dispose(); });
      } catch (e) { TUM[nyc] = ''; }
      return TUM[nyc];
    };
    RED.provbild = (k, storlek, vinkel) => tumme(k, storlek, vinkel);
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
      for (const q of h) { let o = q.object; let hopp = false; while (o) { if (o.userData && o.userData.tref) { if (last(o.userData.tref)) { hopp = true; break; } return { ref: o.userData.tref, pt: q.point }; } const gid = Object.keys(REG).find((k) => REG[k].g === o); if (gid) return { ref: { typ: 'grupp', gid }, pt: q.point }; o = o.parent; } if (hopp) continue; }
      // smala byggnader (tornet, trollen) går också att markera genom att klicka nära foten
      const gp = ray.intersectObjects([markAkt || mark, hav], false)[0];
      if (gp) { let best = null, bd = 1e9; Object.keys(REG).forEach((g) => { const R = REG[g]; if (!R.g.visible) return; const d = Math.hypot(R.g.position.x - gp.point.x, R.g.position.z - gp.point.z); if (d < Math.min(3, (radie[g] || 3) * 0.55) && d < bd) { bd = d; best = g; } }); if (best) return { ref: { typ: 'grupp', gid: best }, pt: gp.point }; }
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
        for (let k = 0; k < Math.min(n, 60); k++) { const x = a[0] + Math.cos(ang) * st * k, z = a[1] + Math.sin(ang) * st * k, o = byggObj(radTyp, k); o.traverse((q) => { if (q.isMesh) { q.material = q.material.clone(); q.material.transparent = true; q.material.opacity = 0.65; q.material.depthWrite = false; q.castShadow = false; } }); o.position.set(x, groundY(x, z), z); o.rotation.y = -ang + radVinkel; PRE.add(o); }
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
      else if (verktyg === 'linje' && punkter.length >= 2) { const p = punkter.map(([x, z]) => [+x.toFixed(2), +z.toFixed(2)]); andra(() => { TL.linjer.push({ t: linTyp, p, b: linTyp === 'brygga' ? linBredd : (linTyp === 'stig' ? 0.52 : 1.24) }); }); punkter = []; setVerktyg('valj'); valj([{ typ: 'linjer', i: TL.linjer.length - 1 }]); return; }
      punkter = []; ritaPre(); uppdatera();
    };
    // vid ritning av vägar och stigar fäster punkten mot närmaste befintliga väg, så att luckor går att täppa till
    const VAGTYP = { asfalt: 1, grus: 1, stig: 1 };
    const last = (f) => !!(TL.las && f && f.typ === 'linjer' && TL.linjer[f.i] && VAGTYP[TL.linjer[f.i].t] && verktyg !== 'linje');
    const snappaLinje = (x, z) => { let best = null, bd = 1.3; TL.linjer.forEach((l) => { if (!l.p || l.t === 'brygga' || l.t === 'staket' || l.t === 'hack') return; l.p.forEach((q, i) => { const d = Math.hypot(q[0] - x, q[1] - z); if (d < bd) { bd = d; best = [q[0], q[1]]; } if (i) { const a = l.p[i - 1], dx = q[0] - a[0], dz = q[1] - a[1], t = Math.max(0, Math.min(1, ((x - a[0]) * dx + (z - a[1]) * dz) / (dx * dx + dz * dz + 1e-9))), px = a[0] + dx * t, pz = a[1] + dz * t, d2 = Math.hypot(px - x, pz - z); if (d2 < bd * 0.7) { bd = d2 / 0.7; best = [px, pz]; } } }); }); return best; };
    const placeraRad = (b) => {
      const a = punkter[0], L = Math.hypot(b[0] - a[0], b[1] - a[1]), st = avstFor(radTyp), n = Math.min(60, Math.floor(L / st) + 1), ang = Math.atan2(b[1] - a[1], b[0] - a[0]), nya = [];
      andra(() => { for (let k = 0; k < n; k++) { const x = a[0] + Math.cos(ang) * st * k, z = a[1] + Math.sin(ang) * st * k, o = nyttObj(radTyp, x, z, -ang + radVinkel, Math.floor(Math.random() * 12)); TL[o.typ].push(o.u); nya.push({ typ: o.typ, i: TL[o.typ].length - 1 }); } });
      punkter = []; ritaPre(); valj(nya);
    };
    // markeringsringar och hovring
    const ringMat = new T.MeshBasicMaterial({ color: '#f0a64a', transparent: true, opacity: 0.95, depthTest: false });
    const RINGAR = [];
    const hovRing = new T.Mesh(new T.RingGeometry(1, 1.08, 40), new T.MeshBasicMaterial({ color: '#ffffff', transparent: true, opacity: 0.85, depthTest: false })); hovRing.rotation.x = -Math.PI / 2; hovRing.renderOrder = 6; hovRing.visible = false; sc.add(hovRing);
    let hover = null;
    RED.tick = (t) => {
      temaTick(t);
      if (!lugn && ANIM.length) animera(t);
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
        const nyc = verktyg === 'lager' ? 'L' + lagerVal : bygg === 'symbol' ? 'S' + nySymKat : 'B' + bygg + stFarg + fmVar + (VARIANTER[bygg] ? valt(bygg).m + valt(bygg).f : '');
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
        ['stugor', 'foremal', 'omr', 'linjer'].forEach((typ) => TL[typ].forEach((u, i) => { const f = { typ, i }; if (last(f)) return; const c = mittPa(f); if (c && inne2(c[0], c[1]) && !arVald(f)) ny.push(f); }));
        Object.keys(REG).forEach((gid) => { const f = { typ: 'grupp', gid }; if (REG[gid].g.visible && inne2(REG[gid].g.position.x, REG[gid].g.position.z) && !ny.some((q) => nyck(q) === nyck(f))) ny.push(f); });
        sprites.forEach((s) => { if (!s.visible || s.userData.grupp) return; const f = { typ: 'ikon', id: s.userData.p.id }; if (inne2(s.userData.x, s.userData.z) && !ny.some((q) => nyck(q) === nyck(f))) ny.push(f); });
        valj(ny); return;
      }
      if (rdrag && e.pointerId === rdrag.id) { e.stopImmediatePropagation(); const g = rdrag.gjord, sr = rdrag.shiftRef, ens = rdrag.ensam; rdrag = null; if (g) efter(); else if (sr && !ens) valj(arVald(sr) ? sel.filter((q) => nyck(q) !== nyck(sr)) : sel.concat([sr])); ritaHandtag(); return; }
      if (!this._flytt || !klick || e.button === 2) return;
      const p = (e.shiftKey && musPos && (verktyg === 'bygg' || verktyg === 'lager')) ? markPunkt(musPos) : markPunkt(e); if (!p) return;
      if (verktyg === 'bygg') {
        if (bygg === 'symbol') { const id = 'n' + Date.now().toString(36); andra(() => { TL.poi.nya.push({ id, namn: 'Ny plats', kat: nySymKat, ikon: nySymIkon, x: +p.x.toFixed(2), z: +p.z.toFixed(2), text: '', lank: '', url: '' }); }); setVerktyg('valj'); valj([{ typ: 'ikon', id }]); return; }
        const o = nyttObj(bygg, p.x, p.z, spokR, fmVar); andra(() => { TL[o.typ].push(o.u); }); fmVar = Math.floor(Math.random() * 12); spokNyckel = ''; sel = [{ typ: o.typ, i: TL[o.typ].length - 1 }]; ritaHandtag(); uppdatera();
      }
      else if (verktyg === 'omrade' || verktyg === 'linje') { if (verktyg === 'linje' && linTyp !== 'brygga' && linTyp !== 'staket' && linTyp !== 'hack') { const sn = snappaLinje(p.x, p.z); if (sn) { p.x = sn[0]; p.z = sn[1]; } } const l = punkter[punkter.length - 1]; if (!l || Math.hypot(l[0] - p.x, l[1] - p.z) > 0.4) { if (verktyg === 'omrade' && punkter.length > 2 && Math.hypot(punkter[0][0] - p.x, punkter[0][1] - p.z) < 1.2) { avsluta(); return; } punkter.push([p.x, p.z]); ritaPre(); uppdatera(); } }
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
      if (a === 'ater') { andra(() => { sel.filter((f) => f.typ === 'grupp').forEach((f) => { const R = REG[f.gid]; R.hy = 0; this.placera(f.gid, R.cx, R.cz, 0); }); sel.filter((f) => f.typ === 'ikon').forEach((f) => { delete TL.ikoner[f.id]; }); }); return; }
      if (a === 'vag') { andra(() => sel.forEach((f) => { const c = mittPa(f); if (!c) return; const ang = naraVagVinkel(c[0], c[1]); if (ang === null) return; if (f.typ === 'grupp') { const g = REG[f.gid].g; this.placera(f.gid, g.position.x, g.position.z, narmast(g.rotation.y, ang)); } else { const u = TL[f.typ][f.i]; if (u && !u.p) u.r = +narmast(u.r || 0, ang).toFixed(3); } })); return; }
      const f = sel[0], u = TL[f.typ] && TL[f.typ][f.i];
      if (u && u.p && a === 'typ') { andra(() => { const lista = f.typ === 'omr' ? OMRVAL : Object.keys(LIN); u.t = lista[(lista.indexOf(u.t) + 1) % lista.length]; }); return; }
      andra(() => sel.forEach((q) => { if (q.typ === 'grupp') { const R = REG[q.gid]; if (!R) return; if (a === 'upp') satHojd(q.gid, (R.hy || 0) + 0.25); else if (a === 'rner') satHojd(q.gid, (R.hy || 0) - 0.25); else if (a === 'noll') satHojd(q.gid, 0); return; } const w = TL[q.typ] && TL[q.typ][q.i]; if (!w || w.p) return;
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
      if (ctrl && k === 'a') { e.preventDefault(); const ny = []; ['stugor', 'foremal', 'omr', 'linjer'].forEach((typ) => TL[typ].forEach((u, i) => { if (!last({ typ, i })) ny.push({ typ, i }); })); valj(ny); return; }
      if (k === 'enter' && punkter.length) { e.preventDefault(); avsluta(); return; }
      if (k === 'escape' && (punkter.length || sel.length || visaHjalp)) { e.preventDefault(); e.stopPropagation(); punkter = []; visaHjalp = false; ritaPre(); valj([]); return; }
      if ((k === 'backspace' || k === 'delete') && punkter.length) { e.preventDefault(); punkter.pop(); ritaPre(); uppdatera(); return; }
      if ((k === 'delete' || k === 'backspace') && sel.length) { e.preventDefault(); taBort(); return; }
      if (k.indexOf('arrow') === 0 && sel.length) { e.preventDefault(); const st = e.shiftKey ? 2 : 0.3; const a = Math.atan2(cam.position.x - ctl.target.x, cam.position.z - ctl.target.z); const f = { arrowup: [0, -1], arrowdown: [0, 1], arrowleft: [-1, 0], arrowright: [1, 0] }[k]; const c = Math.cos(a), s = Math.sin(a); puffa((f[0] * c + f[1] * s) * st, (-f[0] * s + f[1] * c) * st); return; }
      if (k === 'r' && verktyg === 'rad') { e.preventDefault(); radVinkel += (e.shiftKey ? 1 : -1) * Math.PI / 12; ritaPre(); uppdatera(); return; }
      if (k === 'r' && sel.length) { e.preventDefault(); atgard(e.shiftKey ? 'v' : 'h'); return; }
      if (k === 'r' && (verktyg === 'bygg' || verktyg === 'lager')) { e.preventDefault(); spokR += (e.shiftKey ? 1 : -1) * Math.PI / 12; spokUppdatera(); return; }
      if ((k === '+' || k === '-') && sel.some((f) => (f.typ === 'stugor' || f.typ === 'foremal'))) { e.preventDefault(); atgard(k === '+' ? 'storre' : 'mindre'); return; }
      if ((k === 'pageup' || k === 'pagedown') && sel.some((f) => f.typ !== 'ikon' && !(TL[f.typ] && TL[f.typ][f.i] && TL[f.typ][f.i].p))) { e.preventDefault(); atgard(k === 'pageup' ? 'upp' : 'rner'); return; }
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
    // ---- platsnummer från områdeskartan som lager på marken (lokalt tillägg 2026-12-08) ----
    // Ritas i webbläsaren från platserna som includes/karta3d.php skickar ([nr, x, z, pool], scenens meter), så lagret
    // följer modulen karta utan någon bildfil. Bara rutan runt platserna, så att siffrorna blir skarpa. Ligger ovanpå
    // husen (depthTest av) men under symbolerna och ringen.
    let pnMesh = null;
    this.platsnummer = (lista, pooler, pa) => {
      if (pa && !pnMesh && lista.length) {
        let x0 = 1e9, x1 = -1e9, z0 = 1e9, z1 = -1e9;
        lista.forEach((a) => { x0 = Math.min(x0, a[1]); x1 = Math.max(x1, a[1]); z0 = Math.min(z0, a[2]); z1 = Math.max(z1, a[2]); });
        x0 -= 3; x1 += 3; z0 -= 3; z1 += 3;
        const bw = x1 - x0, bh = z1 - z0, pxm = (tryck ? 3072 : 4096) / Math.max(bw, bh), cv = document.createElement('canvas');
        cv.width = Math.round(bw * pxm); cv.height = Math.round(bh * pxm);
        const c = cv.getContext('2d'), r = 0.95 * pxm; c.textAlign = 'center'; c.textBaseline = 'middle'; c.lineWidth = Math.max(2, 0.14 * pxm);
        lista.forEach((a) => {
          const px = (a[1] - x0) * pxm, py = (a[2] - z0) * pxm, nr = String(a[0]);
          c.beginPath(); c.arc(px, py, r, 0, Math.PI * 2); c.fillStyle = (pooler[a[3]] || {}).farg || '#035a92'; c.fill(); c.strokeStyle = '#ffffff'; c.stroke();
          c.fillStyle = '#ffffff'; c.font = '700 ' + Math.round(r * (nr.length > 3 ? 0.6 : nr.length > 2 ? 0.78 : 0.95)) + 'px Figtree, system-ui, sans-serif'; c.fillText(nr, px, py + r * 0.05);
        });
        const tx = new T.CanvasTexture(cv); tx.encoding = T.sRGBEncoding; tx.anisotropy = 8;
        const NX = Math.max(2, Math.round(bw / 1.5)), NZ = Math.max(2, Math.round(bh / 1.5)), g = new T.PlaneGeometry(bw, bh, NX, NZ); g.rotateX(-Math.PI / 2);
        const ps = g.attributes.position;
        for (let j = 0, k = 0; j <= NZ; j++) for (let i = 0; i <= NX; i++, k++) { const x = x0 + i / NX * bw, z = z0 + j / NZ * bh; ps.setXYZ(k, x, Math.max(H(x, z), 0.4) + 0.3, z); }
        ps.needsUpdate = true; g.computeBoundingSphere();
        pnMesh = new T.Mesh(g, new T.MeshBasicMaterial({ map: tx, transparent: true, depthTest: false, depthWrite: false }));
        pnMesh.renderOrder = 2; pnMesh.frustumCulled = false; sc.add(pnMesh);
      }
      if (pnMesh) pnMesh.visible = !!pa;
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
        : verktyg === 'rad' ? (punkter.length ? 'Klicka där raden ska sluta' + (RED.radAntal ? ' (' + RED.radAntal + ' st)' : '') + '. R vrider varje sak, Esc avbryter.' : 'Klicka där raden ska börja. R vrider varje sak.')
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
      const rader = [['V, B, G, O, L', 'Välj, Bygg, Rad, Område, Linjer'], ['Klick', 'Markera'], ['Shift + klick', 'Lägg till eller ta bort ur markeringen'], ['Shift + dra på tom yta', 'Markera flera med en ruta'], ['Dra', 'Flytta det markerade'], ['Shift + dra', 'Vrid'], ['R / Shift + R', 'Vrid 15°'], ['Page Up / Page Down', 'Höj och sänk'], ['+ / −', 'Större och mindre'], ['Piltangenter', 'Flytta lite (Shift: mer)'], ['Delete', 'Ta bort'], ['Ctrl + C / V', 'Kopiera och klistra in'], ['Ctrl + D', 'Duplicera'], ['Ctrl + A', 'Markera allt du lagt till'], ['Ctrl + Z / Y', 'Ångra och gör om'], ['T', 'Vy ovanifrån'], ['Enter / Esc', 'Avsluta / avbryt ritning'], ['Mellanslag', 'Flytta kartan i trädläget'], ['?', 'Visa den här rutan']];
      hjalpEl.innerHTML = '<div style="background:#fff; border-radius:14px; padding:18px 22px; max-width:440px; width:calc(100% - 40px); max-height:80%; overflow:auto; font:14px/1.4 Figtree, system-ui, sans-serif; color:#01243d; box-shadow:0 20px 50px rgba(1,36,61,.3)"><div style="display:flex; align-items:center; margin-bottom:8px"><p style="margin:0; flex:1; font-weight:700; font-size:17px">Kortkommandon</p><button type="button" data-stang style="border:0; background:#eef5fb; border-radius:8px; min-height:34px; padding:0 12px; font:inherit; font-weight:700; cursor:pointer">Stäng</button></div>' + rader.map(([a, b]) => '<div style="display:flex; gap:12px; padding:5px 0; border-top:1px solid #eef2f6"><span style="flex:0 0 150px; font-family:\'IBM Plex Mono\', monospace; font-size:12.5px; color:#035a92">' + a + '</span><span>' + b + '</span></div>').join('') + '</div>';
      hjalpEl.style.display = 'flex';
    };
    const F = "font-family:Figtree, system-ui, sans-serif;";
    const SVG = { valj: 'M6 3l12 8.5-5.5 1.2L9.5 18z', bygg: 'M3 11l9-7 9 7M5.5 9.5V20h13V9.5M10 20v-5h4v5', rad: 'M3 7h4v4H3zM10 7h4v4h-4zM17 7h4v4h-4zM3 16h18', omrade: 'M4 8l7-4 9 5-3 10-11-2z', linje: 'M3 20c5-1 4-8 9-9s4-7 9-8', trad: 'M12 3l6 8h-3.5l4 6h-13l4-6H6zM12 17v4', ikon: 'M12 21s-7-6.3-7-11a7 7 0 0114 0c0 4.7-7 11-7 11zM12 7.5a2.5 2.5 0 100 5 2.5 2.5 0 000-5z',
      las: 'M6 11h12v9H6zM8.5 11V8a3.5 3.5 0 017 0v3',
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
    const varUI = (k, m, f, pre, blandat) => { const V = VARIANTER[k]; return underrub('Modell') + rad(V.modeller.map(([q, n]) => knapp(n, 'data-' + pre + 'm="' + q + '"', m === q)).join('')) + underrub('Färg') + '<div style="display:flex; flex-wrap:wrap; gap:6px; margin:6px 0">' +
      (blandat ? '<button type="button" data-' + pre + 'f="blandat" aria-pressed="' + (f === 'blandat') + '" title="Blandade färger" style="' + F + 'height:30px; padding:0 10px; border-radius:999px; cursor:pointer; font-size:12.5px; font-weight:600; ' + (f === 'blandat' ? 'background:#035a92; color:#fff; border:1px solid #035a92;' : 'background:#fff; color:#035a92; border:1px solid #c9dded;') + '">Blandade</button>' : '') +
      V.farger.map(([q, n, c, c2]) => '<button type="button" data-' + pre + 'f="' + q + '" aria-pressed="' + (f === q) + '" aria-label="' + n + '" title="' + n + '" style="width:30px; height:30px; border-radius:50%; cursor:pointer; background:' + (c2 ? 'linear-gradient(180deg,' + c + ' 55%,' + c2 + ' 55%)' : c) + '; border:' + (f === q ? '3px solid #035a92' : '1px solid #b8c6d1') + '; box-shadow:' + (f === q ? '0 0 0 2px #fff inset' : 'none') + '"></button>').join('') + '</div>'; };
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
        if (PAST[bygg] && !temaNu().pask) o += tips('Påskpyntet syns bara när Påsk är på (under Tema, Vår).');
        if (HWT[bygg] && !temaNu().hw) o += tips('Pumpor och spöken syns bara när Halloween är på (under Tema).');
        if (JULT[bygg] && !temaNu().jul) o += tips('Julgranar och snögubbar syns bara när juldekorationerna är på (under Tema).');
        if (bygg === 'symbol') o += underrub('Kategori') + rad([['aktivitet', 'Aktiviteter och bad'], ['service', 'Service']].map(([k, t]) => knapp(t, 'data-nk="' + k + '"', nySymKat === k)).join('')) + underrub('Ikon') + '<div style="display:grid; grid-template-columns:repeat(6, 1fr); gap:4px">' + Object.keys(IKON).map((k) => '<button type="button" data-ni="' + k + '" aria-pressed="' + (nySymIkon === k) + '" title="' + k + '" style="aspect-ratio:1; border-radius:50%; cursor:pointer; display:flex; align-items:center; justify-content:center; ' + (nySymIkon === k ? 'background:' + KATF[nySymKat] + '; color:#fff; border:2px solid ' + KATF[nySymKat] + ';' : 'background:#fff; color:' + KATF[nySymKat] + '; border:1px solid #c9dded;') + '">' + svgIkon(IKON[k], 16) + '</button>').join('') + '</div>';
        if (VARIANTER[bygg]) o += varUI(bygg, valt(bygg).m, valt(bygg).f, 'vv', true);
        o += BYGG.map(([t, l]) => underrub(t) + '<div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:6px">' + l.map(([k, n]) => bibKort(k, n, bygg === k)).join('') + '</div>').join('');
      }
      if (verktyg === 'rad') o = underrub('Vad') + rad(RADTYPER.map(([k, n]) => knapp(n, 'data-rt="' + k + '"', radTyp === k)).join('')) + (radTyp.indexOf('stuga_') === 0 ? underrub('Färg') + rad([['rod', 'Röd'], ['mork', 'Mörk'], ['vit', 'Vit']].map(([k, t]) => knapp(t, 'data-sf="' + k + '"', stFarg === k)).join('')) : '') + (VARIANTER[radTyp] ? varUI(radTyp, valt(radTyp).m, valt(radTyp).f, 'vv', true) : '') + reglage('Avstånd', 'data-ra', 1, 10, 0.1, avstFor(radTyp), '<span data-ran style="min-width:34px; font-size:12.5px; font-weight:500; color:#5d6268">' + avstFor(radTyp) + '</span>') + underrub('Vridning på varje sak: ' + ((Math.round(radVinkel * 180 / Math.PI) % 360 + 360) % 360) + '°') + rad(atg('', 'data-a="radv" aria-label="Vrid åt vänster" title="Vrid åt vänster (Shift+R)"', '', 'vridv') + atg('', 'data-a="radh" aria-label="Vrid åt höger" title="Vrid åt höger (R)"', '', 'vridh') + atg('90°', 'data-a="rad90"') + atg('Vänd', 'data-a="radvand"')) + (radAvst ? rad(atg('Standardavstånd', 'data-a="radstd"')) : '') + tips('Klicka där raden börjar och där den slutar. Varje sak blir en egen som du kan flytta efteråt. Du kan fortfarande placera för hand med Bygg.') + (punkter.length ? rad(atg('Avbryt', 'data-a="avbryt"')) : '');
      if (verktyg === 'omrade') o = rad(OMRVAL.map((k) => knapp(OMR[k][0], 'data-ot="' + k + '"', omrTyp === k)).join('')) + tips('Skog ritar du med verktyget Träd.') + (punkter.length ? rad(atg('Klar (' + punkter.length + ' punkter)', 'data-a="klar"', 'prim') + atg('Avbryt', 'data-a="avbryt"')) : '');
      if (verktyg === 'linje') o = rad(atg(TL.las ? 'Vägar och stigar är låsta' : 'Lås vägar och stigar', 'data-a="las"', TL.las ? 'pa' : '', 'las')) + tips(TL.las ? 'Låsta vägar går inte att markera med Välj. Här i Linjer kan du fortfarande markera och ändra dem.' : '') + rad(Object.keys(LIN).map((k) => knapp(LIN[k], 'data-lt="' + k + '"', linTyp === k)).join('')) + (linTyp === 'brygga' ? reglage('Bredd', 'data-lb', 1, 5, 0.2, linBredd) : '') + (punkter.length ? rad(atg('Klar (' + punkter.length + ' punkter)', 'data-a="klar"', 'prim') + atg('Avbryt', 'data-a="avbryt"')) : '');
      if (verktyg === 'trad') o = rad([['g', 'Gran'], ['l', 'Lövträd'], ['x', 'Ta bort']].map(([k, t]) => knapp(t, 'data-tt="' + k + '"', tradTyp === k)).join('')) + reglage('Pensel', 'data-tp', 1, 12, 0.5, pensel) + (tradTyp !== 'x' ? reglage('Täthet', 'data-td', 1, 5, 1, tathet, '<span data-tdn style="min-width:76px; font-size:12.5px; font-weight:500; color:#5d6268">' + TATN[tathet - 1] + '</span>') : '');
      if (o) h += ruta(o);
      // markerat
      const valda = sel.filter(finns);
      if (valda.length) {
        let m = '', mVar = '';
        const skalRad = (k) => '<div style="display:flex; align-items:center; gap:6px; margin:6px 0"><span style="' + F + 'font-size:13.5px; font-weight:600; min-width:96px">Storlek: ' + Math.round(k * 100) + ' %</span>' + atg('−', 'data-a="mindre" aria-label="Mindre" title="Mindre (−)"') + atg('+', 'data-a="storre" aria-label="Större" title="Större (+)"') + (Math.abs(k - 1) > 0.001 ? atg('100 %', 'data-a="skala1"') : '') + '</div>';
        if (valda.length > 1) {
          { const u0 = valda[0].typ === 'foremal' && TL.foremal[valda[0].i], va = u0 && varAv(u0); if (va && valda.every((q) => q.typ === 'foremal' && TL.foremal[q.i] && typVar(TL.foremal[q.i].t) === va.k)) mVar = varUI(va.k, va.m, va.f, 'sv', true); }
          m += '<p style="' + F + 'margin:0 0 4px; font-weight:700">' + valda.length + ' markerade</p>' + rad(atg('', 'data-a="v" aria-label="Vrid åt vänster" title="Vrid åt vänster (Shift+R)"', '', 'vridv') + atg('', 'data-a="h" aria-label="Vrid åt höger" title="Vrid åt höger (R)"', '', 'vridh') + atg('Mot väg', 'data-a="vag"', '', 'vag')) + '<div style="display:flex; align-items:center; gap:6px; margin:6px 0"><span style="' + F + 'font-size:13.5px; font-weight:600; min-width:96px">Höjd</span>' + atg('', 'data-a="rner" aria-label="Sänk" title="Sänk (Page Down)"', '', 'ner') + atg('', 'data-a="upp" aria-label="Höj" title="Höj (Page Up)"', '', 'upp') + atg('Marken', 'data-a="noll"') + '</div>' + (valda.some((q) => q.typ === 'stugor' || q.typ === 'foremal') ? '<div style="display:flex; align-items:center; gap:6px; margin:6px 0"><span style="' + F + 'font-size:13.5px; font-weight:600; min-width:96px">Storlek</span>' + atg('−', 'data-a="mindre" aria-label="Mindre"') + atg('+', 'data-a="storre" aria-label="Större"') + atg('100 %', 'data-a="skala1"') + '</div>' : '') + mVar + rad(atg('Duplicera', 'data-a="dup"', '', 'dup') + atg('Ta bort', 'data-a="bort"', 'fara', 'tom'));
        } else {
          const f = valda[0];
          if (f.typ === 'grupp' || f.typ === 'ikon') {
            const s = f.typ === 'ikon' ? ikonSprite(f.id) : sprites.find((q) => q.userData.grupp === f.gid), p = s ? s.userData.p : null, ny = f.typ === 'ikon' && TL.poi.nya.some((q) => q.id === f.id);
            m += '<p style="' + F + 'margin:0 0 6px; font-weight:700; display:flex; align-items:center; gap:8px">' + (p ? ikonRund(p, KATF[p.kat] || '#5a6168', false) : '') + esc(namnPa(f)) + '</p>';
            m += rad((f.typ === 'grupp' ? atg('', 'data-a="v" aria-label="Vrid åt vänster" title="Vrid åt vänster"', '', 'vridv') + atg('', 'data-a="h" aria-label="Vrid åt höger" title="Vrid åt höger"', '', 'vridh') + atg('Mot väg', 'data-a="vag"', '', 'vag') : '') + (!ny ? atg('Ursprunglig plats', 'data-a="ater"') : ''));
            if (f.typ === 'grupp') { const hs = Math.round((REG[f.gid].hy || 0) / 0.25); m += '<div style="display:flex; align-items:center; gap:6px; margin:6px 0">' + '<span style="' + F + 'font-size:13.5px; font-weight:600; min-width:96px">Höjd: ' + (hs > 0 ? '+' : '') + hs + ' steg</span>' + atg('', 'data-a="rner" aria-label="Sänk" title="Sänk"', '', 'ner') + atg('', 'data-a="upp" aria-label="Höj" title="Höj"', '', 'upp') + (hs ? atg('Marken', 'data-a="noll"') : '') + '</div>'; }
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
            if (u.p && VARIANT[u.t]) m += underrub('Typ av platser') + rad(VARIANT[u.t].map(([k, t]) => knapp(t, 'data-ov="' + k + '"', (u.v || 'blandat') === k)).join(''));
            if (u.p) m += tips('Dra i de blå hörnen för att ändra formen. Klicka på en orange punkt för att lägga till ett hörn, Shift-klicka på ett hörn för att ta bort det.') + rad(atg('Byt typ', 'data-a="typ"') + atg('Duplicera', 'data-a="dup"', '', 'dup') + atg('Ta bort', 'data-a="bort"', 'fara', 'tom'));
            else {
              m += rad(atg('', 'data-a="v" aria-label="Vrid åt vänster" title="Vrid åt vänster (Shift+R)"', '', 'vridv') + atg('', 'data-a="h" aria-label="Vrid åt höger" title="Vrid åt höger (R)"', '', 'vridh') + atg('Mot väg', 'data-a="vag"', '', 'vag'));
              const stg = Math.round((u.y || 0) / 0.25);
              m += '<div style="display:flex; align-items:center; gap:6px; margin:6px 0">' + '<span style="' + F + 'font-size:13.5px; font-weight:600; min-width:96px">Höjd: ' + (stg > 0 ? '+' : '') + stg + ' steg</span>' + atg('', 'data-a="rner" aria-label="Sänk" title="Sänk"', '', 'ner') + atg('', 'data-a="upp" aria-label="Höj" title="Höj"', '', 'upp') + (stg ? atg('Marken', 'data-a="noll"') : '') + '</div>';
              if (u.s) m += underrub('Storlek') + rad([['s', 'Liten'], ['m', 'Mellan'], ['l', 'Stor']].map(([k, t]) => knapp(t, 'data-us="' + k + '"', u.s === k)).join('')) + underrub('Färg') + rad([['rod', 'Röd'], ['mork', 'Mörk'], ['vit', 'Vit']].map(([k, t]) => knapp(t, 'data-uf="' + k + '"', u.f === k)).join(''));
              { const va = varAv(u); if (va && valda.every((q) => q.typ === 'foremal' && TL.foremal[q.i] && typVar(TL.foremal[q.i].t) === va.k)) m += varUI(va.k, va.m, va.f, 'sv', false); }
              m += skalRad(u.k || 1);
              m += '<label class="k3d-falt">Namn</label><input type="text" data-un="namn" value="' + esc(u.namn || '') + '" placeholder="' + esc(f.typ === 'stugor' ? STUGA[u.s][3] : (FOREMAL[u.t] || u.t)) + '">';
              m += '<label class="k3d-falt">Nummer' + (TL.nrVisa ? '' : ' (visas när nummer är påslaget under Mer)') + '</label><input type="text" data-un value="' + esc(u.n || '') + '" placeholder="t.ex. 17">';
              m += rad(atg('Duplicera', 'data-a="dup"', '', 'dup') + atg('Ta bort', 'data-a="bort"', 'fara', 'tom'));
            }
          }
        }
        h += rub('MARKERAT') + ruta(m, VARM);
      } else if (verktyg === 'valj') h += ruta(tips('Klicka på en byggnad, en symbol eller något du har lagt till. Shift-klick markerar flera, och Shift och dra på tom yta markerar med en ruta.'));
      // tema
      {
        const t = temaInst(), nu = temaNu(), dv = (s0, nasta) => { const y = new Date().getFullYear() + (nasta ? 1 : 0); const m = /^(\d{1,2})-(\d{1,2})$/.exec(s0); return m ? y + '-' + String(m[1]).padStart(2, '0') + '-' + String(m[2]).padStart(2, '0') : ''; };
        const datum = (namn, a, b, fr, ti) => '<div style="display:grid; grid-template-columns:auto 1fr; gap:4px 8px; align-items:center; margin:6px 0; font-size:13px"><span style="' + F + 'font-weight:600; grid-column:1/3">' + namn + '</span><span style="' + F + '">Från</span><input type="date" ' + a + ' value="' + dv(fr) + '" style="' + F + 'font-size:13px; padding:4px 6px; border:1px solid #c9dded; border-radius:6px"><span style="' + F + '">Till</span><input type="date" ' + b + ' value="' + dv(ti, mmdd(ti) < mmdd(fr)) + '" style="' + F + 'font-size:13px; padding:4px 6px; border:1px solid #c9dded; border-radius:6px"></div>';
        let tm = rad([['var', 'Vår'], ['sommar', 'Sommar'], ['host', 'Höst'], ['vinter', 'Vinter'], ['auto', 'Automatiskt']].map(([k, n]) => knapp(n, 'data-tl="' + k + '"', t.lage === k)).join(''));
        const kryss = (attr, pa, namn) => '<label style="' + F + 'display:flex; gap:8px; align-items:center; font-size:13.5px; margin:6px 0"><input type="checkbox" ' + attr + ' ' + (pa ? 'checked' : '') + ' style="accent-color:#035a92"> ' + namn + '</label>';
        if (t.lage === 'var' || t.lage === 'auto') tm += kryss('data-tpa', t.pa, 'Påsk');
        if (t.lage === 'host' || t.lage === 'auto') tm += kryss('data-thw', t.hw, 'Halloween');
        if (t.lage === 'vinter' || t.lage === 'auto') tm += kryss('data-tj', t.jul, 'Juldekorationer');
        if (t.lage === 'auto' && t.pa) { const E = paskdag(new Date().getFullYear()), E2 = paskdag(new Date().getFullYear() + 1), fm = (d) => d.getDate() + '/' + (d.getMonth() + 1); tm += underrub('Påsk') + rad([['pask', 'Påskveckan varje år'], ['egna', 'Egna datum']].map(([k, n]) => knapp(n, 'data-tpd="' + k + '"', t.pd === k)).join('')) + (t.pd === 'egna' ? datum('', 'data-tpf', 'data-tpt2', t.pf, t.pt) : tips('Från palmsöndagen till annandag påsk. Påskdagen är ' + fm(E) + ' i år och ' + fm(E2) + ' nästa år.')); }
        if (t.lage === 'auto') tm += datum('Vår', 'data-tsf', 'data-tst', t.sf, t.st);
        if (t.lage === 'auto') tm += datum('Höst', 'data-thf', 'data-tht', t.hf, t.ht) + (t.hw ? datum('Halloween', 'data-twf', 'data-twt', t.wf, t.wt) : '') + datum('Vinter', 'data-tvf', 'data-tvt', t.vf, t.vt) + (t.jul ? datum('Juldekorationer', 'data-tjf', 'data-tjt', t.jf, t.jt) : '') + tips('Datumen gäller varje år. Utanför vår, höst och vinter visas sommar.');
        { const sh = solHojd(nuTid()), pk = Math.round(nu.mk * 100), kl = nuTid(), kls = String(kl.getHours()).padStart(2, '0') + ':' + String(kl.getMinutes()).padStart(2, '0');
          tm += underrub('Mörker') + rad([['manuell', 'Manuellt'], ['sol', 'Efter solen']].map(([k, n]) => knapp(n, 'data-tml="' + k + '"', t.ml === k)).join(''));
          if (t.ml === 'sol') tm += reglage('Mörkast', 'data-tmx', 0, 100, 5, t.mx, '<span data-tmxn style="min-width:38px; font-size:12.5px; font-weight:500; color:#5d6268">' + t.mx + ' %</span>') + tips('Solen står ' + Math.abs(Math.round(sh)) + '° ' + (sh < 0 ? 'under' : 'över') + ' horisonten vid ' + kls + ', så kartan är ' + pk + ' % mörk. Mörkast blir det när solen är 10° under horisonten. Besökarna får mörkret efter sin egen klocka.');
          else tm += reglage('Mörker', 'data-tmk', 0, 100, 5, t.mk, '<span data-tmkn style="min-width:38px; font-size:12.5px; font-weight:500; color:#5d6268">' + t.mk + ' %</span>');
          tm += underrub('Sol och skuggor') + rad([['klocka', 'Följer klockan'], ['fast', 'Fast']].map(([k, n]) => knapp(n, 'data-tsl="' + k + '"', (t.sl || 'klocka') === k)).join(''));
          const kd = nuTid(), un = solUppNed(kd), hm = (m) => String(Math.floor(m / 60)).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0'), dagNr = Math.round((new Date(kd.getFullYear(), kd.getMonth(), kd.getDate()) - new Date(kd.getFullYear(), 0, 0)) / 864e5), dagTxt = kd.getDate() + ' ' + ['jan', 'feb', 'mar', 'apr', 'maj', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'][kd.getMonth()];
          if (t.ml === 'sol' || t.sl !== 'fast') tm += reglage('Visa datum', 'data-tdag', 1, 365, 1, dagNr, '<span data-tdagn style="min-width:46px; font-size:12.5px; font-weight:500; color:#5d6268">' + dagTxt + '</span>') + tips('Den ' + dagTxt + ' går solen upp ' + hm(un.upp) + ' och ner ' + hm(un.ned) + ', och står som högst ' + Math.round(un.max) + '°.');
          if (t.ml === 'sol' || t.sl !== 'fast') tm += reglage('Visa klockan', 'data-tpt', 0, 23.75, 0.25, provTid === null ? kl.getHours() + kl.getMinutes() / 60 : provTid, '<span data-tptn style="min-width:42px; font-size:12.5px; font-weight:500; color:#5d6268">' + kls + '</span>') + ((provTid !== null || provDag !== null) ? rad(atg('Tillbaka till nu', 'data-a="tidnu"')) : '') + tips(t.sl !== 'fast' ? 'Skuggorna vandrar med den verkliga solen över Dragsö. Lägre än 10° går solen inte, så skuggorna blir aldrig orimligt långa. På natten står den kvar där den gick ner eller kommer upp. ' + ((provTid !== null || provDag !== null) ? 'Datum och klockslag är bara en förhandsvisning och sparas inte.' : 'Dra i reglaget för att se andra tider.') : ((provTid !== null || provDag !== null) ? 'Datum och klockslag är bara en förhandsvisning och sparas inte.' : 'Dra i reglaget för att se mörkret vid andra tider.'));
          else tm += tips('Solen står still i sydväst, som tidigare.'); }
        tm += tips('Visas i dag: ' + (nu.vinter ? 'vinter' : nu.host ? 'höst' : nu.var ? 'vår' : 'sommar') + (nu.jul ? ' med juldekorationer' : '') + (nu.hw ? ' med Halloween' : '') + (nu.pask ? ' med påskpynt' : '') + '.');
        h += rub('TEMA') + ruta(tm);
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
      h += '<div style="margin-top:14px; padding-top:10px; border-top:1px solid #dbe6ee; display:grid; grid-template-columns:1fr 1fr; gap:6px">' + atg('Ångra', 'data-a="angra" title="Ctrl+Z"', '', 'angra', !bak.length) + atg('Gör om', 'data-a="gorom" title="Ctrl+Y"', '', 'gorom', !fram.length) + atg('Ovanifrån', 'data-a="ovan" title="T"', ovanifran ? 'pa' : '', 'ovan') + atg(TL.las ? 'Vägar låsta' : 'Lås vägar', 'data-a="las" title="Lås vägar och stigar så att de inte markeras av misstag"', TL.las ? 'pa' : '', 'las') + atg(RED.original ? 'Visa ändringar' : 'Visa original', 'data-a="orig"', RED.original ? 'pa' : '', 'ogon') + '</div>';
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
    let textFore = false, mkFore = false;
    panel.addEventListener('change', (e) => { const dd = e.target.dataset; if (dd.tmk !== undefined || dd.tmx !== undefined) mkFore = false; if (dd.tpt !== undefined || dd.tdag !== undefined) uppdatera(); });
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
      if (d.tpa !== undefined) { const v = e.target.checked; andra(() => { TL.tema = Object.assign(temaInst(), { pa: v }); if (v) laggTillPask(); }); return; }
      if (d.thw !== undefined) { const v = e.target.checked; andra(() => { TL.tema = Object.assign(temaInst(), { hw: v }); if (v) laggTillHw(); }); return; }
      if (d.tmx !== undefined) { if (!mkFore) { fore(); mkFore = true; } TL.tema = Object.assign(temaInst(), { mx: +e.target.value }); const sp = panel.querySelector('[data-tmxn]'); if (sp) sp.textContent = e.target.value + ' %'; applTema(); this.spara(); lokalSpara(); return; }
      if (d.tdag !== undefined) { provDag = +e.target.value; const sp = panel.querySelector('[data-tdagn]'); if (sp) { const kd = nuTid(); sp.textContent = kd.getDate() + ' ' + ['jan', 'feb', 'mar', 'apr', 'maj', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'][kd.getMonth()]; } applTema(); return; }
      if (d.tpt !== undefined) { provTid = +e.target.value; const sp = panel.querySelector('[data-tptn]'); if (sp) sp.textContent = String(Math.floor(provTid)).padStart(2, '0') + ':' + String(Math.round((provTid % 1) * 60)).padStart(2, '0'); applTema(); return; }
      if (d.tmk !== undefined) { if (!mkFore) { fore(); mkFore = true; } TL.tema = Object.assign(temaInst(), { mk: +e.target.value }); const sp = panel.querySelector('[data-tmkn]'); if (sp) sp.textContent = e.target.value + ' %'; applTema(); this.spara(); lokalSpara(); return; }
      if (d.tj !== undefined) { const v = e.target.checked; andra(() => { TL.tema = Object.assign(temaInst(), { jul: v }); if (v) laggTillJul(); }); return; }
      if (d.tvf !== undefined || d.tvt !== undefined || d.tjf !== undefined || d.tjt !== undefined || d.thf !== undefined || d.tht !== undefined || d.twf !== undefined || d.twt !== undefined || d.tpf !== undefined || d.tpt2 !== undefined || d.tsf !== undefined || d.tst !== undefined) { const m = /^\d{4}-(\d{2})-(\d{2})$/.exec(e.target.value); if (!m) return; const v = +m[1] + '-' + +m[2], k = d.tvf !== undefined ? 'vf' : d.tvt !== undefined ? 'vt' : d.tjf !== undefined ? 'jf' : d.tjt !== undefined ? 'jt' : d.thf !== undefined ? 'hf' : d.tht !== undefined ? 'ht' : d.twf !== undefined ? 'wf' : d.twt !== undefined ? 'wt' : d.tpf !== undefined ? 'pf' : d.tpt2 !== undefined ? 'pt' : d.tsf !== undefined ? 'sf' : 'st'; andra(() => { TL.tema = Object.assign(temaInst(), { [k]: v }); }); return; }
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
      if (d.rt) { radTyp = d.rt; radAvst = 0; radVinkel = radStd(radTyp); ritaPre(); uppdatera(); return; }
      if (d.nk) { nySymKat = d.nk; spokBort(); uppdatera(); return; }
      if (d.ni) { nySymIkon = d.ni; uppdatera(); return; }
      if (d.ot) { omrTyp = d.ot; uppdatera(); return; }
      if (d.lt) { linTyp = d.lt; uppdatera(); return; }
      if (d.tt) { tradTyp = d.tt; uppdatera(); return; }
      if (d.vvm || d.vvf) { const k = verktyg === 'rad' ? radTyp : bygg; if (!VARIANTER[k]) return; if (d.vvm) valt(k).m = d.vvm; if (d.vvf) valt(k).f = d.vvf; spokBort(); ritaPre(); uppdatera(); return; }
      if (d.svm || d.svf) { andra(() => sel.forEach((f) => { const u = f.typ === 'foremal' && TL.foremal[f.i]; const va = u && varAv(u); if (!va) return; u.t = va.k; u.m = d.svm || va.m; u.f = d.svf ? (d.svf === 'blandat' ? fargFor(va.k, 'blandat', Math.floor(Math.random() * 12)) : d.svf) : va.f; })); return; }
      if (d.tpd) { andra(() => { TL.tema = Object.assign(temaInst(), { pd: d.tpd }); }); return; }
      if (d.tml) { andra(() => { TL.tema = Object.assign(temaInst(), { ml: d.tml }); }); return; }
      if (d.tsl) { andra(() => { TL.tema = Object.assign(temaInst(), { sl: d.tsl }); }); return; }
      if (d.tl) { andra(() => { TL.tema = Object.assign(temaInst(), { lage: d.tl }); }); return; }
      if (d.ov) { andra(() => sel.forEach((f) => { const u = TL[f.typ] && TL[f.typ][f.i]; if (u && u.p && VARIANT[u.t]) u.v = d.ov; })); return; }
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
      else if (a === 'grupper') andra(() => { Object.keys(REG).forEach((g) => { const R = REG[g], S = R.start || { x: R.cx, z: R.cz, r: 0 }; R.hy = S.y || 0; this.placera(g, S.x, S.z, S.r); }); });
      else if (a === 'ov') { ovVisa = !ovVisa; ovUppdatera(); uppdatera(); }
      else if (a === 'ovjust') { ovJustera = !ovJustera; uppdatera(); }
      else if (a === 'radvand' || a === 'rad90' || a === 'radv' || a === 'radh') { radVinkel += a === 'radvand' ? Math.PI : a === 'rad90' ? Math.PI / 2 : (a === 'radv' ? 1 : -1) * Math.PI / 12; ritaPre(); uppdatera(); tipsTxt(); }
      else if (a === 'radstd') { radAvst = 0; ritaPre(); uppdatera(); }
      else if (a === 'ikonreset') andra(() => { TL.ikoner = {}; });
      else if (a === 'lageralla') { andra(() => { TL.lager.slice().forEach((id) => { const it = itemFor(id); if (it && it.gid && REG[it.gid]) { const R = REG[it.gid]; this.placera(it.gid, R.cx, R.cz, 0); } delete TL.ikoner[id]; }); TL.lager = []; }); setVerktyg('valj'); }
      else if (a === 'lokalja') { const dd = lokalErbjud; lokalErbjud = null; laddaIn(dd.lagen || {}, dd.tillagg || {}); }
      else if (a === 'lokalnej') { lokalErbjud = null; try { window.localStorage.removeItem(LNYCKEL); } catch (er) {} uppdatera(); }
      else if (a === 'tom') { visaTom = !visaTom; uppdatera(); }
      else if (a === 'las') { andra(() => { TL.las = TL.las ? 0 : 1; }); sel = sel.filter((f) => !last(f)); ritaHandtag(); uppdatera(); }
      else if (a === 'tidnu') { provTid = null; provDag = null; applTema(); uppdatera(); }
      else if (a === 'tomnej') { visaTom = false; uppdatera(); }
      else if (a === 'forgott') { visaForGott = sel[0] && sel[0].gid || ''; forGottOk = false; uppdatera(); }
      else if (a === 'forgottnej') { visaForGott = ''; uppdatera(); }
      else if (a === 'forgottja') { const g = visaForGott; visaForGott = ''; if (forGottOk) taBortForGott(g); forGottOk = false; }
      else if (a === 'aterbort') { visaMer = false; andra(() => { TL.borttagna = []; }); }
      else if (a.indexOf('grund:') === 0) { const k = a.slice(6), nu = TL.bas && (TL.bas.grund === 'data' || TL.bas.grund === 'ritad') ? TL.bas.grund : 'prototyp'; visaGrund = k === nu ? '' : k; grundEgna = false; uppdatera(); }
      else if (a === 'grundnej') { visaGrund = ''; uppdatera(); }
      else if (a === 'grundja') { const k = visaGrund; visaGrund = ''; sel = []; andra(() => { if (grundEgna) { const poi = TL.poi, ul = TL.underlag, nr = TL.nrVisa, gn = TL.gnamn, bt = TL.borttagna; Object.assign(TL, tom()); TL.poi = poi; TL.underlag = ul; TL.nrVisa = nr; TL.gnamn = gn; TL.borttagna = bt; TL.pk = 1; } if (k === 'prototyp') { TL.bas = {}; TL.lager = []; } else { TL.bas = { rensa: true, grund: k }; TL.lager = ITEMS.map((i) => i.id); } }); }
      else if (a === 'tomja') { visaTom = false; visaMer = false; andra(() => { const poi = TL.poi, ul = TL.underlag, gn = TL.gnamn, bt = TL.borttagna, gl = TL.linjer.filter((l) => l.g), vg = TL.vg, tm = TL.tema, jp = TL.julp, hp = TL.hwp, pp = TL.pap; Object.assign(TL, tom()); TL.poi = poi; TL.underlag = ul; TL.gnamn = gn; TL.borttagna = bt; TL.pk = 1; TL.linjer = gl; TL.vg = vg; TL.tema = tm; TL.julp = jp; TL.hwp = hp; TL.pap = pp; TL.lager = ITEMS.map((i) => i.id); TL.bas = Object.assign(tomScen ? { rensa: true } : {}, TL.bas.grund ? { grund: TL.bas.grund } : {}); }); valj([]); lagerVal = TL.lager[0]; setVerktyg('lager'); }
      else if (a === 'original') { visaTom = false; visaMer = false; andra(() => { Object.assign(TL, tom()); laggTillP(); laggTillV(); Object.keys(REG).forEach((g) => { REG[g].hy = 0; this.placera(g, REG[g].cx, REG[g].cz, 0); }); }); valj([]); setVerktyg('valj'); }
      else atgard(a);
    });
    const setVerktyg = (v) => { verktyg = v; this._verktyg = v; if (v === 'bygg') laddaAlla(); if (v === 'lager' && !lagerVal) lagerVal = TL.lager[0] || ''; punkter = []; RED.musPunkt = null; RED.radAntal = 0; spokBort(); spokGom(); hover = null; ritaPre(); if (v !== 'valj') { sel = []; ritaHandtag(); if (this.state.flyttVal) this.setState({ flyttVal: '', flyttNamn: '' }); } musNy = true; uppdatera(); };
    RED.visa = (on) => { if (!on && (provTid !== null || provDag !== null)) { provTid = null; provDag = null; applTema(); }
      if (!on) { punkter = []; ritaPre(); sel = []; ritaHandtag(); spokBort(); spokGom(); hover = null; visaHjalp = false; ritaHjalp(); if (ovanifran) vaxlaOvan(); }
      ovUppdatera(); uppdatera();
    };
    RED.upd = () => {};
    RED.rita = rita;
    if (TL.tema && TL.tema.jul && !TL.julp) { laggTillJul(); this._tlSparad = JSON.stringify(TL); }
    if (TL.tema && TL.tema.pa && !TL.pap) { laggTillPask(); this._tlSparad = JSON.stringify(TL); }
    if (TL.tema && TL.tema.hw && !TL.hwp) { laggTillHw(); this._tlSparad = JSON.stringify(TL); }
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
    // spara batteri: rita inte när fliken är dold eller kartan ligger utanför bild; sänk bildfrekvensen i vila
    const vaka = () => { if (this._vantar && !this._paus && !this._dold && this._loop) { this._vantar = false; this._loop(); } };
    this._dold = !!document.hidden; this._synlig = true; this._akt = performance.now();
    this._vis = () => { this._dold = !!document.hidden; if (!this._dold) { this._akt = performance.now(); vaka(); } };
    document.addEventListener('visibilitychange', this._vis);
    if (window.IntersectionObserver) { this._io = new IntersectionObserver((es) => { const sy = es.some((e) => e.isIntersecting); if (sy === this._synlig) return; this._synlig = sy; if (sy) { this._akt = performance.now(); vaka(); } }); this._io.observe(cv); }
    const vak = () => { this._akt = performance.now(); };
    ['pointerdown', 'pointermove', 'wheel', 'touchstart', 'keydown'].forEach((n) => cv.addEventListener(n, vak, { passive: true }));
    document.addEventListener('keydown', vak);
    ctl.addEventListener('change', vak);
    this.synka();
    // loop
    const GRANS = { x1: 15, x2: 210, z1: 12, z2: 158 };
    const klocka = new T.Clock();
    const ease = (t) => t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
    let senastRitad = 0;
    const loop = (ts) => {
      if (this._stopp) return;
      if (this._paus || this._dold || !this._synlig) { this._vantar = true; return; }
      requestAnimationFrame(loop);
      // i vila (ingen rör kartan, inget flyg, inte redigeringsläge): ca 24 bilder per sekund
      const nuT = ts || performance.now();
      if (!this._flytt && !this._tween && nuT - this._akt > 2500 && nuT - senastRitad < 38) return;
      senastRitad = nuT;
      const dt = Math.min(0.05, klocka.getDelta()), t = klocka.elapsedTime;
      if (this._tween) {
        const tw = this._tween; tw.t = lugn ? 1 : Math.min(1, tw.t + dt / 0.9); const k = ease(tw.t);
        ctl.target.lerpVectors(tw.fT, tw.tT, k); cam.position.lerpVectors(tw.fP, tw.tP, k);
        if (tw.t >= 1) this._tween = null;
      }
      sprites.forEach((s) => {
        const u = s.userData; const cur = s.scale.y; const nx = cur + (u.mal - cur) * Math.min(1, dt * 10);
        s.scale.set(nx * 128 / 150, nx, 1);
        s.position.y = u.by + (lugn ? 0 : Math.sin(t * 1.3 + u.i) * 0.22);
      });
      if (!lugn) GTID.value = t;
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
      if (this._markTick) this._markTick(t);
      ctl.update();
      if (this.onKompass) { const th = ctl.getAzimuthalAngle(), grad = Math.atan2(Math.cos(th), -Math.sin(th)) * 180 / Math.PI; if (this._kg === undefined || Math.abs(grad - this._kg) > 0.4) { this._kg = grad; this.onKompass(grad); } }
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
  aterstall(gid) { const R = this._reg && this._reg[gid]; if (!R) return; const B = R.start || { x: R.cx, z: R.cz, r: 0 }; R.hy = B.y || 0; this.placera(gid, B.x, B.z, B.r); this.spara(); }
  aterstallAlla() { if (!this._reg) return; Object.keys(this._reg).forEach((gid) => { const R = this._reg[gid]; const B = R.start || { x: R.cx, z: R.cz, r: 0 }; R.hy = B.y || 0; this.placera(gid, B.x, B.z, B.r); }); this.spara(); }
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
  var KAT = { aktivitet: t('aktivitet'), service: t('service') };
  var FARG = { aktivitet: '#0277c4', service: '#01243d' };

  function ikon(k, s) { return '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + IKON[k] + '</svg>'; }
  function el(tag, cls, html) { var e = document.createElement(tag); if (cls) e.className = cls; if (html != null) e.innerHTML = html; return e; }
  function laddaSkript(src) { return new Promise(function (ok, fel) { var s = document.createElement('script'); s.src = src; s.async = false; s.onload = ok; s.onerror = function () { fel(new Error('Kunde inte ladda ' + src)); }; document.head.appendChild(s); }); }
  function laddaCss() { if (document.querySelector('link[data-k3d]')) return; var l = document.createElement('link'); l.rel = 'stylesheet'; l.href = BAS + 'karta3d.css' + VER; l.setAttribute('data-k3d', ''); document.head.appendChild(l); }

  laddaCss();

  /* ---- fliken ---- */
  var flik = null;
  if (CFG.flik !== false) {
    flik = el('button', 'k3d-flik', ikon('karta', 20) + '<span>' + t('flik') + '</span>');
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
    menyKnapp.setAttribute('aria-label', t('flik'));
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
      '<div class="k3d-titel"><p class="k3d-etikett">' + t('etikett') + '</p><h2 id="k3d-rubrik">' + t('rubrik') + '</h2></div>' +
      '<div class="k3d-chips" role="group" aria-label="' + t('visa') + '"></div>' +
      '<button type="button" class="k3d-lista-knapp" aria-expanded="false" aria-controls="k3d-lista">' + t('lista') + '</button>' +
      '<button type="button" class="k3d-stang" aria-label="' + t('stang') + '">' + ikon('stang', 22) + '</button>' +
      (REDIGERA ? '<div class="k3d-redbar"><p class="k3d-redbar-rubrik">REDIGERAR KARTAN</p><p class="k3d-flytt-status" role="status" aria-live="polite"></p><span class="k3d-redbar-luft"></span>' +
        (SPARA_URL ? '<button type="button" data-f="utkast" class="k3d-redbar-utkast" title="Sparas men syns bara för redaktörer">Spara utkast</button><button type="button" data-f="spara" class="k3d-flytt-spara" title="Sparas och syns för alla besökare">Publicera</button>' : '') + '<button type="button" data-f="klar" class="k3d-redbar-klar">Klar</button></div>' : '') +
    '</div>' +
    '<div class="k3d-kropp">' +
      '<aside class="k3d-lista" id="k3d-lista" aria-label="' + t('allaPlatser') + '">' +
        '<div class="k3d-sok-ruta"><label class="k3d-sok-etikett" for="k3d-sok">' + t('sokEtikett') + '</label><input id="k3d-sok" class="k3d-sok" type="search" autocomplete="off" spellcheck="false" placeholder="' + t('sok') + '" aria-controls="k3d-sok-lista"><ul class="k3d-sok-lista" id="k3d-sok-lista" hidden></ul></div>' +
        (REDIGERA ? '<div class="k3d-red-dock" data-red-dock></div>' : '') +
      '</aside>' +
      '<div class="k3d-karta">' +
        '<canvas class="k3d-duk" role="img" aria-label="' + t('duk') + '"></canvas>' +
        '<p class="k3d-tips"><span class="k3d-tips-dator">' + t('tipsD') + '</span><span class="k3d-tips-mobil">' + t('tipsM') + '</span></p>' +
        '<div class="k3d-kompass" role="img" aria-label="' + t('norr') + '" title="' + t('norr') + '"><svg viewBox="0 0 40 40" aria-hidden="true"><path d="M20 11 L26 26 L20 22 L14 26 Z" fill="#c0392b"></path><path d="M20 37 L26 26 L20 22 L14 26 Z" fill="#9aa3a8"></path><text x="20" y="9" text-anchor="middle" font-size="8" font-weight="700" fill="#c0392b" font-family="Figtree, system-ui, sans-serif">N</text></svg></div>' +
        '<div class="k3d-laddar" role="status">' + t('laddar') + '</div>' +
        '<div class="k3d-fel" hidden>' + t('fel') + '</div>' +
        '<div class="k3d-verktyg">' +
          '<button type="button" data-k3d="in" aria-label="' + t('zin') + '">+</button>' +
          '<button type="button" data-k3d="ut" aria-label="' + t('zut') + '">−</button>' +
          '<button type="button" data-k3d="hem" aria-label="' + t('hem') + '">' + ikon('hem', 20) + '</button>' +
        '</div>' +
        '<div class="k3d-kort" role="region" aria-live="polite" hidden></div>' +
        '<div class="k3d-vyer" role="group" aria-label="' + t('vyer') + '">' +
          '<button type="button" data-vy="hem">' + t('vOversikt') + '</button>' +
          '<button type="button" data-vy="sandstranden">' + t('vStranden') + '</button>' +
          '<button type="button" data-vy="lekplatsen">' + t('vLek') + '</button>' +
          '<button type="button" data-vy="bryggan">' + t('vBryggan') + '</button>' +
        '</div>' +
        (REDIGERA ? '<button type="button" class="k3d-flytt-knapp" aria-pressed="false">Redigera kartan</button>' +
          '' : '') +
      '</div>' +
    '</div>';
  if (REDIGERA) panel.classList.add('k3d-ar-redaktor');
  document.body.appendChild(panel);

  var $ = function (s) { return panel.querySelector(s); };
  var chipsEl = $('.k3d-chips'), listaEl = $('.k3d-lista'), kortEl = $('.k3d-kort'), duk = $('.k3d-duk');
  var listaKnapp = $('.k3d-lista-knapp');

  [['alla', t('alla')], ['aktivitet', t('aktivitet')], ['service', t('service')]].forEach(function (c) {
    var b = el('button', 'k3d-chip', c[1]); b.type = 'button'; b.dataset.kat = c[0]; chipsEl.appendChild(b);
  });
  function aktuella() {
    if (!komp || !komp.poi) return POI.map(function (q) { return oversatt(Object.assign({}, q), q); });
    return komp.poi().map(function (q) { var b = POI.find(function (x) { return x.id === q.id; }) || {}; return oversatt(Object.assign({}, b, q, { url: q.url ? q.url : (b.url || ''), lank: q.lank || b.lank || 'Läs mer', text: q.text != null ? q.text : (b.text || '') }), b); });
  }
  function oversatt(q, b) {
    // Dragsö: sidorna på engelska och tyska ligger under /en/ och /de/ (lokalt tillägg 2026-12-08)
    if (SPRAK !== 'sv' && /^\/(?!en\/|de\/)/.test(q.url || '')) q.url = '/' + SPRAK + q.url;
    var tr = TR[SPRAK] && TR[SPRAK][q.id]; if (!tr) return q;
    if (q.namn === b.namn) q.namn = tr[0];
    if (q.text === b.text) q.text = tr[1];
    if ((q.lank === b.lank || q.lank === 'Läs mer') && tr[2]) q.lank = tr[2]; else if (q.lank === 'Läs mer') q.lank = t('lasMer');
    return q;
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
    synkaHash();
    chipsEl.querySelectorAll('.k3d-chip').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.kat === tillstand.kat ? 'true' : 'false'); });
    byggLista();
    listaEl.querySelectorAll('.k3d-grupp').forEach(function (g) { g.hidden = !(tillstand.kat === 'alla' || g.dataset.kat === tillstand.kat); });
    listaEl.querySelectorAll('.k3d-rad').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.id === tillstand.val ? 'true' : 'false'); b.hidden = !!(komp && komp.arDold && komp.arDold(b.dataset.id)); });
    var p = aktuella().find(function (q) { return q.id === tillstand.val; });
    if (p) valdPlats = null; else if (valdPlats) { platsKort(); return; }
    if (!p) { kortEl.hidden = true; kortEl.innerHTML = ''; return; }
    kortEl.innerHTML =
      '<div class="k3d-kort-topp"><div><p class="k3d-kort-kat" style="color:' + (p.kat === 'aktivitet' ? '#0270b8' : '#035a92') + '">' + KAT[p.kat].toUpperCase() + '</p><h3>' + p.namn + '</h3></div>' +
      '<button type="button" class="k3d-kort-stang" aria-label="' + t('stangKort') + '">' + ikon('stang', 18) + '</button></div>' +
      '<p class="k3d-kort-text">' + String(p.text || '').replace(/</g, '&lt;') + '</p>' +
      '<div class="k3d-kort-knappar">' + (p.url ? '<a class="k3d-kort-lank" href="' + p.url + '">' + p.lank + '</a>' : '') + '<button type="button" class="k3d-kort-dela">' + t('dela') + '</button></div>';
    kortEl.hidden = false;
  }
  function satt(s) {
    if (s.val !== undefined) { egenSlug = ''; valdPlats = null; }
    if (s.kat && s.kat !== tillstand.kat) {
      var p = aktuella().find(function (q) { return q.id === tillstand.val; });
      if (p && s.kat !== 'alla' && p.kat !== s.kat) s.val = '';
    }
    Object.assign(tillstand, s);
    if (komp) komp.setState(Object.assign({}, tillstand)); else rita();
  }

  /* ---- sök, direktlänkar, snabbval, norrpil och engångshjälp ---- */
  var sokEl = $('.k3d-sok'), sokLista = $('.k3d-sok-lista'), kompassEl = $('.k3d-kompass'), tipsEl = $('.k3d-tips');
  var egenSlug = '', vantandeSlug = null, sokRes = [], hjalpTimer = null;

  /* ---- platsnummer från områdeskartan (lokalt tillägg 2026-12-08) ----
     includes/karta3d.php skickar med områdeskartans platser (modulen karta) som [nr, x, z, pool], redan omräknade till
     scenens meter, och platstyperna (pooler) med zon, namn och adress till Lediga platser. De går att söka på ("612",
     "stuga 12", "T4"), och en träff flyger dit och visar ett kort. Direktlänk: #karta=plats-612. */
  var PLATSER = Array.isArray(CFG.platser) ? CFG.platser : [], POOLER = CFG.pooler || {}, PT = CFG.platsText || {}, valdPlats = null;
  var PORD = { plats: 'plats pitch platz', talt: 'taltplats talt tent pitch zeltplatz zelt', stuga: 'stuga cabin hutte', rum: 'rum room zimmer' };
  function platsIndex(ext) {
    var egna = {}; ext.forEach(function (r) { if (r.typ === 'stuga') egna[norm(r.nr)] = 1; });
    return PLATSER.map(function (a) {
      var po = POOLER[a[3]] || { typ: 'plats' }, typ = po.typ;
      if (typ === 'stuga' && egna[norm(a[0])]) return null;   // stugan har redan fått numret i kartan
      var namn = (PT[typ] || PT.plats || 'Plats') + ' ' + a[0];
      return { typ: 'plats', nr: a[0], slug: 'plats-' + slug(a[0]), namn: namn, x: a[1], z: a[2], pool: po, nyckel: norm(a[0] + ' ' + namn + ' ' + (PORD[typ] || '') + ' ' + (po.namn || '')) };
    }).filter(Boolean);
  }
  // snabbvalen: bara Översikt ligger kvar över kartan (Mattias 2026-12-08)
  panel.querySelectorAll('.k3d-vyer [data-vy]:not([data-vy="hem"])').forEach(function (b) { b.remove(); });
  // switchen Platsnummer bredvid Översikt: lagret av och på, valet sparas i webbläsaren
  var PNKEY = 'k3d-platsnummer', pnPa = false;
  try { pnPa = window.localStorage.getItem(PNKEY) === '1'; } catch (e) {}
  var pnKnapp = null;
  if (PLATSER.length) {
    pnKnapp = el('button', 'k3d-pn-knapp', '<span class="k3d-pn-spar" aria-hidden="true"></span><span>' + { sv: 'Platsnummer', en: 'Pitch numbers', de: 'Platznummern' }[SPRAK] + '</span>');
    pnKnapp.type = 'button'; pnKnapp.setAttribute('role', 'switch'); pnKnapp.setAttribute('aria-checked', pnPa ? 'true' : 'false');
    panel.querySelector('.k3d-vyer').appendChild(pnKnapp);
    pnKnapp.addEventListener('click', function (e) {
      e.stopPropagation(); pnPa = !pnPa; pnKnapp.setAttribute('aria-checked', pnPa ? 'true' : 'false');
      try { window.localStorage.setItem(PNKEY, pnPa ? '1' : '0'); } catch (x) {}
      pnVisa();
    });
  }
  function pnVisa() { if (komp && komp.platsnummer) komp.platsnummer(PLATSER, POOLER, pnPa); }
  function platsKort() {
    var r = valdPlats, po = r.pool;
    kortEl.innerHTML =
      '<div class="k3d-kort-topp"><div><p class="k3d-kort-kat" style="color:#035a92">' + esc(String(po.zon || '').toUpperCase()) + '</p><h3>' + esc(r.namn) + '</h3></div>' +
      '<button type="button" class="k3d-kort-stang" aria-label="' + t('stangKort') + '">' + ikon('stang', 18) + '</button></div>' +
      (po.namn ? '<p class="k3d-kort-text">' + esc(po.namn) + '</p>' : '') +
      '<div class="k3d-kort-knappar">' + (po.lediga ? '<a class="k3d-kort-lank" href="' + esc(po.lediga) + '">' + esc(PT.lediga || t('lasMer')) + '</a>' : '') + '<button type="button" class="k3d-kort-dela">' + t('dela') + '</button></div>';
    kortEl.hidden = false;
  }
  function norm(v) { return String(v).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
  function slug(v) { return norm(v).replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, ''); }
  function esc(v) { return String(v).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function hashKarta() { var m = /^#karta(?:=([a-z0-9-]+))?$/.exec(location.hash); return m ? (m[1] || '') : null; }
  function synkaHash() {
    if (!oppen || vantandeSlug) return;
    var sl = tillstand.val ? slug(tillstand.val) : egenSlug, h = sl ? '#karta=' + sl : '#karta';
    if (location.hash !== h) { try { history.replaceState(history.state, '', location.pathname + location.search + h); } catch (e) {} }
  }
  function sokIndex() {
    var ut = [], pos = {}, ext = (komp && komp.sokIndex) ? komp.sokIndex() : [];
    ext.forEach(function (r) { if (r.typ === 'poi') pos[r.id] = r; });
    aktuella().forEach(function (p) {
      var b = POI.find(function (q) { return q.id === p.id; }) || {}, r = pos[p.id];
      if (komp && !r) return;
      ut.push({ typ: 'poi', id: p.id, slug: slug(p.id), namn: p.namn, x: r ? r.x : null, z: r ? r.z : null, nyckel: norm(p.namn + ' ' + (b.namn || '') + ' ' + p.id) });
    });
    ext.forEach(function (r) {
      if (r.typ === 'stuga') ut.push({ typ: 'stuga', slug: r.slug, namn: t('stuga') + r.nr, x: r.x, z: r.z, nyckel: norm('stuga ' + r.nr + ' cabin ' + r.nr + ' hutte ' + r.nr) });
      else if (r.typ === 'grupp') ut.push({ typ: 'grupp', slug: r.slug, namn: r.namn, x: r.x, z: r.z, nyckel: norm(r.namn) });
    });
    return ut.concat(platsIndex(ext));
  }
  function sokTraffar(q) {
    var toks = norm(q).split(/\s+/).filter(Boolean); if (!toks.length) return [];
    var re = toks.map(function (tk) { var e = tk.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); return /^[0-9]+$/.test(tk) ? new RegExp('(^|[^a-z0-9])' + e) : new RegExp(e); });
    var sist = toks[toks.length - 1], forst = function (r) { return r.nr != null && norm(r.nr) === sist ? -1 : (norm(r.namn).indexOf(toks[0]) === 0 ? 0 : 1); };   // exakt platsnummer först (lokalt tillägg)
    return sokIndex().filter(function (r) { return re.every(function (x) { return x.test(r.nyckel); }); })
      .sort(function (a, b) { return forst(a) - forst(b) || String(a.namn).localeCompare(String(b.namn), SPRAK, { numeric: true }); }).slice(0, 8);
  }
  function visaSok() {
    var q = sokEl.value.trim();
    if (!q) { sokLista.hidden = true; sokLista.innerHTML = ''; sokRes = []; return; }
    sokRes = sokTraffar(q);
    sokLista.innerHTML = sokRes.length ? sokRes.map(function (r, i) { return '<li><button type="button" class="k3d-sok-rad" data-i="' + i + '">' + esc(r.namn) + '</button></li>'; }).join('') : '<li class="k3d-sok-ingen">' + t('ingen') + '</li>';
    sokLista.hidden = false;
  }
  function gaTill(r) {
    if (!r) return;
    if (r.typ === 'poi') { if (tillstand.val === r.id) satt({ val: '' }); satt({ val: r.id, kat: 'alla' }); }
    else { satt({ val: '' }); egenSlug = r.slug; if (komp && r.x != null) { komp._senast = ''; komp.flyg(r.x, r.z, r.typ === 'plats' ? 40 : 55); } if (r.typ === 'plats') { valdPlats = r; rita(); if (pnKnapp && !pnPa) { pnPa = true; pnKnapp.setAttribute('aria-checked', 'true'); pnVisa(); } } }   // numren tänds vid sökt plats (sparas inte; Mattias 2026-12-08)
    if (komp && r.x != null && komp.markera) komp.markera(r.x, r.z);
    synkaHash();
  }
  function gaTillSlug(sl) { var r = sokIndex().find(function (q) { return q.slug === sl; }); if (r) gaTill(r); else synkaHash(); }
  function valSok(i) {
    var r = sokRes[i]; if (!r) return;
    gaTill(r); sokEl.value = ''; sokLista.hidden = true; sokLista.innerHTML = ''; sokRes = [];
    if (window.matchMedia('(max-width: 899px)').matches) { panel.classList.remove('k3d-visa-lista'); listaKnapp.setAttribute('aria-expanded', 'false'); }
  }
  sokEl.addEventListener('input', visaSok);
  sokEl.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); if (!sokRes.length) visaSok(); if (sokRes[0]) valSok(0); }
    else if (e.key === 'ArrowDown') { var f = sokLista.querySelector('.k3d-sok-rad'); if (f) { e.preventDefault(); f.focus(); } }
    else if (e.key === 'Escape' && sokEl.value) { e.preventDefault(); e.stopPropagation(); sokEl.value = ''; visaSok(); }
  });
  sokLista.addEventListener('click', function (e) { var b = e.target.closest('.k3d-sok-rad'); if (b) valSok(+b.dataset.i); });
  sokLista.addEventListener('keydown', function (e) {
    var b = e.target.closest('.k3d-sok-rad'); if (!b) return;
    var li = b.parentNode, nx = e.key === 'ArrowDown' ? li.nextElementSibling : (e.key === 'ArrowUp' ? li.previousElementSibling : null);
    if (e.key === 'ArrowUp' && !nx) { e.preventDefault(); sokEl.focus(); return; }
    if (nx) { e.preventDefault(); var nb = nx.querySelector('button'); if (nb) nb.focus(); }
  });
  panel.querySelector('.k3d-vyer').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return; var v = b.dataset.vy;
    if (v === 'hem') { satt({ val: '' }); if (komp) { komp._senast = ''; komp.hem(); } return; }
    if (tillstand.val === v) satt({ val: '' });
    satt({ val: v, kat: 'alla' });
  });
  kortEl.addEventListener('click', function (e) {
    var b = e.target.closest('.k3d-kort-dela'), sl = tillstand.val ? slug(tillstand.val) : (valdPlats ? valdPlats.slug : ''); if (!b || !sl) return;
    var url = location.origin + location.pathname + location.search + '#karta=' + sl;
    var klar = function () { b.textContent = t('delad'); setTimeout(function () { b.textContent = t('dela'); }, 2200); };
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(url).then(klar, function () { window.prompt(t('dela'), url); }); else window.prompt(t('dela'), url);
  });
  // hjälptexten visas första gången, sedan kommer webbläsaren ihåg att den setts
  var HJALP = 'k3d-hjalp-sedd';
  function hjalpSedd() { try { return !!window.localStorage.getItem(HJALP); } catch (e) { return false; } }
  function doljHjalp() { if (tipsEl.hidden) return; clearTimeout(hjalpTimer); tipsEl.classList.add('k3d-tips-borta'); setTimeout(function () { tipsEl.hidden = true; }, 450); try { window.localStorage.setItem(HJALP, '1'); } catch (e) {} }
  if (hjalpSedd()) tipsEl.hidden = true;
  duk.addEventListener('pointerdown', doljHjalp); duk.addEventListener('wheel', doljHjalp, { passive: true });

  var UTKAST = REDIGERA && CFG.utkast && typeof CFG.utkast === 'object' && (CFG.utkast.lagen || CFG.utkast.tillagg) ? CFG.utkast : null;
  var START = UTKAST ? { lagen: UTKAST.lagen || {}, tillagg: UTKAST.tillagg || {} } : { lagen: (CFG.lagen && typeof CFG.lagen === 'object') ? CFG.lagen : undefined, tillagg: (CFG.tillagg && typeof CFG.tillagg === 'object') ? CFG.tillagg : undefined };
  function starta() {
    if (laddning) return laddning;
    laddning = (window.THREE && window.THREE.OrbitControls ? Promise.resolve() :
      laddaSkript(BAS + 'vendor/three.min.js').then(function () { return laddaSkript(BAS + 'vendor/OrbitControls.js'); }))
      .then(function () {
        komp = new Component({ mobil: window.matchMedia('(max-width: 899px)').matches, paSajt: true, objektUrl: CFG.objekt ? BAS + (typeof CFG.objekt === 'string' ? CFG.objekt : 'objekt/') : '', underlagUrl: CFG.underlag === false ? '' : BAS + (typeof CFG.underlag === 'string' ? CFG.underlag : 'karta3d-underlag.jpg'), lagen: START.lagen, tillagg: START.tillagg, redigera: REDIGERA, sparaUrl: REDIGERA ? SPARA_URL : '' });
        komp.state = { val: tillstand.val, kat: tillstand.kat, fel: false };
        komp.onState = function (st) {
          tillstand.val = st.val; tillstand.kat = st.kat;
          if (REDIGERA) { visaStatus(); var fn = null; if (fn) fn.innerHTML = st.flyttVal ? '<b>' + st.flyttNamn + '</b>' : 'Byggnaderna som redan finns i kartan flyttar du genom att dra i dem. Shift och dra vrider.'; var rad = panel.querySelector('.k3d-flytt-rad'); if (rad) rad.hidden = !st.flyttVal; }
          if (st.fel) { $('.k3d-fel').hidden = false; }
          rita();
        };
        komp.onKompass = function (grad) { var sv = kompassEl.querySelector('svg'); if (sv) sv.style.transform = 'rotate(' + grad.toFixed(1) + 'deg)'; };
        komp.starta(duk);
        pnVisa();   // platsnummer (lokalt tillägg)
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
  function oppna(push, slugArg) {
    if (oppen) { if (slugArg && komp) gaTillSlug(slugArg); return; }
    oppen = true;
    vantandeSlug = slugArg || null;
    if (!tipsEl.hidden) { clearTimeout(hjalpTimer); hjalpTimer = setTimeout(doljHjalp, 14000); }
    senastFokus = document.activeElement;
    panel.hidden = false;
    document.documentElement.classList.add('k3d-las');
    requestAnimationFrame(function () { requestAnimationFrame(function () { panel.classList.add('k3d-oppen'); }); });
    if (flik) flik.setAttribute('aria-expanded', 'true');
    if (menyKnapp) menyKnapp.setAttribute('aria-expanded', 'true');
    if (push !== false && location.hash !== '#karta') history.pushState({ k3d: true }, '', '#karta');
    setTimeout(function () { $('.k3d-stang').focus(); }, 60);
    starta().then(function () { if (komp) komp.pausa(false); var sl = vantandeSlug; vantandeSlug = null; if (sl && komp) gaTillSlug(sl); else synkaHash(); });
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
    else if (!franHistorik && hashKarta() !== null) { try { history.replaceState(null, '', location.pathname + location.search); } catch (e) {} }
    if (senastFokus && senastFokus.focus) senastFokus.focus();
  }

  if (flik) flik.addEventListener('click', function () { oppna(); });
  document.addEventListener('click', function (e) { var t = e.target.closest && e.target.closest('[data-oppna-karta]'); if (t) { e.preventDefault(); oppna(true, t.getAttribute('data-oppna-karta') || undefined); } });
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
  window.addEventListener('popstate', function () { var hk = hashKarta(); if (oppen && hk === null) stang(true); else if (!oppen && hk !== null) oppna(false, hk || undefined); else if (oppen && hk && komp) gaTillSlug(hk); });
  var h0 = hashKarta(); if (h0 !== null) oppna(false, h0 || undefined);

  window.DragsoKarta3D = Object.assign(CFG, { oppna: oppna, stang: stang, open: oppna, close: stang, _komp: function () { return komp; } });
})();
