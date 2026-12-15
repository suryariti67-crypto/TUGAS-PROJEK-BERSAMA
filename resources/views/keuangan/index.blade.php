<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Catatan Keuangan Pribadi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .chat-box {
            max-height: 380px;
            overflow-y: auto;
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 0.5rem;
            padding: 1rem;
        }
        .chat-bubble-user {
            background-color: #0d6efd;
            color: #ffffff;
            border-radius: 0.75rem 0.75rem 0.15rem 0.75rem;
            padding: 0.65rem 0.95rem;
            max-width: 82%;
            white-space: pre-line;
        }
        .chat-bubble-model {
            background-color: #ffffff;
            color: #212529;
            border: 1px solid #dee2e6;
            border-radius: 0.75rem 0.75rem 0.75rem 0.15rem;
            padding: 0.65rem 0.95rem;
            max-width: 82%;
            white-space: pre-line;
        }
    </style>
</head>

<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-semibold d-flex align-items-center gap-2" href="{{ route('keuangan.index') }}">
                <span>Catatan Keuangan</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse justify-content-end" id="mainNavbar">
                <div class="d-flex align-items-center gap-3 mt-2 mt-lg-0">
                    <span class="text-light small">
                        Login sebagai:
                        <strong>{{ auth()->user()->name ?? auth()->user()->email ?? 'Pengguna' }}</strong>
                    </span>

                    <form action="{{ route('logout') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-light btn-sm">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">Catatan Keuangan Pribadi</h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                + Tambah Transaksi
            </button>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Total Pemasukan</div>
                        <div class="h4 text-success mt-1 mb-0">
                            Rp {{ number_format($totalPemasukan, 0, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Total Pengeluaran</div>
                        <div class="h4 text-danger mt-1 mb-0">
                            Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Saldo Saat Ini</div>
                        <div class="h4 text-primary mt-1 mb-0">
                            Rp {{ number_format($saldo, 0, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Asisten Keuangan Gemini (Analisis + Chat Berbalas) -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h5 class="card-title mb-1">Asisten Keuangan Gemini</h5>
                        <p class="text-muted small mb-0">
                            Minta analisis pemasukan, pengeluaran, kategori terbesar, dan saran belanja, atau tanya jawab berbalas soal transaksimu.
                        </p>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="button" id="btnAnalisisCepat" class="btn btn-primary btn-sm">
                            Analisis Lengkap
                        </button>
                        <button type="button" id="btnResetChat" class="btn btn-outline-secondary btn-sm">
                            Bersihkan Chat
                        </button>
                    </div>
                </div>

                <div id="chatBox" class="chat-box mb-3">
                    <div class="d-flex justify-content-start mb-2" id="chatEmptyState">
                        <div class="chat-bubble-model small text-muted">
                            Halo! Klik <strong>Analisis Lengkap</strong> untuk melihat ringkasan &amp; saran keuanganmu, atau langsung ketik pertanyaan di bawah.
                        </div>
                    </div>
                </div>

                <div id="chatError" class="alert alert-danger py-2 small d-none mb-3"></div>

                <form id="formChatGemini" class="d-flex gap-2">
                    <input type="text" id="chatInput" class="form-control"
                        placeholder="Contoh: Buatkan analisis keuanganku atau kategori mana yang paling boros?"
                        maxlength="2000" required>
                    <button type="submit" id="btnKirimChat" class="btn btn-success px-4">
                        Kirim
                    </button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Kategori</th>
                                <th>Keterangan</th>
                                <th class="text-end">Nominal</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($transaksis as $item)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') }}</td>
                                    <td>
                                        @if($item->jenis === 'pemasukan')
                                            <span class="badge bg-success">Pemasukan</span>
                                        @else
                                            <span class="badge bg-danger">Pengeluaran</span>
                                        @endif
                                    </td>
                                    <td>{{ $item->kategori }}</td>
                                    <td>{{ $item->keterangan ?? '-' }}</td>
                                    <td class="text-end fw-semibold">
                                        Rp {{ number_format($item->nominal, 0, ',', '.') }}
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-warning btn-edit" data-bs-toggle="modal"
                                            data-bs-target="#modalEdit" data-id="{{ $item->id }}"
                                            data-tanggal="{{ $item->tanggal }}" data-jenis="{{ $item->jenis }}"
                                            data-kategori="{{ $item->kategori }}" data-nominal="{{ $item->nominal }}"
                                            data-keterangan="{{ $item->keterangan }}">
                                            Edit
                                        </button>
                                        <form action="{{ route('transaksi.destroy', $item->id) }}" method="POST"
                                            class="d-inline"
                                            onsubmit="return confirm('Yakin ingin menghapus transaksi ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Belum ada data transaksi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah -->
    <div class="modal fade" id="modalTambah" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('transaksi.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Transaksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jenis</label>
                        <select name="jenis" class="form-select" required>
                            <option value="pemasukan">Pemasukan</option>
                            <option value="pengeluaran">Pengeluaran</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <input type="text" name="kategori" class="form-control" placeholder="Contoh: Makan & Minum"
                            required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nominal (Rp)</label>
                        <input type="number" step="0.01" name="nominal" class="form-control" placeholder="Contoh: 25000"
                            required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="2" placeholder="Opsional"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit -->
    <div class="modal fade" id="modalEdit" tabindex="-1">
        <div class="modal-dialog">
            <form id="formEdit" method="POST" class="modal-content">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">Edit Transaksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Tanggal</label>
                        <input type="date" id="editTanggal" name="tanggal" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jenis</label>
                        <select id="editJenis" name="jenis" class="form-select" required>
                            <option value="pemasukan">Pemasukan</option>
                            <option value="pengeluaran">Pengeluaran</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <input type="text" id="editKategori" name="kategori" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nominal (Rp)</label>
                        <input type="number" step="0.01" id="editNominal" name="nominal" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <textarea id="editKeterangan" name="keterangan" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">Update</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelectorAll('.btn-edit').forEach(button => {
            button.addEventListener('click', function () {
                const id = this.dataset.id;
                document.getElementById('formEdit').action = `/transaksi/${id}`;
                document.getElementById('editTanggal').value = this.dataset.tanggal;
                document.getElementById('editJenis').value = this.dataset.jenis;
                document.getElementById('editKategori').value = this.dataset.kategori;
                document.getElementById('editNominal').value = this.dataset.nominal;
                document.getElementById('editKeterangan').value = this.dataset.keterangan || '';
            });
        });

        const formChat = document.getElementById('formChatGemini');
        const chatInput = document.getElementById('chatInput');
        const chatBox = document.getElementById('chatBox');
        const chatError = document.getElementById('chatError');
        const btnKirimChat = document.getElementById('btnKirimChat');
        const btnAnalisisCepat = document.getElementById('btnAnalisisCepat');
        const btnResetChat = document.getElementById('btnResetChat');
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        let chatHistory = [];

        function hideEmptyState() {
            const emptyState = document.getElementById('chatEmptyState');
            if (emptyState) {
                emptyState.remove();
            }
        }

        function appendBubble(role, text, isLoading = false) {
            hideEmptyState();

            const wrapper = document.createElement('div');
            wrapper.className = role === 'user'
                ? 'd-flex justify-content-end mb-2'
                : 'd-flex justify-content-start mb-2';

            if (isLoading) {
                wrapper.id = 'chatLoadingBubble';
            }

            const bubble = document.createElement('div');
            bubble.className = role === 'user' ? 'chat-bubble-user' : 'chat-bubble-model';
            bubble.textContent = text;

            wrapper.appendChild(bubble);
            chatBox.appendChild(wrapper);
            chatBox.scrollTop = chatBox.scrollHeight;
        }

        function removeLoadingBubble() {
            const loadingEl = document.getElementById('chatLoadingBubble');
            if (loadingEl) {
                loadingEl.remove();
            }
        }

        function showChatError(message) {
            chatError.textContent = message;
            chatError.classList.remove('d-none');
        }

        function clearChatError() {
            chatError.textContent = '';
            chatError.classList.add('d-none');
        }

        async function kirimPesanChat(displayText, promptForGemini = null) {
            clearChatError();

            const messageToSend = promptForGemini || displayText;
            if (!messageToSend.trim()) {
                return;
            }

            appendBubble('user', displayText);
            chatInput.value = '';
            chatInput.disabled = true;
            btnKirimChat.disabled = true;
            btnAnalisisCepat.disabled = true;
            appendBubble('model', 'Gemini sedang memproses...', true);

            try {
                const response = await fetch("{{ route('transaksi.chat-gemini') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        message: messageToSend,
                        history: chatHistory,
                    }),
                });

                const data = await response.json();
                removeLoadingBubble();

                if (!response.ok || data.error) {
                    showChatError(data.error || 'Gagal mendapatkan balasan dari Gemini.');
                } else {
                    const reply = data.reply || 'Tidak ada balasan.';
                    appendBubble('model', reply);

                    chatHistory.push({ role: 'user', text: messageToSend });
                    chatHistory.push({ role: 'model', text: reply });
                    if (chatHistory.length > 16) {
                        chatHistory = chatHistory.slice(-16);
                    }
                }
            } catch (error) {
                removeLoadingBubble();
                showChatError('Terjadi kesalahan jaringan saat mengirim pesan.');
            } finally {
                chatInput.disabled = false;
                btnKirimChat.disabled = false;
                btnAnalisisCepat.disabled = false;
                chatInput.focus();
            }
        }

        formChat.addEventListener('submit', async function (e) {
            e.preventDefault();
            const text = chatInput.value.trim();
            if (!text) {
                return;
            }
            await kirimPesanChat(text);
        });

        btnAnalisisCepat.addEventListener('click', async function () {
            const promptAnalisis = 'Berikan analisis lengkap keuanganku berdasarkan data transaksi: '
                + '1) Ringkasan total pemasukan, pengeluaran, dan saldo bersih, '
                + '2) Kategori atau pos pengeluaran terbesar, '
                + '3) Evaluasi pola belanja dan 2-3 saran belanja praktis yang realistis.';

            await kirimPesanChat('Minta analisis lengkap keuanganku', promptAnalisis);
        });

        btnResetChat.addEventListener('click', function () {
            chatHistory = [];
            clearChatError();
            chatBox.innerHTML = `
                <div class="d-flex justify-content-start mb-2" id="chatEmptyState">
                    <div class="chat-bubble-model small text-muted">
                        Halo! Klik <strong>Analisis Lengkap</strong> untuk melihat ringkasan &amp; saran keuanganmu, atau langsung ketik pertanyaan di bawah.
                    </div>
                </div>
            `;
        });
    </script>
</body>

</html>