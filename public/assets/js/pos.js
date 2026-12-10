/**
 * POS screen (Alpine component). The server re-checks everything: prices
 * always come from the database, stock and totals are recomputed there.
 *
 * Keyboard: F2 product search · F4 customer search · F8 pay full · F9 / Ctrl+Enter complete sale
 */
window.pos = function (cfg) {
  const cents = (v) => Math.round((parseFloat(v) || 0) * 100);
  const fmt = (c) => (c < 0 ? '-$' : '$') + (Math.abs(c) / 100).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');

  return {
    cart: cfg.cart || [],
    methods: cfg.methods,
    customer: cfg.customer || null,
    exams: [],
    examId: cfg.examId || '',
    examFee: cfg.restore ? !!cfg.restore.exam_fee : true,
    customerBalance: 0,
    discount: cfg.restore ? (cfg.restore.discount || 0) : 0,
    notes: cfg.restore ? (cfg.restore.notes || '') : '',
    payments: (cfg.restore && cfg.restore.payments && cfg.restore.payments.length)
      ? cfg.restore.payments
      : [{ method_id: cfg.methods[0] ? cfg.methods[0].id : '', amount: '', reference: '' }],
    // customer search / quick add
    cq: '', cResults: [], cOpen: false, cActive: 0, cTimer: null,
    adding: false, newName: '', newPhone: '', dupes: [], addError: '',
    submitting: false,
    // job order (prescription glasses made in the workshop)
    job: (cfg.restore && cfg.restore.job) ? cfg.restore.job : { create: false, promised_date: cfg.defaultPromised, notes: '' },
    // product grid
    products: [], cat: '', q: '', pTimer: null, pLoading: false,
    fmt,

    init() {
      if (this.customer) this.loadCustomer(this.customer.id, true);
      this.loadProducts();
      window.addEventListener('keydown', (e) => {
        if (e.key === 'F2') { e.preventDefault(); document.getElementById('product-search').focus(); }
        if (e.key === 'F4') { e.preventDefault(); this.$refs.cust ? this.$refs.cust.focus() : this.clearCustomer(true); }
        if (e.key === 'F8') { e.preventDefault(); this.payFull(); }
        if (e.key === 'F9' || (e.key === 'Enter' && e.ctrlKey)) { e.preventDefault(); this.submit(); }
      });
      this.$nextTick(() => document.getElementById('product-search').focus());
    },

    // ---------------- product grid
    loadProducts(delay) {
      clearTimeout(this.pTimer);
      this.pTimer = setTimeout(async () => {
        this.pLoading = true;
        const u = new URL(cfg.urls.products, location.href);
        if (this.cat) u.searchParams.set('category', this.cat);
        if (this.q.trim()) u.searchParams.set('q', this.q.trim());
        try {
          const r = await fetch(u);
          this.products = r.ok ? await r.json() : [];
        } catch (e) { this.products = []; }
        this.pLoading = false;
      }, delay || 0);
    },
    setCat(id) { this.cat = id; this.loadProducts(); },
    inCart(p) { const l = this.cart.find(x => x.id === p.id); return l ? (parseInt(l.qty) || 0) : 0; },
    left(p) { return p.quantity - this.inCart(p); },
    soldOut(p) { return p.track_stock && this.left(p) <= 0; },
    /** Enter in the search box adds the first product that can be sold. */
    addFirst() {
      const p = this.products.find(x => !this.soldOut(x));
      if (p) { this.add(p); this.q = ''; this.loadProducts(); }
    },
    pick(p) {
      if (this.soldOut(p)) return;
      this.add(p);
    },
    inc(l, n) { l.qty = Math.max(1, (parseInt(l.qty) || 1) + n); },

    // ---------------- cart
    add(p) {
      const line = this.cart.find(l => l.id === p.id);
      if (line) { line.qty++; return; }
      this.cart.push({ id: p.id, sku: p.sku, name: p.name, price: p.sale_price, qty: 1, discount: 0, stock: p.quantity, track: p.track_stock, lens: !!p.is_lens });
      if (p.is_lens && this.examId) this.job.create = true; // lenses + prescription = glasses to make
    },
    lineC(l) { return Math.max(0, Math.round(cents(l.price) * (parseInt(l.qty) || 0)) - cents(l.discount)); },
    get selectedExam() { return this.exams.find(e => String(e.id) === String(this.examId)) || null; },
    get feeC() { const e = this.selectedExam; return (e && e.fee_due && this.examFee) ? cents(e.fee_amount) : 0; },
    get subtotalC() { return this.cart.reduce((s, l) => s + this.lineC(l), 0) + this.feeC; },
    get totalC() { return Math.max(0, this.subtotalC - cents(this.discount)); },
    get paidC() { return this.payments.reduce((s, p) => s + cents(p.amount), 0); },
    get balanceC() { return this.totalC - this.paidC; },
    get needsLens() { return this.cart.some(l => l.lens); },
    get stockWarnings() { return this.cart.filter(l => l.track && l.qty > l.stock); },

    payFull() {
      const others = this.payments.slice(1).reduce((s, p) => s + cents(p.amount), 0);
      this.payments[0].amount = (Math.max(0, this.totalC - others) / 100).toFixed(2);
    },
    addPayment() {
      const rest = Math.max(0, this.balanceC);
      this.payments.push({ method_id: this.methods[1] ? this.methods[1].id : this.methods[0].id, amount: rest ? (rest / 100).toFixed(2) : '', reference: '' });
    },

    // ---------------- customer
    searchCustomer() {
      clearTimeout(this.cTimer);
      const q = this.cq.trim();
      if (!q) { this.cResults = []; this.cOpen = false; return; }
      this.cTimer = setTimeout(async () => {
        const r = await fetch(cfg.urls.customerSearch + '?q=' + encodeURIComponent(q));
        this.cResults = r.ok ? await r.json() : [];
        this.cActive = 0; this.cOpen = true;
      }, 200);
    },
    pickCustomer(i) {
      const c = this.cResults[i ?? this.cActive];
      if (!c) { this.startAdd(); return; }
      this.loadCustomer(c.id);
    },
    async loadCustomer(id, keepExam) {
      const r = await fetch(cfg.urls.customerInfo.replace('__ID__', id));
      if (!r.ok) return;
      const d = await r.json();
      this.customer = d.customer;
      this.exams = d.exams;
      this.customerBalance = d.balance;
      if (!keepExam || !this.exams.find(e => String(e.id) === String(this.examId))) {
        this.examId = this.exams.length ? String(this.exams[0].id) : '';
      }
      this.cq = ''; this.cResults = []; this.cOpen = false; this.adding = false;
    },
    clearCustomer(focus) {
      this.customer = null; this.exams = []; this.examId = ''; this.customerBalance = 0;
      if (focus) this.$nextTick(() => this.$refs.cust && this.$refs.cust.focus());
    },
    startAdd() {
      this.adding = true; this.addError = ''; this.dupes = [];
      const q = this.cq.trim();
      if (/^[\d\s+\-]{5,}$/.test(q)) { this.newPhone = q; this.newName = ''; } else { this.newName = q; this.newPhone = ''; }
      this.cOpen = false;
      this.$nextTick(() => this.$refs.newName.focus());
    },
    async quickAdd(confirmDuplicate) {
      this.addError = '';
      const body = new URLSearchParams({ full_name: this.newName, phone: this.newPhone, confirm_duplicate: confirmDuplicate ? '1' : '' });
      const r = await fetch(cfg.urls.customerQuick, { method: 'POST', body, headers: { 'X-CSRF-TOKEN': cfg.csrf } });
      const d = await r.json().catch(() => ({}));
      if (r.status === 409) { this.dupes = d.duplicates; return; }
      if (!r.ok) { this.addError = d.error || 'Could not save the customer.'; return; }
      this.loadCustomer(d.id);
    },

    // ---------------- submit
    submit() {
      if (this.submitting) return;
      if (!this.cart.length && !this.feeC) { alert('The cart is empty.'); return; }
      if (this.balanceC < 0) { alert('Paid is more than the total. Reduce the payment amount.'); return; }
      if (this.balanceC > 0 && !this.customer) { alert('A sale with a balance needs a customer. Select or add the customer (F4).'); return; }
      if (this.job.create && !this.examId) { alert('Attach a prescription to create a job order.'); return; }
      if (this.stockWarnings.length && !confirm('Some items have more quantity than in stock. The sale will be refused unless stock is available. Continue?')) return;
      const payload = {
        customer_id: this.customer ? this.customer.id : null,
        exam_id: this.examId || null,
        exam_fee: !!this.feeC,
        job: (this.job.create && this.examId) ? this.job : null,
        discount: this.discount || 0,
        notes: this.notes,
        items: this.cart.map(l => ({ product_id: l.id, qty: parseInt(l.qty) || 0, discount: l.discount || 0 })),
        payments: this.payments.filter(p => cents(p.amount) > 0),
      };
      this.$refs.payload.value = JSON.stringify(payload);
      this.submitting = true;
      this.$refs.form.submit();
    },
  };
};
