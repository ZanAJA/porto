(function () {
  const startedAt = performance.now();
  const minVisibleMs = 650;
  const maxAppWaitMs = 4500;
  const maxMediaWaitMs = 2800;
  let progress = 8;
  let overlay;
  let bar;
  let label;

  window.__portfolioReady = window.__portfolioReady || false;

  function addStyles() {
    if (document.getElementById("page-loader-style")) return;
    const style = document.createElement("style");
    style.id = "page-loader-style";
    style.textContent = `
      .page-loader {
        position: fixed;
        inset: 0;
        z-index: 9999;
        display: grid;
        place-items: center;
        background: rgba(249, 250, 251, 0.88);
        backdrop-filter: blur(18px) saturate(1.1);
        -webkit-backdrop-filter: blur(18px) saturate(1.1);
        transition: opacity 420ms ease, visibility 420ms ease;
      }
      .page-loader.is-hidden {
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
      }
      .page-loader__panel {
        width: min(360px, calc(100vw - 48px));
        text-align: center;
      }
      .page-loader__mark {
        width: 52px;
        height: 52px;
        margin: 0 auto 20px;
        display: grid;
        place-items: center;
        border-radius: 16px;
        color: #0a1b33;
        background: #fff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        box-shadow: 0 18px 45px -24px rgba(10, 21, 45, 0.42);
        font: 600 24px/1 Outfit, Inter, system-ui, sans-serif;
      }
      .page-loader__name {
        margin-bottom: 14px;
        color: #0a1b33;
        font: 600 15px/1.2 Inter, system-ui, sans-serif;
      }
      .page-loader__track {
        height: 4px;
        overflow: hidden;
        border-radius: 999px;
        background: rgba(148, 163, 184, 0.28);
      }
      .page-loader__bar {
        height: 100%;
        width: 8%;
        border-radius: inherit;
        background: #0a1b33;
        transition: width 180ms ease;
      }
      .page-loader__label {
        margin-top: 10px;
        color: #64748b;
        font: 600 10px/1 Inter, system-ui, sans-serif;
        letter-spacing: 0.22em;
        text-transform: uppercase;
      }
    `;
    document.head.appendChild(style);
  }

  function install() {
    addStyles();
    if (document.getElementById("page-loader")) {
      overlay = document.getElementById("page-loader");
      bar = overlay.querySelector(".page-loader__bar");
      label = overlay.querySelector(".page-loader__label");
      return;
    }

    overlay = document.createElement("div");
    overlay.id = "page-loader";
    overlay.className = "page-loader";
    overlay.setAttribute("role", "status");
    overlay.setAttribute("aria-live", "polite");
    overlay.innerHTML = `
      <div class="page-loader__panel">
        <div class="page-loader__mark">Z</div>
        <div class="page-loader__name">Preparing portfolio</div>
        <div class="page-loader__track"><div class="page-loader__bar"></div></div>
        <div class="page-loader__label">Loading 8%</div>
      </div>
    `;
    document.body.prepend(overlay);
    bar = overlay.querySelector(".page-loader__bar");
    label = overlay.querySelector(".page-loader__label");
  }

  function setProgress(next) {
    progress = Math.max(progress, Math.min(100, Math.round(next)));
    if (bar) bar.style.width = progress + "%";
    if (label) label.textContent = progress >= 100 ? "Ready" : "Loading " + progress + "%";
  }

  function timeout(ms) {
    return new Promise((resolve) => window.setTimeout(resolve, ms));
  }

  function waitForWindowLoad() {
    if (document.readyState === "complete") return Promise.resolve();
    return new Promise((resolve) => window.addEventListener("load", resolve, { once: true }));
  }

  function waitForPortfolioReady() {
    if (window.__portfolioReady) return Promise.resolve();
    const path = location.pathname.toLowerCase();
    const needsReady = path === "/" || path.endsWith("portfolio%20hero.html") || path.endsWith("portfolio hero.html") || path.includes("/pages/project") || path.includes("/pages/work-archive");
    if (!needsReady) return Promise.resolve();
    return Promise.race([
      new Promise((resolve) => window.addEventListener("portfolio:ready", resolve, { once: true })),
      timeout(maxAppWaitMs),
    ]);
  }

  function isNearViewport(node) {
    const rect = node.getBoundingClientRect();
    return rect.width > 0 && rect.height > 0 && rect.top < window.innerHeight * 1.6 && rect.bottom > -160;
  }

  function waitForMediaNode(node) {
    if (node.tagName === "IMG") {
      if (node.complete && node.naturalWidth > 0) return Promise.resolve();
      return Promise.race([
        new Promise((resolve) => {
          node.addEventListener("load", resolve, { once: true });
          node.addEventListener("error", resolve, { once: true });
        }),
        timeout(maxMediaWaitMs),
      ]);
    }

    if (node.tagName === "VIDEO") {
      if (!node.currentSrc && !node.getAttribute("src")) return Promise.resolve();
      if (node.readyState >= 2) return Promise.resolve();
      try { node.load(); } catch (error) {}
      return Promise.race([
        new Promise((resolve) => {
          node.addEventListener("loadeddata", resolve, { once: true });
          node.addEventListener("canplay", resolve, { once: true });
          node.addEventListener("error", resolve, { once: true });
        }),
        timeout(maxMediaWaitMs),
      ]);
    }

    return Promise.resolve();
  }

  async function waitForCriticalMedia() {
    const nodes = Array.from(document.querySelectorAll("[data-critical-media], .cover-img"))
      .filter(isNearViewport)
      .slice(0, 8);
    await Promise.allSettled(nodes.map(waitForMediaNode));
  }

  async function finish() {
    const timer = window.setInterval(() => {
      if (progress < 82) setProgress(progress + Math.max(2, (82 - progress) * 0.12));
    }, 140);

    await Promise.allSettled([
      waitForWindowLoad().then(() => setProgress(58)),
      document.fonts ? document.fonts.ready.then(() => setProgress(68)) : Promise.resolve(),
      waitForPortfolioReady().then(() => setProgress(78)),
    ]);
    await waitForCriticalMedia();

    const elapsed = performance.now() - startedAt;
    if (elapsed < minVisibleMs) await timeout(minVisibleMs - elapsed);

    window.clearInterval(timer);
    setProgress(100);
    await timeout(180);
    if (overlay) overlay.classList.add("is-hidden");
    window.setTimeout(() => overlay && overlay.remove(), 700);
  }

  if (document.body) {
    install();
    finish();
  } else {
    document.addEventListener("DOMContentLoaded", () => {
      install();
      finish();
    }, { once: true });
  }
})();
