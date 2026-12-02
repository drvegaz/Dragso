<?php // Animationerna i den inzoomade rutan på områdeskartan (2026-12-02): karta-lager.js lägger mallen anim-<namn> över
// utsnittet, med platsen i mitten (100, 60 i viewBox). Stilarna (b-, j-, s-, g-, t-) ligger sist i site.css.
// Fem utvalda: bastu (bastuflotten), bubblor (jacuzzin), bad (stränderna), golf (minigolfen), troll (skattjakten).
// bad: vattnet ritas till vänster; data-vatten="hoger"/"upp" på .karta-anim speglar eller vrider det (s-hav). ?>
  <template id="anim-bastu"><svg viewBox="0 0 200 120" aria-hidden="true">
    <defs>
      <radialGradient id="b-glod-g"><stop offset="0" stop-color="#ffc061" stop-opacity=".85"/><stop offset=".55" stop-color="#ff8a3d" stop-opacity=".3"/><stop offset="1" stop-color="#ff8a3d" stop-opacity="0"/></radialGradient>
      <filter id="b-mjuk" x="-80%" y="-80%" width="260%" height="260%"><feGaussianBlur stdDeviation="2.6"/></filter>
    </defs>
    <circle class="b-glod" cx="100" cy="62" r="46" fill="url(#b-glod-g)"/>
    <g class="b-ringar"><ellipse cx="100" cy="76" rx="26" ry="8"/><ellipse style="--d:1.2s" cx="100" cy="76" rx="26" ry="8"/><ellipse style="--d:2.4s" cx="100" cy="76" rx="26" ry="8"/></g>
    <g filter="url(#b-mjuk)">
      <g class="b-anga" style="--d:0s"><path d="M90 46 c-9 -7 9 -14 0 -21 c-9 -7 9 -14 0 -21"/></g>
      <g class="b-anga" style="--d:.8s"><path d="M101 44 c-9 -7 9 -14 0 -21 c-9 -7 9 -14 0 -21"/></g>
      <g class="b-anga" style="--d:1.6s"><path d="M112 46 c-9 -7 9 -14 0 -21 c-9 -7 9 -14 0 -21"/></g>
      <g class="b-anga" style="--d:2.4s"><path d="M95 45 c-9 -7 9 -14 0 -21 c-9 -7 9 -14 0 -21"/></g>
      <g class="b-anga" style="--d:3.2s"><path d="M107 45 c-9 -7 9 -14 0 -21 c-9 -7 9 -14 0 -21"/></g>
    </g>
  </svg></template>
  <template id="anim-bubblor"><svg viewBox="0 0 200 120" aria-hidden="true">
    <defs>
      <radialGradient id="j-bubbla-g" cx=".35" cy=".32"><stop offset="0" stop-color="#fff" stop-opacity="1"/><stop offset=".4" stop-color="#eaf8ff" stop-opacity=".45"/><stop offset="1" stop-color="#8fd3ff" stop-opacity=".7"/></radialGradient>
      <filter id="j-mjuk" x="-80%" y="-80%" width="260%" height="260%"><feGaussianBlur stdDeviation="2.4"/></filter>
    </defs>
    <g filter="url(#j-mjuk)"><path class="j-anga" d="M92 46 c-7 -6 7 -12 0 -18 c-7 -6 7 -12 0 -18"/><path class="j-anga" style="--d:1.4s" d="M108 46 c-7 -6 7 -12 0 -18 c-7 -6 7 -12 0 -18"/></g>
    <g class="j-bubbla" style="--d:0s;--t:2.4s"><circle cx="88" cy="72" r="4.2"/></g>
    <g class="j-bubbla" style="--d:.35s;--t:2.9s"><circle cx="101" cy="74" r="6"/></g>
    <g class="j-bubbla" style="--d:.8s;--t:2.2s"><circle cx="112" cy="72" r="3.4"/></g>
    <g class="j-bubbla" style="--d:1.2s;--t:3.1s"><circle cx="94" cy="76" r="5"/></g>
    <g class="j-bubbla" style="--d:1.6s;--t:2.5s"><circle cx="107" cy="76" r="4"/></g>
    <g class="j-bubbla" style="--d:2s;--t:2.7s"><circle cx="99" cy="71" r="3"/></g>
    <g class="j-bubbla" style="--d:2.4s;--t:3s"><circle cx="115" cy="75" r="4.6"/></g>
    <g class="j-bubbla" style="--d:2.8s;--t:2.3s"><circle cx="85" cy="75" r="3.6"/></g>
  </svg></template>
  <template id="anim-bad"><svg viewBox="0 0 200 120" aria-hidden="true">
    <defs>
      <radialGradient id="s-sol-g"><stop offset="0" stop-color="#fff6c2"/><stop offset=".35" stop-color="#ffd23f"/><stop offset="1" stop-color="#ffd23f" stop-opacity="0"/></radialGradient>
    </defs>
    <circle class="s-glans s-sol" cx="176" cy="20" r="26" fill="url(#s-sol-g)"/>
    <g class="s-stralar s-sol"><path d="M176 -4v9M176 35v9M152 20h9M191 20h9M159 3l6 6M187 31l6 6M159 37l6-6M187 9l6-6"/></g>
    <circle class="s-sol" cx="176" cy="20" r="8.5" fill="#ffd23f"/>
    <g class="s-hav">
      <g transform="translate(18 34) rotate(-28)"><g class="s-topp" style="--d:0s"><path class="s-skum" d="M0 0 q10 -6 20 0 t20 0 t20 0"/><path d="M0 0 q10 -6 20 0 t20 0 t20 0"/></g></g>
      <g transform="translate(8 62) rotate(-28)"><g class="s-topp" style="--d:1s"><path class="s-skum" d="M0 0 q10 -6 20 0 t20 0 t20 0"/><path d="M0 0 q10 -6 20 0 t20 0 t20 0"/></g></g>
      <g transform="translate(30 50) rotate(-28)"><g class="s-topp" style="--d:2s"><path class="s-skum" d="M0 0 q10 -6 20 0 t20 0"/><path d="M0 0 q10 -6 20 0 t20 0"/></g></g>
      <g transform="translate(4 90) rotate(-28)"><g class="s-topp" style="--d:1.5s"><path class="s-skum" d="M0 0 q10 -6 20 0 t20 0"/><path d="M0 0 q10 -6 20 0 t20 0"/></g></g>
      <g class="s-glitter">
        <path style="--d:0s" d="M24 20l1.6 4 4 1.6-4 1.6-1.6 4-1.6-4-4-1.6 4-1.6z"/>
        <path style="--d:.8s" d="M48 36l1.6 4 4 1.6-4 1.6-1.6 4-1.6-4-4-1.6 4-1.6z"/>
        <path style="--d:1.6s" d="M14 52l1.6 4 4 1.6-4 1.6-1.6 4-1.6-4-4-1.6 4-1.6z"/>
        <path style="--d:2.4s" d="M40 74l1.6 4 4 1.6-4 1.6-1.6 4-1.6-4-4-1.6 4-1.6z"/>
        <path style="--d:1.2s" d="M62 16l1.6 4 4 1.6-4 1.6-1.6 4-1.6-4-4-1.6 4-1.6z"/>
      </g>
    </g>
  </svg></template>
  <template id="anim-golf"><svg viewBox="0 0 200 120" aria-hidden="true">
    <defs>
      <radialGradient id="g-boll-g" cx=".35" cy=".3"><stop offset="0" stop-color="#fff"/><stop offset=".7" stop-color="#f1f1f1"/><stop offset="1" stop-color="#bdbdbd"/></radialGradient>
    </defs>
    <path class="g-spar" pathLength="100" d="M34 98 C70 70 108 104 150 84"/>
    <ellipse class="g-hal" cx="150" cy="85" rx="8" ry="3.2"/>
    <line class="g-stang" x1="150" y1="85" x2="150" y2="44"/>
    <path class="g-flagga" d="M150 44 q10 2 20 6 q-10 4 -20 6z"/>
    <g class="g-boll"><ellipse class="g-skugga" cx="1.5" cy="4" rx="4.5" ry="1.6"/><circle r="4.4" fill="url(#g-boll-g)" stroke="#9e9e9e" stroke-width=".6"/></g>
    <g class="g-pang"><path d="M150 72v-7M150 98v7M138 84h-7M162 84h7M141 75l-5-5M159 93l5 5M141 93l-5 5M159 75l5-5"/></g>
  </svg></template>
  <template id="anim-troll"><svg viewBox="0 0 200 120" aria-hidden="true">
    <defs>
      <radialGradient id="t-guld-g"><stop offset="0" stop-color="#fff3a8" stop-opacity=".95"/><stop offset=".5" stop-color="#ffcc33" stop-opacity=".5"/><stop offset="1" stop-color="#ffcc33" stop-opacity="0"/></radialGradient>
      <g id="t-fot"><ellipse rx="4.4" ry="6.8"/><circle cx="-3.3" cy="-9" r="1.6"/><circle cx="0" cy="-10.2" r="1.6"/><circle cx="3.3" cy="-9" r="1.6"/></g>
    </defs>
    <g class="t-spar">
      <g style="--d:0s"><use href="#t-fot" transform="translate(22 104) rotate(60)"/></g>
      <g style="--d:.35s"><use href="#t-fot" transform="translate(38 92) rotate(50)"/></g>
      <g style="--d:.7s"><use href="#t-fot" transform="translate(56 102) rotate(70)"/></g>
      <g style="--d:1.05s"><use href="#t-fot" transform="translate(74 88) rotate(55)"/></g>
      <g style="--d:1.4s"><use href="#t-fot" transform="translate(92 98) rotate(75)"/></g>
      <g style="--d:1.75s"><use href="#t-fot" transform="translate(110 84) rotate(50)"/></g>
      <g style="--d:2.1s"><use href="#t-fot" transform="translate(126 94) rotate(35)"/></g>
    </g>
    <circle class="t-sken" cx="156" cy="76" r="28" fill="url(#t-guld-g)"/>
    <g class="t-kista">
      <rect x="143" y="76" width="26" height="16" rx="2" fill="#8a5a2b" stroke="#4a2e12" stroke-width="1.2"/>
      <rect x="143" y="81.5" width="26" height="2.6" fill="#d9a441"/>
      <rect x="154" y="79.5" width="4.4" height="6.4" rx="1" fill="#ffcc33" stroke="#4a2e12" stroke-width=".6"/>
      <path class="t-lock" d="M143 76 q13 -10 26 0 z" fill="#a46d34" stroke="#4a2e12" stroke-width="1.2"/>
    </g>
    <g class="t-gnistor">
      <path style="--d:0s" d="M150 66l1.4 3.4 3.4 1.4-3.4 1.4-1.4 3.4-1.4-3.4-3.4-1.4 3.4-1.4z"/>
      <path style="--d:.35s" d="M163 61l1.4 3.4 3.4 1.4-3.4 1.4-1.4 3.4-1.4-3.4-3.4-1.4 3.4-1.4z"/>
      <path style="--d:.7s" d="M156 56l1.4 3.4 3.4 1.4-3.4 1.4-1.4 3.4-1.4-3.4-3.4-1.4 3.4-1.4z"/>
      <path style="--d:1s" d="M145 58l1.4 3.4 3.4 1.4-3.4 1.4-1.4 3.4-1.4-3.4-3.4-1.4 3.4-1.4z"/>
    </g>
  </svg></template>
