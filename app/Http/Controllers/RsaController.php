<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Message;
use Illuminate\Support\Facades\Auth;

class RsaController extends Controller
{
    // 1. FITUR GENERATE KEY PAIR
    // Fungsi ini membuat kunci Publik & Privat bagi user yang sedang login
    public function generateKeys()
    {
        $config = [
            "digest_alg" => "sha256",
            "private_key_bits" => 2048, // Standar keamanan RSA saat ini
            "private_key_type" => OPENSSL_KEYTYPE_RSA,
        ];

        // --- PERBAIKAN ERROR WINDOWS/XAMPP ---
        // Cek apakah sistem mengetahui lokasi openssl.cnf
        // Jika tidak, kita arahkan ke lokasi standar XAMPP
        if (!getenv('OPENSSL_CONF')) {
            $xamppPath = 'C:/xampp/php/extras/ssl/openssl.cnf';
            if (file_exists($xamppPath)) {
                $config['config'] = $xamppPath;
            }
        }

        // Generate Key Pair
        $res = openssl_pkey_new($config);

        // Cek jika gagal generate (Biasanya karena config path masih salah)
        if (!$res) {
            $error = "";
            while ($msg = openssl_error_string()) {
                $error .= $msg . " ";
            }
            return redirect()->back()->with('error', 'Gagal membuat kunci RSA. OpenSSL Error: ' . $error . '. Pastikan path openssl.cnf benar.');
        }

        // Ekstrak Private Key
        openssl_pkey_export($res, $privateKey, null, $config);

        // Ekstrak Public Key
        $keyDetails = openssl_pkey_get_details($res);
        $publicKey = $keyDetails['key'];

        // Simpan ke Database User yang sedang login
        $user = Auth::user();
        $user->public_key = $publicKey;
        $user->private_key = $privateKey;
        $user->save();

        return redirect()->back()->with('success', 'Kunci RSA berhasil dibuat!');
    }

    // 2. HALAMAN INBOX & KIRIM PESAN
    public function index()
    {
        $users = User::where('id', '!=', Auth::id())->get();
        
        // Ambil pesan dimana user login adalah penerimanya
        $inbox = Message::where('receiver_id', Auth::id())
                        ->with('sender')
                        ->latest()
                        ->get();

        return view('rsa.dashboard', compact('users', 'inbox'));
    }

    // 3. PROSES ENKRIPSI (Kirim Pesan)
    // Logika: Pesan Asli + Public Key Penerima = Ciphertext
    public function sendMessage(Request $request)
    {
        $request->validate([
            'receiver_id' => 'required',
            'message' => 'required'
        ]);

        $receiver = User::findOrFail($request->receiver_id);

        if (!$receiver->public_key) {
            return back()->with('error', 'Penerima belum memiliki kunci RSA (Public Key).');
        }

        // --- PROSES ENKRIPSI RSA ---
        // openssl_public_encrypt(Plaintext, Output, Public Key Penerima)
        // Jika pesan terlalu panjang, RSA murni akan gagal. 
        // Note: Untuk tugas kuliah, asumsikan pesan pendek (< 200 karakter).
        
        $encrypted = '';
        if (!openssl_public_encrypt($request->message, $encrypted, $receiver->public_key)) {
            return back()->with('error', 'Gagal mengenkripsi pesan.');
        }

        // Hasil enkripsi adalah data biner, kita encode ke Base64 agar aman disimpan di Database
        $encryptedBase64 = base64_encode($encrypted);

        Message::create([
            'sender_id' => Auth::id(),
            'receiver_id' => $receiver->id,
            'encrypted_content' => $encryptedBase64
        ]);

        return back()->with('success', 'Pesan terenkripsi berhasil dikirim!');
    }

    // 4. PROSES DEKRIPSI
    // Logika: Ciphertext + Private Key Saya = Pesan Asli
    public function decryptMessage($id)
    {
        $message = Message::where('id', $id)->where('receiver_id', Auth::id())->firstOrFail();
        $user = Auth::user();

        if (!$user->private_key) {
            return back()->with('error', 'Anda tidak memiliki Private Key untuk mendekripsi ini.');
        }

        // Decode dari Base64 kembali ke Biner
        $encryptedBinary = base64_decode($message->encrypted_content);

        $decrypted = '';
        // openssl_private_decrypt(Ciphertext, Output, Private Key Saya)
        if (openssl_private_decrypt($encryptedBinary, $decrypted, $user->private_key)) {
            return back()->with('decrypted_message', $decrypted)->with('msg_id', $id);
        } else {
            return back()->with('error', 'Gagal mendekripsi. Kunci mungkin tidak cocok.');
        }
    }
}