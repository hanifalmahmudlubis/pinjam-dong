/** Menampilkan kolom yang sesuai jenis aset. Kolom tersembunyi dimatikan supaya tidak ikut terkirim. */
export function showFieldsFor(root, type) {
    root.querySelectorAll('[data-only]').forEach((group) => {
        const visible = group.dataset.only.split(' ').includes(type);
        group.hidden = !visible;
        group.querySelectorAll('input').forEach((input) => (input.disabled = !visible));
    });
}
