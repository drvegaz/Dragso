<?php
// Pris och vad som ingår i nya dragso.se (bara testsidan, samma personliga länk som flytt.php).
// Länkas inte från flytt.php: Mattias skickar länken (/offert?k=…) när han har pratat med Andreas.
// Ja-knappen sparar svaret "offert" via api/flytt.php (cms/storage/flytt/svar.json).
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
require __DIR__ . '/includes/flytt-access.php';
if (dr_is_live()) { http_response_code(404); exit('Sidan finns inte.'); }
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
$user = flytt_user();
if (!$user) { http_response_code(403); ?><!doctype html><html lang="sv"><meta charset="utf-8"><meta name="robots" content="noindex"><title>Nya dragso.se</title><body style="font:17px/1.5 system-ui;padding:40px;max-width:560px;margin:auto"><h1>Länken saknas</h1><p>Den här sidan nås bara med den personliga länken. Fråga Mattias efter en ny om den inte fungerar.</p></body></html><?php exit; }
if (isset($_GET['k'])) { header('Location: /offert'); exit; }
$svar = is_file(FLYTT_DIR . '/svar.json') ? (json_decode((string)file_get_contents(FLYTT_DIR . '/svar.json'), true) ?: []) : [];
$ok = $svar['offert'] ?? null;
$tid = fn($t) => $t ? (new DateTimeImmutable($t))->setTimezone(new DateTimeZone('Europe/Stockholm'))->format('j/n Y') : '';
?><!doctype html>
<html lang="sv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Nya dragso.se – pris och vad som ingår</title>
<link rel="stylesheet" href="/assets/fonts/fonts.css">
<style>
:root { --paper:#f4f8fb; --surface:#fff; --ink:#1f2a33; --muted:#5d6670; --line:#dde5ec; --blue:#028dea; --blue-d:#035a92; --blue-s:#e6f4fd; --ok:#2f7a47; --ok-s:#e3f1e7; }
* { box-sizing:border-box; } body { margin:0; background:var(--paper); color:var(--ink); font:400 17px/1.6 "Figtree",system-ui,sans-serif; }
header.top { background:var(--blue-d); color:#fff; } header.top .in, main { max-width:820px; margin:0 auto; padding:0 20px; }
header.top .in { padding:40px 20px 44px; }
h1,h2,h3 { font-family:"Familjen Grotesk",system-ui,sans-serif; line-height:1.15; margin:0; }
h1 { font-size:clamp(2rem,5vw,2.7rem); } h2 { font-size:1.45rem; margin:46px 0 10px; } h3 { font-size:1.05rem; margin:0 0 4px; }
p { margin:10px 0 0; max-width:66ch; } .top p { opacity:.92; }
.price { margin-top:-26px; background:var(--surface); border:1px solid var(--line); border-radius:14px; padding:24px 26px; box-shadow:0 8px 26px rgba(3,90,146,.10); display:grid; grid-template-columns:auto 1fr; gap:6px 28px; align-items:center; }
.price b { font:600 2.4rem/1 "Familjen Grotesk",sans-serif; color:var(--blue-d); white-space:nowrap; }
.price span { color:var(--muted); }
.price .sub { grid-column:1 / -1; color:var(--muted); font-size:.95rem; border-top:1px solid var(--line); padding-top:12px; margin-top:6px; }
@media (max-width:560px) { .price { grid-template-columns:1fr; } }
ul.list { list-style:none; padding:0; margin:14px 0 0; display:grid; gap:10px; }
ul.list li { background:var(--surface); border:1px solid var(--line); border-radius:10px; padding:12px 16px 12px 44px; position:relative; }
ul.list li::before { content:"✓"; position:absolute; left:16px; top:12px; color:var(--ok); font-weight:700; }
ul.list li small { display:block; color:var(--muted); font-size:.92rem; }
ul.extra li::before { content:"+"; color:var(--blue-d); }
.box { background:var(--blue-s); border-radius:12px; padding:18px 22px; margin-top:14px; }
.box p:first-child { margin-top:0; }
.rule { font-weight:600; }
.thanks { border-left:4px solid var(--blue); padding:4px 0 4px 16px; margin-top:22px; color:var(--ink); }
.thanks p:first-child { margin-top:0; }
.sign { display:flex; align-items:center; gap:12px; margin-top:14px; line-height:1.3; }
.sign svg { width:38px; height:38px; flex:none; }
.sign a { color:var(--muted); text-decoration:none; font-size:.92rem; } .sign a:hover { color:var(--blue-d); }
.aw { display:inline-flex; align-items:center; gap:9px; margin-bottom:22px; color:#fff; text-decoration:none; font:700 18px/1 "Familjen Grotesk",system-ui,sans-serif; letter-spacing:-.01em; opacity:.95; }
.aw svg { width:28px; height:28px; } .aw:hover { opacity:1; }
.ja { margin-top:40px; background:var(--surface); border:1px solid var(--line); border-radius:14px; padding:22px 24px; display:flex; flex-wrap:wrap; align-items:center; gap:14px 20px; }
.ja .btn { font:600 1.05rem "Figtree",sans-serif; padding:13px 24px; border:0; border-radius:10px; background:var(--blue-d); color:#fff; cursor:pointer; }
.ja .btn:disabled { opacity:.5; cursor:default; }
.ja.done { border-color:var(--ok); background:var(--ok-s); }
.ja p { margin:0; } .muted { color:var(--muted); }
footer { max-width:820px; margin:50px auto 0; padding:20px 20px 60px; color:var(--muted); font-size:.88rem; border-top:1px solid var(--line); }
footer a { color:var(--blue-d); }
</style>
</head>
<body>
<header class="top"><div class="in">
  <a class="aw" href="https://www.arcticweb.se/" aria-label="Arctic Web"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M3 26 13 7l5 9 3-5 8 15Z" fill="#ffffff"/><path d="m13 7 3.2 5.8-3.2 2-3-2Z" fill="#035a92"/><path d="M21 11 29 26h-4.6l-5.9-11Z" fill="#ff6a3d"/></svg><span>Arctic Web</span></a>
  <h1>Nya dragso.se</h1>
  <p>Pris och vad som ingår, som vi pratade om. Dagens sajt går på en gammal PHP-version och kan inte uppdateras utan att något går sönder, och det är en säkerhetsrisk. Nya sajten löser det, och ger samtidigt mer: lediga datum på stugorna, mycket snabbare sidor på mobilen, tysk och engelsk version och ett CMS där du ändrar allt själv.</p>
</div></header>
<main>
  <div class="price">
    <b>20 000 kr</b><span>+ moms (25 000 kr inklusive moms). Fast pris för hela flytten, inget löpande.</span>
    <p class="sub">Det här är ett kompispris. En byrå hade tagit långt över 100 000 kr för samma sak. Hotellsidan gjorde jag gratis, och det här är också ett tack för att vi fick bo hos er i somras.</p>
  </div>

  <h2>Det här ingår</h2>
  <ul class="list">
    <li>Nya dragso.se med alla sidor i nya designen (Dragsöblå med blå sidfot)<small>Start, boende, alla stugsidor, camping, ställplatser, aktiviteter, hitta hit, kontakt, jul och nyår och integritet.</small></li>
    <li>Dina sidor med besök från Google, flyttade med samma adress<small>De 30 sidorna med mest besök och sidorna dina QR-koder leder till, med text, bilder, tabeller och Google-titlar. Övriga gamla adresser skickas vidare, så att inga länkar eller sökträffar går till en felsida.</small></li>
    <li>QR-koderna fungerar som förut<small>Samma korta adresser. Felanmälan blir ett formulär i stället för 14, med servicehuset ifyllt från koden och möjlighet att bifoga foto.</small></li>
    <li>Lediga datum och priser på varje stugsida<small>Direkt från bokningen, tolv månader framåt.</small></li>
    <li>Bilder, planlösningar och 360° inifrån stugorna<small>Allt från dagens sajt följer med.</small></li>
    <li>Snabb och säker utan tillägg att hålla uppdaterade<small>En stugsida laddar idag 39 skript och 38 stilmallar, på nya sajten 3 och 2, och sidan är en femtondel så stor. Det märks på mobilen, och Google ger snabba sidor en fördel. Inga WordPress-tillägg som behöver uppdateras eller kan bli en säkerhetslucka.</small></li>
    <li>Engelska och tyska<small>Hela sajten översatt till båda språken. Tyska är den största chansen till fler besök från Google.</small></li>
    <li>CMS där du ändrar allt själv<small>Texter, bilder (med bildbibliotek), gallerier, formulär, Google-titlar, banners och översättningar. Besöksstatistik utan cookies.</small></li>
    <li>Egen sökning på sajten när paxess API kommer<small>Datum och gäster, och en karta över området med lediga platser och stugor.</small></li>
    <li>Själva bytet<small>Nya sajten ut på dragso.se, kontroll av formulär och e-post, och vi följer Search Console de första veckorna. Gamla WordPress sparas som reserv.</small></li>
    <li>En genomgång av CMS:et<small>Så att du kan göra allt själv.</small></li>
  </ul>

  <h2>Efteråt: drift och små ändringar</h2>
  <div class="box">
    <p>Säkerhetsuppdateringar och nya versioner av CMS:et för både dragso.se och pahornet.se, och att jag håller koll på att allt fungerar. Det betalar du med <b>ett par nätter boende per år</b>, i stuga eller på campingplats, när det passar er.</p>
    <p class="rule">Små ändringar ingår. Tar det under en timme fixar jag det – du behöver aldrig fråga vad det kostar.</p>
    <p>Är det något större säger jag det innan, och då bestämmer vi pris tillsammans, på samma kompisnivå.</p>
  </div>

  <h2>Det som tas separat</h2>
  <ul class="list extra">
    <li>Granskning av den tyska översättningen<small>Översättningen ingår, men inte att någon med tyska som modersmål läser igenom den. Det är mycket text och inget jag gör själv. Vill du ha det tar vi in en granskare. En grov uppskattning är runt 5 000 kr, men ett säkert pris får du först när granskaren har sett texten.</small></li>
    <li>Större nya funktioner som inte står ovan<small>Med pris klart i förväg, så det blir aldrig en överraskning.</small></li>
  </ul>

  <h2>Om du vill byta senare</h2>
  <p>Du blir inte inlåst. Sajten och allt innehåll är ditt, och vill du någon gång gå över till WordPress eller något annat hjälper jag dig med flytten.</p>
  <ul class="list">
    <li>Inga licenser eller månadsavgifter för CMS:et<small>Det finns inget avtal att säga upp och inget som slutar fungera om vi slutar samarbeta.</small></li>
    <li>Innehållet ligger i öppna, vanliga format<small>Texterna i en enda JSON-fil (ett standardformat som alla system kan läsa), bilder och PDF:er som vanliga filer, och sidorna i vanlig PHP och HTML. Inget ligger inlåst i en databas som bara vi kan öppna.</small></li>
    <li>Jag gör exporten åt dig<small>Till exempel en exportfil som WordPress läser in med sin vanliga importfunktion, eller CSV/XML till tillägg som WP All Import. Sidorna, texterna, Google-titlarna och bilderna följer med.</small></li>
    <li>Adresserna följer med<small>Du får listan över alla adresser och omdirigeringar, så att Google och QR-koderna fortsätter att hitta rätt även efter ett byte.</small></li>
  </ul>

  <h2>Betalning och tidplan</h2>
  <p>Faktura när nya sajten är ute på dragso.se. Bytet gör vi gärna under lågsäsongen, så att Google hinner vänja sig före sommaren. Hur långt vi har kommit ser du på <a href="/flytt">sidan om flytten</a>, där också frågorna till dig finns.</p>

  <div class="thanks"><p>Tack för att du vill köra det här tillsammans – det blir riktigt bra.</p>
    <p class="sign"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M3 26 13 7l5 9 3-5 8 15Z" fill="#0f1d24"/><path d="m13 7 3.2 5.8-3.2 2-3-2Z" fill="#f3f6f6"/><path d="M21 11 29 26h-4.6l-5.9-11Z" fill="#d4471a"/></svg><span><b>Mattias</b><br><a href="https://www.arcticweb.se/">Arctic Web</a></span></p></div>

  <div class="ja<?= $ok ? ' done' : '' ?>" id="ja">
    <?php if ($ok): ?>
    <p><b>✓ Godkänt</b> av <?= h((string)$ok['av']) ?> <?= h($tid($ok['tid'] ?? '')) ?>. Tack!</p>
    <?php else: ?>
    <button type="button" class="btn" data-ja>Det låter bra – kör!</button>
    <p class="muted">Ditt ja sparas här, så ser jag det. Har du frågor eller vill ändra något, hör av dig innan.</p>
    <?php endif; ?>
  </div>
</main>
<footer>Personlig sida för <?= h($user) ?>. Visas inte i Google.</footer>
<script>
(() => {
  const b = document.querySelector('[data-ja]');
  if (!b) return;
  b.addEventListener('click', async () => {
    b.disabled = true; b.textContent = 'Sparar…';
    try {
      const r = await fetch('/api/flytt.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Flytt': '1' }, body: JSON.stringify({ id: 'offert', text: 'Godkänt: 20 000 kr + moms enligt offert.php' }) });
      const d = await r.json(); if (!r.ok) throw new Error(d.fel || 'Det gick inte att spara.');
      const box = document.getElementById('ja'); box.classList.add('done');
      box.innerHTML = '<p><b>✓ Godkänt</b> av ' + d.svar.av.replace(/[<>&]/g, '') + ' ' + new Date(d.svar.tid).toLocaleDateString('sv-SE') + '. Tack!</p>';
    } catch (e) { b.disabled = false; b.textContent = 'Det låter bra – kör!'; alert(e.message); }
  });
})();
</script>
</body>
</html>
