<?php

namespace App\Services;

use App\Models\Income;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TelegramBotHandler
{
    public function __construct(
        protected TelegramService $telegramService
    ) {}

    /**
     * Handle incoming Telegram update payload.
     *
     * @param  array<string, mixed>  $update
     */
    public function handle(array $update): void
    {
        if (! isset($update['message'])) {
            return;
        }

        $message = $update['message'];
        $chatId = $message['chat']['id'] ?? null;
        $text = trim($message['text'] ?? '');

        if ($chatId === null || $text === '') {
            return;
        }

        $user = $this->resolveUser($message, (string) $chatId);

        $this->processMessage($user, (string) $chatId, $text);
    }

    /**
     * Resolve or create the User based on Telegram chat_id.
     *
     * @param  array<string, mixed>  $message
     */
    protected function resolveUser(array $message, string $chatId): User
    {
        $user = User::where('chat_id', $chatId)->first();

        if ($user !== null) {
            return $user;
        }

        $from = $message['from'] ?? [];
        $firstName = $from['first_name'] ?? '';
        $lastName = $from['last_name'] ?? '';
        $username = $from['username'] ?? '';

        $name = trim("{$firstName} {$lastName}");
        if ($name === '') {
            $name = $username !== '' ? $username : "User {$chatId}";
        }

        return User::create([
            'name' => $name,
            'email' => "tg_{$chatId}@telegram.local",
            'password' => bcrypt(Str::random(24)),
            'chat_id' => $chatId,
        ]);
    }

    /**
     * Process message from user and route to appropriate command handler.
     */
    protected function processMessage(User $user, string $chatId, string $text): void
    {
        $command = strtolower(explode(' ', $text)[0]);

        if (str_contains($command, '@')) {
            $command = explode('@', $command)[0];
        }

        switch ($command) {
            case '/start':
                $this->handleStart($user, $chatId);
                return;

            case '/help':
            case '/bantuan':
                $this->handleHelp($chatId);
                return;

            case '/today':
            case '/hariini':
                $this->handleToday($user, $chatId);
                return;

            case '/bulan':
            case '/month':
                $this->handleMonth($user, $chatId);
                return;

            case '/history':
            case '/riwayat':
            case '/list':
                $this->handleHistory($user, $chatId);
                return;

            case '/total':
            case '/rekap':
            case '/summary':
                $this->handleSummary($user, $chatId);
                return;

            case '/hapus':
            case '/delete':
                $this->handleDelete($user, $chatId, $text);
                return;

            case '/in':
            case '/tambah':
            case '/catat':
            case '/income':
                $this->handleIncomeCommand($user, $chatId, $text);
                return;

            default:
                // Try natural text income recording e.g. "50000 Jual pulsa" or "+50k bonus"
                if ($this->tryNaturalIncomeRecording($user, $chatId, $text)) {
                    return;
                }

                $this->handleUnknown($chatId);
                return;
        }
    }

    /**
     * Send welcome message.
     */
    protected function handleStart(User $user, string $chatId): void
    {
        $reply = "👋 *Halo, {$user->name}!*\n\n"
            . "Selamat datang di *Income Note Bot* 💰✨\n"
            . "Bot ini siap membantumu mencatat dan mengelola seluruh pemasukan keuangan dengan cepat, rapi, dan otomatis.\n\n"
            . "🚀 *Cara Cepat Mencatat Pemasukan:*\n"
            . "Ketik langsung nominal dan catatan, contoh:\n"
            . "• `50000 Jual pulsa`\n"
            . "• `150k Freelance logo`\n"
            . "• `1.5jt Gaji bulanan`\n"
            . "• `/in 25000 Bonus`\n\n"
            . "📊 *Perintah Lainnya:*\n"
            . "• /today - Rekap pemasukan hari ini\n"
            . "• /bulan - Rekap pemasukan bulan ini\n"
            . "• /history - 5 riwayat pemasukan terakhir\n"
            . "• /total - Total seluruh pemasukan\n"
            . "• /hapus [ID] - Hapus catatan pemasukan\n"
            . "• /help - Panduan lengkap\n\n"
            . "Yuk mulai catat pemasukan pertamamu sekarang! 💸";

        $this->telegramService->sendMessage($chatId, $reply);
    }

    /**
     * Send help instructions.
     */
    protected function handleHelp(string $chatId): void
    {
        $reply = "📖 *Panduan Penggunaan Bot Catat Pemasukan*\n\n"
            . "💵 *Format Catat Pemasukan:*\n"
            . "1. *Langsung ketik nominal & keterangan:*\n"
            . "   • `50000 Jual barang bekas`\n"
            . "   • `100k Proyek landing page`\n"
            . "   • `2.5jt Pembagian dividen`\n"
            . "   • `+250rb Bonus lembur`\n\n"
            . "2. *Menggunakan Command:*\n"
            . "   • `/in 50000 Jual kopi`\n"
            . "   • `/tambah 100000 Cashback e-wallet`\n\n"
            . "📌 *Satuan nominal didukung:*\n"
            . "   • `k` / `rb` = Ribuan (cth: `50k` = 50.000)\n"
            . "   • `jt` / `m` = Jutaan (cth: `1.5jt` = 1.500.000)\n"
            . "   • Format angka standar dengan titik/koma (cth: `100.000`)\n\n"
            . "📊 *Perintah Laporan & Riwayat:*\n"
            . "   • /today - Pemasukan hari ini\n"
            . "   • /bulan - Pemasukan bulan ini\n"
            . "   • /history - Daftar transaksi terakhir beserta ID\n"
            . "   • /total - Total pemasukan keseluruhan\n"
            . "   • /hapus [ID] - Hapus transaksi berdasarkan ID (cth: `/hapus 5`)";

        $this->telegramService->sendMessage($chatId, $reply);
    }

    /**
     * Handle recording income via slash command (/in, /tambah, etc.).
     */
    protected function handleIncomeCommand(User $user, string $chatId, string $text): void
    {
        $parts = preg_split('/\s+/', $text, 2);
        $payload = $parts[1] ?? '';

        if (trim($payload) === '') {
            $this->telegramService->sendMessage(
                $chatId,
                "⚠️ *Format Kurang Tepat*\n\n"
                . "Gunakan format: `/in [nominal] [keterangan]`\n"
                . "Contoh: `/in 50000 Jual pulsa` atau `/in 100k Desain`"
            );
            return;
        }

        $this->parseAndSaveIncome($user, $chatId, $payload);
    }

    /**
     * Try recording income from natural text without slash command.
     */
    protected function tryNaturalIncomeRecording(User $user, string $chatId, string $text): bool
    {
        $cleaned = ltrim($text, '+ ');

        // Check if message starts with digits or "rp"
        if (! preg_match('/^(?:rp\.?\s*)?(\d+(?:[.,]\d+)?\s*(?:k|rb|jt|m|ribu|juta)?)(?:\s+(.*))?$/i', $cleaned, $matches)) {
            return false;
        }

        $amountRaw = $matches[1] ?? '';
        $note = trim($matches[2] ?? '');

        $amount = $this->parseAmount($amountRaw);
        if ($amount === null || $amount <= 0) {
            return false;
        }

        $this->saveIncomeRecord($user, $chatId, $amount, $note);
        return true;
    }

    /**
     * Parse and save income from raw payload string.
     */
    protected function parseAndSaveIncome(User $user, string $chatId, string $raw): void
    {
        $cleaned = ltrim($raw, '+ ');

        if (! preg_match('/^(?:rp\.?\s*)?(\d+(?:[.,]\d+)?\s*(?:k|rb|jt|m|ribu|juta)?)(?:\s+(.*))?$/i', $cleaned, $matches)) {
            $this->telegramService->sendMessage(
                $chatId,
                "⚠️ *Nominal tidak valid*\n\nContoh yang benar: `50000 Jual pulsa` atau `150k Freelance`"
            );
            return;
        }

        $amountRaw = $matches[1] ?? '';
        $note = trim($matches[2] ?? '');

        $amount = $this->parseAmount($amountRaw);
        if ($amount === null || $amount <= 0) {
            $this->telegramService->sendMessage(
                $chatId,
                "⚠️ *Nominal tidak valid*\nPastikan nominal lebih besar dari 0."
            );
            return;
        }

        $this->saveIncomeRecord($user, $chatId, $amount, $note);
    }

    /**
     * Save income record to database and respond to user.
     */
    protected function saveIncomeRecord(User $user, string $chatId, float $amount, string $note): void
    {
        $income = Income::create([
            'user_id' => $user->id,
            'price' => $amount,
            'transaction_at' => now(),
            'note' => $note !== '' ? $note : null,
        ]);

        $formattedPrice = $this->formatRupiah($amount);
        $dateFormatted = $income->transaction_at->translatedFormat('d M Y, H:i') . ' WIB';
        $displayNote = $income->note ? $income->note : '-';

        $reply = "✅ *Pemasukan Berhasil Dicatat!*\n"
            . "━━━━━━━━━━━━━━━━━━\n"
            . "💰 *Nominal:* `{$formattedPrice}`\n"
            . "📝 *Catatan:* {$displayNote}\n"
            . "📅 *Waktu:* {$dateFormatted}\n"
            . "🆔 *ID Transaksi:* `#{$income->id}`\n"
            . "━━━━━━━━━━━━━━━━━━\n"
            . "💡 _Ketik /today untuk melihat rekap hari ini._";

        $this->telegramService->sendMessage($chatId, $reply);
    }

    /**
     * Handle /today command.
     */
    protected function handleToday(User $user, string $chatId): void
    {
        $incomes = Income::where('user_id', $user->id)
            ->today()
            ->orderBy('transaction_at', 'desc')
            ->get();

        $total = (float) $incomes->sum('price');
        $count = $incomes->count();
        $date = now()->translatedFormat('d F Y');

        if ($count === 0) {
            $reply = "📅 *Rekap Pemasukan Hari Ini ({$date})*\n\n"
                . "Belum ada pemasukan yang dicatat hari ini.\n"
                . "Ketik nominal dan catatan (cth: `50k Jual pulsa`) untuk mencatat!";
            $this->telegramService->sendMessage($chatId, $reply);
            return;
        }

        $reply = "📅 *Rekap Pemasukan Hari Ini*\n"
            . "🗓️ *Tanggal:* {$date}\n"
            . "━━━━━━━━━━━━━━━━━━\n"
            . "💰 *Total:* `{$this->formatRupiah($total)}`\n"
            . "🔢 *Jumlah Transaksi:* {$count} transaksi\n"
            . "━━━━━━━━━━━━━━━━━━\n"
            . "*Rincian Hari Ini:*\n";

        foreach ($incomes as $item) {
            $time = $item->transaction_at ? $item->transaction_at->format('H:i') : '-';
            $note = $item->note ? "- {$item->note}" : '';
            $reply .= "• `{$time}` | `#{$item->id}`: *{$this->formatRupiah($item->price)}* {$note}\n";
        }

        $this->telegramService->sendMessage($chatId, $reply);
    }

    /**
     * Handle /bulan command.
     */
    protected function handleMonth(User $user, string $chatId): void
    {
        $incomes = Income::where('user_id', $user->id)
            ->thisMonth()
            ->get();

        $total = (float) $incomes->sum('price');
        $count = $incomes->count();
        $average = $count > 0 ? $total / $count : 0;
        $monthName = now()->translatedFormat('F Y');

        if ($count === 0) {
            $reply = "📆 *Rekap Pemasukan Bulan Ini ({$monthName})*\n\n"
                . "Belum ada transaksi pemasukan yang tercatat di bulan ini.";
            $this->telegramService->sendMessage($chatId, $reply);
            return;
        }

        $reply = "📆 *Rekap Pemasukan Bulan Ini*\n"
            . "🗓️ *Periode:* {$monthName}\n"
            . "━━━━━━━━━━━━━━━━━━\n"
            . "💰 *Total Pemasukan:* `{$this->formatRupiah($total)}`\n"
            . "🔢 *Total Transaksi:* {$count} kali\n"
            . "📊 *Rata-rata/Transaksi:* `{$this->formatRupiah($average)}`\n"
            . "━━━━━━━━━━━━━━━━━━\n"
            . "💡 _Ketik /history untuk melihat riwayat terbaru._";

        $this->telegramService->sendMessage($chatId, $reply);
    }

    /**
     * Handle /history command.
     */
    protected function handleHistory(User $user, string $chatId): void
    {
        $incomes = Income::where('user_id', $user->id)
            ->orderBy('transaction_at', 'desc')
            ->limit(7)
            ->get();

        if ($incomes->isEmpty()) {
            $this->telegramService->sendMessage($chatId, "Belum ada riwayat pemasukan yang dicatat.");
            return;
        }

        $reply = "📜 *Riwayat 7 Pemasukan Terakhir*\n"
            . "━━━━━━━━━━━━━━━━━━\n";

        foreach ($incomes as $item) {
            $date = $item->transaction_at ? $item->transaction_at->format('d/m H:i') : '-';
            $note = $item->note ? "({$item->note})" : '';
            $reply .= "• `#{$item->id}` [{$date}] *{$this->formatRupiah($item->price)}* {$note}\n";
        }

        $reply .= "━━━━━━━━━━━━━━━━━━\n"
            . "💡 _Jika ingin menghapus transaksi salah, ketik:_ `/hapus [ID]`";

        $this->telegramService->sendMessage($chatId, $reply);
    }

    /**
     * Handle /total or /summary command.
     */
    protected function handleSummary(User $user, string $chatId): void
    {
        $allIncomes = Income::where('user_id', $user->id)->get();
        $totalAll = (float) $allIncomes->sum('price');
        $countAll = $allIncomes->count();

        $todayTotal = (float) Income::where('user_id', $user->id)->today()->sum('price');
        $monthTotal = (float) Income::where('user_id', $user->id)->thisMonth()->sum('price');

        $reply = "📊 *Ringkasan Keuangan (Income Note)*\n"
            . "━━━━━━━━━━━━━━━━━━\n"
            . "☀️ *Hari Ini:* `{$this->formatRupiah($todayTotal)}`\n"
            . "🌙 *Bulan Ini:* `{$this->formatRupiah($monthTotal)}`\n"
            . "🏆 *Total Keseluruhan:* `{$this->formatRupiah($totalAll)}`\n"
            . "🔢 *Total Transaksi:* {$countAll} transaksi\n"
            . "━━━━━━━━━━━━━━━━━━\n"
            . "Semoga rezekimu semakin berkah dan berlimpah! 🤲✨";

        $this->telegramService->sendMessage($chatId, $reply);
    }

    /**
     * Handle /hapus command.
     */
    protected function handleDelete(User $user, string $chatId, string $text): void
    {
        $parts = preg_split('/\s+/', trim($text));
        $id = $parts[1] ?? null;

        if ($id === null || ! is_numeric(str_replace('#', '', $id))) {
            $this->telegramService->sendMessage(
                $chatId,
                "⚠️ *Format Salah*\n\nGunakan: `/hapus [ID]`\nContoh: `/hapus 15`\nCek ID dengan perintah /history"
            );
            return;
        }

        $incomeId = (int) str_replace('#', '', $id);
        $income = Income::where('user_id', $user->id)->where('id', $incomeId)->first();

        if ($income === null) {
            $this->telegramService->sendMessage(
                $chatId,
                "❌ Transaksi `#{$incomeId}` tidak ditemukan atau bukan milikmu."
            );
            return;
        }

        $priceFormatted = $this->formatRupiah($income->price);
        $note = $income->note ? " ({$income->note})" : '';
        $income->delete();

        $reply = "🗑️ *Transaksi Berhasil Dihapus!*\n"
            . "Transaksi `#{$incomeId}` senilai *{$priceFormatted}*{$note} telah dihapus dari catatan.";

        $this->telegramService->sendMessage($chatId, $reply);
    }

    /**
     * Handle unrecognized command or text.
     */
    protected function handleUnknown(string $chatId): void
    {
        $reply = "🤔 *Pesan tidak dikenali.*\n\n"
            . "Untuk mencatat pemasukan, ketik nominal diikuti catatan:\n"
            . "👉 `50000 Jual pulsa`\n"
            . "👉 `100k Desain logo`\n"
            . "👉 `/in 250000 Bonus`\n\n"
            . "Ketik /help untuk panduan lengkap.";

        $this->telegramService->sendMessage($chatId, $reply);
    }

    /**
     * Parse raw string amount into float.
     * Supports: 50000, 50.000, 50k, 50rb, 1.5jt, 2,5jt, 2jt, etc.
     */
    public function parseAmount(string $raw): ?float
    {
        $str = strtolower(trim($raw));
        $str = str_replace(['rp', 'rp.', ' '], '', $str);

        $multiplier = 1.0;

        if (str_ends_with($str, 'k') || str_ends_with($str, 'rb') || str_ends_with($str, 'ribu')) {
            $multiplier = 1000.0;
            $str = preg_replace('/(k|rb|ribu)$/', '', $str) ?? '';
        } elseif (str_ends_with($str, 'jt') || str_ends_with($str, 'm') || str_ends_with($str, 'juta')) {
            $multiplier = 1000000.0;
            $str = preg_replace('/(jt|m|juta)$/', '', $str) ?? '';
        }

        // Handle commas and dots:
        // Case 1: "1,5" -> "1.5"
        // Case 2: "100.000" (thousands separator with no decimal) -> "100000"
        if (str_contains($str, ',') && ! str_contains($str, '.')) {
            $parts = explode(',', $str);
            if (count($parts) === 2 && strlen($parts[1]) <= 2) {
                // Decimal comma e.g. "1,5"
                $str = $parts[0] . '.' . $parts[1];
            } else {
                // Thousand separator e.g. "100,000"
                $str = str_replace(',', '', $str);
            }
        } elseif (str_contains($str, '.')) {
            $parts = explode('.', $str);
            if (count($parts) === 2 && strlen($parts[1]) <= 2) {
                // Decimal dot e.g. "1.5"
                // keep as is
            } else {
                // Thousand separator e.g. "100.000"
                $str = str_replace('.', '', $str);
            }
        }

        if (! is_numeric($str)) {
            return null;
        }

        return (float) $str * $multiplier;
    }

    /**
     * Format number into Indonesian Rupiah format.
     */
    public function formatRupiah(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
