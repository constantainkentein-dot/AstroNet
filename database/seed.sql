-- ============================================================================
-- ASTRONET E-Learning Astronomy Seed Data
-- Run AFTER schema.sql on a clean database (astronet_db)
-- ============================================================================

USE `astronet_db`;
SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- 1. Learning Topics
-- ----------------------------------------------------------------------------
INSERT INTO `learning_topics` (`slug`, `name`, `description`, `sort_order`, `is_active`) VALUES
('planetarium', 'Planetarium Tata Surya', 'Eksplorasi interaktif Matahari dan planet-planet di Tata Surya lengkap dengan data astronomi dan video pembelajaran.', 1, 1),
('artikel-astronomi', 'Artikel Astronomi', 'Kumpulan artikel ilmiah populer mengenai alam semesta, teknologi antariksa, dan fenomena langit.', 2, 1);

SET @topic_planetarium = (SELECT `id` FROM `learning_topics` WHERE `slug` = 'planetarium' LIMIT 1);
SET @topic_articles    = (SELECT `id` FROM `learning_topics` WHERE `slug` = 'artikel-astronomi' LIMIT 1);

-- ----------------------------------------------------------------------------
-- 2. Learning Materials (8 Planetarium Modules + 3 Astronomy Articles)
-- ----------------------------------------------------------------------------
INSERT INTO `learning_materials`
(`topic_id`, `slug`, `title`, `subtitle`, `material_type`, `sort_order`, `summary`, `content`, `cover_image_url`, `video_url`, `estimated_read_minutes`, `status`) VALUES
(
  @topic_planetarium,
  'matahari',
  'Matahari',
  'Bintang Katai Kuning Pusat Tata Surya',
  'planetarium',
  1,
  'Matahari adalah bintang yang menjadi pusat Tata Surya sekaligus sumber energi utama berupa cahaya dan panas bagi seluruh planet yang mengorbitnya.',
  'Matahari adalah bintang yang menjadi pusat tata surya, bukan planet. Bintang ini tergolong bintang katai kuning (tipe G) dan tersusun dari bola gas panas raksasa, sebagian besar hidrogen dan helium. Di intinya, hidrogen terus-menerus bergabung menjadi helium lewat reaksi fusi nuklir yang melepaskan energi luar biasa besar. Energi inilah yang kita rasakan sebagai cahaya dan panas, dan menjadi sumber kehidupan di Bumi.\n\nUkuran Matahari sangat besar. Diameternya sekitar 109 kali Bumi, dan massanya mencakup sekitar 99,8% dari seluruh massa tata surya. Gravitasinya yang kuat menahan semua planet, asteroid, dan komet tetap mengorbit. Matahari terbentuk sekitar 4,6 miliar tahun lalu dari awan gas dan debu yang runtuh oleh gravitasinya sendiri, dan para ilmuwan memperkirakan ia masih akan bersinar stabil selama sekitar 5 miliar tahun lagi.\n\nMatahari tidak memiliki permukaan padat. Lapisan yang tampak bercahaya disebut fotosfer, tempat muncul bintik Matahari (sunspot) yang lebih dingin dan tampak gelap. Di atasnya terdapat korona, atmosfer terluar yang jauh lebih panas daripada permukaannya. Dari sinilah angin Matahari mengalir ke seluruh tata surya dan kadang memicu badai Matahari yang menciptakan aurora di Bumi.',
  '/assets/images/planets/matahari.png',
  'https://youtu.be/lbfQW3lQc7o?si=krkgfpIlHV382TUL',
  6,
  'published'
),
(
  @topic_planetarium,
  'merkurius',
  'Merkurius',
  'Planet Terkecil & Terdekat dengan Matahari',
  'planetarium',
  2,
  'Merkurius merupakan planet terkecil dan terdekat dengan Matahari yang memiliki permukaan berbatu penuh kawah serta perubahan suhu ekstrem.',
  'Merkurius adalah planet terkecil sekaligus planet terdekat dengan Matahari di tata surya. Planet ini memiliki permukaan berbatu yang dipenuhi kawah akibat benturan asteroid dan meteorit selama miliaran tahun.\n\nKarena hampir tidak memiliki atmosfer, Merkurius mengalami perubahan suhu yang sangat ekstrem antara siang dan malam. Suhu permukaannya dapat mencapai 430°C pada siang hari dan turun hingga -180°C pada malam hari.\n\nMeskipun berada paling dekat dengan Matahari, Merkurius bukanlah planet terpanas. Planet ini memiliki inti logam yang sangat besar serta kawah kutub yang selalu berada dalam bayangan dan menyimpan es air.',
  '/assets/images/planets/merkurius.png',
  'https://youtu.be/FbSXQ4axWvM?si=r2MmygHrFFW5EJOR',
  5,
  'published'
),
(
  @topic_planetarium,
  'venus',
  'Venus',
  'Planet Terpanas dengan Efek Rumah Kaca Ekstrem',
  'planetarium',
  3,
  'Venus adalah planet kedua dari Matahari yang memiliki atmosfer karbon dioksida sangat tebal sehingga menjadikannya planet terpanas di Tata Surya.',
  'Venus adalah planet kedua dari Matahari yang dikenal sebagai planet terpanas di tata surya. Meskipun memiliki ukuran yang hampir menyerupai Bumi, Venus memiliki kondisi lingkungan yang sangat ekstrem dengan suhu permukaan yang sangat tinggi.\n\nAtmosfernya yang sangat tebal dan didominasi oleh karbon dioksida menciptakan efek rumah kaca yang kuat, sehingga panas terperangkap di permukaannya. Arah rotasi Venus juga unik karena berputar berlawanan arah dibandingkan mayoritas planet lain (rotasi retrograde).\n\nPermukaannya dipenuhi dataran vulkanik, pegunungan, serta kawah yang menyimpan berbagai sejarah geologis planet ini.',
  '/assets/images/planets/venus.png',
  'https://youtu.be/is06AZ6kRjo?si=GWBsRGe3F0eNms-G',
  5,
  'published'
),
(
  @topic_planetarium,
  'bumi',
  'Bumi',
  'The Planet of Life',
  'planetarium',
  4,
  'Bumi adalah planet ketiga dari Matahari yang menjadi rumah bagi jutaan spesies makhluk hidup berkat kombinasi air cair, atmosfer kaya oksigen, dan medan magnet pelindung.',
  'Bumi adalah oasis yang luar biasa di tengah kosmos yang luas. Atmosfernya yang kaya, air yang melimpah, dan iklim yang stabil menciptakan kondisi yang sempurna bagi berjuta-juta spesies untuk berkembang biak. Sekitar 71% permukaan Bumi ditutupi lautan air cair yang stabil.\n\nAtmosfer Bumi tersusun atas sekitar 78% Nitrogen, 21% Oksigen, dan 1% gas lainnya, dengan lapisan troposfer sebagai tempat terjadinya berbagai fenomena cuaca. Selain itu, medan magnet Bumi membentuk magnetosfer yang melindungi planet dari partikel bermuatan Matahari.\n\nSebuah mahakarya geologi dan biologi yang terus berputar dalam kesunyian, ditemani oleh satu satelit alami bernama Bulan yang memengaruhi pasang surut air laut.',
  '/assets/images/planets/bumi.png',
  'https://youtu.be/EkFrwZb-lfk?si=B0NNUda72WRc3PIT',
  6,
  'published'
),
(
  @topic_planetarium,
  'mars',
  'Mars',
  'Planet Merah dengan Gunung Berapi Terbesar',
  'planetarium',
  5,
  'Mars adalah planet keempat dari Matahari yang dijuluki Planet Merah karena kandungan oksida besi di permukaannya serta memiliki dua satelit alami: Phobos dan Deimos.',
  'Mars adalah planet keempat dari Matahari yang dikenal dengan warna kemerahannya akibat kandungan besi oksida (karat) di permukaannya. Mars merupakan planet gurun yang dingin dengan atmosfer tipis yang didominasi oleh karbon dioksida.\n\nPlanet ini memiliki gunung berapi terbesar di Tata Surya bernama Olympus Mons, lembah ngarai raksasa, kawah tumbukan, dan lapisan es air di kutub maupun di bawah permukaan. Mars juga memiliki dua satelit alami berukuran kecil bernama Phobos dan Deimos.\n\nPara ilmuwan mempelajari Mars secara intensif menggunakan berbagai wahana rover untuk mengetahui sejarah geologisnya dan mencari jejak kemungkinan kehidupan di masa lalu.',
  '/assets/images/planets/mars.png',
  'https://youtu.be/uA3cMFjqfaM?si=xy5evq-LiAYMjW6-',
  5,
  'published'
),
(
  @topic_planetarium,
  'saturnus',
  'Saturnus',
  'Planet Gas Raksasa dengan Cincin Spektakuler',
  'planetarium',
  6,
  'Saturnus merupakan planet keenam dari Matahari yang terkenal dengan sistem cincin es dan batuan yang lebar serta massa jenis rata-ratanya yang lebih kecil daripada air.',
  'Saturnus adalah planet keenam dari Matahari dan planet terbesar kedua di tata surya setelah Jupiter. Saturnus termasuk planet gas raksasa yang tersusun terutama dari hidrogen dan helium, bukan dari batuan padat seperti Bumi. Ciri paling khasnya adalah sistem cincin yang lebar dan terang, yang tersusun dari miliaran partikel es, debu, dan pecahan batuan.\n\nSaturnus berdiameter sekitar 9 kali Bumi, tetapi massa jenisnya lebih rendah daripada air. Rotasinya yang cepat membuat bentuknya agak pepat di kutub dan menggembung di khatulistiwa. Atmosfernya memiliki angin lebih dari 1.000 km/jam serta pola awan heksagon di kutub utara.\n\nSaturnus memiliki lebih dari 140 bulan terkonfirmasi, di antaranya Titan (satelit alami terbesar Saturnus dengan atmosfer tebal) dan Enceladus (yang menyemburkan uap air dari samudra bawah esnya).',
  '/assets/images/planets/saturnus.png',
  'https://youtu.be/vJvcE4brO00?si=hvBh8RiQKCAjbBwy',
  6,
  'published'
),
(
  @topic_planetarium,
  'uranus',
  'Uranus',
  'Raksasa Es dengan Sumbu Rotasi Menyamping',
  'planetarium',
  7,
  'Uranus adalah planet ketujuh dari Matahari yang berwarna biru kehijauan akibat gas metana dan memiliki sumbu rotasi miring sekitar 98 derajat.',
  'Uranus adalah planet ketujuh dari Matahari dan tergolong raksasa es. Atmosfernya yang kaya metana menyerap cahaya merah sehingga planet ini tampak biru kehijauan pucat. Ditemukan oleh William Herschel pada tahun 1781 sebagai planet pertama yang dikenali dengan teleskop, Uranus berdiameter sekitar empat kali Bumi.\n\nSumbu rotasinya miring sekitar 98 derajat sehingga planet ini seolah berputar menyamping di orbitnya. Kutubnya bergantian menghadap Matahari selama sekitar 42 tahun, menciptakan musim yang sangat ekstrem.\n\nUranus dikelilingi 13 cincin tipis yang gelap dan lebih dari 27 satelit alami seperti Titania, Oberon, dan Miranda. Hingga kini baru wahana Voyager 2 yang pernah mengunjunginya pada tahun 1986.',
  '/assets/images/planets/uranus.png',
  'https://youtu.be/fA1SDVnYASc?si=lax3QZIVh0IzIUwR',
  6,
  'published'
),
(
  @topic_planetarium,
  'neptunus',
  'Neptunus',
  'Raksasa Es Terjauh dengan Angin Superkencang',
  'planetarium',
  8,
  'Neptunus adalah planet kedelapan sekaligus terjauh dari Matahari yang berwarna biru pekat dengan kecepatan angin tertinggi di Tata Surya.',
  'Neptunus adalah planet kedelapan dan terjauh dari Matahari. Planet ini tergolong raksasa es, yaitu planet besar yang tersusun dari campuran air, amonia, dan metana yang membeku di bawah tekanan sangat tinggi. Warna birunya berasal dari metana di atmosfer yang menyerap cahaya merah.\n\nPlanet ini ditemukan pada tahun 1846 lewat perhitungan matematika setelah para astronom melihat penyimpangan orbit Uranus. Neptunus juga merupakan dunia paling berangin di tata surya dengan kecepatan angin mencapai sekitar 2.000 km/jam serta badai raksasa seperti Great Dark Spot yang diamati Voyager 2 pada 1989.\n\nNeptunus memiliki 5 cincin tipis dan 16 satelit alami yang telah dikenali. Yang terbesar adalah Triton, yang mengorbit berlawanan arah dengan rotasi Neptunus.',
  '/assets/images/planets/neptunus.png',
  'https://youtu.be/zkf-7vVpHF8?si=wAarWDV0pPlKGMNg',
  6,
  'published'
),
(
  @topic_articles,
  'mengenal-struktur-tata-surya',
  'Mengenal Struktur dan Dinamika Tata Surya',
  'Dari Planet Terestrial Hingga Sabuk Kuiper',
  'article',
  1,
  'Panduan lengkap memahami pengelompokan planet berbatu, raksasa gas, raksasa es, serta hukum gravitasi yang menjaga keseimbangan orbit di Tata Surya.',
  'Tata Surya terbentuk sekitar 4,6 miliar tahun lalu dari awan gas dan debu raksasa (nebula surya). Sebagian besar massa terkumpul di pusat membentuk Matahari, sementara sisa materi membentuk cakram akresi yang melahirkan planet-planet.\n\nEmpat planet bagian dalam—Merkurius, Venus, Bumi, dan Mars—dikenal sebagai planet terestrial karena permukaannya tersusun atas batuan dan logam padat. Di luar sabuk asteroid terdapat raksasa gas (Jupiter dan Saturnus) yang didominasi hidrogen dan helium, serta raksasa es (Uranus dan Neptunus) yang kaya air, amonia, dan metana.\n\nSeluruh anggota Tata Surya terikat oleh gaya gravitasi Matahari sehingga bergerak dalam lintasan orbit elips sesuai Hukum Kepler.',
  '/assets/images/articles/tata-surya.png',
  NULL,
  5,
  'published'
),
(
  @topic_articles,
  'fenomena-aurora-dan-badai-matahari',
  'Bagaimana Badai Matahari Menciptakan Aurora di Bumi',
  'Interaksi Angin Surya dan Magnetosfer',
  'article',
  2,
  'Mempelajari hubungan antara korona Matahari, angin surya, medan magnet Bumi, dan pancaran cahaya aurora di wilayah kutub.',
  'Setiap detik, Matahari memancarkan aliran partikel bermuatan listrik berkecepatan tinggi yang disebut angin surya. Ketika terjadi lontaran massa korona atau badai Matahari, aliran partikel tersebut mengarah ke planet-planet termasuk Bumi.\n\nBeruntung, Bumi memiliki perisai magnet alami yang disebut magnetosfer. Sebagian besar partikel bermuatan dibelokkan, namun sebagian kecil diarahkan menuju wilayah kutub utara dan selatan.\n\nSaat partikel bermuatan bertumbukan dengan atom oksigen dan nitrogen di atmosfer atas Bumi, energi dilepaskan sebagai cahaya berwarna hijau, merah, dan ungu yang kita kenal sebagai Aurora Borealis dan Aurora Australis.',
  '/assets/images/articles/aurora.png',
  NULL,
  4,
  'published'
),
(
  @topic_articles,
  'eksplorasi-antariksa-voyager-hingga-jwst',
  'Jejak Eksplorasi Antariksa: Dari Voyager 2 Hingga Teleskop James Webb',
  'Teknologi Pengamatan Kosmos Modern',
  'article',
  3,
  'Mengulas kontribusi wahana antariksa legendaris yang mengungkap rahasia planet luar hingga kedalaman galaksi jauh.',
  'Pengetahuan modern kita tentang planet-planet luar tidak terlepas dari misi Voyager 2 yang diluncurkan pada tahun 1977. Wahana ini menjadi satu-satunya misi manusia yang pernah melintasi Uranus (1986) dan Neptunus (1989) secara langsung.\n\nDi era modern, wahana rover di Mars meneliti komposisi batuan oksida besi dan jejak air purba, sementara teleskop antariksa inframerah seperti James Webb Space Telescope (JWST) mengamati atmosfer eksoplanet dan kelahiran bintang di galaksi terjauh.\n\nIntegrasi data observasi ini terus membuka wawasan baru tentang asal-usul Tata Surya dan peluang keberadaan lingkungan layak huni di luar Bumi.',
  '/assets/images/articles/eksplorasi.png',
  NULL,
  5,
  'published'
);

-- ----------------------------------------------------------------------------
-- 3. Celestial Profiles (Telemetry Data from Figma)
-- ----------------------------------------------------------------------------
INSERT INTO `celestial_profiles`
(`material_id`, `sector_name`, `planet_label`, `distance_label`, `distance_value`, `rotation_time`, `revolution_time`, `temperature_info`, `atmosphere_info`, `geography_info`, `water_info`, `highlight_fact_label`, `highlight_fact_value`) VALUES
(
  (SELECT `id` FROM `learning_materials` WHERE `slug` = 'matahari' LIMIT 1),
  'SEKTOR MATAHARI', 'MATAHARI', 'Distance from Earth', '150 Juta km', '25 Hari', '4,6 Miliar Tahun (Usia)',
  'Inti: sekitar 15 juta °C | Permukaan (fotosfer): sekitar 5.500°C | Korona: lebih dari 1 juta °C',
  'Komposisi: sekitar 73% Hidrogen, 25% Helium, 2% unsur lain (oksigen, karbon, neon, besi, dll.)',
  'Tidak memiliki permukaan padat. Struktur lapisannya: inti, zona radiatif, zona konveksi, fotosfer, kromosfer, dan korona',
  'Matahari tidak memiliki air. Suhunya yang sangat tinggi membuat molekul air tidak bisa bertahan, kecuali jejak uap air di bintik Matahari yang lebih dingin.',
  'ATMOSPHERE MATAHARI', '73% Hidrogen, 25% Helium, 2% unsur lain'
),
(
  (SELECT `id` FROM `learning_materials` WHERE `slug` = 'merkurius' LIMIT 1),
  'SEKTOR MERKURIUS', 'PLANET MERKURIUS', 'Distance from Sun', '57,9 Juta km', '59 Hari Bumi', '88 Hari Bumi',
  'Suhu permukaan: -180°C hingga 430°C. Perubahan suhu yang ekstrem terjadi karena Merkurius hampir tidak memiliki atmosfer untuk mempertahankan panas.',
  'Komposisi: Eksosfer yang sangat tipis, terdiri dari oksigen, natrium, hidrogen, helium, dan kalium.',
  'Permukaannya dipenuhi kawah tumbukan, dataran berbatu, tebing curam, dan cekungan besar akibat benturan benda langit.',
  'Merkurius memiliki es air yang tersimpan di kawah-kawah kutub yang selalu berada dalam bayangan dan tidak terkena sinar Matahari secara langsung.',
  'EKSOSFER MERKURIUS', 'Sangat tipis (Oksigen, Natrium, Hidrogen, Helium)'
),
(
  (SELECT `id` FROM `learning_materials` WHERE `slug` = 'venus' LIMIT 1),
  'SEKTOR VENUS', 'PLANET VENUS', 'Distance from Sun', '108,2 Juta km', '243 Hari Bumi', '225 Hari Bumi',
  'Suhu rata-rata: 465°C. Venus merupakan planet terpanas di tata surya akibat efek rumah kaca yang sangat kuat.',
  'Komposisi: 96,5% Karbon Dioksida dan 3,5% Nitrogen, disertai sejumlah kecil gas lainnya.',
  'Permukaannya didominasi oleh dataran vulkanik, pegunungan, kawah tumbukan, serta berbagai bentang alam hasil aktivitas geologis.',
  'Venus hampir tidak memiliki air. Planet ini memiliki permukaan yang sangat kering dan hanya mengandung sedikit uap air di atmosfernya.',
  'ATMOSPHERE VENUS', '96,5% Karbon Dioksida dan 3,5% Nitrogen'
),
(
  (SELECT `id` FROM `learning_materials` WHERE `slug` = 'bumi' LIMIT 1),
  'SEKTOR BUMI', 'PLANET BUMI', 'Distance from Sun', '150 Juta km', '24 Jam', '365 Hari',
  'Rata-rata: 15°C | Kisaran: -88°C hingga 58°C',
  'Komposisi: 78% Nitrogen, 21% Oksigen, 1% Gas Lainnya',
  'Permukaan: 70% Air, 30% Daratan',
  'Bumi adalah satu-satunya planet yang diketahui memiliki air dalam bentuk cair yang stabil dan melimpah di permukaannya.',
  'PERMUKAAN BUMI', '70% Air dan 30% Daratan'
),
(
  (SELECT `id` FROM `learning_materials` WHERE `slug` = 'mars' LIMIT 1),
  'SEKTOR MARS', 'PLANET MARS', 'Distance from Sun', '227,9 Juta km', '24 Jam 37 Menit', '687 Hari Bumi',
  '-65°C (Suhu Rata-Rata)',
  '95% Karbon Dioksida, 2,7% Nitrogen, 1,6% Argon',
  'Gunung Berapi, Ngarai, Pegunungan, dan Kawah',
  'Es air di kutub dan di bawah permukaan Mars.',
  'ATMOSPHERE MARS', '95% Karbon Dioksida, 2,7% Nitrogen, 1,6% Argon'
),
(
  (SELECT `id` FROM `learning_materials` WHERE `slug` = 'saturnus' LIMIT 1),
  'SEKTOR SATURNUS', 'PLANET SATURNUS', 'Distance from Sun', '1,4 Miliar km', '10,7 Jam', '29,5 Tahun',
  'Rata-rata: -178°C | Kisaran: -185°C hingga -140°C (pada lapisan awan atas)',
  'Komposisi: 96% Hidrogen, 3% Helium, 1% Gas Lainnya (metana, amonia, dll.)',
  'Tidak memiliki permukaan padat, tersusun atas gas dan cairan dengan inti berbatu di bagian dalam.',
  'Tidak ada air cair di permukaannya. Air hadir dalam bentuk es, terutama pada cincin dan bulan-bulannya seperti Enceladus yang menyimpan samudra bawah permukaan.',
  'ATMOSPHERE SATURNUS', '96% Hidrogen, 3% Helium, 1% Gas Lainnya'
),
(
  (SELECT `id` FROM `learning_materials` WHERE `slug` = 'uranus' LIMIT 1),
  'SEKTOR URANUS', 'PLANET URANUS', 'Distance from Sun', '2,9 Miliar km', '17 Jam', '84 Tahun',
  'Rata-rata: -195°C | Salah satu atmosfer terdingin di tata surya (minimum sekitar -224°C)',
  'Komposisi: 83% Hidrogen, 15% Helium, 2% Metana',
  'Permukaan: Tidak ada permukaan padat. Terdiri dari lapisan gas dan es air, amonia, serta metana di atas inti berbatu.',
  'Uranus menyimpan air dalam jumlah besar, tetapi dalam bentuk es panas dan padat di lapisan dalamnya, bercampur dengan amonia dan metana.',
  'ATMOSPHERE URANUS', '83% Hidrogen, 15% Helium, 2% Metana'
),
(
  (SELECT `id` FROM `learning_materials` WHERE `slug` = 'neptunus' LIMIT 1),
  'SEKTOR NEPTUNUS', 'PLANET NEPTUNUS', 'Distance from Sun', '4,5 Miliar km', '16 Jam', '165 Tahun',
  'Rata-rata: sekitar -214°C | Salah satu tempat terdingin di tata surya',
  'Komposisi: 80% Hidrogen, 19% Helium, 1% Metana',
  'Permukaan: Tidak ada daratan padat. Bagian luarnya berupa gas, lalu semakin dalam berubah menjadi lapisan es panas dan padat di atas inti berbatu.',
  'Neptunus menyimpan air dalam jumlah besar di lapisan dalam planet sebagai es yang sangat panas dan padat bercampur amonia dan metana.',
  'ATMOSPHERE NEPTUNUS', '80% Hidrogen, 19% Helium, 1% Metana'
);

-- ----------------------------------------------------------------------------
-- 4. Quizzes (8 Modules x 10 Questions each = 80 Questions)
-- ----------------------------------------------------------------------------
INSERT INTO `quizzes` (`material_id`, `topic_id`, `slug`, `title`, `description`, `passing_score`, `time_limit_minutes`, `max_attempts`, `status`) VALUES
((SELECT `id` FROM `learning_materials` WHERE `slug` = 'bumi' LIMIT 1), @topic_planetarium, 'quiz-bumi', 'Quiz Sektor Bumi', 'Evaluasi pemahaman mengenai struktur, atmosfer, satelit alami, dan karakteristik Planet Bumi.', 70.00, 15, NULL, 'published'),
((SELECT `id` FROM `learning_materials` WHERE `slug` = 'mars' LIMIT 1), @topic_planetarium, 'quiz-mars', 'Quiz Sektor Mars', 'Evaluasi pemahaman mengenai karakteristik geologi, atmosfer, dan satelit alami Planet Mars.', 70.00, 15, NULL, 'published'),
((SELECT `id` FROM `learning_materials` WHERE `slug` = 'venus' LIMIT 1), @topic_planetarium, 'quiz-venus', 'Quiz Sektor Venus', 'Evaluasi pemahaman mengenai efek rumah kaca, rotasi retrograde, dan karakteristik Planet Venus.', 70.00, 15, NULL, 'published'),
((SELECT `id` FROM `learning_materials` WHERE `slug` = 'merkurius' LIMIT 1), @topic_planetarium, 'quiz-merkurius', 'Quiz Sektor Merkurius', 'Evaluasi pemahaman mengenai orbit, suhu ekstrem, eksosfer, dan permukaan Planet Merkurius.', 70.00, 15, NULL, 'published'),
((SELECT `id` FROM `learning_materials` WHERE `slug` = 'saturnus' LIMIT 1), @topic_planetarium, 'quiz-saturnus', 'Quiz Sektor Saturnus', 'Evaluasi pemahaman mengenai sistem cincin, massa jenis, atmosfer, dan bulan-bulan Saturnus.', 70.00, 15, NULL, 'published'),
((SELECT `id` FROM `learning_materials` WHERE `slug` = 'uranus' LIMIT 1), @topic_planetarium, 'quiz-uranus', 'Quiz Sektor Uranus', 'Evaluasi pemahaman mengenai komposisi metana, kemiringan sumbu rotasi, dan penemuan Uranus.', 70.00, 15, NULL, 'published'),
((SELECT `id` FROM `learning_materials` WHERE `slug` = 'neptunus' LIMIT 1), @topic_planetarium, 'quiz-neptunus', 'Quiz Sektor Neptunus', 'Evaluasi pemahaman mengenai badai angin superkencang, Triton, dan orbit Planet Neptunus.', 70.00, 15, NULL, 'published'),
((SELECT `id` FROM `learning_materials` WHERE `slug` = 'matahari' LIMIT 1), @topic_planetarium, 'quiz-matahari', 'Quiz Sektor Matahari', 'Evaluasi pemahaman mengenai fusi nuklir, lapisan fotosfer hingga korona, dan gravitasi Matahari.', 70.00, 15, NULL, 'published');

-- Helper procedure-free approach: insert questions per quiz using @quiz_id and LAST_INSERT_ID()
-- ========================== QUIZ BUMI (10 Soal) ==========================
SET @q_bumi = (SELECT `id` FROM `quizzes` WHERE `slug` = 'quiz-bumi' LIMIT 1);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_bumi, 'Bumi merupakan planet ketiga dari Matahari dan menjadi tempat tinggal berbagai makhluk hidup karena memiliki kondisi lingkungan yang mendukung kehidupan. Berapakah diameter rata-rata planet Bumi?', 'sedang', 150, 'Diameter rata-rata Bumi sekitar 12.742 km (jari-jarinya sekitar 6.371 km).', 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '6.371 KM', 0, 1), (@qid, 'B', '12.742 KM', 1, 2), (@qid, 'C', '20.000 KM', 0, 3), (@qid, 'D', '50.000 KM', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_bumi, 'Permukaan Bumi terdiri atas daratan dan perairan, tetapi sebagian besar wilayahnya ditutupi oleh lautan. Berapa persen kira-kira permukaan Bumi yang tertutup oleh air?', 'mudah', 100, 'Sekitar 71% permukaan Bumi ditutupi oleh perairan (lautan), dan sisanya berupa daratan.', 2);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '30%', 0, 1), (@qid, 'B', '50%', 0, 2), (@qid, 'C', '71%', 1, 3), (@qid, 'D', '90%', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_bumi, 'Bumi memiliki atmosfer yang berfungsi melindungi kehidupan serta mengatur kondisi cuaca. Pada lapisan atmosfer manakah sebagian besar fenomena cuaca seperti hujan, awan, dan angin terjadi?', 'sedang', 150, 'Troposfer adalah lapisan atmosfer terbawah tempat berlangsungnya hampir seluruh fenomena cuaca.', 3);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Stratosfer', 0, 1), (@qid, 'B', 'Troposfer', 1, 2), (@qid, 'C', 'Mesosfer', 0, 3), (@qid, 'D', 'Termosfer', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_bumi, 'Bumi memiliki satu satelit alami yang selalu mengelilinginya dan memberikan pengaruh terhadap pasang surut air laut. Apa nama satelit alami tersebut?', 'mudah', 100, 'Bulan adalah satu-satunya satelit alami Bumi dan gaya gravitasinya memengaruhi pasang surut air laut.', 4);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Phobos', 0, 1), (@qid, 'B', 'Titan', 0, 2), (@qid, 'C', 'Europa', 0, 3), (@qid, 'D', 'Bulan', 1, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_bumi, 'Bumi memiliki medan magnet yang berfungsi melindungi planet dari sebagian besar partikel bermuatan yang berasal dari Matahari. Apa nama wilayah perlindungan yang terbentuk akibat medan magnet Bumi tersebut?', 'sulit', 200, 'Magnetosfer adalah wilayah di sekitar Bumi yang dikendalikan oleh medan magnet Bumi untuk menahan angin surya.', 5);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Atmosfer', 0, 1), (@qid, 'B', 'Hidrosfer', 0, 2), (@qid, 'C', 'Magnetosfer', 1, 3), (@qid, 'D', 'Litosfer', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_bumi, 'Gas apakah yang memiliki komposisi paling besar di atmosfer Bumi sehingga mencapai sekitar 78%?', 'mudah', 100, 'Atmosfer Bumi terdiri atas sekitar 78% Nitrogen, 21% Oksigen, dan 1% gas lainnya.', 6);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Nitrogen', 1, 1), (@qid, 'B', 'Oksigen', 0, 2), (@qid, 'C', 'Karbon dioksida', 0, 3), (@qid, 'D', 'Helium', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_bumi, 'Berapa lama waktu yang dibutuhkan Bumi untuk melakukan satu kali rotasi penuh pada porosnya?', 'mudah', 100, 'Satu kali rotasi penuh Bumi membutuhkan waktu sekitar 24 jam (1 hari).', 7);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '12 Jam', 0, 1), (@qid, 'B', '24 Jam', 1, 2), (@qid, 'C', '59 Hari', 0, 3), (@qid, 'D', '365 Hari', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_bumi, 'Berapakah jarak rata-rata planet Bumi dari Matahari?', 'sedang', 150, 'Jarak rata-rata Bumi ke Matahari sekitar 150 juta kilometer (1 Satuan Astronomi).', 8);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '57,9 Juta km', 0, 1), (@qid, 'B', '108,2 Juta km', 0, 2), (@qid, 'C', '150 Juta km', 1, 3), (@qid, 'D', '227,9 Juta km', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_bumi, 'Waktu yang dibutuhkan Bumi untuk menyelesaikan satu kali revolusi mengelilingi Matahari adalah sekitar...', 'mudah', 100, 'Revolusi Bumi mengelilingi Matahari membutuhkan waktu sekitar 365 hari (1 tahun).', 9);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '88 Hari', 0, 1), (@qid, 'B', '225 Hari', 0, 2), (@qid, 'C', '365 Hari', 1, 3), (@qid, 'D', '687 Hari', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_bumi, 'Lapisan stratosfer di atmosfer Bumi memiliki peran penting bagi kehidupan karena mengandung lapisan pelindung radiasi ultraviolet. Apa nama lapisan tersebut?', 'sedang', 150, 'Lapisan ozon (O3) berada di stratosfer dan menyerap sebagian besar radiasi ultraviolet Matahari.', 10);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Lapisan Ozon', 1, 1), (@qid, 'B', 'Lapisan Ionosfer', 0, 2), (@qid, 'C', 'Lapisan Eksosfer', 0, 3), (@qid, 'D', 'Lapisan Fotosfer', 0, 4);

-- ========================== QUIZ MARS (10 Soal) ==========================
SET @q_mars = (SELECT `id` FROM `quizzes` WHERE `slug` = 'quiz-mars' LIMIT 1);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_mars, 'Mars merupakan planet keempat dari Matahari. Planet ini memiliki permukaan yang tampak berwarna kemerahan jika diamati dari luar angkasa. Apa julukan yang diberikan kepada planet Mars?', 'mudah', 100, 'Mars dijuluki Planet Merah karena warna permukaannya yang kemerahan.', 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Planet Biru', 0, 1), (@qid, 'B', 'Planet Cincin', 0, 2), (@qid, 'C', 'Planet Merah', 1, 3), (@qid, 'D', 'Planet Terpanas', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_mars, 'Permukaan Mars terlihat berwarna merah kecokelatan karena mengandung banyak material yang mengalami proses oksidasi. Senyawa apakah yang menjadi penyebab warna merah pada permukaan Mars?', 'sedang', 150, 'Kandungan oksida besi (karat) pada debu dan batuan Mars memberikan warna kemerahan yang khas.', 2);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Oksida Besi', 1, 1), (@qid, 'B', 'Karbon dioksida', 0, 2), (@qid, 'C', 'Hidrogen', 0, 3), (@qid, 'D', 'Nitrogen', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_mars, 'Mars memiliki salah satu gunung berapi terbesar dalam Tata Surya. Keberadaan gunung tersebut menjadi bukti bahwa Mars pernah memiliki aktivitas vulkanik yang kuat. Apakah nama gunung berapi tersebut?', 'sedang', 150, 'Olympus Mons adalah gunung berapi perisai terbesar di Tata Surya dengan tinggi sekitar tiga kali Gunung Everest.', 3);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Gunung Everest', 0, 1), (@qid, 'B', 'Olympus Mons', 1, 2), (@qid, 'C', 'Mauna Loa', 0, 3), (@qid, 'D', 'Kilimanjaro', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_mars, 'Mars mempunyai satelit alami yang mengorbit planet tersebut dengan ukuran kecil dan bentuk tidak beraturan. Berapakah jumlah satelit alami yang dimiliki Mars?', 'mudah', 100, 'Mars memiliki 2 satelit alami berukuran kecil.', 4);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Satu', 0, 1), (@qid, 'B', 'Tiga', 0, 2), (@qid, 'C', 'Empat', 0, 3), (@qid, 'D', 'Dua', 1, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_mars, 'Mars memiliki dua satelit alami yang ditemukan oleh astronom Asaph Hall pada tahun 1877. Apa nama kedua satelit alami tersebut?', 'sedang', 150, 'Dua satelit alami Mars adalah Phobos dan Deimos.', 5);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Europa dan Titan', 0, 1), (@qid, 'B', 'Ganymede dan Callisto', 0, 2), (@qid, 'C', 'Phobos dan Deimos', 1, 3), (@qid, 'D', 'Io dan Triton', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_mars, 'Gas apakah yang menyusun sekitar 95% atmosfer tipis planet Mars?', 'sedang', 150, 'Atmosfer Mars terdiri atas 95% Karbon Dioksida, 2,7% Nitrogen, dan 1,6% Argon.', 6);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Oksigen', 0, 1), (@qid, 'B', 'Karbon Dioksida', 1, 2), (@qid, 'C', 'Metana', 0, 3), (@qid, 'D', 'Helium', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_mars, 'Berapa lama waktu revolusi Mars untuk mengelilingi Matahari satu kali putaran?', 'sulit', 200, 'Mars menyelesaikan satu kali revolusi mengelilingi Matahari dalam waktu sekitar 687 hari Bumi.', 7);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '88 Hari Bumi', 0, 1), (@qid, 'B', '225 Hari Bumi', 0, 2), (@qid, 'C', '365 Hari Bumi', 0, 3), (@qid, 'D', '687 Hari Bumi', 1, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_mars, 'Lama waktu rotasi Mars pada porosnya hampir mirip dengan Bumi, yaitu sekitar...', 'sedang', 150, 'Mars berotasi pada porosnya selama sekitar 24 jam 37 menit.', 8);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '10,7 Jam', 0, 1), (@qid, 'B', '16 Jam', 0, 2), (@qid, 'C', '24 Jam 37 Menit', 1, 3), (@qid, 'D', '59 Hari', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_mars, 'Dalam bentuk apakah sebagian besar air ditemukan di planet Mars saat ini?', 'mudah', 100, 'Air di Mars saat ini ditemukan dalam bentuk es di wilayah kutub dan di bawah permukaan tanah.', 9);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Es di kutub dan bawah permukaan', 1, 1), (@qid, 'B', 'Lautan cair yang luas', 0, 2), (@qid, 'C', 'Awan hujan setiap hari', 0, 3), (@qid, 'D', 'Sungai lava cair', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_mars, 'Berapakah jarak rata-rata planet Mars dari Matahari?', 'sulit', 200, 'Jarak rata-rata Mars ke Matahari adalah sekitar 227,9 juta km.', 10);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '108,2 Juta km', 0, 1), (@qid, 'B', '150 Juta km', 0, 2), (@qid, 'C', '227,9 Juta km', 1, 3), (@qid, 'D', '1,4 Miliar km', 0, 4);

-- ========================== QUIZ VENUS (10 Soal) ==========================
SET @q_venus = (SELECT `id` FROM `quizzes` WHERE `slug` = 'quiz-venus' LIMIT 1);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_venus, 'Venus memiliki atmosfer yang sangat tebal sehingga mampu memerangkap panas dalam jumlah besar. Akibatnya, suhu permukaan Venus jadi sangat tinggi. Apa julukan yang tepat untuk Venus berdasarkan hal tersebut?', 'mudah', 100, 'Dengan suhu rata-rata sekitar 465°C, Venus adalah planet terpanas di Tata Surya.', 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Planet Merah', 0, 1), (@qid, 'B', 'Planet Biru', 0, 2), (@qid, 'C', 'Planet Terpanas', 1, 3), (@qid, 'D', 'Planet Cincin', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_venus, 'Sebagian besar atmosfer Venus tersusun atas gas yang menyebabkan efek rumah kaca. Gas apakah yang paling banyak menyusun atmosfer Venus?', 'mudah', 100, 'Sekitar 96,5% atmosfer Venus tersusun atas gas karbon dioksida.', 2);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Oksigen', 0, 1), (@qid, 'B', 'Karbon dioksida', 1, 2), (@qid, 'C', 'Hidrogen', 0, 3), (@qid, 'D', 'Nitrogen', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_venus, 'Walaupun terlihat seperti bintang, Venus sebenarnya bukan bintang karena tidak menghasilkan cahaya sendiri. Mengapa Venus dapat terlihat sangat terang ketika diamati dari Bumi?', 'sedang', 150, 'Awan tebal di atmosfer Venus sangat efektif memantulkan cahaya Matahari.', 3);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Menghasilkan cahaya sendiri', 0, 1), (@qid, 'B', 'Permukaan memancarkan api', 0, 2), (@qid, 'C', 'Memantulkan cahaya Matahari', 1, 3), (@qid, 'D', 'Bagian dari Matahari', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_venus, 'Venus memiliki keunikan karena arah rotasinya berlawanan dengan kebanyakan planet lainnya. Gerakan rotasi yang berlawanan arah seperti yang terjadi pada Venus dikenal dengan istilah apakah?', 'sedang', 150, 'Rotasi retrograde berarti planet berputar berlawanan arah dengan mayoritas planet di Tata Surya.', 4);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Revolusi', 0, 1), (@qid, 'B', 'Rotasi Retrograde', 1, 2), (@qid, 'C', 'Gravitasi', 0, 3), (@qid, 'D', 'Rotasi Normal', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_venus, 'Setiap planet memiliki satelit alami yang jumlahnya berbeda-beda. Berapakah jumlah satelit alami Venus?', 'mudah', 100, 'Sama seperti Merkurius, Venus tidak memiliki satelit alami.', 5);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Satu', 0, 1), (@qid, 'B', 'Empat', 0, 2), (@qid, 'C', 'Dua', 0, 3), (@qid, 'D', 'Tidak ada', 1, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_venus, 'Berapakah suhu rata-rata permukaan planet Venus akibat efek rumah kaca yang sangat kuat?', 'sedang', 150, 'Suhu rata-rata permukaan Venus mencapai sekitar 465°C, cukup panas untuk melelehkan timbal.', 6);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '15°C', 0, 1), (@qid, 'B', '150°C', 0, 2), (@qid, 'C', '465°C', 1, 3), (@qid, 'D', '-65°C', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_venus, 'Venus menempati urutan planet keberapa dari Matahari?', 'mudah', 100, 'Venus merupakan planet kedua dari Matahari setelah Merkurius.', 7);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Pertama', 0, 1), (@qid, 'B', 'Kedua', 1, 2), (@qid, 'C', 'Ketiga', 0, 3), (@qid, 'D', 'Keempat', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_venus, 'Fakta unik mengenai Venus adalah satu hari rotasinya lebih lama daripada satu tahun revolusinya. Berapa lama waktu rotasi Venus?', 'sulit', 200, 'Venus membutuhkan sekitar 243 hari Bumi untuk berotasi satu kali, sementara revolusinya hanya 225 hari Bumi.', 8);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '24 Jam', 0, 1), (@qid, 'B', '59 Hari Bumi', 0, 2), (@qid, 'C', '243 Hari Bumi', 1, 3), (@qid, 'D', '365 Hari Bumi', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_venus, 'Bentang alam apa yang paling mendominasi permukaan planet Venus?', 'sedang', 150, 'Permukaan Venus didominasi oleh dataran vulkanik, pegunungan, dan kawah tumbukan.', 9);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Lautan es abadi', 0, 1), (@qid, 'B', 'Dataran vulkanik dan pegunungan', 1, 2), (@qid, 'C', 'Hutan tropis', 0, 3), (@qid, 'D', 'Samudra air cair', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_venus, 'Berapakah jarak rata-rata planet Venus dari Matahari?', 'sulit', 200, 'Jarak rata-rata Venus dari Matahari sekitar 108,2 juta km.', 10);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '57,9 Juta km', 0, 1), (@qid, 'B', '108,2 Juta km', 1, 2), (@qid, 'C', '150 Juta km', 0, 3), (@qid, 'D', '227,9 Juta km', 0, 4);

-- ========================== QUIZ MERKURIUS (10 Soal) ==========================
SET @q_merkurius = (SELECT `id` FROM `quizzes` WHERE `slug` = 'quiz-merkurius' LIMIT 1);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_merkurius, 'Merkurius memiliki waktu revolusi yang sangat singkat dibandingkan planet lainnya. Berapa lama waktu yang dibutuhkan Merkurius untuk mengelilingi Matahari satu kali?', 'mudah', 100, 'Merkurius mengelilingi Matahari hanya dalam waktu 88 hari Bumi.', 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '88 hari', 1, 1), (@qid, 'B', '225 hari', 0, 2), (@qid, 'C', '365 hari', 0, 3), (@qid, 'D', '687 hari', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_merkurius, 'Merkurius dikenal sebagai planet yang memiliki perubahan suhu sangat ekstrem antara siang dan malam. Apa faktor utama yang menyebabkan perubahan suhu ekstrem tersebut?', 'sedang', 150, 'Karena hampir tidak memiliki atmosfer, panas dari Matahari langsung hilang saat malam tiba.', 2);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Sangat jauh dari Matahari', 0, 1), (@qid, 'B', 'Tidak memiliki satelit alami', 0, 2), (@qid, 'C', 'Hampir tidak memiliki atmosfer', 1, 3), (@qid, 'D', 'Permukaannya tertutup lautan', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_merkurius, 'Bentuk permukaan Merkurius sekilas menyerupai Bulan karena bekas tumbukan yang masih terlihat hingga sekarang. Apakah nama bentuk permukaan yang banyak ditemukan di planet Merkurius tersebut?', 'mudah', 100, 'Permukaan Merkurius dipenuhi kawah akibat tumbukan asteroid dan meteoroid selama miliaran tahun.', 3);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Lembah', 0, 1), (@qid, 'B', 'Kawah', 1, 2), (@qid, 'C', 'Lautan', 0, 3), (@qid, 'D', 'Hutan', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_merkurius, 'Dalam Tata Surya, setiap planet memiliki jumlah satelit alami yang berbeda-beda. Berapakah jumlah satelit alami yang dimiliki Merkurius?', 'mudah', 100, 'Merkurius tidak memiliki satelit alami karena gravitasinya kecil dan sangat dekat dengan Matahari.', 4);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Satu', 0, 1), (@qid, 'B', 'Dua', 0, 2), (@qid, 'C', 'Tiga', 0, 3), (@qid, 'D', 'Tidak ada', 1, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_merkurius, 'Planet Merkurius memiliki inti logam yang sangat besar. Berdasarkan urutan ukuran planet dalam Tata Surya, Merkurius menempati posisi sebagai planet apakah?', 'mudah', 100, 'Merkurius adalah planet terkecil di antara delapan planet Tata Surya.', 5);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Planet terbesar', 0, 1), (@qid, 'B', 'Planet terkecil', 1, 2), (@qid, 'C', 'Planet terpanas', 0, 3), (@qid, 'D', 'Planet terjauh', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_merkurius, 'Berapakah kisaran suhu permukaan planet Merkurius antara malam dan siang hari?', 'sedang', 150, 'Suhu Merkurius berkisar dari -180°C pada malam hari hingga 430°C pada siang hari.', 6);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '-88°C hingga 58°C', 0, 1), (@qid, 'B', '-180°C hingga 430°C', 1, 2), (@qid, 'C', '0°C hingga 100°C', 0, 3), (@qid, 'D', '-224°C hingga -140°C', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_merkurius, 'Lapisan gas sangat tipis yang menyelubungi Merkurius dan terdiri dari oksigen, natrium, hidrogen, helium, serta kalium disebut...', 'sulit', 200, 'Merkurius tidak memiliki atmosfer sejati, melainkan eksosfer yang sangat tipis.', 7);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Troposfer', 0, 1), (@qid, 'B', 'Eksosfer', 1, 2), (@qid, 'C', 'Korona', 0, 3), (@qid, 'D', 'Stratosfer', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_merkurius, 'Berapa lama waktu yang diperlukan Merkurius untuk menyelesaikan satu kali rotasi pada porosnya?', 'sulit', 200, 'Merkurius berotasi sangat lambat, yakni sekitar 59 hari Bumi untuk satu putaran.', 8);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '24 Jam', 0, 1), (@qid, 'B', '16 Jam', 0, 2), (@qid, 'C', '59 Hari Bumi', 1, 3), (@qid, 'D', '243 Hari Bumi', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_merkurius, 'Di bagian manakah es air dapat bertahan di planet Merkurius meskipun jaraknya dekat dengan Matahari?', 'sedang', 150, 'Kawah di kutub Merkurius selalu berada dalam bayangan abadi sehingga dapat menyimpan es air.', 9);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Di khatulistiwa saat siang hari', 0, 1), (@qid, 'B', 'Di kawah kutub yang selalu terbayangi', 1, 2), (@qid, 'C', 'Di awan atmosfernya', 0, 3), (@qid, 'D', 'Di cincin esnya', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_merkurius, 'Berapakah jarak rata-rata planet Merkurius dari Matahari?', 'sedang', 150, 'Merkurius mengorbit Matahari pada jarak rata-rata sekitar 57,9 juta km.', 10);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '57,9 Juta km', 1, 1), (@qid, 'B', '108,2 Juta km', 0, 2), (@qid, 'C', '150 Juta km', 0, 3), (@qid, 'D', '227,9 Juta km', 0, 4);

-- ========================== QUIZ SATURNUS (10 Soal) ==========================
SET @q_saturnus = (SELECT `id` FROM `quizzes` WHERE `slug` = 'quiz-saturnus' LIMIT 1);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_saturnus, 'Saturnus merupakan planet keenam dari Matahari dan menjadi salah satu planet yang paling mudah dikenali melalui pengamatan teleskop. Apakah julukan yang diberikan kepada planet Saturnus?', 'mudah', 100, 'Saturnus dijuluki Planet Cincin karena memiliki sistem cincin paling lebar dan mencolok.', 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Planet cincin', 1, 1), (@qid, 'B', 'Planet terbesar', 0, 2), (@qid, 'C', 'Planet terluar', 0, 3), (@qid, 'D', 'Planet terkecil', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_saturnus, 'Sistem cincin Saturnus terdiri dari miliaran partikel dengan ukuran yang berbeda-beda. Material apakah yang menyusun cincin Saturnus?', 'mudah', 100, 'Cincin Saturnus tersusun atas miliaran partikel es air, debu, dan pecahan batuan.', 2);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Es dan Batuan', 1, 1), (@qid, 'B', 'Gas Oksigen', 0, 2), (@qid, 'C', 'Tanah dan Pasir', 0, 3), (@qid, 'D', 'Lava dan Magma', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_saturnus, 'Saturnus merupakan salah satu planet berukuran sangat besar dengan komposisi utama berupa gas hidrogen serta helium. Berdasarkan hal tersebut, termasuk kelompok apakah planet Saturnus?', 'mudah', 100, 'Saturnus termasuk kelompok planet gas raksasa bersama Jupiter.', 3);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Planet batuan', 0, 1), (@qid, 'B', 'Planet kerdil', 0, 2), (@qid, 'C', 'Planet terestrial', 0, 3), (@qid, 'D', 'Planet gas raksasa', 1, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_saturnus, 'Saturnus memiliki lebih dari 140 satelit alami yang mengorbitnya. Apakah nama satelit alami terbesar Saturnus?', 'sedang', 150, 'Titan adalah satelit alami terbesar Saturnus sekaligus satu-satunya bulan dengan atmosfer tebal.', 4);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Phobos', 0, 1), (@qid, 'B', 'Titan', 1, 2), (@qid, 'C', 'Bulan', 0, 3), (@qid, 'D', 'Europa', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_saturnus, 'Saturnus memiliki karakteristik unik berupa massa jenis rata-rata yang sangat rendah. Bagaimanakah massa jenis Saturnus jika dibandingkan dengan air?', 'sedang', 150, 'Massa jenis rata-rata Saturnus sekitar 0,687 g/cm³, lebih kecil daripada air (1 g/cm³).', 5);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Lebih besar daripada air', 0, 1), (@qid, 'B', 'Sama dengan air', 0, 2), (@qid, 'C', 'Lebih kecil daripada air', 1, 3), (@qid, 'D', 'Tidak memiliki massa jenis', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_saturnus, 'Bulan Saturnus manakah yang terkenal menyemburkan semburan uap air dari samudra bawah permukaan esnya?', 'sulit', 200, 'Enceladus memiliki geyser uap air yang berasal dari samudra cair di bawah lapisan es permukaannya.', 6);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Triton', 0, 1), (@qid, 'B', 'Enceladus', 1, 2), (@qid, 'C', 'Deimos', 0, 3), (@qid, 'D', 'Miranda', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_saturnus, 'Pola awan unik berbentuk geometris apakah yang ditemukan di kutub utara planet Saturnus?', 'sulit', 200, 'Kutub utara Saturnus memiliki pusaran jet stream permanen berbentuk segi enam (heksagon).', 7);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Segitiga', 0, 1), (@qid, 'B', 'Lingkaran sempurna', 0, 2), (@qid, 'C', 'Heksagon (segi enam)', 1, 3), (@qid, 'D', 'Bujur sangkar', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_saturnus, 'Berapa lama waktu yang dibutuhkan Saturnus untuk satu kali berotasi pada porosnya?', 'sedang', 150, 'Meskipun ukurannya raksasa, Saturnus berotasi sangat cepat dalam waktu sekitar 10,7 jam.', 8);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '10,7 Jam', 1, 1), (@qid, 'B', '24 Jam', 0, 2), (@qid, 'C', '59 Hari', 0, 3), (@qid, 'D', '243 Hari', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_saturnus, 'Berapakah periode revolusi Saturnus mengelilingi Matahari?', 'sedang', 150, 'Saturnus membutuhkan sekitar 29,5 tahun Bumi untuk menyelesaikan satu kali orbit mengelilingi Matahari.', 9);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '12 Tahun', 0, 1), (@qid, 'B', '29,5 Tahun', 1, 2), (@qid, 'C', '84 Tahun', 0, 3), (@qid, 'D', '165 Tahun', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_saturnus, 'Dua gas utama yang menyusun sekitar 99% atmosfer Saturnus adalah...', 'mudah', 100, 'Atmosfer Saturnus didominasi 96% Hidrogen dan 3% Helium.', 10);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Nitrogen dan Oksigen', 0, 1), (@qid, 'B', 'Karbon dioksida dan Argon', 0, 2), (@qid, 'C', 'Hidrogen dan Helium', 1, 3), (@qid, 'D', 'Metana dan Neon', 0, 4);

-- ========================== QUIZ URANUS (10 Soal) ==========================
SET @q_uranus = (SELECT `id` FROM `quizzes` WHERE `slug` = 'quiz-uranus' LIMIT 1);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_uranus, 'Uranus merupakan planet ketujuh dari Matahari dan termasuk dalam kelompok planet raksasa es. Apa warna khas yang dimiliki oleh planet Uranus?', 'mudah', 100, 'Uranus tampak berwarna biru kehijauan pucat karena kandungan metana di atmosfernya.', 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Merah', 0, 1), (@qid, 'B', 'Kuning', 0, 2), (@qid, 'C', 'Biru kehijauan', 1, 3), (@qid, 'D', 'Oren', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_uranus, 'Uranus memiliki keunikan dalam gerakan rotasinya dibandingkan planet-planet lainnya. Apa penyebab utama Uranus terlihat berotasi dalam posisi menyamping?', 'sedang', 150, 'Sumbu rotasi Uranus miring sekitar 98 derajat sehingga planet ini seolah menggelinding di orbitnya.', 2);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Sumbu rotasinya sangat miring', 1, 1), (@qid, 'B', 'Tidak memiliki gaya gravitasi', 0, 2), (@qid, 'C', 'Paling dekat dengan Matahari', 0, 3), (@qid, 'D', 'Tidak melakukan revolusi', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_uranus, 'Uranus memiliki kandungan zat seperti air, amonia, dan metana serta atmosfer hidrogen dan helium. Berdasarkan komposisi tersebut, Uranus dikelompokkan sebagai jenis planet apakah?', 'mudah', 100, 'Uranus dan Neptunus dikelompokkan sebagai planet raksasa es (ice giants).', 3);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Planet batuan', 0, 1), (@qid, 'B', 'Planet kerdil', 0, 2), (@qid, 'C', 'Planet gas panas', 0, 3), (@qid, 'D', 'Planet raksasa es', 1, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_uranus, 'Atmosfer Uranus mengandung beberapa jenis gas yang memengaruhi warna penampilannya. Gas apakah yang menyebabkan warna khas biru kehijauan tersebut?', 'sedang', 150, 'Gas metana (2%) di atmosfer Uranus menyerap cahaya merah dan memantulkan cahaya biru-hijau.', 4);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Oksigen', 0, 1), (@qid, 'B', 'Metana', 1, 2), (@qid, 'C', 'Karbon monoksida', 0, 3), (@qid, 'D', 'Nitrogen', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_uranus, 'Planet ini ditemukan pada abad ke-18 melalui pengamatan teleskop. Siapakah astronom yang menemukan planet Uranus pada tahun 1781?', 'sedang', 150, 'William Herschel menemukan Uranus pada tahun 1781, menjadikannya planet pertama yang ditemukan dengan teleskop.', 5);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Galileo Galilei', 0, 1), (@qid, 'B', 'Isaac Newton', 0, 2), (@qid, 'C', 'William Herschel', 1, 3), (@qid, 'D', 'Nicolaus Copernicus', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_uranus, 'Sekitar berapakah kemiringan sumbu rotasi Uranus yang membuatnya tampak menggelinding?', 'sulit', 200, 'Sumbu rotasi Uranus miring sekitar 98 derajat terhadap bidang orbitnya.', 6);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '23,5 derajat', 0, 1), (@qid, 'B', '45 derajat', 0, 2), (@qid, 'C', '98 derajat', 1, 3), (@qid, 'D', '180 derajat', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_uranus, 'Wahana antariksa manakah yang pernah mengunjungi Uranus secara langsung pada tahun 1986?', 'sulit', 200, 'Voyager 2 melintasi Uranus pada Januari 1986 dan menjadi satu-satunya wahana yang pernah mengunjunginya.', 7);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Apollo 11', 0, 1), (@qid, 'B', 'Voyager 2', 1, 2), (@qid, 'C', 'Cassini', 0, 3), (@qid, 'D', 'Perseverance', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_uranus, 'Berapa lama waktu yang dibutuhkan Uranus untuk menyelesaikan satu kali revolusi mengelilingi Matahari?', 'sedang', 150, 'Uranus menyelesaikan satu kali revolusi mengelilingi Matahari dalam waktu sekitar 84 tahun.', 8);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '29,5 Tahun', 0, 1), (@qid, 'B', '84 Tahun', 1, 2), (@qid, 'C', '165 Tahun', 0, 3), (@qid, 'D', '12 Tahun', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_uranus, 'Berapakah jarak rata-rata Uranus dari Matahari?', 'sulit', 200, 'Uranus berada pada jarak sekitar 2,9 miliar km dari Matahari.', 9);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '1,4 Miliar km', 0, 1), (@qid, 'B', '2,9 Miliar km', 1, 2), (@qid, 'C', '4,5 Miliar km', 0, 3), (@qid, 'D', '227,9 Juta km', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_uranus, 'Berapakah waktu rotasi planet Uranus pada porosnya?', 'sedang', 150, 'Satu kali rotasi penuh Uranus memakan waktu sekitar 17 jam.', 10);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '17 Jam', 1, 1), (@qid, 'B', '24 Jam', 0, 2), (@qid, 'C', '59 Hari', 0, 3), (@qid, 'D', '225 Hari', 0, 4);

-- ========================== QUIZ NEPTUNUS (10 Soal) ==========================
SET @q_neptunus = (SELECT `id` FROM `quizzes` WHERE `slug` = 'quiz-neptunus' LIMIT 1);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_neptunus, 'Planet ini memiliki suhu yang sangat dingin karena berada paling jauh dari Matahari. Dalam urutan Tata Surya, Neptunus menempati posisi keberapa?', 'mudah', 100, 'Neptunus adalah planet kedelapan sekaligus planet terjauh dari Matahari.', 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Lima', 0, 1), (@qid, 'B', 'Enam', 0, 2), (@qid, 'C', 'Tujuh', 0, 3), (@qid, 'D', 'Delapan', 1, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_neptunus, 'Neptunus memiliki penampilan yang sangat khas jika diamati melalui teleskop maupun gambar wahana antariksa. Apa warna khas yang dimiliki oleh Neptunus?', 'mudah', 100, 'Neptunus berwarna biru karena kandungan metana di atmosfernya menyerap cahaya merah.', 2);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Biru', 1, 1), (@qid, 'B', 'Merah', 0, 2), (@qid, 'C', 'Kuning', 0, 3), (@qid, 'D', 'Hijau', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_neptunus, 'Neptunus mempunyai beberapa satelit alami yang mengorbit planet tersebut. Apakah nama satelit alami terbesar Neptunus?', 'sedang', 150, 'Triton adalah satelit alami terbesar Neptunus yang mengorbit berlawanan arah dengan rotasi planetnya.', 3);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Titan', 0, 1), (@qid, 'B', 'Triton', 1, 2), (@qid, 'C', 'Europa', 0, 3), (@qid, 'D', 'Phobos', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_neptunus, 'Neptunus memiliki kondisi atmosfer yang sangat dinamis meskipun berada jauh dari Matahari. Apa karakteristik cuaca yang paling terkenal di Neptunus?', 'sedang', 150, 'Neptunus merupakan dunia paling berangin di Tata Surya dengan kecepatan angin mencapai ~2.000 km/jam.', 4);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Tidak memiliki angin', 0, 1), (@qid, 'B', 'Selalu mengalami cuaca cerah', 0, 2), (@qid, 'C', 'Angin yang sangat kencang', 1, 3), (@qid, 'D', 'Tidak pernah mengalami badai', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_neptunus, 'Neptunus membutuhkan waktu sangat lama untuk menyelesaikan satu kali revolusi mengelilingi Matahari. Berapa lama waktu revolusi Neptunus?', 'sedang', 150, 'Neptunus membutuhkan waktu sekitar 165 tahun Bumi untuk satu kali mengelilingi Matahari.', 5);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '84 tahun', 0, 1), (@qid, 'B', '165 tahun', 1, 2), (@qid, 'C', '29 tahun', 0, 3), (@qid, 'D', '12 tahun', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_neptunus, 'Bagaimana cara para astronom menemukan planet Neptunus pada tahun 1846?', 'sulit', 200, 'Neptunus ditemukan melalui perhitungan matematika berdasarkan gangguan gravitasi pada orbit Uranus.', 6);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Terlihat dengan mata telanjang', 0, 1), (@qid, 'B', 'Perhitungan matematika dari gangguan orbit Uranus', 1, 2), (@qid, 'C', 'Pendaratan astronot langsung', 0, 3), (@qid, 'D', 'Sinyal radio dari Triton', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_neptunus, 'Apa nama badai raksasa terkenal di Neptunus yang sempat diamati oleh wahana Voyager 2 pada tahun 1989?', 'sulit', 200, 'Great Dark Spot adalah sistem badai antisiklonik raksasa di belahan selatan Neptunus yang terekam Voyager 2.', 7);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Great Red Spot', 0, 1), (@qid, 'B', 'Great Dark Spot', 1, 2), (@qid, 'C', 'Olympus Storm', 0, 3), (@qid, 'D', 'Hexagon Vortex', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_neptunus, 'Berdasarkan komposisi internalnya, Neptunus termasuk ke dalam kelompok planet...', 'mudah', 100, 'Neptunus diklasifikasikan sebagai planet raksasa es karena kandungan air, amonia, dan metana bertekanan tinggi.', 8);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Planet terestrial', 0, 1), (@qid, 'B', 'Planet raksasa es', 1, 2), (@qid, 'C', 'Planet kerdil', 0, 3), (@qid, 'D', 'Bintang katai', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_neptunus, 'Berapakah jarak rata-rata planet Neptunus dari Matahari?', 'sedang', 150, 'Neptunus mengorbit pada jarak rata-rata sekitar 4,5 miliar km dari Matahari.', 9);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '1,4 Miliar km', 0, 1), (@qid, 'B', '2,9 Miliar km', 0, 2), (@qid, 'C', '4,5 Miliar km', 1, 3), (@qid, 'D', '150 Juta km', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_neptunus, 'Berapakah perkiraan suhu rata-rata di planet Neptunus?', 'sedang', 150, 'Suhu rata-rata Neptunus sangat dingin, sekitar -214°C.', 10);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '-65°C', 0, 1), (@qid, 'B', '-214°C', 1, 2), (@qid, 'C', '15°C', 0, 3), (@qid, 'D', '465°C', 0, 4);

-- ========================== QUIZ MATAHARI (10 Soal) ==========================
SET @q_matahari = (SELECT `id` FROM `quizzes` WHERE `slug` = 'quiz-matahari' LIMIT 1);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_matahari, 'Matahari merupakan pusat Tata Surya yang menjadi sumber energi utama bagi planet-planet yang mengorbitnya. Termasuk jenis benda langit apakah Matahari?', 'mudah', 100, 'Matahari adalah sebuah bintang (katai kuning tipe G), bukan planet.', 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Planet', 0, 1), (@qid, 'B', 'Satelit alami', 0, 2), (@qid, 'C', 'Bintang', 1, 3), (@qid, 'D', 'Asteroid', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_matahari, 'Matahari memiliki ukuran yang sangat besar dengan diameter sekitar 1,39 juta kilometer. Unsur apakah yang paling banyak menyusun Matahari?', 'mudah', 100, 'Matahari tersusun atas sekitar 73% Hidrogen dan 25% Helium.', 2);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Oksigen dan nitrogen', 0, 1), (@qid, 'B', 'Hidrogen dan helium', 1, 2), (@qid, 'C', 'Karbon dan besi', 0, 3), (@qid, 'D', 'Nitrogen dan karbon dioksida', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_matahari, 'Energi yang dihasilkan Matahari berasal dari proses yang berlangsung di bagian intinya dengan suhu dan tekanan sangat tinggi. Apakah nama proses yang menghasilkan energi di dalam Matahari?', 'sedang', 150, 'Reaksi fusi nuklir menggabungkan inti hidrogen menjadi helium dan melepaskan energi luar biasa besar.', 3);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Fotosintesis', 0, 1), (@qid, 'B', 'Pembakaran kimia', 0, 2), (@qid, 'C', 'Reaksi fisi nuklir', 0, 3), (@qid, 'D', 'Fusi nuklir', 1, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_matahari, 'Matahari memiliki beberapa lapisan dari bagian dalam hingga atmosfer luarnya. Apakah nama lapisan permukaan Matahari yang memancarkan cahaya tampak?', 'sedang', 150, 'Fotosfer adalah lapisan permukaan Matahari yang memancarkan cahaya tampak dan tempat munculnya sunspot.', 4);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Fotosfer', 1, 1), (@qid, 'B', 'Korona', 0, 2), (@qid, 'C', 'Kromosfer', 0, 3), (@qid, 'D', 'Inti matahari', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_matahari, 'Matahari memiliki pengaruh yang sangat besar terhadap seluruh tata surya. Apa yang menyebabkan planet-planet tetap bergerak mengelilingi Matahari?', 'mudah', 100, 'Gaya gravitasi Matahari yang sangat besar menahan seluruh planet, asteroid, dan komet tetap berada di orbitnya.', 5);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Cahaya matahari', 0, 1), (@qid, 'B', 'Angin matahari', 0, 2), (@qid, 'C', 'Gaya gravitasi matahari', 1, 3), (@qid, 'D', 'Suhu matahari', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_matahari, 'Berdasarkan klasifikasi spektral astronomi, termasuk jenis bintang apakah Matahari?', 'sulit', 200, 'Matahari tergolong bintang katai kuning (tipe G).', 6);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Bintang katai kuning (tipe G)', 1, 1), (@qid, 'B', 'Bintang raksasa merah', 0, 2), (@qid, 'C', 'Bintang neutron', 0, 3), (@qid, 'D', 'Katai putih', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_matahari, 'Berapa persenkah porsi massa Matahari terhadap total keseluruhan massa Tata Surya?', 'sulit', 200, 'Massa Matahari mencakup sekitar 99,8% dari seluruh massa Tata Surya.', 7);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '50%', 0, 1), (@qid, 'B', '75,5%', 0, 2), (@qid, 'C', '99,8%', 1, 3), (@qid, 'D', '25%', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_matahari, 'Apa nama lapisan atmosfer terluar Matahari yang suhunya mencapai lebih dari 1 juta °C dan menjadi asal angin surya?', 'sedang', 150, 'Korona adalah lapisan atmosfer terluar Matahari yang bersuhu jauh lebih panas daripada fotosfer.', 8);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', 'Zona radiatif', 0, 1), (@qid, 'B', 'Korona', 1, 2), (@qid, 'C', 'Fotosfer', 0, 3), (@qid, 'D', 'Troposfer', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_matahari, 'Berapakah perkiraan suhu pada permukaan (fotosfer) Matahari?', 'sedang', 150, 'Suhu permukaan fotosfer Matahari sekitar 5.500°C, sedangkan intinya mencapai 15 juta °C.', 9);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '465°C', 0, 1), (@qid, 'B', '5.500°C', 1, 2), (@qid, 'C', '15.000.000°C', 0, 3), (@qid, 'D', '1.000°C', 0, 4);

INSERT INTO `questions` (`quiz_id`, `question_text`, `difficulty`, `xp_reward`, `explanation`, `sort_order`) VALUES
(@q_matahari, 'Berapa lamakah usia Matahari sejak terbentuk dari awan gas dan debu di Tata Surya?', 'sedang', 150, 'Matahari terbentuk sekitar 4,6 miliar tahun yang lalu.', 10);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_options` (`question_id`, `option_key`, `option_text`, `is_correct`, `sort_order`) VALUES
(@qid, 'A', '4,6 Juta Tahun', 0, 1), (@qid, 'B', '4,6 Miliar Tahun', 1, 2), (@qid, 'C', '100 Juta Tahun', 0, 3), (@qid, 'D', '1 Miliar Tahun', 0, 4);
