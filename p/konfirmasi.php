<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pembayaran Kost - Admin Anggrek</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f0f4f8 0%, #d9e2ec 100%);
            min-height: 100vh;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        input, select {
            transition: all 0.2s ease-in-out;
        }
        input:focus, select:focus {
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }
        .output-box {
            background: #f8fafc;
            border: 2px dashed #cbd5e1;
            white-space: pre-line;
        }
        #notification {
            display: none;
            animation: slideDown 0.4s cubic-bezier(0.18, 0.89, 0.32, 1.28);
        }
        @keyframes slideDown {
            from { transform: translate(-50%, -100%); opacity: 0; }
            to { transform: translate(-50%, 0); opacity: 1; }
        }
        .tool-card {
            background: #f1f5f9;
            border-radius: 1rem;
            padding: 1rem;
            margin-top: 1rem;
        }
    </style>
</head>
<body class="p-4 md:p-8">

    <div id="notification" class="fixed top-6 left-1/2 -translate-x-1/2 bg-green-600 text-white px-6 py-3 rounded-full shadow-2xl z-50 font-semibold text-center">
        ✅ Pesan berhasil disalin ke clipboard!
    </div>

    <div class="max-w-2xl mx-auto">
        <div class="glass-card p-6 md:p-8 rounded-3xl shadow-xl space-y-8">
            
            <div class="flex items-center gap-3">
                <div class="bg-blue-600 p-2 rounded-lg text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-slate-800">Admin Kost Anggrek</h1>
            </div>

            <form id="confirmationForm" class="space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Nominal Pembayaran</label>
                        <select id="nominal" class="w-full p-3 rounded-xl border border-slate-300 focus:border-blue-500 focus:outline-none bg-white">
                            <option value="650000">Rp650.000</option>
                            <option value="675000">Rp675.000</option>
                            <option value="700000">Rp700.000</option>
                            <option value="750000">Rp750.000</option>
                            <option value="800000">Rp800.000</option>
                            <option value="850000">Rp850.000</option>
                            <option value="900000">Rp900.000</option>
                            <option value="950000">Rp950.000</option>
                            <option value="1000000">Rp1.000.000</option>
                            <option value="1050000">Rp1.050.000</option>
                            <option value="1100000">Rp1.100.000</option>
                            <option value="1150000">Rp1.150.000</option>
                            <option value="1200000">Rp1.200.000</option>
                            <option value="custom">Lainnya (Custom)...</option>
                        </select>
                    </div>

                    <div id="customNominalContainer" class="hidden">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Nominal Custom</label>
                        <input type="number" id="customNominal" placeholder="Contoh: 675000" class="w-full p-3 rounded-xl border border-slate-300 focus:border-blue-500 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Nomor Kamar</label>
                    <select id="nomorKamar" class="w-full p-3 rounded-xl border border-slate-300 focus:border-blue-500 focus:outline-none bg-white">
                        <option value="1">No. 1</option><option value="2">No. 2</option>
                        <option value="3">No. 3</option><option value="4">No. 4</option>
                        <option value="5">No. 5</option><option value="6">No. 6</option>
                        <option value="7">No. 7</option><option value="8">No. 8</option>
                        <option value="9">No. 9</option><option value="10">No. 10</option>
                        <option value="11">No. 11</option><option value="12">No. 12</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Mulai Periode</label>
                        <input type="date" id="tanggalMulai" class="w-full p-3 rounded-xl border border-slate-300 focus:border-blue-500 focus:outline-none bg-white">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Selesai Periode</label>
                        <input type="date" id="tanggalAkhir" class="w-full p-3 rounded-xl border border-slate-300 focus:border-blue-500 focus:outline-none bg-white">
                    </div>
                </div>

                <!-- TOOLS: Durasi Otomatis -->
                <div class="tool-card">
                    <div class="flex items-center gap-2 mb-3">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="font-semibold text-slate-700 text-sm">🛠️ Tools: Atur Durasi Sewa</span>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <button type="button" onclick="setDuration(1, 'bulan')" class="bg-white hover:bg-blue-50 text-slate-700 font-medium py-2 px-3 rounded-xl border border-slate-200 transition text-sm">1 Bulan</button>
                        <button type="button" onclick="setDuration(3, 'bulan')" class="bg-white hover:bg-blue-50 text-slate-700 font-medium py-2 px-3 rounded-xl border border-slate-200 transition text-sm">3 Bulan</button>
                        <button type="button" onclick="setDuration(6, 'bulan')" class="bg-white hover:bg-blue-50 text-slate-700 font-medium py-2 px-3 rounded-xl border border-slate-200 transition text-sm">6 Bulan</button>
                        <button type="button" onclick="setDuration(1, 'tahun')" class="bg-white hover:bg-blue-50 text-slate-700 font-medium py-2 px-3 rounded-xl border border-slate-200 transition text-sm">1 Tahun</button>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-3 mt-3">
                        <button type="button" onclick="setDuration(7, 'hari')" class="bg-white hover:bg-blue-50 text-slate-700 font-medium py-2 px-3 rounded-xl border border-slate-200 transition text-sm">7 Hari</button>
                        <button type="button" onclick="setDuration(14, 'hari')" class="bg-white hover:bg-blue-50 text-slate-700 font-medium py-2 px-3 rounded-xl border border-slate-200 transition text-sm">14 Hari</button>
                        <button type="button" onclick="setDuration(30, 'hari')" class="bg-white hover:bg-blue-50 text-slate-700 font-medium py-2 px-3 rounded-xl border border-slate-200 transition text-sm">30 Hari</button>
                    </div>
                    <div class="mt-3 text-xs text-slate-500 italic">
                        💡 Klik tombol di atas untuk mengatur tanggal selesai secara otomatis berdasarkan tanggal mulai
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Catatan</label>
                    <select id="notes" class="w-full p-3 rounded-xl border border-slate-300 focus:border-blue-500 focus:outline-none bg-white">
                        <option value="-">-</option>
                        <option value="Harga di atas sudah termasuk biaya sewa garasi">Termasuk sewa garasi</option>
                        <option value="Harga di atas sudah termasuk biaya sewa mesin cuci">Termasuk sewa mesin cuci</option>
                        <option value="Harga di atas sudah termasuk biaya sewa garasi dan mesin cuci">Termasuk sewa garasi & mesin cuci</option>
                        <option value="custom">Tulis catatan sendiri...</option>
                    </select>
                </div>

                <div id="customNotesContainer" class="hidden">
                    <input type="text" id="customNotes" placeholder="Isi catatan kustom di sini..." class="w-full p-3 rounded-xl border border-slate-300 focus:border-blue-500 focus:outline-none bg-white">
                </div>
            </form>

            <hr class="border-slate-200">

            <div class="space-y-4">
                <h3 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                    </svg>
                    Pratinjau Pesan Konfirmasi
                </h3>
                
                <div id="output" class="output-box p-5 rounded-2xl text-slate-700 leading-relaxed text-sm md:text-base border-2 shadow-inner">
                    Memuat pesan...
                </div>

                <button type="button" id="copyBtn" onclick="handleCopy()" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 rounded-2xl transition duration-300 flex items-center justify-center gap-2 shadow-lg hover:shadow-blue-500/30 active:scale-[0.98]">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3" />
                    </svg>
                    Salin Pesan WhatsApp
                </button>
            </div>
        </div>
    </div>

    <script>
        const namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        function formatTanggalIndo(dateString) {
            const date = new Date(dateString);
            if (isNaN(date)) return '';
            const hari = namaHari[date.getDay()];
            const options = { day: 'numeric', month: 'long', year: 'numeric' };
            return `${hari}, ${date.toLocaleDateString('id-ID', options)}`;
        }

        function formatMataUang(number) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0
            }).format(number);
        }

        // Fungsi untuk mengatur durasi secara otomatis
        function setDuration(value, unit) {
            const tanggalMulai = document.getElementById('tanggalMulai').value;
            if (!tanggalMulai) {
                alert('Silakan isi tanggal mulai terlebih dahulu!');
                return;
            }

            const startDate = new Date(tanggalMulai);
            let endDate = new Date(startDate);

            switch(unit) {
                case 'hari':
                    endDate.setDate(startDate.getDate() + value - 1); // -1 karena inklusif
                    break;
                case 'bulan':
                    endDate.setMonth(startDate.getMonth() + value);
                    endDate.setDate(startDate.getDate() - 1); // -1 hari untuk inklusif
                    break;
                case 'tahun':
                    endDate.setFullYear(startDate.getFullYear() + value);
                    endDate.setDate(startDate.getDate() - 1);
                    break;
                default:
                    return;
            }

            // Format ke YYYY-MM-DD
            const year = endDate.getFullYear();
            const month = String(endDate.getMonth() + 1).padStart(2, '0');
            const day = String(endDate.getDate()).padStart(2, '0');
            
            document.getElementById('tanggalAkhir').value = `${year}-${month}-${day}`;
            generateMessage();
        }

        function generateMessage() {
            const nominalSelect = document.getElementById('nominal').value;
            const customNominal = document.getElementById('customNominal').value;
            const nomorKamar = document.getElementById('nomorKamar').value;
            const tanggalMulai = document.getElementById('tanggalMulai').value;
            const tanggalAkhir = document.getElementById('tanggalAkhir').value;
            const notes = document.getElementById('notes').value;
            const customNotes = document.getElementById('customNotes').value;

            document.getElementById('customNominalContainer').classList.toggle('hidden', nominalSelect !== 'custom');
            document.getElementById('customNotesContainer').classList.toggle('hidden', notes !== 'custom');

            const currentNominal = nominalSelect === 'custom' ? customNominal : nominalSelect;
            
            if (!currentNominal || !tanggalMulai || !tanggalAkhir) {
                document.getElementById('output').innerHTML = `<span class="text-slate-400 italic">Lengkapi data di atas untuk melihat preview...</span>`;
                return;
            }

            const endDate = new Date(tanggalAkhir);
            if (isNaN(endDate.getTime())) return;

            if (endDate < new Date(tanggalMulai)) {
                document.getElementById('output').innerHTML = `<span class="text-red-500 font-semibold italic">⚠️ Tanggal selesai harus lebih besar dari tanggal mulai</span>`;
                return;
            }

            const nextBillingDate = new Date(endDate);
            nextBillingDate.setDate(nextBillingDate.getDate() + 1);
            const formattedNextBilling = formatTanggalIndo(nextBillingDate);

            const activeNote = notes === 'custom' ? customNotes : (notes !== '-' ? notes : '');
            
            let message = `Terima kasih Kaa\n\n`;
            message += `Bukti pembayaran sebesar *${formatMataUang(currentNominal)}* sudah admin terima, untuk sewa Kamar No. *${nomorKamar}* periode *${formatTanggalIndo(tanggalMulai)} – ${formatTanggalIndo(tanggalAkhir)} (malam).*\n\n`;
            message += `✦ Untuk tagihan selanjutnya dibayarkan pada *${formattedNextBilling}* atau sebelumnya.\n\n`;
            
            if (activeNote) {
                message += `✦ ${activeNote}\n\n`;
            }

            message += `✦ Catatan: Jika ada pertanyaan atau hal lain seputar kos, hubungi admin di nomor ini atau di nomor 083838643003\n\n`;
            message += `✦ Perjanjian & Peraturan Kost:\nhttps://s.id/perjanjiankostanggrek\n\n`;
            message += `Terima kasih Ka.`;

            document.getElementById('output').textContent = message;
        }

        function handleCopy() {
            const outputDiv = document.getElementById('output');
            const text = outputDiv.textContent;
            
            if (text.includes('Lengkapi data') || text.includes('⚠️')) return;

            const el = document.createElement('textarea');
            el.value = text;
            el.setAttribute('readonly', '');
            el.style.position = 'absolute';
            el.style.left = '-9999px';
            document.body.appendChild(el);

            const isiOS = navigator.userAgent.match(/ipad|iphone/i);

            if (isiOS) {
                const range = document.createRange();
                range.selectNodeContents(el);
                const selection = window.getSelection();
                selection.removeAllRanges();
                selection.addRange(range);
                el.setSelectionRange(0, 999999);
            } else {
                el.select();
            }

            try {
                const successful = document.execCommand('copy');
                if (successful) {
                    showNotification();
                } else {
                    navigator.clipboard.writeText(text).then(showNotification);
                }
            } catch (err) {
                try {
                    navigator.clipboard.writeText(text).then(showNotification);
                } catch (e) {
                    const range = document.createRange();
                    range.selectNode(outputDiv);
                    window.getSelection().addRange(range);
                    showNotification();
                }
            }

            document.body.removeChild(el);
        }

        function showNotification() {
            const notification = document.getElementById('notification');
            notification.style.display = 'block';
            setTimeout(() => { notification.style.display = 'none'; }, 3000);
        }

        window.onload = () => {
            const today = new Date();
            document.getElementById('tanggalMulai').valueAsDate = today;
            
            const nextMonth = new Date(today.getFullYear(), today.getMonth() + 1, today.getDate());
            document.getElementById('tanggalAkhir').valueAsDate = nextMonth;
            
            const inputs = document.querySelectorAll('input, select');
            inputs.forEach(input => {
                input.addEventListener('input', generateMessage);
            });

            generateMessage();
        };
    </script>
</body>
</html>