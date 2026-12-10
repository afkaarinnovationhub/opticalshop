/**
 * Alpine component: product search box with keyboard navigation.
 *   <div x-data="productPicker('/opticalshop/products/search', onPick)">
 * Type to search (name, SKU, brand, barcode); ↑/↓ to move, Enter to pick, Esc to close.
 * Calls window[onPickName](product) or dispatches a "product-picked" event.
 */
window.productPicker = function (searchUrl) {
  return {
    q: '',
    results: [],
    open: false,
    active: 0,
    loading: false,
    timer: null,
    search() {
      clearTimeout(this.timer);
      const q = this.q.trim();
      if (!q) { this.results = []; this.open = false; return; }
      this.timer = setTimeout(async () => {
        this.loading = true;
        try {
          const res = await fetch(searchUrl + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } });
          this.results = res.ok ? await res.json() : [];
        } catch (e) { this.results = []; }
        this.loading = false;
        this.active = 0;
        this.open = true;
      }, 200);
    },
    move(step) {
      if (!this.results.length) return;
      this.active = (this.active + step + this.results.length) % this.results.length;
    },
    choose(i) {
      const p = this.results[i ?? this.active];
      if (!p) return;
      this.$dispatch('product-picked', p);
      this.q = '';
      this.results = [];
      this.open = false;
    },
  };
};
