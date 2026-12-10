<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\BookingEvent;
use App\Models\User;
use App\Support\DateRange;
use App\Support\Format;
use App\Support\Guide;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Chatbot "Tanya Trisna": menjawab pertanyaan pemakaian aplikasi.
 * Memakai Google Gemini bila GEMINI_API_KEY diisi; bila tidak (atau gagal), mencari di panduan.
 */
class TrisnaService
{
    public function __construct(private readonly DashboardService $dashboard) {}

    public function enabled(): bool
    {
        return (string) config('services.gemini.key') !== '';
    }

    /**
     * @param  list<array{role: string, text: string}>  $history  percakapan sebelumnya (user/model)
     * @return array{answer: string, source: string, links: list<array{title: string, url: string}>}
     */
    public function ask(User $user, string $message, array $history = []): array
    {
        $links = $this->links($message);

        if (! $this->enabled()) {
            return $this->fromGuide($message, $links, null);
        }

        try {
            $response = Http::withHeaders(['x-goog-api-key' => config('services.gemini.key')])
                ->acceptJson()
                ->timeout(config('services.gemini.timeout', 25))
                ->post($this->endpoint(), [
                    'system_instruction' => ['parts' => [['text' => $this->systemPrompt($user)]]],
                    'contents' => $this->contents($history, $message),
                    'generationConfig' => $this->generationConfig(),
                ]);
        } catch (ConnectionException) {
            return $this->fromGuide($message, $links, 'Trisna sedang tidak bisa terhubung ke Gemini.');
        }

        if ($response->status() === 429) {
            return $this->fromGuide($message, $links, 'Kuota gratis Gemini sedang habis, coba lagi beberapa menit lagi.');
        }
        if ($response->failed()) {
            // Isi pertanyaan tidak dicatat ke log; cukup status untuk diagnosa.
            Log::warning('Tanya Trisna: Gemini gagal', ['status' => $response->status(), 'error' => $response->json('error.status')]);

            return $this->fromGuide($message, $links, 'Trisna sedang gangguan.');
        }

        $text = collect($response->json('candidates.0.content.parts', []))->pluck('text')->filter()->join("\n");
        if (trim($text) === '') {
            return $this->fromGuide($message, $links, 'Trisna belum bisa menjawab pertanyaan itu.');
        }

        return ['answer' => trim($text), 'source' => 'gemini', 'links' => $links];
    }

    /**
     * Model 2.5 Flash memakai "thinking" yang ikut memakan jatah token output; tanpa dimatikan,
     * jawaban bisa terpotong/kosong. Untuk tanya-jawab panduan, thinking tidak diperlukan.
     */
    private function generationConfig(): array
    {
        $config = ['temperature' => 0.3, 'maxOutputTokens' => 2048];
        if (str_contains(strtolower((string) config('services.gemini.model')), '2.5-flash')) {
            $config['thinkingConfig'] = ['thinkingBudget' => 0];
        }

        return $config;
    }

    private function endpoint(): string
    {
        $model = preg_replace('/[^a-z0-9.\-]/i', '', (string) config('services.gemini.model', 'gemini-2.5-flash'));

        return "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
    }

    private function contents(array $history, string $message): array
    {
        $contents = [];
        foreach (array_slice($history, -8) as $turn) {
            $contents[] = ['role' => $turn['role'] === 'model' ? 'model' : 'user', 'parts' => [['text' => Str::limit($turn['text'], 2000)]]];
        }
        $contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

        return $contents;
    }

    public function systemPrompt(User $user): string
    {
        $today = CarbonImmutable::today();
        $prompt = <<<TXT
        Kamu adalah Trisna, asisten ramah di aplikasi "Forecast Sales Grand Artos" milik Grand Artos Hotel.
        Tugasmu membantu tim sales memakai aplikasi ini: input forecast/booking, meeting room, revenue VHP,
        budget, laporan, master data, dan pengguna.

        Aturan:
        - Jawab dalam Bahasa Indonesia yang singkat, jelas, dan sopan. Pakai langkah bernomor untuk cara melakukan sesuatu.
        - Dasarkan jawaban pada PANDUAN di bawah. Sebut nama menu persis seperti di panduan (huruf tebal).
        - Jangan mengarang fitur, angka, atau data. Bila tidak ada di panduan/data, katakan terus terang dan sarankan menghubungi Admin.
        - Sesuaikan dengan role pengguna. Bila sebuah fitur tidak tersedia untuk rolenya, jelaskan siapa yang bisa.
        - Kamu tidak bisa mengubah data di aplikasi; arahkan pengguna ke menu yang tepat.
        - Tolak dengan sopan pertanyaan di luar urusan aplikasi dan pekerjaan sales hotel.
        - Jangan pernah meminta atau menampilkan PIN.

        Pengguna: {$user->name}, role {$user->role->label()}. Hari ini: {$today->translatedFormat('l, j F Y')}.

        === PANDUAN ===
        TXT;
        $prompt .= "\n".Guide::markdown();

        if (config('services.gemini.include_data')) {
            $prompt .= "\n\n=== DATA TERKINI (hanya untuk menjawab pertanyaan, jangan dibacakan semua) ===\n".$this->dataContext($today);
        }

        return $prompt;
    }

    /** Ringkasan angka bulan ini & jadwal meeting room 14 hari ke depan. */
    public function dataContext(CarbonImmutable $today): string
    {
        $m = $this->dashboard->month($today->year, $today->month);
        $lines = ["Ringkasan {$today->translatedFormat('F Y')}:"];
        foreach ($m['kpis'] as $kpi) {
            $lines[] = '- '.$kpi['label'].': '.Format::rupiah($kpi['value'])
                .($kpi['budget'] ? ' dari budget '.Format::rupiah($kpi['budget']).' ('.Format::percent($kpi['ratio']).')' : '');
        }

        $events = BookingEvent::query()
            ->with(['booking:id,company_name,status', 'meetingRooms:id,name'])
            ->where(fn ($q) => DateRange::within($q, 'event_date', $today, $today->addDays(13)))
            ->whereHas('booking', fn ($q) => $q->where('status', '!=', BookingStatus::Cancel->value))
            ->orderBy('event_date')->orderBy('start_time')
            ->limit(80)
            ->get();

        $lines[] = "\nJadwal meeting room {$today->format('d/m')} s/d {$today->addDays(13)->format('d/m/Y')} (selain yang tercantum = kosong):";
        foreach ($events as $e) {
            $lines[] = sprintf('- %s %s | %s | %s (%s)',
                $e->event_date->translatedFormat('D d/m'), $e->timeRange(),
                $e->meetingRooms->pluck('name')->join(' + '), $e->booking->company_name, $e->booking->status->label());
        }
        if ($events->isEmpty()) {
            $lines[] = '- (belum ada acara)';
        }

        return implode("\n", $lines);
    }

    private function fromGuide(string $message, array $links, ?string $notice): array
    {
        $found = Guide::search($message);
        if (! $found) {
            $answer = 'Maaf, saya belum menemukan jawabannya di panduan. Coba tanyakan dengan kata lain, buka menu **Panduan**, atau hubungi Admin.';
        } else {
            $answer = collect($found)->map(fn ($s) => "**{$s['title']}**\n\n".$s['body'])->join("\n\n---\n\n");
        }
        if ($notice) {
            $answer = "_{$notice} Berikut bagian panduan yang paling sesuai:_\n\n".$answer;
        }

        return ['answer' => $answer, 'source' => 'panduan', 'links' => $links];
    }

    /** Tautan ke bagian panduan yang relevan. */
    private function links(string $message): array
    {
        return array_map(fn ($s) => ['title' => $s['title'], 'url' => route('guide').'#'.$s['id']], Guide::search($message, 2));
    }
}
