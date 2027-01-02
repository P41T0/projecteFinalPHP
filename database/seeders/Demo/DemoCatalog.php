<?php

namespace Database\Seeders\Demo;

/**
 * Static demonstration data. The first entries keep the names, prices, and descriptions the tests rely on.
 */
class DemoCatalog
{
    /**
     * Each section lists its product types (ca, es, en) and products (name, price, type).
     *
     * @return list<array{kind: string, name: array{string, string, string}, description: array{string, string, string}, types: list<array{string, string, string}>, products: list<array{string, string, int}>}>
     */
    public static function sections(): array
    {
        return [
            [
                'kind' => 'phone',
                'name' => ['Telefonia mòbil', 'Telefonía móvil', 'Mobile telephony'],
                'description' => ['Telèfons mòbils, smartwatches, auriculars i altres accessoris', 'Teléfonos móviles, smartwatches, auriculares y otros accesorios', 'Mobile phones, smartwatches, headphones, and other accessories'],
                'types' => [
                    ['Telèfon mòbil', 'Teléfono móvil', 'Mobile phone'],
                    ['Telèfon mòbil amb pantalla OLED i càmera triple', 'Teléfono móvil con pantalla OLED y cámara triple', 'Mobile phone with an OLED display and triple camera'],
                ],
                'products' => [
                    ['IPhone 15', '1499.99', 0], ['Google Pixel 8', '899.99', 0], ['Samsung Galaxy S24', '959.00', 1],
                    ['Xiaomi 14', '799.90', 1], ['OnePlus 12', '849.00', 1], ['Motorola Edge 50', '449.00', 0],
                    ['Nothing Phone 2a', '349.00', 0], ['Realme GT 6', '499.99', 1], ['Honor Magic 6 Lite', '329.00', 0],
                    ['Sony Xperia 10 VI', '399.00', 0],
                ],
            ],
            [
                'kind' => 'laptop',
                'name' => ['Ordinadors', 'Ordenadores', 'Computers'],
                'description' => ['Ordinadors portàtils i accessoris', 'Ordenadores portátiles y accesorios', 'Laptops and accessories'],
                'types' => [
                    ['Ordinador portàtil', 'Ordenador portátil', 'Laptop computer'],
                    ['Ordinador portàtil', 'Ordenador portátil', 'Gaming laptop'],
                ],
                'products' => [
                    ['ASUS TUF GAMING', '1299.99', 1], ['Chromebook', '399.99', 0], ['MacBook Air 13', '1299.00', 0],
                    ['Lenovo ThinkPad E14', '899.00', 0], ['HP Pavilion 15', '649.00', 0], ['Dell XPS 13', '1399.00', 0],
                    ['Acer Nitro V', '949.00', 1], ['MSI Katana 15', '1199.00', 1], ['Framework Laptop 13', '1149.00', 0],
                    ['LG Gram 16', '1599.00', 0],
                ],
            ],
            [
                'kind' => 'tablet',
                'name' => ['Tauletes', 'Tabletas', 'Tablets'],
                'description' => ['Tauletes i lectors de llibres electrònics', 'Tabletas y lectores de libros electrónicos', 'Tablets and e-book readers'],
                'types' => [
                    ['Tauleta tàctil', 'Tableta táctil', 'Touchscreen tablet'],
                    ['Lector de llibres electrònics', 'Lector de libros electrónicos', 'E-book reader'],
                ],
                'products' => [
                    ['iPad 10.9', '409.00', 0], ['iPad Air 11', '719.00', 0], ['Samsung Galaxy Tab S9', '849.00', 0],
                    ['Xiaomi Pad 6', '349.00', 0], ['Lenovo Tab P12', '379.00', 0], ['Google Pixel Tablet', '499.00', 0],
                    ['Amazon Kindle Paperwhite', '169.99', 1], ['Kobo Libra Colour', '229.99', 1],
                    ['OnePlus Pad Go', '299.00', 0], ['Honor Pad 9', '279.00', 0],
                ],
            ],
            [
                'kind' => 'television',
                'name' => ['Televisors', 'Televisores', 'Televisions'],
                'description' => ['Televisors, projectors i barres de so', 'Televisores, proyectores y barras de sonido', 'Televisions, projectors, and soundbars'],
                'types' => [
                    ['Televisor 4K intel·ligent', 'Televisor 4K inteligente', '4K smart television'],
                    ['Televisor OLED de gran format', 'Televisor OLED de gran formato', 'Large OLED television'],
                ],
                'products' => [
                    ['Samsung Crystal UHD 55', '549.00', 0], ['LG OLED C4 55', '1399.00', 1], ['Sony Bravia 7 65', '1799.00', 1],
                    ['TCL QLED 50', '429.00', 0], ['Hisense U7N 65', '899.00', 0], ['Philips Ambilight 55', '699.00', 0],
                    ['Xiaomi TV A Pro 43', '299.00', 0], ['Panasonic MZ980 48', '1099.00', 1],
                    ['LG NanoCell 75', '999.00', 0], ['Samsung The Frame 55', '1199.00', 0],
                ],
            ],
            [
                'kind' => 'headphones',
                'name' => ['Àudio', 'Audio', 'Audio'],
                'description' => ['Auriculars i equips de so', 'Auriculares y equipos de sonido', 'Headphones and sound equipment'],
                'types' => [
                    ['Auriculars sense fil amb cancel·lació de soroll', 'Auriculares inalámbricos con cancelación de ruido', 'Wireless noise-cancelling headphones'],
                    ['Auriculars intraauriculars Bluetooth', 'Auriculares intraauriculares Bluetooth', 'Bluetooth in-ear headphones'],
                ],
                'products' => [
                    ['Sony WH-1000XM5', '349.00', 0], ['Bose QuietComfort Ultra', '449.00', 0], ['AirPods Pro 2', '279.00', 1],
                    ['Sennheiser Momentum 4', '299.00', 0], ['Samsung Galaxy Buds3', '179.00', 1], ['JBL Tune 770NC', '99.99', 0],
                    ['Jabra Elite 10', '229.00', 1], ['Audio-Technica ATH-M50x', '149.00', 0],
                    ['Nothing Ear', '149.00', 1], ['Marshall Major V', '129.00', 0],
                ],
            ],
            [
                'kind' => 'watch',
                'name' => ['Rellotges intel·ligents', 'Relojes inteligentes', 'Smartwatches'],
                'description' => ['Rellotges intel·ligents i polseres d\'activitat', 'Relojes inteligentes y pulseras de actividad', 'Smartwatches and fitness bands'],
                'types' => [
                    ['Rellotge intel·ligent amb GPS', 'Reloj inteligente con GPS', 'Smartwatch with GPS'],
                    ['Polsera d\'activitat', 'Pulsera de actividad', 'Fitness band'],
                ],
                'products' => [
                    ['Apple Watch Series 9', '449.00', 0], ['Samsung Galaxy Watch7', '319.00', 0], ['Google Pixel Watch 2', '349.00', 0],
                    ['Garmin Forerunner 265', '429.00', 0], ['Fitbit Charge 6', '139.00', 1], ['Xiaomi Smart Band 9', '39.99', 1],
                    ['Amazfit GTR 4', '189.00', 0], ['Huawei Watch GT 4', '229.00', 0],
                    ['Polar Pacer Pro', '299.00', 0], ['Suunto Race', '449.00', 0],
                ],
            ],
            [
                'kind' => 'console',
                'name' => ['Videojocs', 'Videojuegos', 'Video games'],
                'description' => ['Consoles i accessoris de joc', 'Consolas y accesorios de juego', 'Consoles and gaming accessories'],
                'types' => [
                    ['Consola de videojocs', 'Consola de videojuegos', 'Video game console'],
                    ['Comandament sense fil', 'Mando inalámbrico', 'Wireless controller'],
                ],
                'products' => [
                    ['PlayStation 5 Slim', '549.99', 0], ['Xbox Series X', '549.99', 0], ['Nintendo Switch OLED', '349.99', 0],
                    ['Steam Deck OLED', '569.00', 0], ['Xbox Series S', '299.99', 0], ['ASUS ROG Ally', '699.00', 0],
                    ['DualSense', '69.99', 1], ['Xbox Wireless Controller', '59.99', 1],
                    ['Nintendo Switch Pro Controller', '69.99', 1], ['8BitDo Ultimate', '49.99', 1],
                ],
            ],
            [
                'kind' => 'camera',
                'name' => ['Fotografia', 'Fotografía', 'Photography'],
                'description' => ['Càmeres, objectius i càmeres d\'acció', 'Cámaras, objetivos y cámaras de acción', 'Cameras, lenses, and action cameras'],
                'types' => [
                    ['Càmera sense mirall', 'Cámara sin espejo', 'Mirrorless camera'],
                    ['Càmera d\'acció resistent a l\'aigua', 'Cámara de acción resistente al agua', 'Waterproof action camera'],
                ],
                'products' => [
                    ['Canon EOS R50', '749.00', 0], ['Sony Alpha 6400', '899.00', 0], ['Nikon Z50 II', '999.00', 0],
                    ['Fujifilm X-T30 II', '949.00', 0], ['Panasonic Lumix S9', '1499.00', 0], ['GoPro HERO13', '449.99', 1],
                    ['DJI Osmo Action 5', '379.00', 1], ['Insta360 X4', '559.00', 1],
                    ['OM System OM-5', '1099.00', 0], ['Canon PowerShot V10', '429.00', 0],
                ],
            ],
            [
                'kind' => 'chip',
                'name' => ['Components', 'Componentes', 'Components'],
                'description' => ['Processadors, targetes gràfiques i memòries', 'Procesadores, tarjetas gráficas y memorias', 'Processors, graphics cards, and memory'],
                'types' => [
                    ['Processador d\'escriptori', 'Procesador de sobremesa', 'Desktop processor'],
                    ['Targeta gràfica', 'Tarjeta gráfica', 'Graphics card'],
                ],
                'products' => [
                    ['AMD Ryzen 7 7800X3D', '399.00', 0], ['Intel Core i7-14700K', '409.00', 0], ['AMD Ryzen 5 7600', '199.00', 0],
                    ['Intel Core i5-14600K', '299.00', 0], ['NVIDIA GeForce RTX 4070 Super', '629.00', 1], ['AMD Radeon RX 7800 XT', '519.00', 1],
                    ['NVIDIA GeForce RTX 4060', '309.00', 1], ['Intel Arc B580', '289.00', 1],
                    ['AMD Ryzen 9 7950X', '549.00', 0], ['AMD Radeon RX 7600', '269.00', 1],
                ],
            ],
            [
                'kind' => 'keyboard',
                'name' => ['Perifèrics', 'Periféricos', 'Peripherals'],
                'description' => ['Teclats, ratolins i monitors', 'Teclados, ratones y monitores', 'Keyboards, mice, and monitors'],
                'types' => [
                    ['Teclat mecànic', 'Teclado mecánico', 'Mechanical keyboard'],
                    ['Ratolí sense fil', 'Ratón inalámbrico', 'Wireless mouse'],
                ],
                'products' => [
                    ['Keychron K2', '99.00', 0], ['Logitech MX Keys S', '119.00', 0], ['Razer BlackWidow V4', '169.99', 0],
                    ['Corsair K70 Core', '109.99', 0], ['Ducky One 3', '129.00', 0], ['Logitech MX Master 3S', '99.99', 1],
                    ['Razer DeathAdder V3', '69.99', 1], ['SteelSeries Rival 3', '39.99', 1],
                    ['Logitech G Pro X Superlight', '149.00', 1], ['Microsoft Bluetooth Mouse', '24.99', 1],
                ],
            ],
            [
                'kind' => 'speaker',
                'name' => ['Llar intel·ligent', 'Hogar inteligente', 'Smart home'],
                'description' => ['Altaveus, llums i sensors connectats', 'Altavoces, luces y sensores conectados', 'Connected speakers, lights, and sensors'],
                'types' => [
                    ['Altaveu intel·ligent', 'Altavoz inteligente', 'Smart speaker'],
                    ['Dispositiu connectat per a la llar', 'Dispositivo conectado para el hogar', 'Connected home device'],
                ],
                'products' => [
                    ['Amazon Echo Dot', '64.99', 0], ['Google Nest Audio', '99.99', 0], ['Apple HomePod mini', '109.00', 0],
                    ['Sonos Era 100', '279.00', 0], ['JBL Charge 5', '149.99', 0], ['Philips Hue Starter Kit', '129.99', 1],
                    ['TP-Link Tapo C200', '29.99', 1], ['Ring Video Doorbell', '99.99', 1],
                    ['Aqara Hub M3', '129.99', 1], ['Eve Energy', '39.95', 1],
                ],
            ],
            [
                'kind' => 'router',
                'name' => ['Emmagatzematge i xarxes', 'Almacenamiento y redes', 'Storage and networking'],
                'description' => ['Discs, targetes de memòria i encaminadors', 'Discos, tarjetas de memoria y routers', 'Drives, memory cards, and routers'],
                'types' => [
                    ['Encaminador Wi-Fi 6', 'Router Wi-Fi 6', 'Wi-Fi 6 router'],
                    ['Unitat d\'emmagatzematge', 'Unidad de almacenamiento', 'Storage drive'],
                ],
                'products' => [
                    ['TP-Link Archer AX55', '99.90', 0], ['ASUS RT-AX58U', '139.00', 0], ['Linksys Velop MX4200', '199.00', 0],
                    ['Netgear Nighthawk AX4', '179.00', 0], ['Samsung T7 Shield 2TB', '189.00', 1], ['Crucial P3 Plus 1TB', '79.99', 1],
                    ['SanDisk Extreme microSD 256GB', '34.99', 1], ['WD My Passport 4TB', '124.99', 1],
                    ['Synology DS224+', '329.00', 1], ['FRITZ!Box 7590 AX', '259.00', 0],
                ],
            ],
        ];
    }

    /**
     * Roda de Ter, Vic, and Manlleu come first so their stock stays predictable.
     *
     * @return list<array{town: string, address: string, phone: string, email: string}>
     */
    public static function stores(): array
    {
        $stores = [
            ['Roda de Ter', 'Carrer Nou, nº 25', '938256145', 'botigaroda'],
            ['Vic', 'Plaça Major, nº 10', '938542662', 'botigavic'],
            ['Manlleu', 'Plaça Fra Bernardí, nº 1', '938234512', 'botigamanlleu'],
            ['Barcelona', 'Carrer de Balmes, nº 120', '934512380', 'botigabarcelona'],
            ['Girona', 'Rambla de la Llibertat, nº 14', '972204318', 'botigagirona'],
            ['Lleida', 'Carrer Major, nº 47', '973268904', 'botigalleida'],
            ['Tarragona', 'Rambla Nova, nº 88', '977231547', 'botigatarragona'],
            ['Granollers', 'Carrer d\'Anselm Clavé, nº 36', '938701265', 'botigagranollers'],
            ['Olot', 'Passeig d\'en Blay, nº 9', '972261873', 'botigaolot'],
            ['Ripoll', 'Plaça de l\'Ajuntament, nº 3', '972700452', 'botigaripoll'],
            ['Berga', 'Plaça de Sant Pere, nº 7', '938210769', 'botigaberga'],
            ['Igualada', 'Rambla de Sant Isidre, nº 21', '938036691', 'botigaigualada'],
        ];

        return array_map(fn (array $store): array => [
            'town' => $store[0],
            'address' => $store[1],
            'phone' => $store[2],
            'email' => "{$store[3]}@botiga.cat",
        ], $stores);
    }
}
