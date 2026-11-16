<?php
namespace Database\Seeders;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\RestaurantSetting;
use Illuminate\Database\Seeder;

/**
 * Carta geral d'O Cantinho da Mariana (fonte: Cmatos.pdf, carta impressa de novembro 2026) e dados públicos confirmados.
 * Idempotente: categorias por slug, artigos por (categoria, nome). Não apaga artigos criados no backoffice
 * nem altera preços de artigos que já existem (esses mudam-se no backoffice).
 * Correr com: php artisan db:seed --class=CantinhoMenuSeeder
 */
class CantinhoMenuSeeder extends Seeder
{
    private const INCLUI_GRELHADOS = 'Os menus incluem: 3 acompanhamentos à escolha, pão, azeitonas, sopa, bebida (água, refrigerante, copo de vinho* ou fino) e café. *O vinho Vivere não está incluído no menu.';
    private const INCLUI_RAPIDOS = 'Todos os menus rápidos incluem: sopa, bebida (água, refrigerante, copo de vinho ou fino) e café.';
    private const INCLUI_MENUS_TAKEAWAY = 'Preços exclusivos para take-away. Os menus take-away incluem 3 acompanhamentos à escolha. Não incluem sopa, pão, azeitonas, bebida ou café.';

    public function run(): void
    {
        foreach ([
            'name' => 'O Cantinho da Mariana',
            'claim' => 'Uma casa daqui. Com sabores que vieram de longe.',
            'address' => 'Av. Visconde de Alverca, n.º 46',
            'postal_code' => '3150-120',
            'locality' => 'Condeixa-a-Nova',
            'phone' => '964 776 766',
            'opening_hours' => 'Todos os dias, das 8h às 22h',
            'maps_url' => 'https://maps.app.goo.gl/w7DEL4kWeKnVX6d7A',
        ] as $key => $value) {
            RestaurantSetting::firstOrCreate(['key' => $key], ['value' => $value, 'public' => true]);
        }

        // [slug, nome, ícone (public/assets/<ícone>.svg) ou null, kind, nota, [[nome, preço, unidade?], …]]
        // Ordem da carta impressa. Baguetes, Sandes e Tostas e Croissants ainda não têm ícone em SVG.
        $carta = [
            ['grelhados', 'Menu Grelhados', 'grelhados', 'dish', self::INCLUI_GRELHADOS, [
                ['Frango churrasco', 10.50], ['Grelhada mista', 12.50], ['Picanha', 14.50],
                ['Secretos de porco', 13.50], ['Entrecosto', 12.50], ['Costeleta com ovo', 11.50],
                ['Entremeada', 10.50], ['Alheira com ovo', 10.50], ['Hambúrguer com ovo', 10.50],
                ['Salsichas (2 unid.) com ovo', 10.50], ['Dourada', 12.50], ['Robalo', 12.50],
            ]],
            ['rapidos', 'Menus Rápidos', 'rapidos', 'dish', self::INCLUI_RAPIDOS, [
                ['Sanduíche', 7.00], ['Fatia de pizza', 6.50], ['Salgados (2 unid.)', 6.00],
            ]],
            ['baguetes', 'Baguetes', null, 'other', null, [
                ['Baguete de frango', 3.90], ['Baguete de atum', 3.90], ['Baguete de delícias do mar', 3.90],
            ]],
            ['sandes-tostas', 'Sandes e Tostas', null, 'other', null, [
                ['Bifana no pão', 3.50], ['Sandes de panado', 3.50], ['Sandes de omelete', 3.50],
                ['Tosta mista', 2.90], ['Sandes mista', 2.20], ['Sandes de fiambre', 1.80], ['Sandes de queijo', 1.70],
            ]],
            ['croissants', 'Croissants', null, 'other', null, [
                ['Croissant misto', 2.20], ['Croissant com queijo', 1.70], ['Croissant com fiambre', 1.70],
                ['Croissant com manteiga', 1.50], ['Croissant simples', 1.30],
            ]],
            ['pastelaria', 'Pastelaria', 'pastelaria', 'other', null, [
                ['Torrada', 1.60], ['Meia torrada', 0.90], ['Pão com manteiga', 0.90], ['Pastelaria variada', 1.40],
                ['Salgados', 1.20], ['Folhados', 1.40],
            ]],
            ['sobremesas', 'Sobremesas', 'sobremesas', 'other', null, [
                ['Mousse de chocolate', 2.50], ['Natas do céu', 2.50], ['Salada de frutas', 1.95], ['Gelatina', 1.95],
            ]],
            ['takeaway', 'Take Away', 'take_away', 'dish', null, [
                ['Frango churrasco', 14.90, 'kg'], ['Grelhada mista', 16.50, 'kg'], ['Entrecosto', 18.50, 'kg'],
                ['Secretos de porco preto', 19.50, 'kg'], ['Plumas de porco preto', 19.50, 'kg'],
                ['Espetadas', 15.50, 'kg'], ['Costeletas de porco', 15.50, 'kg'], ['Febras', 15.50, 'kg'],
                ['Entremeada', 16.50, 'kg'], ['Salsichas', 15.50, 'kg'], ['Alheira', 15.50, 'kg'],
                ['Batata frita', 9.50, 'kg'], ['Batatas a murro', 7.00, 'kg'], ['Arroz', 6.50, 'kg'],
                ['Arroz de feijão', 6.50, 'kg'], ['Feijão preto', 7.00, 'kg'], ['Migas', 7.50, 'kg'],
                ['Sopa pequena', 2.00], ['Sopa grande', 4.00],
            ]],
            ['menus-takeaway', 'Menus Take Away', 'take_away', 'dish', self::INCLUI_MENUS_TAKEAWAY, [
                ['Frango no churrasco', 9.00], ['Grelhada mista', 11.00], ['Picanha', 13.00],
                ['Secretos de porco', 13.00], ['Entrecosto', 11.00], ['Costeleta com ovo', 10.00],
                ['Entremeada', 9.00], ['Alheira com ovo', 9.00], ['Hambúrguer com ovo', 9.00],
                ['Salsichas (2 unid.) com ovo', 9.00], ['Dourada', 11.00], ['Robalo', 11.00],
            ]],
            ['cafetaria', 'Cafetaria', 'cafetaria', 'other', null, [
                ['Café', 0.90], ['Abatanado', 1.00], ['Carioca de café', 0.90], ['Carioca de limão', 0.70],
                ['Garoto', 0.95], ['Meia de leite', 1.50], ['Galão', 1.50], ['Chá (variedades disponíveis)', 0.90],
            ]],
            // Na carta impressa, águas e sumos são uma só secção (slug "sumos" mantido por compatibilidade).
            ['sumos', 'Águas e Sumos', 'water', 'other', null, [
                ['Refrigerante 33 cl', 1.80], ['Néctar de fruta', 1.70],
                ['Água sem gás 33 cl', 0.90], ['Água sem gás 50 cl', 1.00], ['Água sem gás 1,5 l', 1.50],
                ['Água com gás', 1.40], ['Água com gás de sabores', 1.50],
            ]],
            ['cervejas', 'Cervejas', 'cerveja', 'other', null, [
                ['Fino', 1.20], ['Cerveja mini', 1.30], ['Cerveja 33 cl', 1.50], ['Caneca 40 cl', 2.30],
            ]],
            ['vinhos', 'Vinhos', 'vinho', 'other', null, [
                ['Vinho branco Vivere 20 cl', 1.50], ['Vinho branco Vivere 25 cl', 2.00],
                ['Vinho branco Vivere 50 cl', 3.00], ['Vinho branco Vivere 1 l', 5.80],
                ['Copo de vinho pequeno', 0.70], ['Copo de vinho grande', 0.80],
            ]],
            ['aperitivos', 'Aperitivos e Espirituosas', 'espirituosas', 'other', null, [
                ['Martini 6 cl', 1.50], ['Martini com cerveja', 1.90], ['Moscatel com gasosa', 1.90],
                ['Amêndoa amarga', 2.50], ['Licor Beirão', 2.50], ['Vinho do Porto (copo pequeno)', 1.70],
                ['Favaios 6 cl', 1.50], ['Whisky novo (dose pequena)', 4.50],
                ['Whisky velho (dose pequena)', 5.50], ['Shot de vodka', 2.00],
            ]],
        ];

        foreach ($carta as $position => [$slug, $name, $icon, $kind, $note, $items]) {
            $category = MenuCategory::updateOrCreate(['slug' => $slug], [
                'name' => $name, 'icon' => $icon, 'kind' => $kind, 'note' => $note,
                'position' => ($position + 1) * 10, 'active' => true,
            ]);
            foreach ($items as $item) {
                MenuItem::firstOrCreate(
                    ['menu_category_id' => $category->id, 'name' => $item[0]],
                    ['price_cents' => (int) round($item[1] * 100), 'unit' => $item[2] ?? null, 'allergens' => [], 'active' => true],
                );
            }
        }

        // A antiga secção "Águas" passou para "Águas e Sumos": esconde-se, sem apagar artigos.
        MenuCategory::where('slug', 'aguas')->update(['active' => false]);
    }
}
