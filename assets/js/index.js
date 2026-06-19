// Inisialisasi SignaturePad
let signaturePad;

// Setup Signature Pad ketika modal dibuka
document.getElementById('modalTTD').addEventListener('show.bs.modal', function() {
    const canvas = document.getElementById('signaturePad');

    // Clear canvas
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, canvas.width, canvas.height);

    // Inisialisasi signature pad jika belum
    if (!signaturePad) {
        signaturePad = new SignaturePad(canvas, {
            backgroundColor: 'rgb(250, 250, 250)',
            penColor: 'rgb(0, 0, 0)'
        });
    }
});

// Fungsi Edit Dokumen
function editDokumen(docId, judul, deskripsi) {
    document.getElementById('edit_doc_id').value = docId;
    document.getElementById('edit_judul').value = judul;
    document.getElementById('edit_deskripsi').value = deskripsi;
}

// Fungsi Open TTD Modal
function openTTD(docId) {
    document.getElementById('ttd_doc_id').value = docId;
    if (signaturePad) {
        signaturePad.clear();
    }
}

// Fungsi Clear Signature
function clearSignature() {
    if (signaturePad) {
        signaturePad.clear();
    }
}

// Fungsi Download Signature
function downloadSignature() {
    if (signaturePad && !signaturePad.isEmpty()) {
        const link = document.createElement('a');
        link.href = signaturePad.toDataURL();
        link.download = 'tanda_tangan_' + new Date().getTime() + '.png';
        link.click();
    } else {
        alert('Silakan tanda tangan terlebih dahulu!');
    }
}

// Handle Form Submit TTD
document.getElementById('formTTD').addEventListener('submit', function(e) {
    e.preventDefault();

    if (signaturePad.isEmpty()) {
        alert('Silakan tanda tangan terlebih dahulu!');
        return;
    }

    // Simpan signature ke hidden input
    document.getElementById('signatureInput').value = signaturePad.toDataURL();

    // Submit form
    this.submit();
});
