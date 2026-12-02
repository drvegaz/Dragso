<?php // Liv på ön (labbet karta-labb.php, 2026-12-02): ett SVG-lager över områdeskartan i kartbildens egna koordinater
// (2400 × 1694 px, assets/img/omradeskarta.jpg), så att allt hamnar rätt vid alla zoomnivåer. Stilarna (liv-) sist i
// site.css. Läget är satt efter kartan "Version 2026v1": byts kartan, flytta sakerna här. ?>
<svg class="karta-liv" viewBox="0 0 2400 1694" preserveAspectRatio="none" aria-hidden="true" focusable="false">
  <defs>
    <filter id="liv-moln-f" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="60"/></filter>
    <g id="liv-glitter"><path d="M0 -9 L2.2 -2.2 L9 0 L2.2 2.2 L0 9 L-2.2 2.2 L-9 0 L-2.2 -2.2z"/></g>
  </defs>

  <!-- Molnskugga som driver över ön. -->
  <ellipse class="liv-moln" cx="0" cy="0" rx="420" ry="230" filter="url(#liv-moln-f)"/>

  <!-- Glitter på vattnet: västra viken, söder, öster och norr. -->
  <g class="liv-glitter">
    <g transform="translate(70 260)"><use href="#liv-glitter" style="--d:0s"/></g><g transform="translate(190 620)"><use href="#liv-glitter" style="--d:1.3s"/></g>
    <g transform="translate(95 960)"><use href="#liv-glitter" style="--d:2.6s"/></g><g transform="translate(210 190)"><use href="#liv-glitter" style="--d:3.9s"/></g>
    <g transform="translate(820 1610)"><use href="#liv-glitter" style="--d:.7s"/></g><g transform="translate(1160 1650)"><use href="#liv-glitter" style="--d:2s"/></g>
    <g transform="translate(1580 1665)"><use href="#liv-glitter" style="--d:3.3s"/></g><g transform="translate(2260 820)"><use href="#liv-glitter" style="--d:1s"/></g>
    <g transform="translate(2160 1010)"><use href="#liv-glitter" style="--d:2.3s"/></g><g transform="translate(2340 620)"><use href="#liv-glitter" style="--d:3.6s"/></g>
    <g transform="translate(880 70)"><use href="#liv-glitter" style="--d:1.7s"/></g><g transform="translate(1290 45)"><use href="#liv-glitter" style="--d:4.2s"/></g>
    <g transform="translate(2010 120)"><use href="#liv-glitter" style="--d:.4s"/></g><g transform="translate(40 1420)"><use href="#liv-glitter" style="--d:2.9s"/></g>
  </g>

  <!-- Skärgårdsbåten åker fram och tillbaka in till stan (österut ut ur kartan). Båten i kartbilden täcks med en
       vattenfärgad fläck, och en egen båt gör turen: ligger vid Dragsö, vänder, åker, är borta en stund, kommer tillbaka. -->
  <defs>
    <linearGradient id="liv-vatten-g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#9ad4e8"/><stop offset="1" stop-color="#84cce0"/></linearGradient>
    <filter id="liv-lapp-f" x="-20%" y="-40%" width="140%" height="180%"><feGaussianBlur stdDeviation="7"/></filter>
  </defs>
  <ellipse cx="1310" cy="1566" rx="98" ry="42" fill="url(#liv-vatten-g)" filter="url(#liv-lapp-f)"/>
  <g class="liv-farja">
    <g class="liv-farja-vand">
      <g class="liv-farja-kolvatten">
        <path d="M70 -10 L190 -44"/><path d="M70 14 L190 48"/><path style="--d:1.2s" d="M70 -10 L190 -44"/><path style="--d:1.2s" d="M70 14 L190 48"/>
      </g>
      <ellipse cx="4" cy="17" rx="76" ry="9" fill="rgba(0,50,90,.18)"/>
      <path d="M-74 6 q6 -14 24 -16 h118 q8 0 8 8 v10 q0 6 -8 6 h-118 q-18 -1 -24 -8z" fill="#fff" stroke="#8aa3b8" stroke-width="2"/>
      <g fill="#3d4650"><rect x="-30" y="0" width="6" height="5" rx="1"/><rect x="-18" y="0" width="6" height="5" rx="1"/><rect x="-6" y="0" width="6" height="5" rx="1"/><rect x="6" y="0" width="6" height="5" rx="1"/><rect x="18" y="0" width="6" height="5" rx="1"/><rect x="30" y="0" width="6" height="5" rx="1"/><rect x="42" y="0" width="6" height="5" rx="1"/><rect x="54" y="0" width="6" height="5" rx="1"/></g>
      <rect x="-50" y="-22" width="28" height="14" rx="2" fill="#f2f2f2" stroke="#9aa9b6" stroke-width="1.5"/>
      <path d="M-22 -30 h88 q4 0 4 4 v16 h-92z" fill="#5c626a" stroke="#3f454c" stroke-width="1.5"/>
      <circle cx="0" cy="-22" r="4" fill="#3a8fd8"/>
    </g>
  </g>

  <!-- Segelbåt som sakta korsar västra viken. -->
  <g class="liv-segel">
    <g class="liv-gung">
      <path class="liv-svall" d="M-26 14 q26 10 52 0"/>
      <path d="M-24 6 q24 14 48 0 l-6 8 q-18 7 -36 0z" fill="#fff" stroke="#36506b" stroke-width="2"/>
      <line x1="0" y1="8" x2="0" y2="-44" stroke="#5b4630" stroke-width="2.4"/>
      <path class="liv-segelduk" d="M2 -42 Q22 -16 4 6 Z" fill="#fff" stroke="#c9d6e2" stroke-width="1.2"/>
      <path d="M-2 -34 Q-16 -14 -2 4 Z" fill="#f5f8fb" stroke="#c9d6e2" stroke-width="1.2"/>
    </g>
  </g>

  <!-- Motorbåt som korsar östra viken, med kölvatten. -->
  <g class="liv-motorbat">
    <path class="liv-svans" d="M-14 0 L-70 -14 M-14 0 L-70 14"/>
    <path d="M-14 -7 h22 q12 0 18 7 q-6 7 -18 7 h-22z" fill="#fff" stroke="#36506b" stroke-width="2"/>
    <rect x="-6" y="-4" width="9" height="8" rx="2" fill="#2a6fc4"/>
  </g>

  <!-- Flaggor vid restaurangen. -->
  <g transform="translate(576 1176)"><g class="liv-duk"><path d="M0 0 h18 v12 h-18z" fill="#006aa7"/><path d="M5.5 0 h3.4 v12 h-3.4z M0 4.3 h18 v3.4 h-18z" fill="#fecc00"/></g></g>
  <g transform="translate(592 1182)"><g class="liv-duk" style="--d:-.6s"><path d="M0 0 h18 v12 h-18z" fill="#006aa7"/><path d="M5.5 0 h3.4 v12 h-3.4z M0 4.3 h18 v3.4 h-18z" fill="#fecc00"/></g></g>

  <!-- Två barn som kastar en badboll till varandra på östra stranden (sanden kring x 1920–1950, y 985–1025). -->
  <g class="liv-badlek">
    <ellipse class="liv-boll-skugga" cx="0" cy="0" rx="3.4" ry="1.3" fill="rgba(0,0,0,.22)"/>
  <g transform="translate(1929 997) scale(1.5)"><g class="liv-barn liv-barn-a">
    <ellipse cx="0" cy="0.6" rx="4.2" ry="1.5" fill="rgba(0,0,0,.25)"/>
    <path d="M-1.4 0 v-4.2 M1.4 0 v-4.2" stroke="#f0bf98" stroke-width="1.7" stroke-linecap="round"/>
    <rect x="-2.7" y="-9.2" width="5.4" height="5.6" rx="1.6" fill="#e2523b"/>
    <path class="liv-arm liv-arm-v" d="M-2.5 -8.2 L-4.9 -5" stroke="#f0bf98" stroke-width="1.5" stroke-linecap="round"/>
    <path class="liv-arm liv-arm-h" d="M2.5 -8.2 L4.9 -5" stroke="#f0bf98" stroke-width="1.5" stroke-linecap="round"/>
    <circle cx="0" cy="-11.6" r="2.7" fill="#f3c7a2"/>
    <path d="M-2.8 -11.8 a2.8 2.8 0 0 1 5.6 0 q-2.8 -1.2 -5.6 0z" fill="#e8c45a"/>
  </g></g>
  <g transform="translate(1946 1026) scale(1.5)"><g class="liv-barn liv-barn-b">
    <ellipse cx="0" cy="0.6" rx="4.2" ry="1.5" fill="rgba(0,0,0,.25)"/>
    <path d="M-1.4 0 v-4.2 M1.4 0 v-4.2" stroke="#f0bf98" stroke-width="1.7" stroke-linecap="round"/>
    <rect x="-2.7" y="-9.2" width="5.4" height="5.6" rx="1.6" fill="#2a6fc4"/>
    <path class="liv-arm liv-arm-v" d="M-2.5 -8.2 L-4.9 -5" stroke="#f0bf98" stroke-width="1.5" stroke-linecap="round"/>
    <path class="liv-arm liv-arm-h" d="M2.5 -8.2 L4.9 -5" stroke="#f0bf98" stroke-width="1.5" stroke-linecap="round"/>
    <circle cx="0" cy="-11.6" r="2.7" fill="#f3c7a2"/>
    <path d="M-2.8 -11.8 a2.8 2.8 0 0 1 5.6 0 q-2.8 -1.2 -5.6 0z" fill="#6b4423"/>
  </g></g>
    <g class="liv-boll"><g class="liv-boll-snurr">
      <circle r="3.6" fill="#ffd23f"/><path d="M0 0 L0 -3.6 A3.6 3.6 0 0 1 3.6 0Z" fill="#e2523b"/><path d="M0 0 L0 3.6 A3.6 3.6 0 0 1 -3.6 0Z" fill="#2a6fc4"/>
      <circle r="3.6" fill="none" stroke="rgba(0,0,0,.25)" stroke-width=".5"/><circle cx="-1.2" cy="-1.3" r=".9" fill="#fff" opacity=".8"/>
    </g></g>
  </g>

  <!-- Måsar som glider i cirklar över vattnet. -->
  <g class="liv-mas liv-mas1"><path class="liv-vinge liv-vinge-v" d="M0 0 q-5 -6 -10 -3 q-5 -1 -10 2"/><path class="liv-vinge liv-vinge-h" d="M0 0 q5 -6 10 -3 q5 -1 10 2"/><ellipse class="liv-kropp" cx="0" cy="0.5" rx="2.2" ry="1.4"/></g>
  <g class="liv-mas liv-mas2"><path class="liv-vinge liv-vinge-v" d="M0 0 q-5 -6 -10 -3 q-5 -1 -10 2"/><path class="liv-vinge liv-vinge-h" d="M0 0 q5 -6 10 -3 q5 -1 10 2"/><ellipse class="liv-kropp" cx="0" cy="0.5" rx="2.2" ry="1.4"/></g>
  <g class="liv-mas liv-mas3"><path class="liv-vinge liv-vinge-v" d="M0 0 q-5 -6 -10 -3 q-5 -1 -10 2"/><path class="liv-vinge liv-vinge-h" d="M0 0 q5 -6 10 -3 q5 -1 10 2"/><ellipse class="liv-kropp" cx="0" cy="0.5" rx="2.2" ry="1.4"/></g>
  <g class="liv-mas liv-mas4"><path class="liv-vinge liv-vinge-v" d="M0 0 q-5 -6 -10 -3 q-5 -1 -10 2"/><path class="liv-vinge liv-vinge-h" d="M0 0 q5 -6 10 -3 q5 -1 10 2"/><ellipse class="liv-kropp" cx="0" cy="0.5" rx="2.2" ry="1.4"/></g>
</svg>
