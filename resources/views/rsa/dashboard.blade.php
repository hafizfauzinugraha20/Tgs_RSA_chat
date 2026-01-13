<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - RSA Messenger</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">

    <!-- NAVBAR -->
    <nav class="bg-gray-900 text-white shadow-md">
        <div class="container mx-auto px-6 py-4 flex justify-between items-center">
            <a href="{{ route('dashboard') }}" class="text-xl font-bold flex items-center gap-2">
                <span>🔐</span> RSA Messenger
            </a>
            <div class="flex items-center gap-6">
                <span class="text-gray-300 hidden md:block">Halo, <span class="font-semibold text-white">{{ Auth::user()->name }}</span></span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button class="text-red-400 hover:text-red-300 font-medium transition duration-200">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <!-- CONTENT -->
    <div class="container mx-auto px-4 py-8">
        
        <!-- ALERT NOTIFIKASI -->
        @if(session('success'))
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm" role="alert">
                <p class="font-bold">Sukses!</p>
                <p>{{ session('success') }}</p>
            </div>
        @endif
        @if(session('error'))
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm" role="alert">
                <p class="font-bold">Error!</p>
                <p>{{ session('error') }}</p>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            
            <!-- PANEL 1: STATUS KUNCI (Full Width) -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow-md overflow-hidden">
                <div class="bg-blue-600 px-6 py-4 border-b border-blue-600">
                    <h3 class="text-white font-semibold flex items-center gap-2">
                        🔑 Manajemen Kunci RSA <span class="text-blue-200 text-xs font-normal">(Wajib Generate Sebelum Chat)</span>
                    </h3>
                </div>
                <div class="p-6">
                    @if(Auth::user()->public_key)
                        <div class="bg-green-50 text-green-800 p-3 rounded-lg mb-4 flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            <span class="font-medium">Status: Anda sudah memiliki pasangan kunci (Key Pair).</span>
                        </div>
                        <div class="mb-4">
                            <label class="block text-gray-700 text-sm font-bold mb-2">Public Key Anda (Dapat dilihat user lain):</label>
                            <textarea class="w-full bg-gray-50 border border-gray-200 rounded p-2 text-xs font-mono text-gray-600 h-20 outline-none resize-none" readonly>{{ Auth::user()->public_key }}</textarea>
                        </div>
                    @else
                        <div class="bg-yellow-50 text-yellow-800 p-3 rounded-lg mb-4 flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            <span class="font-medium">Peringatan: Anda belum memiliki kunci. Anda tidak bisa menerima pesan terenkripsi.</span>
                        </div>
                    @endif
                    
                    <form action="{{ route('rsa.generate') }}" method="POST">
                        @csrf
                        <button class="bg-gray-800 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded-lg shadow transition duration-200 flex items-center gap-2">
                            <span>⚙️</span> Generate RSA Key Pair Baru
                        </button>
                    </form>
                </div>
            </div>

            <!-- PANEL 2: KIRIM PESAN -->
            <div class="bg-white rounded-xl shadow-md overflow-hidden h-full">
                <div class="bg-green-600 px-6 py-4 border-b border-green-600">
                    <h3 class="text-white font-semibold">📤 Kirim Pesan Rahasia</h3>
                </div>
                <div class="p-6">
                    <form action="{{ route('rsa.send') }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2">Kirim Ke:</label>
                            <select name="receiver_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none">
                                @foreach($users as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2">Pesan (Plaintext):</label>
                            <textarea name="message" class="w-full border border-gray-300 rounded-lg px-3 py-2 h-32 focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none resize-none" placeholder="Tulis pesan rahasia..."></textarea>
                            <p class="text-xs text-gray-500 mt-1">Pesan ini akan dienkripsi dengan Public Key penerima sebelum disimpan.</p>
                        </div>
                        <button class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg shadow transition duration-200">
                            🔒 Enkripsi & Kirim
                        </button>
                    </form>
                </div>
            </div>

            <!-- PANEL 3: KOTAK MASUK -->
            <div class="bg-white rounded-xl shadow-md overflow-hidden h-full">
                <div class="bg-indigo-600 px-6 py-4 border-b border-indigo-600">
                    <h3 class="text-white font-semibold">📥 Kotak Masuk (Ciphertext)</h3>
                </div>
                <div class="p-6">
                    
                    <!-- HASIL DEKRIPSI (Hanya muncul sesaat setelah dekripsi) -->
                    @if(session('decrypted_message'))
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">
                            <h4 class="text-yellow-800 font-bold text-sm uppercase mb-1">🔓 Hasil Dekripsi:</h4>
                            <p class="text-gray-800 text-lg">{{ session('decrypted_message') }}</p>
                        </div>
                    @endif

                    <div class="space-y-4 max-h-[500px] overflow-y-auto pr-2">
                        @forelse($inbox as $msg)
                        <div class="border border-gray-200 rounded-lg p-4 hover:shadow-sm transition">
                            <div class="flex justify-between items-start mb-2">
                                <h6 class="font-bold text-gray-800">{{ $msg->sender->name }}</h6>
                                <small class="text-gray-500 text-xs">{{ $msg->created_at->diffForHumans() }}</small>
                            </div>
                            
                            <!-- Menampilkan Ciphertext agar dosen melihat proses enkripsi -->
                            <div class="bg-gray-100 rounded p-2 mb-3">
                                <code class="text-pink-600 text-xs break-all block font-mono">
                                    🔒 {{ substr($msg->encrypted_content, 0, 80) }}...
                                </code>
                            </div>
                            
                            <form action="{{ route('rsa.decrypt', $msg->id) }}" method="POST">
                                @csrf
                                <button class="w-full border border-red-500 text-red-500 hover:bg-red-50 text-sm font-semibold py-1 px-3 rounded transition duration-200">
                                    Gunakan Private Key untuk Baca
                                </button>
                            </form>
                        </div>
                        @empty
                            <div class="text-center py-8 text-gray-400">
                                <p>Belum ada pesan masuk.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

        </div>
    </div>

</body>
</html>