<?php

namespace App\Support;

use App\Models\Setting;

final class Seo
{
    public const SITE_NAME = 'HIPMI PT PalComTech';

    public const DEFAULT_IMAGE = 'images/og-hipmi.png';

    /**
     * Metadata halaman publik per nama route.
     * Judul dan deskripsi dibuat unik agar tidak duplikat di mesin pencari.
     */
    private static function definitions(): array
    {
        return [
            'home' => [
                'label'       => 'Beranda',
                'title'       => 'HIPMI PT PalComTech — Hub Wirausaha Muda ITB PalComTech',
                'description' => 'HIPMI PT PalComTech adalah wadah kolaboratif mahasiswa ITB PalComTech untuk mengembangkan wirausaha muda berdaya saing digital melalui mentoring, program kerja, dan katalog UMKM.',
            ],
            'about' => [
                'label'       => 'Tentang',
                'title'       => 'Tentang HIPMI PT PalComTech — Organisasi Kewirausahaan Mahasiswa',
                'description' => 'Kenali visi, misi, dan nilai HIPMI PT PalComTech dalam membina mahasiswa ITB PalComTech menjadi pengusaha muda yang berani memulai usaha.',
            ],
            'divisions' => [
                'label'       => 'Bidang',
                'title'       => 'Bidang & Divisi — HIPMI PT PalComTech',
                'description' => 'Jelajahi divisi dan bidang HIPMI PT PalComTech: fokus kerja, keterampilan yang dipelajari, program unggulan, dan ketua divisi.',
            ],
            'team' => [
                'label'       => 'Struktur',
                'title'       => 'Struktur Pengurus — HIPMI PT PalComTech',
                'description' => 'Struktur pengurus HIPMI PT PalComTech, mulai dari dewan pengurus harian hingga pengurus setiap divisi.',
            ],
            'programs' => [
                'label'       => 'Program Kerja',
                'title'       => 'Program Kerja — HIPMI PT PalComTech',
                'description' => 'Daftar program kerja HIPMI PT PalComTech: agenda berjalan, mendatang, dan selesai lengkap dengan informasi pendaftaran.',
            ],
            'information' => [
                'label'       => 'Informasi',
                'title'       => 'Informasi & Open Recruitment — HIPMI PT PalComTech',
                'description' => 'Informasi terbaru HIPMI PT PalComTech: open recruitment, agenda kegiatan, dan pengumuman penting untuk mahasiswa.',
            ],
            'gallery' => [
                'label'       => 'Galeri',
                'title'       => 'Galeri Kegiatan — HIPMI PT PalComTech',
                'description' => 'Galeri dokumentasi kegiatan HIPMI PT PalComTech: bootcamp, pelantikan, kunjungan industri, dan bazar mahasiswa.',
            ],
            'businesses' => [
                'label'       => 'Bisnis & UMKM',
                'title'       => 'Bisnis & UMKM Anggota — HIPMI PT PalComTech',
                'description' => 'Katalog bisnis dan UMKM anggota HIPMI PT PalComTech. Cari usaha mahasiswa dan hubungi langsung lewat WhatsApp atau Instagram.',
            ],
            'join' => [
                'label'       => 'Bergabung',
                'title'       => 'Bergabung — HIPMI PT PalComTech',
                'description' => 'Bergabung dengan HIPMI PT PalComTech. Isi formulir pendaftaran anggota untuk mahasiswa aktif ITB PalComTech lintas jurusan.',
            ],
            'report-bug' => [
                'label'       => 'Lapor Bug',
                'title'       => 'Lapor Bug — HIPMI PT PalComTech',
                'description' => 'Laporkan kendala atau bug yang ditemukan di situs HIPMI PT PalComTech agar segera ditinjau oleh admin.',
                'robots'      => 'noindex, follow',
            ],
        ];
    }

    /**
     * Susun seluruh metadata SEO untuk satu halaman publik.
     *
     * @return array{title:string,description:string,canonical:string,robots:string,type:string,site_name:string,locale:string,image:string,image_alt:string,image_width:int,image_height:int,json_ld:array}
     */
    public static function page(string $key): array
    {
        $definitions = self::definitions();
        $routeKey = array_key_exists($key, $definitions) ? $key : 'home';
        $meta = $definitions[$routeKey];
        $canonical = route($routeKey);

        $page = [
            'title'        => $meta['title'],
            'description'  => $meta['description'],
            'canonical'    => $canonical,
            'robots'       => $meta['robots'] ?? 'index, follow',
            'type'         => 'website',
            'site_name'    => self::SITE_NAME,
            'locale'       => 'id_ID',
            'image'        => asset(self::DEFAULT_IMAGE),
            'image_alt'    => 'HIPMI PT PalComTech — Hub Wirausaha Muda ITB PalComTech',
            'image_width'  => 1200,
            'image_height' => 630,
        ];

        $page['json_ld'] = self::jsonLd($routeKey, $meta['label'], $page);

        return $page;
    }

    /**
     * JSON-LD terstruktur: Organization, WebSite, halaman, dan breadcrumb.
     */
    private static function jsonLd(string $key, string $label, array $page): array
    {
        $home = route('home');
        $organizationId = $home.'#organization';
        $websiteId = $home.'#website';

        $organization = [
            '@type'        => 'Organization',
            '@id'          => $organizationId,
            'name'         => self::SITE_NAME,
            'alternateName' => 'HIPMI PT ITB PalComTech',
            'url'          => $home,
            'logo'         => [
                '@type'  => 'ImageObject',
                'url'    => asset('images/hipmi.webp'),
                'width'  => 399,
                'height' => 400,
            ],
        ];

        $instagram = ltrim(trim((string) Setting::get('instagram', '')), '@');
        if ($instagram !== '') {
            $organization['sameAs'] = ['https://instagram.com/'.$instagram];
        }

        $email = trim((string) Setting::get('email', ''));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $organization['email'] = $email;
        }

        $website = [
            '@type'       => 'WebSite',
            '@id'         => $websiteId,
            'url'         => $home,
            'name'        => self::SITE_NAME,
            'description' => $page['description'],
            'inLanguage'  => 'id-ID',
            'publisher'   => ['@id' => $organizationId],
        ];

        $pageType = match ($key) {
            'home'  => 'WebPage',
            'about' => 'AboutPage',
            'join', 'report-bug' => 'WebPage',
            default => 'CollectionPage',
        };

        $webpage = [
            '@type'               => $pageType,
            '@id'                 => $page['canonical'].'#webpage',
            'url'                 => $page['canonical'],
            'name'                => $page['title'],
            'description'         => $page['description'],
            'inLanguage'          => 'id-ID',
            'isPartOf'            => ['@id' => $websiteId],
            'about'               => ['@id' => $organizationId],
            'primaryImageOfPage'  => [
                '@type'  => 'ImageObject',
                'url'    => $page['image'],
                'width'  => $page['image_width'],
                'height' => $page['image_height'],
            ],
        ];

        $graph = [$organization, $website, $webpage];

        if ($key !== 'home') {
            $graph[] = [
                '@type'           => 'BreadcrumbList',
                '@id'             => $page['canonical'].'#breadcrumb',
                'itemListElement' => [
                    [
                        '@type'    => 'ListItem',
                        'position' => 1,
                        'name'     => 'Beranda',
                        'item'     => $home,
                    ],
                    [
                        '@type'    => 'ListItem',
                        'position' => 2,
                        'name'     => $label,
                        'item'     => $page['canonical'],
                    ],
                ],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph'   => $graph,
        ];
    }
}
