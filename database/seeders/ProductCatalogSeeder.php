<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ProductCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categoriesData = [
            'KAT001' => ['name' => 'Beras dan Bahan Pokok', 'bg' => '#FEF3C7', 'accent' => '#D97706', 'text' => '#92400E', 'icon' => 'rice'],
            'KAT002' => ['name' => 'Minyak Goreng', 'bg' => '#FEF9C3', 'accent' => '#CA8A04', 'text' => '#854D0E', 'icon' => 'oil'],
            'KAT003' => ['name' => 'Gula dan Garam', 'bg' => '#E0F2FE', 'accent' => '#0284C7', 'text' => '#075985', 'icon' => 'sugar'],
            'KAT004' => ['name' => 'Tepung dan Bahan Kue', 'bg' => '#F3E8FF', 'accent' => '#9333EA', 'text' => '#6B21A8', 'icon' => 'flour'],
            'KAT005' => ['name' => 'Mi Instan', 'bg' => '#FEE2E2', 'accent' => '#DC2626', 'text' => '#991B1B', 'icon' => 'noodle'],
            'KAT006' => ['name' => 'Bumbu Dapur', 'bg' => '#FFEDD5', 'accent' => '#EA580C', 'text' => '#9A3412', 'icon' => 'spice'],
            'KAT007' => ['name' => 'Telur dan Susu', 'bg' => '#DBEAFE', 'accent' => '#2563EB', 'text' => '#1E40AF', 'icon' => 'dairy'],
            'KAT008' => ['name' => 'Kopi, Teh dan Minuman', 'bg' => '#DCFCE7', 'accent' => '#16A34A', 'text' => '#166534', 'icon' => 'drink'],
            'KAT009' => ['name' => 'Makanan Ringan', 'bg' => '#FCE7F3', 'accent' => '#DB2777', 'text' => '#9D174D', 'icon' => 'snack'],
            'KAT010' => ['name' => 'Perawatan Tubuh', 'bg' => '#CCFBF1', 'accent' => '#0D9488', 'text' => '#115E59', 'icon' => 'bath'],
            'KAT011' => ['name' => 'Kebutuhan Rumah Tangga', 'bg' => '#E0E7FF', 'accent' => '#4F46E5', 'text' => '#3730A3', 'icon' => 'home'],
            'KAT012' => ['name' => 'Kebutuhan Bayi', 'bg' => '#F1F5F9', 'accent' => '#475569', 'text' => '#1E293B', 'icon' => 'baby'],
        ];

        $categoryMap = [];
        foreach ($categoriesData as $code => $cat) {
            $category = Category::updateOrCreate(
                ['slug' => Str::slug($cat['name'])],
                ['name' => $cat['name']]
            );
            $categoryMap[$code] = $category->id;
        }

        $items = [
            // 1. Beras dan bahan pokok
            ['KAT001', 'Beras SPHP Bulog', '1 kg', 12500],
            ['KAT001', 'Beras Medium', '1 kg', 14000],
            ['KAT001', 'Beras Premium', '1 kg', 16500],
            ['KAT001', 'Beras Pandan Wangi', '1 kg', 18000],
            ['KAT001', 'Beras Raja Udang', '5 kg', 80000],
            ['KAT001', 'Beras Rojolele', '5 kg', 72000],
            ['KAT001', 'Beras Mawar', '5 kg', 75000],
            ['KAT001', 'Beras Premium', '5 kg', 82500],
            ['KAT001', 'Beras Pandan Wangi', '5 kg', 90000],
            ['KAT001', 'Beras Premium', '10 kg', 165000],

            // 2. Minyak goreng
            ['KAT002', 'Minyakita', '1 liter', 16000],
            ['KAT002', 'Minyak Goreng Bimoli', '1 liter', 22000],
            ['KAT002', 'Minyak Goreng Filma', '1 liter', 22500],
            ['KAT002', 'Minyak Goreng Sania', '1 liter', 21000],
            ['KAT002', 'Minyak Goreng Tropical', '1 liter', 22000],
            ['KAT002', 'Minyak Goreng Fortune', '1 liter', 21000],
            ['KAT002', 'Minyak Goreng Bimoli', '2 liter', 41000],
            ['KAT002', 'Minyak Goreng Filma', '2 liter', 42000],
            ['KAT002', 'Minyak Goreng Sania', '2 liter', 40000],
            ['KAT002', 'Minyak Goreng Curah', '1 liter', 19000],

            // 3. Gula, garam, dan pemanis
            ['KAT003', 'Gula Pasir Gulaku', '1 kg', 19500],
            ['KAT003', 'Gula Pasir Curah', '1 kg', 18000],
            ['KAT003', 'Gula Pasir Rose Brand', '1 kg', 20000],
            ['KAT003', 'Gula Merah', '1 kg', 22000],
            ['KAT003', 'Gula Aren', '500 gram', 15000],
            ['KAT003', 'Garam Cap Kapal', '250 gram', 4000],
            ['KAT003', 'Garam Dolpin', '250 gram', 3500],
            ['KAT003', 'Garam Halus', '500 gram', 6000],
            ['KAT003', 'Garam Krosok', '1 kg', 8000],
            ['KAT003', 'Gula Pasir', '500 gram', 10000],

            // 4. Tepung dan bahan kue
            ['KAT004', 'Tepung Terigu Segitiga Biru', '1 kg', 13500],
            ['KAT004', 'Tepung Terigu Cakra Kembar', '1 kg', 14500],
            ['KAT004', 'Tepung Terigu Kunci Biru', '1 kg', 14000],
            ['KAT004', 'Tepung Tapioka', '500 gram', 7000],
            ['KAT004', 'Tepung Beras Rose Brand', '500 gram', 8000],
            ['KAT004', 'Tepung Maizena', '200 gram', 6000],
            ['KAT004', 'Tepung Bumbu Sajiku', '200 gram', 6500],
            ['KAT004', 'Tepung Panir', '250 gram', 9000],
            ['KAT004', 'Baking Powder', '45 gram', 5000],
            ['KAT004', 'Fermipan', '11 gram', 4000],

            // 5. Mi instan dan makanan instan
            ['KAT005', 'Indomie Goreng Original', '1 bungkus', 3500],
            ['KAT005', 'Indomie Soto Mie', '1 bungkus', 3500],
            ['KAT005', 'Indomie Ayam Bawang', '1 bungkus', 3500],
            ['KAT005', 'Indomie Kari Ayam', '1 bungkus', 3500],
            ['KAT005', 'Mie Sedaap Goreng', '1 bungkus', 3500],
            ['KAT005', 'Mie Sedaap Soto', '1 bungkus', 3500],
            ['KAT005', 'Supermi Ayam Bawang', '1 bungkus', 3000],
            ['KAT005', 'Sarimi Isi 2', '1 bungkus', 5000],
            ['KAT005', 'Pop Mie Ayam', '1 cup', 6000],
            ['KAT005', 'Mie Gelas', '1 bungkus', 2000],

            // 6. Bumbu dapur dan rempah-rempah
            ['KAT006', 'Bawang Merah', '1 kg', 38000],
            ['KAT006', 'Bawang Putih', '1 kg', 33000],
            ['KAT006', 'Bawang Bombay', '1 kg', 32000],
            ['KAT006', 'Cabai Merah Keriting', '1 kg', 65000],
            ['KAT006', 'Cabai Rawit', '1 kg', 78000],
            ['KAT006', 'Ketumbar Bubuk', '50 gram', 3500],
            ['KAT006', 'Merica Bubuk', '50 gram', 5000],
            ['KAT006', 'Kunyit Bubuk', '50 gram', 3500],
            ['KAT006', 'Jahe', '250 gram', 5000],
            ['KAT006', 'Lengkuas', '250 gram', 4000],
            ['KAT006', 'Kecap Manis Bango', '135 ml', 7000],
            ['KAT006', 'Kecap Manis ABC', '135 ml', 6000],
            ['KAT006', 'Saus Sambal ABC', '135 ml', 6500],
            ['KAT006', 'Saus Tomat ABC', '135 ml', 6000],
            ['KAT006', 'Terasi Udang', '100 gram', 7000],
            ['KAT006', 'Royco Ayam', '8 gram', 1000],
            ['KAT006', 'Masako Ayam', '8 gram', 1000],
            ['KAT006', 'Sasa MSG', '100 gram', 5000],
            ['KAT006', 'Santan Kara', '65 ml', 4000],
            ['KAT006', 'Desaku Ketumbar', '15 gram', 2500],

            // 7. Telur, susu, dan produk olahan
            ['KAT007', 'Telur Ayam Negeri', '1 kg', 28000],
            ['KAT007', 'Telur Ayam Kampung', '10 butir', 30000],
            ['KAT007', 'Susu Kental Manis Frisian Flag', '370 gram', 13000],
            ['KAT007', 'Susu Kental Manis Indomilk', '370 gram', 12000],
            ['KAT007', 'Susu UHT Ultra Milk', '250 ml', 6000],
            ['KAT007', 'Susu UHT Indomilk', '250 ml', 5500],
            ['KAT007', 'Susu Bubuk Dancow', '200 gram', 27000],
            ['KAT007', 'Margarin Blue Band', '200 gram', 8000],
            ['KAT007', 'Margarin Palmia', '200 gram', 7000],
            ['KAT007', 'Keju Kraft', '165 gram', 23000],

            // 8. Kopi, teh, dan minuman
            ['KAT008', 'Kopi Kapal Api Special', '165 gram', 17000],
            ['KAT008', 'Kopi ABC Susu', '1 sachet', 2000],
            ['KAT008', 'Good Day Cappuccino', '1 sachet', 2500],
            ['KAT008', 'Torabika Cappuccino', '1 sachet', 2500],
            ['KAT008', 'Nescafe Classic', '1 sachet', 2000],
            ['KAT008', 'Teh Sariwangi', '25 kantong', 9000],
            ['KAT008', 'Teh Poci', '1 bungkus', 7000],
            ['KAT008', 'Teh Sosro', '350 ml', 5000],
            ['KAT008', 'Nutrisari Jeruk', '1 sachet', 2000],
            ['KAT008', 'Marimas', '1 sachet', 1000],
            ['KAT008', 'Sirup ABC', '460 ml', 17000],
            ['KAT008', 'Sirup Marjan', '460 ml', 23000],
            ['KAT008', 'Air Mineral Aqua', '600 ml', 4000],
            ['KAT008', 'Air Mineral Le Minerale', '600 ml', 3500],
            ['KAT008', 'Air Mineral Cleo', '600 ml', 3000],

            // 9. Makanan ringan dan camilan
            ['KAT009', 'Chitato', '68 gram', 10000],
            ['KAT009', 'Qtela Singkong', '60 gram', 7000],
            ['KAT009', 'Kusuka', '60 gram', 7000],
            ['KAT009', 'Tic Tac', '50 gram', 3000],
            ['KAT009', 'Taro Net', '36 gram', 5000],
            ['KAT009', 'Chiki Balls', '55 gram', 6000],
            ['KAT009', 'Momogi', '1 batang', 1000],
            ['KAT009', 'Pilus Garuda', '100 gram', 8000],
            ['KAT009', 'Kacang Garuda', '100 gram', 9000],
            ['KAT009', 'Oreo', '133 gram', 9000],
            ['KAT009', 'Roma Kelapa', '300 gram', 12000],
            ['KAT009', 'Better', '1 bungkus', 2000],
            ['KAT009', 'Tango Wafer', '1 bungkus', 2000],
            ['KAT009', 'Beng-Beng', '1 batang', 2500],
            ['KAT009', 'SilverQueen', '62 gram', 15000],

            // 10. Kebutuhan mandi dan perawatan tubuh
            ['KAT010', 'Lifebuoy Sabun Mandi', '110 gram', 5000],
            ['KAT010', 'Lux Sabun Mandi', '110 gram', 5000],
            ['KAT010', 'Dettol Sabun Mandi', '100 gram', 7000],
            ['KAT010', 'Pepsodent', '120 gram', 8000],
            ['KAT010', 'Close Up', '110 gram', 9000],
            ['KAT010', 'Sikat Gigi Formula', '1 buah', 6000],
            ['KAT010', 'Shampoo Pantene', '170 ml', 23000],
            ['KAT010', 'Shampoo Sunsilk', '170 ml', 20000],
            ['KAT010', 'Shampoo Clear', '160 ml', 23000],
            ['KAT010', 'Shampoo Head & Shoulders', '160 ml', 25000],
            ['KAT010', 'Biore Body Wash', '250 ml', 17000],
            ['KAT010', 'Marina Body Lotion', '200 ml', 15000],
            ['KAT010', 'Rexona Deodorant', '45 ml', 17000],
            ['KAT010', 'Kapas Selection', '35 gram', 5000],
            ['KAT010', 'Tisu Paseo', '250 sheets', 12000],

            // 11. Sabun cuci dan kebutuhan rumah tangga
            ['KAT011', 'Rinso Bubuk', '800 gram', 17000],
            ['KAT011', 'Daia Bubuk', '800 gram', 14000],
            ['KAT011', 'Attack Detergent', '800 gram', 19000],
            ['KAT011', 'So Klin Bubuk', '800 gram', 15000],
            ['KAT011', 'Molto Pewangi', '300 ml', 8000],
            ['KAT011', 'Downy Pewangi', '300 ml', 12000],
            ['KAT011', 'Sunlight Jeruk Nipis', '400 ml', 8000],
            ['KAT011', 'Mama Lemon', '400 ml', 7000],
            ['KAT011', 'Wipol Karbol', '450 ml', 12000],
            ['KAT011', 'Bayclin Pemutih', '500 ml', 12000],
            ['KAT011', 'Super Pell', '800 ml', 15000],
            ['KAT011', 'Spons Cuci Piring', '1 buah', 3000],
            ['KAT011', 'Kantong Plastik', '1 pak', 10000],
            ['KAT011', 'Korek Api Gas', '1 buah', 3000],
            ['KAT011', 'Baterai AA', '2 buah', 8000],

            // 12. Kebutuhan bayi dan perlengkapan lainnya
            ['KAT012', 'Pampers MamyPoko', '1 pak kecil', 25000],
            ['KAT012', 'Pampers Sweety', '1 pak kecil', 23000],
            ['KAT012', 'Minyak Telon My Baby', '60 ml', 15000],
            ['KAT012', 'Bedak Bayi Cussons', '100 gram', 12000],
            ['KAT012', 'Sabun Bayi Zwitsal', '100 ml', 15000],
            ['KAT012', 'Tisu Basah', '50 lembar', 10000],
            ['KAT012', 'Masker Medis', '1 buah', 1000],
            ['KAT012', 'Obat Nyamuk Baygon', '600 ml', 28000],
            ['KAT012', 'Obat Nyamuk Bakar', '1 bungkus', 5000],
            ['KAT012', 'Lilin', '1 batang', 2000],
        ];

        foreach ($items as $index => [$catCode, $name, $unit, $sellingPrice]) {
            $num = $index + 1;
            $sku = 'SMB-'.str_pad((string) $num, 3, '0', STR_PAD_LEFT);
            $displayName = "{$name} ({$unit})";
            $imagePath = '/images/products/real/'.$this->resolveRealPhoto($catCode, $name).'.jpg';

            $costPrice = (int) (round(($sellingPrice * 0.85) / 100) * 100);
            if ($costPrice >= $sellingPrice) {
                $costPrice = max(500, $sellingPrice - 200);
            }

            Product::updateOrCreate(
                ['sku' => $sku],
                [
                    'category_id' => $categoryMap[$catCode],
                    'name' => $displayName,
                    'image' => $imagePath,
                    'unit' => $unit,
                    'cost_price' => $costPrice,
                    'selling_price' => $sellingPrice,
                    'stock' => 25 + (($num * 7) % 55),
                    'min_stock' => 6,
                    'is_active' => true,
                ]
            );
        }
    }

    private function resolveRealPhoto(string $catCode, string $name): string
    {
        $n = strtolower($name);

        if (str_contains($n, 'beras')) return 'beras';
        if (str_contains($n, 'minyak goreng') || str_contains($n, 'minyakita')) return 'minyak-goreng';
        if (str_contains($n, 'gula merah') || str_contains($n, 'gula aren')) return 'gula-merah';
        if (str_contains($n, 'gula')) return 'gula-pasir';
        if (str_contains($n, 'garam')) return 'garam';
        if (str_contains($n, 'tepung') || str_contains($n, 'baking') || str_contains($n, 'fermipan')) return 'tepung';
        if (str_contains($n, 'indomie') || str_contains($n, 'mie') || str_contains($n, 'supermi') || str_contains($n, 'sarimi')) return 'mie-instan';
        if (str_contains($n, 'bawang merah')) return 'bawang-merah';
        if (str_contains($n, 'bawang putih')) return 'bawang-putih';
        if (str_contains($n, 'bawang bombay')) return 'bawang-bombay';
        if (str_contains($n, 'cabai')) return 'cabai';
        if (str_contains($n, 'kecap')) return 'kecap';
        if (str_contains($n, 'saus')) return 'saus';
        if (str_contains($n, 'telur')) return 'telur';
        if (str_contains($n, 'margarin')) return 'margarin';
        if (str_contains($n, 'keju')) return 'keju';
        if (str_contains($n, 'susu')) return 'susu';
        if (str_contains($n, 'kopi') || str_contains($n, 'cappuccino') || str_contains($n, 'nescafe')) return 'kopi';
        if (str_contains($n, 'teh')) return 'teh';
        if (str_contains($n, 'sirup') || str_contains($n, 'nutrisari') || str_contains($n, 'marimas')) return 'sirup';
        if (str_contains($n, 'air mineral')) return 'air-mineral';
        if (str_contains($n, 'kacang') || str_contains($n, 'pilus') || str_contains($n, 'tic tac')) return 'kacang';
        if (str_contains($n, 'beng-beng') || str_contains($n, 'silverqueen')) return 'cokelat';
        if (str_contains($n, 'oreo') || str_contains($n, 'roma') || str_contains($n, 'better') || str_contains($n, 'tango') || str_contains($n, 'momogi')) return 'biskuit';
        if (str_contains($n, 'chitato') || str_contains($n, 'qtela') || str_contains($n, 'kusuka') || str_contains($n, 'taro') || str_contains($n, 'chiki')) return 'keripik';
        if (str_contains($n, 'shampoo')) return 'shampoo';
        if (str_contains($n, 'pepsodent') || str_contains($n, 'close up') || str_contains($n, 'sikat gigi')) return 'pasta-gigi';
        if (str_contains($n, 'sabun mandi') || str_contains($n, 'body') || str_contains($n, 'rexona') || str_contains($n, 'kapas') || str_contains($n, 'paseo')) return 'sabun-mandi';
        if (str_contains($n, 'baterai')) return 'baterai';
        if (str_contains($n, 'spons') || str_contains($n, 'plastik') || str_contains($n, 'korek')) return 'spons';
        if (str_contains($n, 'lilin') || str_contains($n, 'baygon') || str_contains($n, 'nyamuk')) return 'lilin';
        if (str_contains($n, 'pampers') || str_contains($n, 'telon') || str_contains($n, 'bayi') || str_contains($n, 'tisu basah') || str_contains($n, 'masker')) return 'bayi';

        return match ($catCode) {
            'KAT006' => 'rempah',
            'KAT011' => 'deterjen',
            default => 'beras',
        };
    }

    private function buildProductSvg(string $name, string $unit, array $palette): string
    {
        $bg = $palette['bg'];
        $accent = $palette['accent'];
        $text = $palette['text'];
        $iconShape = $this->iconPath($palette['icon'], $accent);

        $words = explode(' ', $name);
        $line1 = '';
        $line2 = '';
        foreach ($words as $w) {
            if (strlen($line1.' '.$w) <= 18) {
                $line1 = trim($line1.' '.$w);
            } else {
                $line2 = trim($line2.' '.$w);
            }
        }
        $line1Esc = htmlspecialchars(Str::limit($line1, 20, ''), ENT_XML1);
        $line2Esc = htmlspecialchars(Str::limit($line2, 20, '...'), ENT_XML1);
        $unitEsc = htmlspecialchars($unit, ENT_XML1);

        $textBlock = $line2Esc !== ''
            ? "<text x=\"80\" y=\"84\" text-anchor=\"middle\" font-family=\"sans-serif\" font-size=\"10.5\" font-weight=\"bold\" fill=\"{$text}\">{$line1Esc}</text>"
              ."<text x=\"80\" y=\"96\" text-anchor=\"middle\" font-family=\"sans-serif\" font-size=\"10.5\" font-weight=\"bold\" fill=\"{$text}\">{$line2Esc}</text>"
            : "<text x=\"80\" y=\"90\" text-anchor=\"middle\" font-family=\"sans-serif\" font-size=\"11\" font-weight=\"bold\" fill=\"{$text}\">{$line1Esc}</text>";

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 120" fill="none">
  <rect width="160" height="120" rx="16" fill="{$bg}"/>
  <circle cx="80" cy="40" r="24" fill="#FFFFFF" fill-opacity="0.85"/>
  {$iconShape}
  {$textBlock}
  <rect x="46" y="102" width="68" height="13" rx="6.5" fill="{$accent}"/>
  <text x="80" y="111.5" text-anchor="middle" font-family="sans-serif" font-size="8.5" font-weight="bold" fill="#FFFFFF">{$unitEsc}</text>
</svg>
SVG;
    }

    private function iconPath(string $icon, string $accent): string
    {
        return match ($icon) {
            'rice' => "<path d=\"M68 28H92L95 52C95 55 88 57 80 57C72 57 65 55 65 52L68 28Z\" fill=\"{$accent}\" fill-opacity=\"0.2\" stroke=\"{$accent}\" stroke-width=\"2.2\"/><path d=\"M72 28L70 22H90L88 28\" stroke=\"{$accent}\" stroke-width=\"2.2\" stroke-linecap=\"round\"/>",
            'oil' => "<rect x=\"71\" y=\"27\" width=\"18\" height=\"28\" rx=\"4\" fill=\"{$accent}\" fill-opacity=\"0.2\" stroke=\"{$accent}\" stroke-width=\"2.2\"/><rect x=\"75\" y=\"21\" width=\"10\" height=\"6\" rx=\"1.5\" fill=\"{$accent}\"/><path d=\"M80 35C80 35 75 41 75 44C75 46.8 77.2 49 80 49C82.8 49 85 46.8 85 44C85 41 80 35 80 35Z\" fill=\"{$accent}\"/>",
            'sugar' => "<rect x=\"67\" y=\"25\" width=\"26\" height=\"30\" rx=\"4\" fill=\"{$accent}\" fill-opacity=\"0.2\" stroke=\"{$accent}\" stroke-width=\"2.2\"/><circle cx=\"80\" cy=\"40\" r=\"6\" fill=\"{$accent}\"/>",
            'flour' => "<path d=\"M68 26H92L94 54H66L68 26Z\" fill=\"{$accent}\" fill-opacity=\"0.2\" stroke=\"{$accent}\" stroke-width=\"2.2\"/><path d=\"M74 36H86M74 43H86\" stroke=\"{$accent}\" stroke-width=\"2.2\" stroke-linecap=\"round\"/>",
            'noodle' => "<rect x=\"64\" y=\"27\" width=\"32\" height=\"26\" rx=\"4\" fill=\"{$accent}\" fill-opacity=\"0.2\" stroke=\"{$accent}\" stroke-width=\"2.2\"/><path d=\"M69 36C72 33 75 39 78 36C81 33 84 39 87 36C89 34 90 36 91 36\" stroke=\"{$accent}\" stroke-width=\"2.2\" stroke-linecap=\"round\"/><path d=\"M69 44C72 41 75 47 78 44C81 41 84 47 87 44C89 42 90 44 91 44\" stroke=\"{$accent}\" stroke-width=\"2.2\" stroke-linecap=\"round\"/>",
            'spice' => "<path d=\"M73 24H87L89 54H71L73 24Z\" fill=\"{$accent}\" fill-opacity=\"0.2\" stroke=\"{$accent}\" stroke-width=\"2.2\"/><rect x=\"75\" y=\"20\" width=\"10\" height=\"4\" rx=\"1\" fill=\"{$accent}\"/>",
            'dairy' => "<path d=\"M70 28L75 22H85L90 28V54H70V28Z\" fill=\"{$accent}\" fill-opacity=\"0.2\" stroke=\"{$accent}\" stroke-width=\"2.2\"/><circle cx=\"80\" cy=\"41\" r=\"5\" fill=\"{$accent}\"/>",
            'drink' => "<rect x=\"72\" y=\"26\" width=\"16\" height=\"28\" rx=\"4\" fill=\"{$accent}\" fill-opacity=\"0.2\" stroke=\"{$accent}\" stroke-width=\"2.2\"/><rect x=\"76\" y=\"20\" width=\"8\" height=\"6\" rx=\"1.5\" fill=\"{$accent}\"/>",
            'snack' => "<rect x=\"66\" y=\"25\" width=\"28\" height=\"30\" rx=\"5\" fill=\"{$accent}\" fill-opacity=\"0.2\" stroke=\"{$accent}\" stroke-width=\"2.2\"/><circle cx=\"80\" cy=\"40\" r=\"7\" fill=\"{$accent}\" fill-opacity=\"0.5\"/>",
            'bath' => "<rect x=\"69\" y=\"28\" width=\"22\" height=\"26\" rx=\"6\" fill=\"{$accent}\" fill-opacity=\"0.2\" stroke=\"{$accent}\" stroke-width=\"2.2\"/><path d=\"M80 28V22H86\" stroke=\"{$accent}\" stroke-width=\"2.2\" stroke-linecap=\"round\"/>",
            'home' => "<path d=\"M66 40L80 26L94 40V54H66V40Z\" fill=\"{$accent}\" fill-opacity=\"0.2\" stroke=\"{$accent}\" stroke-width=\"2.2\"/>",
            default => "<circle cx=\"80\" cy=\"40\" r=\"13\" fill=\"{$accent}\" fill-opacity=\"0.2\" stroke=\"{$accent}\" stroke-width=\"2.2\"/><circle cx=\"80\" cy=\"40\" r=\"5\" fill=\"{$accent}\"/>",
        };
    }
}
