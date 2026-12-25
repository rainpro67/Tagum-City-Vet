// Smooth heat layer from the mockup, clipped to the city outline
import L from "leaflet";

const LUT = (() => {
  const c = document.createElement("canvas");
  c.width = 1;
  c.height = 256;
  const g = c.getContext("2d"),
    gr = g.createLinearGradient(0, 0, 0, 256);
  gr.addColorStop(0, "#2ecc40");
  gr.addColorStop(0.5, "#ffe600");
  gr.addColorStop(1, "#ff1f1f");
  g.fillStyle = gr;
  g.fillRect(0, 0, 1, 256);
  return g.getImageData(0, 0, 1, 256).data;
})();
function makeHeat(RINGS) {
  return L.Layer.extend({
    onAdd(m) {
      this._m = m;
      this._c = document.createElement("canvas");
      this._c.style.cssText = "position:absolute;pointer-events:none";
      m.getPane("heatpane").appendChild(this._c);
      m.on("moveend zoomend viewreset resize", this._q, this);
      this._q();
    },
    onRemove(m) {
      m.off("moveend zoomend viewreset resize", this._q, this);
      cancelAnimationFrame(this._r);
      this._c.remove();
    },
    set(d) {
      this._data = d;
      this._q();
    },
    _q() {
      cancelAnimationFrame(this._r);
      this._r = requestAnimationFrame(() => this._d());
    },
    _d() {
      const m = this._m,
        sz = m.getSize(),
        c = this._c,
        W = sz.x,
        H = sz.y;
      if (!W || !H) return;
      if (c.width !== W || c.height !== H) {
        c.width = W;
        c.height = H;
      }
      L.DomUtil.setPosition(c, m.containerPointToLayerPoint([0, 0]));
      const x = c.getContext("2d");
      x.clearRect(0, 0, W, H);
      const D = this._data;
      if (!D || !D.length) return;
      const S = 2,
        w = Math.ceil(W / S),
        h = Math.ceil(H / S),
        mpp =
          (40075016 * Math.cos((7.44 * Math.PI) / 180)) /
          (256 * Math.pow(2, m.getZoom())),
        r = Math.min(130, Math.max(18, 1150 / mpp)) / S;
      const st = document.createElement("canvas");
      st.width = st.height = Math.ceil(r * 2);
      const sx = st.getContext("2d"),
        g = sx.createRadialGradient(r, r, 0, r, r, r);
      g.addColorStop(0, "rgba(0,0,0,1)");
      g.addColorStop(0.3, "rgba(0,0,0,.6)");
      g.addColorStop(0.65, "rgba(0,0,0,.18)");
      g.addColorStop(1, "rgba(0,0,0,0)");
      sx.fillStyle = g;
      sx.fillRect(0, 0, st.width, st.height);
      const oc = document.createElement("canvas");
      oc.width = w;
      oc.height = h;
      const ox = oc.getContext("2d");
      ox.globalAlpha = 0.14;
      for (const q of D) {
        const p = m.latLngToContainerPoint(q);
        const px = p.x / S,
          py = p.y / S;
        if (px < -r || py < -r || px > w + r || py > h + r) continue;
        ox.drawImage(st, px - r, py - r);
      }
      const im = ox.getImageData(0, 0, w, h),
        B = im.data;
      let mx = 1;
      for (let i = 3; i < B.length; i += 4) if (B[i] > mx) mx = B[i];
      for (let i = 3; i < B.length; i += 4) {
        const a = B[i];
        if (!a) continue;
        const t = a / mx;
        if (t < 0.05) {
          B[i] = 0;
          continue;
        }
        const u = (t - 0.05) / 0.95,
          j = Math.min(255, Math.round(t * 255)) * 4;
        B[i - 3] = LUT[j];
        B[i - 2] = LUT[j + 1];
        B[i - 1] = LUT[j + 2];
        B[i] = Math.round(255 * Math.min(0.8, 0.95 * Math.pow(u, 0.7)));
      }
      ox.putImageData(im, 0, 0);
      x.save();
      x.beginPath();
      RINGS.forEach((rg) =>
        rg.forEach((q, i) => {
          const p = m.latLngToContainerPoint(q);
          i ? x.lineTo(p.x, p.y) : x.moveTo(p.x, p.y);
        }),
      );
      x.clip();
      x.imageSmoothingEnabled = true;
      x.imageSmoothingQuality = "high";
      x.drawImage(oc, 0, 0, w * S, h * S);
      x.restore();
    },
  });
}

// rings: arrays of [lat, lng]. Usage: const heat = createHeatLayer(map, rings); heat.set([[lat, lng], ...])
export function createHeatLayer(map, rings) {
  if (!map.getPane("heatpane")) map.createPane("heatpane").style.zIndex = 350;
  const Heat = makeHeat(rings);
  return new Heat().addTo(map);
}
