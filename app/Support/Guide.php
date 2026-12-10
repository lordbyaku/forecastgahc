<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Panduan pengguna dari resources/docs/panduan.md.
 * Satu sumber untuk halaman /panduan dan untuk konteks chatbot Tanya Trisna.
 */
class Guide
{
    public static function path(): string
    {
        return resource_path('docs/panduan.md');
    }

    public static function markdown(): string
    {
        return (string) file_get_contents(self::path());
    }

    /**
     * Bagian-bagian panduan per judul "## ".
     *
     * @return list<array{id: string, title: string, body: string}>
     */
    public static function sections(): array
    {
        $sections = [];
        foreach (preg_split('/^## /m', self::markdown()) as $i => $chunk) {
            if ($i === 0) {
                continue; // judul utama & pengantar
            }
            [$title, $body] = array_pad(explode("\n", $chunk, 2), 2, '');
            $sections[] = ['id' => Str::slug(trim($title)), 'title' => trim($title), 'body' => trim($body)];
        }

        return $sections;
    }

    /** HTML panduan dengan id di setiap judul bagian (untuk daftar isi). */
    public static function html(): string
    {
        $html = Str::markdown(self::markdown(), ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        return preg_replace_callback('/<h2>(.*?)<\/h2>/', fn ($m) => sprintf(
            '<h2 id="%s">%s</h2>', Str::slug(html_entity_decode(strip_tags($m[1]))), $m[1]
        ), $html);
    }

    /**
     * Pencarian sederhana tanpa AI: bagian dengan kata kunci paling banyak cocok.
     * Dipakai bila Gemini belum diaktifkan atau sedang gagal.
     *
     * @return list<array{id: string, title: string, body: string}>
     */
    public static function search(string $question, int $limit = 2): array
    {
        $stop = ['yang', 'dan', 'di', 'ke', 'dari', 'untuk', 'cara', 'bagaimana', 'apa', 'apakah', 'saya', 'bisa', 'ini', 'itu', 'dengan', 'atau', 'kalau', 'jika', 'mau', 'gimana', 'tidak', 'ada', 'the'];
        $words = array_values(array_filter(
            preg_split('/[^\pL\pN]+/u', Str::lower($question)),
            fn ($w) => mb_strlen($w) >= 3 && ! in_array($w, $stop, true)
        ));
        if (! $words) {
            return [];
        }

        $scored = [];
        foreach (self::sections() as $section) {
            $title = Str::lower($section['title']);
            $body = Str::lower($section['body']);
            $score = 0;
            foreach ($words as $w) {
                $score += substr_count($title, $w) * 5 + min(substr_count($body, $w), 5);
            }
            if ($score > 0) {
                $scored[] = [$score, $section];
            }
        }
        usort($scored, fn ($a, $b) => $b[0] <=> $a[0]);

        return array_map(fn ($s) => $s[1], array_slice($scored, 0, $limit));
    }
}
