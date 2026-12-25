import Lenis from 'lenis';

// Lenis regelt het vloeiende scrollen zelf. De CSS-variant zou daar doorheen werken
// en blijft alleen staan als terugval voor wanneer JavaScript niet laadt.
document.documentElement.style.scrollBehavior = 'auto';

// Op touchscreens blijft het eigen scrollen van het apparaat actief. Bij de
// systeeminstelling 'minder beweging' schakelt Lenis de animatie zelf uit.
new Lenis({
    autoRaf: true,
    anchors: true,
    smoothKeyboard: true,
    allowNestedScroll: true,
    stopInertiaOnNavigate: true,
    // Zolang een dialoog of de fotoweergave open is, staat de pagina erachter stil.
    virtualScroll: () => getComputedStyle(document.body).overflowY !== 'hidden',
});
