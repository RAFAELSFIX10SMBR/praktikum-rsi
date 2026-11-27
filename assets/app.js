document.addEventListener('DOMContentLoaded', () => {
  const dlg = document.getElementById('dlg-konfirmasi');
  let formTertunda = null;
  const bell = document.getElementById('notif-bell');
  if (bell) {
    let pending = false;
    const refreshBadge = async () => {
      if (pending || document.hidden) return;
      pending = true;
      try {
        const res = await fetch('notifikasi.php?badge=1', {credentials:'same-origin',cache:'no-store'});
        if (!res.ok || res.redirected) return;
        const data = await res.json();
        const count = Number(data.unread);
        if (!Number.isInteger(count) || count < 0) return;
        const badge = bell.querySelector('b');
        badge.textContent = count; badge.hidden = count === 0;
        bell.setAttribute('aria-label', 'Notifikasi, ' + count + ' belum dibaca');
      } catch (_) {} finally { pending = false; }
    };
    setInterval(refreshBadge, 5000);
  }


  // Dialog konfirmasi untuk form bertanda data-confirm (batalkan, selesaikan, nonaktifkan).
  // Delegasi event agar konfirmasi juga bekerja pada hasil filter AJAX.
  document.addEventListener('submit', (ev) => {
    const form = ev.target.closest('form[data-confirm]');
    if (!form || form.dataset.sudah === '1' || !dlg || !dlg.showModal) return;
    ev.preventDefault();
    formTertunda = form;
    document.getElementById('dlg-judul').textContent = form.dataset.judul || 'Konfirmasi';
    document.getElementById('dlg-pesan').textContent = form.dataset.confirm;
    const ya = document.getElementById('dlg-ya');
    ya.textContent = form.dataset.tombol || 'Lanjutkan';
    ya.className = 'btn' + (form.dataset.bahaya ? ' danger' : '');
    dlg.showModal();
  });
  if (dlg) {
    dlg.querySelector('[data-tutup]').addEventListener('click', () => dlg.close());
    document.getElementById('dlg-ya').addEventListener('click', () => {
      dlg.close();
      if (formTertunda) { formTertunda.dataset.sudah = '1'; formTertunda.submit(); }
    });
  }

  // Baris tabel yang bisa diklik.
  document.querySelectorAll('tr[data-href]').forEach((tr) => {
    tr.addEventListener('click', (ev) => {
      if (ev.target.closest('a,button,form,input')) return;
      window.location = tr.dataset.href;
    });
  });

  // Validasi berkas: ekstensi dan ukuran sebelum dikirim.
  document.querySelectorAll('input[type=file][data-max]').forEach((inp) => {
    inp.addEventListener('change', () => {
      const pesan = inp.parentElement.querySelector('.help-err');
      if (pesan) pesan.remove();
      const f = inp.files[0];
      if (!f) return;
      const ok = (inp.dataset.ext || '').toLowerCase().split(',').map((s) => s.trim());
      const ext = f.name.split('.').pop().toLowerCase();
      let salah = '';
      if (ok.length && ok[0] && !ok.includes(ext)) salah = 'Format berkas harus ' + inp.dataset.ext + '.';
      else if (f.size > Number(inp.dataset.max) * 1024 * 1024) salah = 'Ukuran berkas melebihi ' + inp.dataset.max + ' MB.';
      if (salah) {
        inp.value = '';
        const el = document.createElement('div');
        el.className = 'help-err';
        el.textContent = salah;
        inp.parentElement.appendChild(el);
      }
    });
  });

  // Alasan wajib diisi saat menolak.
  document.querySelectorAll('form[data-alasan]').forEach((form) => {
    form.addEventListener('submit', (ev) => {
      const area = form.querySelector('textarea[name=alasan]');
      const tombol = ev.submitter;
      const radio = form.querySelector('input[name=keputusan]:checked');
      const tolak = (tombol && tombol.dataset.tolak === '1') || (radio && radio.value === 'Tolak');
      const lama = form.querySelector('.help-err[data-js]');
      if (lama) lama.remove();
      area.classList.remove('err');
      if (tolak && area.value.trim() === '') {
        ev.preventDefault();
        area.classList.add('err');
        const el = document.createElement('div');
        el.className = 'help-err';
        el.dataset.js = '1';
        el.textContent = 'Alasan penolakan wajib diisi.';
        area.insertAdjacentElement('afterend', el);
        area.focus();
      }
    });
  });

  // Filter Fitur 9: gunakan AJAX agar daftar berubah tanpa reload seluruh halaman.
  const filter = document.getElementById('filter-pengajuan');
  const hasil = document.getElementById('hasil-filter-pengajuan');
  if (filter && hasil && window.fetch && window.URLSearchParams) {
    let pencarian = null;
    let permintaan = null;
    const muatHasil = async () => {
      clearTimeout(pencarian);
      if (permintaan) permintaan.abort();
      const request = new AbortController();
      permintaan = request;
      const params = new URLSearchParams(new FormData(filter));
      const urlBiasa = 'verifikasi_pengajuan.php?' + params.toString();
      params.set('ajax', '1');
      hasil.setAttribute('aria-busy', 'true');
      try {
        const res = await fetch('verifikasi_pengajuan.php?' + params.toString(), {
          credentials: 'same-origin', signal: request.signal,
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (res.redirected && res.url.includes('login.php')) {
          window.location.href = 'login.php';
          return;
        }
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const html = await res.text();
        if (permintaan !== request || request.signal.aborted) return;
        hasil.innerHTML = html;
        history.replaceState(null, '', urlBiasa);
      } catch (err) {
        if (err.name !== 'AbortError' && permintaan === request) {
          const notice = document.createElement('p');
          notice.className = 'alert a-err';
          notice.textContent = 'Gagal memperbarui hasil. Coba Terapkan lagi.';
          hasil.replaceChildren(notice);
        }
      } finally {
        if (permintaan === request) hasil.removeAttribute('aria-busy');
      }
    };
    document.addEventListener('click', (ev) => {
      if (!ev.target.closest('[data-reset-filter]')) return;
      ev.preventDefault();
      filter.querySelector('input[name=kataKunci]').value = '';
      filter.querySelectorAll('select').forEach(sel => { sel.value = 'Semua'; });
      muatHasil();
    });
    filter.addEventListener('submit', (ev) => { ev.preventDefault(); muatHasil(); });
    filter.querySelectorAll('select').forEach((sel) => sel.addEventListener('change', muatHasil));
    const kw = filter.querySelector('input[name=kataKunci]');
    if (kw) kw.addEventListener('input', () => {
      clearTimeout(pencarian);
      if (permintaan) permintaan.abort();
      pencarian = setTimeout(muatHasil, 350);
    });
  }

  // Dialog pembatalan di riwayat pengajuan.
  document.querySelectorAll('[data-batal]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const form = document.getElementById('form-batal');
      form.querySelector('input[name=batal_id]').value = btn.dataset.batal;
      form.dataset.confirm = 'Pengajuan ' + btn.dataset.batal + ' akan dibatalkan dan tidak dapat dipulihkan.';
      form.requestSubmit();
    });
  });
});

// Notifikasi dibuka dalam dialog, tidak berpindah halaman sampai pengguna memilih detail pengajuan.
document.addEventListener('DOMContentLoaded', () => {
  const pop = document.getElementById('notif-popup');
  const bell = document.getElementById('notif-bell');
  if (!pop || !bell || !pop.showModal) return;
  const list = document.getElementById('notif-items');
  const detail = document.getElementById('notif-detail');
  let busy = false;
  let opener = bell;
  const setBadge = (count) => {
    const b = bell.querySelector('b'); b.textContent = count; b.hidden = count === 0;
    bell.setAttribute('aria-label', 'Notifikasi, ' + count + ' belum dibaca');
  };
  function el(tag, text, cls) {
    const node = document.createElement(tag); if (text) node.textContent = text; if (cls) node.className = cls; return node;
  }
  function showDetail(item) {
    detail.replaceChildren(el('h3', 'Detail notifikasi'), el('p', item.pesan), el('p', item.waktu, 'muted small'));
    const link = el('a', 'Lihat pengajuan', 'btn sm');
    link.href = 'riwayat_pengajuan.php?id=' + encodeURIComponent(item.pengajuan) + '#detail';
    detail.append(link); detail.hidden = false;
  }
  async function load(id = null) {
    if (busy) return;
    busy = true; list.setAttribute('aria-busy', 'true');
    try {
      const opts = {credentials:'same-origin', cache:'no-store'};
      if (id !== null) { opts.method = 'POST'; opts.body = new URLSearchParams({notif:id,csrf_token:pop.dataset.csrf}); }
      const res = await fetch('notifikasi.php?popup=1', opts);
      if (!res.ok || res.redirected) throw Error('Sesi atau koneksi tidak valid');
      const data = await res.json();
      setBadge(data.unread);
      list.replaceChildren();
      if (!data.items.length) list.append(el('p','Belum ada notifikasi.','notif-empty'));
      for (const item of data.items) {
        const b = el('button', '', 'nitem' + (item.read ? '' : ' unread'));
        b.type='button';
        const dot = el('span', '', 'dot' + (item.read ? ' read' : '')); dot.setAttribute('aria-hidden','true');
        const content = el('span'); content.append(el('span',item.pesan,'nt'),el('span',item.waktu,'muted small'));
        b.append(dot,content);
        b.addEventListener('click', () => load(item.id));
        list.append(b);
        if (item.id === id) { b.classList.add('sel'); showDetail(item); b.focus(); }
      }
    } catch (_) { list.replaceChildren(el('p','Gagal memuat notifikasi. Tutup dan coba lagi.','notif-empty')); }
    finally { busy = false; list.removeAttribute('aria-busy'); }
  }
  function place() {
    const r=bell.getBoundingClientRect();
    pop.style.setProperty('--notif-top', Math.min(r.bottom + 12, window.innerHeight * .25) + 'px');
    pop.style.setProperty('--notif-right', Math.max(12, window.innerWidth - r.right) + 'px');
  }
  document.querySelectorAll('[data-notif-open]').forEach(a => a.addEventListener('click', ev => {
    ev.preventDefault(); if (pop.open) return; opener=a; place();
    list.replaceChildren(el('p','Memuat notifikasi…','notif-empty')); detail.hidden=true;
    pop.showModal(); bell.setAttribute('aria-expanded','true'); load();
  }));
  document.getElementById('notif-close').addEventListener('click', () => pop.close());
  pop.addEventListener('click', ev => {
    if (ev.target !== pop) return;
    const r=pop.getBoundingClientRect();
    if (ev.clientX<r.left || ev.clientX>r.right || ev.clientY<r.top || ev.clientY>r.bottom) pop.close();
  });
  pop.addEventListener('close', () => { bell.setAttribute('aria-expanded','false'); opener.focus(); });
  window.addEventListener('resize', () => { if(pop.open) place(); });
});
