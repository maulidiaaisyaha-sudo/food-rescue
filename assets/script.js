function tambahBaris() {
    const wadah = document.getElementById('baris-produk');
    const baru = wadah.firstElementChild.cloneNode(true);
    baru.querySelector('select').value = '';
    baru.querySelector('input').value = 1;
    wadah.appendChild(baru);
}
function hapusBaris(tombol) {
    const wadah = document.getElementById('baris-produk');
    if (wadah.children.length > 1) tombol.parentElement.remove();
}
function tampilkan(id, aktif) { const el = document.getElementById(id); if (el) el.classList.toggle('tampil', aktif); }
function gantiKategori() {
    const k = document.getElementById('kategori').value;
    tampilkan('f-siap', k === 'Siap Saji'); tampilkan('f-mentah', k === 'Bahan Mentah');
}
function gantiJenis() {
    const j = document.getElementById('jenis').value;
    tampilkan('f-pembeli', j === 'Pembeli Umum'); tampilkan('f-lembaga', j === 'Lembaga Sosial');
}
